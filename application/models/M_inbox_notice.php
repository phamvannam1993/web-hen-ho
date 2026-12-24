<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Store bot notices separately from the two people's conversation. */
class M_inbox_notice extends CI_Model
{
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
            $row = $bot_blocked ? null : $this->store_message($user_id,$bot_id,$actor,$kind);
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
        // Delivery errors must not undo a successfully stored notice.
        try {
            if ($row) {
                $this->load->library('realtime');
                $this->realtime->tin_rieng($row['conversation_id'],$row,$bot_id,$user_id);
            }
        } catch (Throwable $error) {
            log_message('error','Inbox notice realtime: '.$error->getMessage());
        }
        return $row ?? array('notification_only'=>true);
    }

    private function store_message($user_id, $bot_id, array $actor, $kind)
    {
        if (!$this->db->query('INSERT INTO conversations(user_low_id,user_high_id) VALUES (?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
            array(min($bot_id,$user_id),max($bot_id,$user_id)))) throw new RuntimeException('Cannot open bot conversation.');
        $conversation_id = (int)$this->db->insert_id();
        $row = array('conversation_id'=>$conversation_id,'sender_id'=>$bot_id,'type'=>'system',
            'content'=>$this->content($actor,$kind),'created_at'=>date('Y-m-d H:i:s'));
        if (!$this->db->insert('messages',$row)) throw new RuntimeException('Cannot store inbox notice.');
        $row['id'] = (int)$this->db->insert_id();
        if (!$this->db->query('UPDATE conversations SET last_message_id=?,last_message_at=? WHERE id=?',
            array($row['id'],$row['created_at'],$conversation_id))) throw new RuntimeException('Cannot update bot conversation.');
        return $row;
    }
}
