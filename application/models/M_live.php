<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Quyền phát, phòng livestream, bình luận và quản lý người xem. Hình tiếng đi qua LiveKit. */
class M_live extends CI_Model
{
    const PRESENCE = 45;   // giây; người xem hỏi lại mỗi 15 giây
    const PER_FETCH = 50;

    private $rules;

    public function __construct()
    {
        parent::__construct();
        $this->rules = require APPPATH . 'config/live.php';
        $this->load->library('livekit');
    }

    public function ready() { return live_enabled() && $this->db->table_exists('live_comments'); }
    public function rule($name) { return $this->rules[$name]; }

    // ---------- Quyền phát ----------

    /** Điều kiện để tự gửi yêu cầu. */
    public function requirements(array $user)
    {
        $days = (int) $this->rules['min_account_days'];
        $adult = !empty($user['birthday']) && $user['birthday'] <= date('Y-m-d', strtotime('-18 years'));
        $list = array(
            array('Từ 18 tuổi', $adult, 'tai-khoan/ho-so'),
            array('Đã xác thực email', !empty($user['email_verified_at']) || $this->auth->da_xac_thuc(), 'xac-thuc'),
            array('Hồ sơ hoàn thiện 100%', tk_ho_so_day_du($user)['phan_tram'] >= 100, 'tai-khoan/ho-so'),
        );
        if ($days > 0) $list[] = array('Tham gia từ ' . $days . ' ngày', strtotime($user['created_at']) <= time() - $days * 86400, null);
        if ($this->rules['require_phone']) $list[] = array('Đã xác thực số điện thoại', !empty($user['phone_verified_at']), 'tai-khoan/ho-so');
        if ($this->rules['require_kyc']) $list[] = array('Đã xác minh danh tính', $user['kyc_status'] === 'verified', 'tai-khoan/ho-so');
        return $list;
    }

    public function permission($user_id)
    {
        return $this->db->where('user_id', (int) $user_id)->get('live_permissions')->row_array();
    }

    public function can_go_live(array $user)
    {
        if ($user['status'] !== 'active' || !empty($user['deleted_at'])) return false;
        return $user['role'] === 'super_admin' || ($this->permission($user['id'])['status'] ?? '') === 'approved';
    }

    public function request(array $user)
    {
        foreach ($this->requirements($user) as $r) if (!$r[1]) throw new RuntimeException('Bạn chưa đạt điều kiện: ' . $r[0] . '.', 422);
        $now = $this->permission($user['id']);
        if ($now && $now['status'] === 'revoked') throw new RuntimeException('Quyền phát đã bị thu hồi. Hãy liên hệ ban quản trị.', 403);
        if ($now && $now['status'] !== 'rejected') return;
        $this->db->replace('live_permissions', array('user_id' => (int) $user['id'], 'status' => 'pending', 'reason' => '', 'requested_at' => date('Y-m-d H:i:s')));
    }

    /** Admin duyệt, từ chối, thu hồi hoặc cấp thẳng. Thu hồi thì đóng luôn phòng đang phát. */
    public function decide($user_id, $status, $reason, $admin_id)
    {
        if (!in_array($status, array('approved', 'rejected', 'revoked'), true)) throw new RuntimeException('Thao tác không hợp lệ.', 422);
        $user = $this->db->where('id', (int) $user_id)->where('deleted_at', null)->get('users')->row_array();
        if (!$user) throw new RuntimeException('Không tìm thấy thành viên.', 404);
        if (($this->permission($user_id)['status'] ?? '') === $status) return;
        $now = date('Y-m-d H:i:s');
        $reason = mb_substr(trim((string) $reason), 0, 255);
        $this->db->query('INSERT INTO live_permissions(user_id,status,reason,requested_at,decided_by,decided_at) VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE status=VALUES(status), reason=VALUES(reason), decided_by=VALUES(decided_by), decided_at=VALUES(decided_at)',
            array((int) $user_id, $status, $reason, $now, (int) $admin_id, $now));
        if ($status !== 'approved') {
            foreach ($this->db->where('user_id', (int) $user_id)->where('status !=', 'ended')->get('live_sessions')->result_array() as $live) {
                $this->end($live, 'Quyền phát đã bị thu hồi.');
            }
        }
        $title = array('approved' => 'Bạn đã được cấp quyền livestream', 'rejected' => 'Yêu cầu livestream chưa được duyệt', 'revoked' => 'Quyền livestream đã bị thu hồi')[$status];
        $this->load->model('m_notification');
        $this->m_notification->push($user_id, 'system', $title, $status === 'approved' ? 'Mở trang Livestream để tạo phòng đầu tiên.' : ($reason !== '' ? 'Lý do: ' . $reason : 'Liên hệ ban quản trị nếu cần thêm thông tin.'), site_url('tai-khoan/livestream'));
    }

