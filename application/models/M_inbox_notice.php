<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Private_message_delivery.php';
require_once __DIR__ . '/../libraries/Inbox_guide.php';
require_once __DIR__ . '/../libraries/Rewards.php';

/** Store bot notices separately from the two people's conversation. */
class M_inbox_notice extends CI_Model
{
    use Private_message_delivery;

    private function blocked($a, $b)
    {
        return (bool)$this->db->query('SELECT 1 FROM blocks WHERE (user_id=? AND blocked_id=?)
            OR (user_id=? AND blocked_id=?) LIMIT 1', array($a,$b,$b,$a))->row_array();
    }

    private function brief($value, $limit = 180)
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$value))), 0, $limit);
    }

    private function content(array $actor, $kind)
    {
        $name = $this->brief(display_name($actor), 80);
        $lines = array($kind === 'daily_match' ? 'Gợi ý ghép đôi hôm nay: ' . $name
            : ($kind === 'match' ? 'Bạn và ' . $name . ' đã ghép đôi!' : $name . ' vừa thích bạn!'));
        $facts = array(gender_label($actor['gender']));
        $age = age_from($actor['birthday']);
        if ($age) $facts[] = $age . ' tuổi';
        if (!empty($actor['province_name'])) $facts[] = $this->brief($actor['province_name'], 80);
        $lines[] = implode(' · ', $facts);
        if ($this->brief($actor['job']) !== '') $lines[] = 'Nghề nghiệp: ' . $this->brief($actor['job'], 100);
        if ($this->brief($actor['bio']) !== '') $lines[] = 'Giới thiệu: ' . $this->brief($actor['bio']);
        $lines[] = '';
        $lines[] = $kind === 'daily_match' ? 'Hồ sơ này phù hợp với tiêu chí tìm bạn của bạn. Gửi lời chào để làm quen nhé!'
            : ($kind === 'match' ? 'Hai bạn cùng quan tâm nhau. Gửi lời chào để bắt đầu câu chuyện nhé!'
            : 'Bạn có thể nhắn tin ngay để làm quen hoặc mở hồ sơ để tìm hiểu thêm.');
        $lines[] = 'Nhắn tin: ' . site_url('messenger') . '?to=' . (int)$actor['id'];
        $lines[] = 'Xem hồ sơ: ' . site_url('profile/' . $actor['slug']);
        return implode("\n", $lines);
    }

    /** Deduplicate by event day; daily recommendations also include the 08:00/20:00 slot. */
    public function deliver($user_id, $actor_id, $kind, $daily_id = null)
    {
        $user_id = (int)$user_id; $actor_id = (int)$actor_id;
        if (!$user_id || !$actor_id || $user_id === $actor_id || !in_array($kind,array('like','match','daily_match'),true)) return null;
        if (!$this->db->table_exists('inbox_notice_deliveries')) throw new RuntimeException('Run migrate_inbox_notices.php before sending bot notices.');
        $this->load->model('m_user');
        if (!$this->db->trans_begin()) throw new RuntimeException('Cannot begin inbox notice.');
        try {
            // Serialize deliveries for the pair, including duplicate requests.
            $ids = array($user_id,$actor_id); sort($ids);
            $query = $this->db->query('SELECT id,status,deleted_at FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE', $ids);
            if (!$query) throw new RuntimeException('Cannot read inbox notice participants.');
            $users = array_column($query->result_array(), null, 'id');
            $recipient = $users[$user_id] ?? null;
            $actor = $this->db->select('u.id,u.slug,u.display_name,u.nickname,u.gender,u.birthday,u.job,u.bio,p.name AS province_name')
                ->from('users u')->join('provinces p','p.id=u.province_id','left')
                ->where('u.id',$actor_id)->where($this->m_user->dieu_kien_ho_so_du('u'),null,false)->get()->row_array();
            if (!$recipient || $recipient['status'] !== 'active' || $recipient['deleted_at'] || !$actor || $this->blocked($user_id,$actor_id)) {
                $this->db->trans_rollback(); return null;
            }
            if ($kind === 'daily_match') {
                $this->load->model('m_daily');
                $event = $this->m_daily->today($user_id);
                if (!$event || (int)$event['id'] !== (int)$daily_id || (int)$event['match_user_id'] !== $actor_id
                    || $event['status'] !== 'pending') {
                    $this->db->trans_rollback(); return null;
                }
                // The evening round spans midnight and retains its own source date.
                $day = $event['match_date'];
            } else {
                $event = $kind === 'like'
                    ? $this->db->where(array('user_id'=>$actor_id,'target_type'=>'user','target_id'=>$user_id,'status'=>'pending'))->get('likes')->row_array()
                    : $this->db->where(array('user_low_id'=>$ids[0],'user_high_id'=>$ids[1]))->get('matches')->row_array();
                if (!$event) { $this->db->trans_rollback(); return null; }
                $day = (new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
            }
            $delivery_kind = $kind === 'daily_match' ? 'daily_match_' . (int)$event['match_slot'] : $kind;
            $key = array('user_id'=>$user_id,'actor_user_id'=>$actor_id,'kind'=>$delivery_kind,'sent_on'=>$day);
            if (!$this->db->query('INSERT IGNORE INTO inbox_notice_deliveries(user_id,actor_user_id,kind,sent_on) VALUES (?,?,?,?)',array_values($key))) {
                throw new RuntimeException('Cannot reserve inbox notice.');
            }
            if ($this->db->affected_rows() !== 1) { $this->db->trans_rollback(); return null; }
            $bot_id = $this->m_user->notification_bot_id();
            $bot_blocked = $this->blocked($user_id,$bot_id);
            if ($bot_blocked && $kind !== 'daily_match') { $this->db->trans_rollback(); return null; }
            $row = $bot_blocked ? null : $this->store_message($user_id,$bot_id,$this->content($actor,$kind));
            if ($kind === 'daily_match') {
                $this->load->model('m_notification');
                $saved = $this->m_notification->push($user_id, 'daily_match', 'Gợi ý ghép đôi phù hợp hôm nay',
                    $this->brief(display_name($actor),80) . ' phù hợp với tiêu chí tìm bạn của bạn. Xem gợi ý hoặc nhắn tin để làm quen.',
                    site_url('tai-khoan/goi-y'), $actor_id);
                if (!$saved) throw new RuntimeException('Cannot store daily match notification.');
            }
            $recorded = $this->db->where($key)->update('inbox_notice_deliveries',array('message_id'=>$row['id'] ?? null));
            if (!$recorded || !$this->db->trans_status() || !$this->db->trans_commit()) throw new RuntimeException('Cannot commit inbox notice.');
        } catch (Throwable $error) {
            $this->db->trans_rollback(); throw $error;
        }
        if ($row) $this->notify_private_message($row['conversation_id'], $row, $bot_id, $user_id);
        return $row ?? array('notification_only'=>true);
    }

    public function remind($user_id, $bot_id, array $config)
    {
        if (!$config['enabled'] || $user_id == $bot_id) return false;
        $today = date('Y-m-d');
        if (!$this->db->trans_begin()) throw new RuntimeException('Cannot start guide delivery.');
        try {
            $user = $this->db->query("SELECT avatar,province_id,bio FROM users WHERE id=? AND role='member'
                AND status='active' AND deleted_at IS NULL FOR UPDATE", array($user_id))->row_array();
            if (!$user || $this->blocked($user_id,$bot_id)) {
                $this->db->trans_rollback();
                return false;
            }
            $history = $this->db->query("SELECT SUBSTRING(kind,7) AS step_key, MAX(sent_on) AS last_day
                FROM inbox_notice_deliveries WHERE user_id=? AND LEFT(kind,6)='guide_' GROUP BY kind",
                array($user_id))->result_array();
            $history = array_column($history,'last_day','step_key');
            $activity = $this->db->query("SELECT
                NOT EXISTS(SELECT 1 FROM user_interests WHERE user_id=?) AS no_interest,
                NOT EXISTS(SELECT 1 FROM user_photos WHERE user_id=? AND status<>'rejected') AS photos,
                NOT EXISTS(SELECT 1 FROM likes WHERE user_id=? AND target_type='user') AS no_like,
                NOT EXISTS(SELECT 1 FROM messages WHERE sender_id=? AND type IN ('text','image') AND call_id IS NULL) AS chat",
                array_fill(0,4,$user_id))->row_array();
            $pending = array('avatar'=>empty($user['avatar']), 'photos'=>$activity['photos'],
                'profile'=>empty($user['province_id']) || trim((string)$user['bio']) === '' || $activity['no_interest'],
                'like'=>$activity['no_like'], 'chat'=>$activity['chat']);
            if ($this->db->table_exists('reward_claims') && $this->db->field_exists('claimed_at','reward_claims')) {
                $claims = $this->db->query('SELECT code,claimed_at FROM reward_claims WHERE user_id=?',array($user_id))->result_array();
                $earned = array_intersect_key(array_column($claims,'claimed_at','code'), Rewards::definitions());
                $pending['claim'] = in_array(null,$earned,true);
                $pending['mission'] = count($earned) < count(Rewards::definitions());
            }
            $key = Inbox_guide::nextStep($config,$pending,$history,$today);
            if (!$key) {
                $this->db->trans_rollback();
                return false;
            }
            list($label,$path) = Inbox_guide::STEPS[$key];
            $content = $config['steps'][$key]['text']."\n\n".$label.': '.site_url($path);
            $row = $this->store_message($user_id,$bot_id,$content);
            $saved = $this->db->insert('inbox_notice_deliveries',array('user_id'=>$user_id,
                'actor_user_id'=>$bot_id,'kind'=>'guide_'.$key,'sent_on'=>$today,'message_id'=>$row['id']));
            if (!$saved || !$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Cannot commit guide delivery.');
            }
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            throw $error;
        }
        $this->notify_private_message($row['conversation_id'],$row,$bot_id,$user_id,false);
        return true;
    }

    private function store_message($user_id, $bot_id, $content)
    {
        if (!$this->db->query('INSERT INTO conversations(user_low_id,user_high_id) VALUES (?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
            array(min($bot_id,$user_id),max($bot_id,$user_id)))) throw new RuntimeException('Cannot open bot conversation.');
        $conversation_id = (int)$this->db->insert_id();
        $row = array('conversation_id'=>$conversation_id,'sender_id'=>$bot_id,'type'=>'system',
            'content'=>$content,'created_at'=>date('Y-m-d H:i:s'));
        if (!$this->db->insert('messages',$row)) throw new RuntimeException('Cannot store inbox notice.');
        $row['id'] = (int)$this->db->insert_id();
        if (!$this->db->query('UPDATE conversations SET last_message_id=?,last_message_at=? WHERE id=?',
            array($row['id'],$row['created_at'],$conversation_id))) throw new RuntimeException('Cannot update bot conversation.');
        return $row;
    }
}