    public function permissions($status)
    {
        return $this->db->select('p.*, u.display_name, u.nickname, u.slug, u.email, u.created_at AS joined_at')->from('live_permissions p')->join('users u', 'u.id=p.user_id')
            ->where('p.status', $status)->order_by('p.requested_at', 'DESC')->limit(200)->get()->result_array();
    }

    // ---------- Phòng ----------

    public function create(array $user, $title, $cover)
    {
        $title = trim(preg_replace('/\s+/u', ' ', (string) $title));
        if ($title === '' || mb_strlen($title) > 80) throw new RuntimeException('Tiêu đề từ 1 đến 80 ký tự.', 422);
        if (!$this->can_go_live($user)) throw new RuntimeException('Bạn chưa được cấp quyền livestream.', 403);
        $this->sweep();
        foreach ($this->db->where('user_id', (int) $user['id'])->where('status !=', 'ended')->get('live_sessions')->result_array() as $old) $this->end($old, 'Người phát đã mở phòng mới.');
        if ($this->db->where('status !=', 'ended')->count_all_results('live_sessions') >= $this->rules['max_rooms']) throw new RuntimeException('Đang có quá nhiều phòng mở. Hãy thử lại sau ít phút.', 503);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('live_sessions', array('user_id' => (int) $user['id'], 'room' => bin2hex(random_bytes(16)), 'title' => $title, 'cover' => $cover, 'created_at' => $now, 'host_seen_at' => $now));
        return $this->db->insert_id();
    }

    public function find($id)
    {
        return $this->db->select('l.*, u.display_name, u.nickname, u.slug, u.avatar, u.gender')->from('live_sessions l')->join('users u', 'u.id=l.user_id')
            ->where('l.id', (int) $id)->get()->row_array();
    }

    public function start($live)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->query("UPDATE live_sessions SET status='live', started_at=?, host_seen_at=? WHERE id=? AND status='ready'", array($now, $now, (int) $live['id']));
    }

    /** Chỉ lần gọi đầu có tác dụng. */
    public function end($live, $reason = '')
    {
        $this->db->query("UPDATE live_sessions SET status='ended', ended_at=?, end_reason=? WHERE id=? AND status<>'ended'", array(date('Y-m-d H:i:s'), $reason, (int) $live['id']));
        if ($this->db->affected_rows() !== 1) return;
        $this->livekit->broadcast($live['room'], array('t' => 'end', 'reason' => $reason));
        $this->livekit->close($live['room']);
    }

    /** Đóng phòng mất tín hiệu người phát hoặc quá thời lượng. */
    public function sweep()
    {
        $lost = date('Y-m-d H:i:s', time() - $this->rules['host_timeout']);
        $long = date('Y-m-d H:i:s', time() - $this->rules['max_minutes'] * 60);
        foreach ($this->db->query("SELECT * FROM live_sessions WHERE status<>'ended' AND (host_seen_at<? OR started_at<?)", array($lost, $long))->result_array() as $live) {
            $this->end($live, $live['host_seen_at'] < $lost ? 'Người phát đã mất kết nối.' : 'Buổi live đã đạt thời lượng tối đa.');
        }
    }

    public function live_now($viewer_id = 0)
    {
        return $this->db->query("SELECT l.*, u.display_name, u.nickname, u.slug, u.avatar, u.gender,
                (SELECT COUNT(*) FROM live_viewers v WHERE v.live_id=l.id AND v.is_kicked=0 AND v.last_seen_at>=?) AS viewers
            FROM live_sessions l JOIN users u ON u.id=l.user_id
            WHERE l.status='live' AND u.status='active' AND u.deleted_at IS NULL
              AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.user_id=? AND b.blocked_id=l.user_id) OR (b.user_id=l.user_id AND b.blocked_id=?))
            ORDER BY viewers DESC, l.started_at DESC LIMIT 60", array($this->fresh(), (int) $viewer_id, (int) $viewer_id))->result_array();
    }

    public function history($user_id)
    {
        return $this->db->query("SELECT l.*, (SELECT COALESCE(SUM(t.coins),0) FROM gift_transfers t WHERE t.live_id=l.id) AS gift_coins
            FROM live_sessions l WHERE l.user_id=? AND l.started_at IS NOT NULL ORDER BY l.id DESC LIMIT 20", array((int) $user_id))->result_array();
    }

    // ---------- Người xem ----------

    private function fresh() { return date('Y-m-d H:i:s', time() - self::PRESENCE); }

    public function viewer($live_id, $key)
    {
        return $this->db->where('live_id', (int) $live_id)->where('viewer_key', $key)->get('live_viewers')->row_array();
    }

    /** Ghi nhận người xem đang có mặt rồi trả về số người xem. */
    public function touch($live, $key, $user_id)
    {
        if ($key !== null) {
            $this->db->query('INSERT INTO live_viewers(live_id,viewer_key,user_id,last_seen_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE last_seen_at=VALUES(last_seen_at)',
                array((int) $live['id'], $key, $user_id ?: null, date('Y-m-d H:i:s')));
        } else {
            $this->db->where('id', (int) $live['id'])->update('live_sessions', array('host_seen_at' => date('Y-m-d H:i:s')));
        }
        $n = $this->viewers($live['id']);
        if ($n > (int) $live['peak_viewers']) $this->db->query('UPDATE live_sessions SET peak_viewers=GREATEST(peak_viewers,?) WHERE id=?', array($n, (int) $live['id']));
        return $n;
    }

    public function viewers($live_id)
    {
        return $this->db->where('live_id', (int) $live_id)->where('is_kicked', 0)->where('last_seen_at >=', $this->fresh())->count_all_results('live_viewers');
    }

    /** Tắt tiếng hoặc mời ra khỏi phòng, có hiệu lực tới hết buổi. */
    public function restrict($live, $user_id, $column)
    {
        if (!in_array($column, array('is_muted', 'is_kicked'), true)) throw new InvalidArgumentException('column');
        if ((int) $user_id === (int) $live['user_id']) throw new RuntimeException('Không thể áp dụng với người phát.', 422);
        if (!$this->db->where('id', (int) $user_id)->count_all_results('users')) throw new RuntimeException('Không tìm thấy thành viên.', 404);
        $this->db->query("INSERT INTO live_viewers(live_id,viewer_key,user_id,last_seen_at,$column) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE $column=1",
            array((int) $live['id'], 'u' . (int) $user_id, (int) $user_id, date('Y-m-d H:i:s')));
        if ($column === 'is_kicked') $this->livekit->kick($live['room'], 'u' . (int) $user_id);
    }

    // ---------- Bình luận, tim, quà ----------

    public function comment($live, $user_id, $text)
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
        if ($text === '' || mb_strlen($text) > 200) throw new RuntimeException('Bình luận từ 1 đến 200 ký tự.', 422);
        // Khoá theo người gửi để nhiều yêu cầu cùng lúc không vượt giới hạn.
        $this->db->trans_begin();
        $this->db->query('SELECT id FROM users WHERE id=? FOR UPDATE', array((int) $user_id));
        $recent = $this->db->where('user_id', (int) $user_id)->where('kind', 'text')->where('created_at >=', date('Y-m-d H:i:s', time() - 10))->count_all_results('live_comments');
        if ($recent >= 5) { $this->db->trans_rollback(); throw new RuntimeException('Bạn bình luận hơi nhanh. Hãy đợi vài giây.', 429); }
        $this->db->insert('live_comments', array('live_id' => (int) $live['id'], 'user_id' => (int) $user_id, 'content' => $text, 'created_at' => date('Y-m-d H:i:s')));
        $id = $this->db->insert_id();
        $this->db->trans_commit();
        return $this->announce($live, $id);
    }

    /** Phát một dòng vừa lưu tới cả phòng. */
    public function announce($live, $comment_id)
    {
        $rows = $this->rows($live, 'c.id=?', array((int) $comment_id));
        if ($rows) $this->livekit->broadcast($live['room'], array('t' => 'c', 'c' => $rows[0]));
        return $rows[0] ?? null;
    }

    public function comments($live, $after)
    {
        $rows = $this->rows($live, 'c.id>?', array((int) $after));
        return array_reverse($rows);
    }

    /** Các dòng vừa bị xoá, cho trình duyệt đang hỏi định kỳ. */
    public function deleted($live_id)
    {
        return array_map('intval', array_column($this->db->select('id')->where('live_id', (int) $live_id)->where('deleted_at >=', date('Y-m-d H:i:s', time() - 60))->get('live_comments')->result_array(), 'id'));
    }

    public function delete_comment($live, $id)
    {
        $this->db->query("UPDATE live_comments SET deleted_at=? WHERE id=? AND live_id=? AND kind='text' AND deleted_at IS NULL", array(date('Y-m-d H:i:s'), (int) $id, (int) $live['id']));
        if ($this->db->affected_rows()) $this->livekit->broadcast($live['room'], array('t' => 'del', 'id' => (int) $id));
    }

    public function like($live, $n)
    {
        $n = max(1, min(20, (int) $n));
        $this->db->query("UPDATE live_sessions SET like_count=like_count+? WHERE id=? AND status='live'", array($n, (int) $live['id']));
        $total = (int) $this->db->select('like_count')->where('id', (int) $live['id'])->get('live_sessions')->row()->like_count;
        $this->livekit->broadcast($live['room'], array('t' => 'like', 'n' => $n, 'total' => $total));
        return $total;
    }

    /** Người tặng nhiều nhất trong buổi, tính theo giá trị quà. */
    public function top($live_id)
    {
        $rows = $this->db->query('SELECT u.id, u.display_name, u.nickname, u.avatar, u.gender, SUM(t.coins) AS coins FROM gift_transfers t JOIN users u ON u.id=t.sender_id
            WHERE t.live_id=? GROUP BY u.id, u.display_name, u.nickname, u.avatar, u.gender ORDER BY coins DESC, u.id LIMIT 3', array((int) $live_id))->result_array();
        return array_map(function ($r) { return array('name' => display_name($r), 'avatar' => avatar_url($r['avatar'], $r['gender']), 'coins' => (int) $r['coins']); }, $rows);
    }

    private function rows($live, $where, array $args)
    {
        $gifts = require APPPATH . 'config/gifts.php';
        $rows = $this->db->query("SELECT c.id, c.user_id, c.kind, c.content, c.gift_quantity, u.display_name, u.nickname FROM live_comments c JOIN users u ON u.id=c.user_id
            WHERE c.live_id=? AND c.deleted_at IS NULL AND $where ORDER BY c.id DESC LIMIT " . self::PER_FETCH, array_merge(array((int) $live['id']), $args))->result_array();
        return array_map(function ($r) use ($live, $gifts) {
            $out = array('id' => (int) $r['id'], 'uid' => (int) $r['user_id'], 'name' => display_name($r), 'host' => (int) $r['user_id'] === (int) $live['user_id']);
            if ($r['kind'] === 'text') return $out + array('text' => $r['content']);
            $gift = $gifts[$r['content']] ?? array('name' => 'Món quà', 'icon' => '🎁', 'price' => 0);
            return $out + array('gift' => array('name' => $gift['name'], 'icon' => $gift['icon'], 'n' => (int) $r['gift_quantity'], 'coins' => $gift['price'] * $r['gift_quantity']));
        }, $rows);
    }
}
