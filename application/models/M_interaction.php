<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Private_message_delivery.php';

/** Thích / ghép đôi / chặn / hội thoại / tin nhắn. */
class M_interaction extends CI_Model
{
    use Private_message_delivery;

    /** Same eligibility rule as discovery, including saved relationship cards. */
    private function visible_profile_sql()
    {
        $this->load->model('m_user');
        return $this->m_user->dieu_kien_ho_so_du('u');
    }

    /** Return a profile-completion error before creating an outgoing like. */
    public function like_profile_error($user_id)
    {
        $this->load->model('m_user');
        $this->load->helper('app');
        $user = $this->m_user->find($user_id);
        $missing = $user ? $this->m_user->thieu_thong_tin($user_id) : array('Hồ sơ');
        if ($user) {
            $completion = tk_ho_so_day_du($user);
            $missing = array_unique(array_merge($missing, array_values($completion['thieu'])));
        }
        if (!$missing) {
            return null;
        }
        return array(
            'ok' => false, 'liked' => false, 'matched' => false,
            'need' => 'profile', 'url' => site_url('tai-khoan/ho-so'),
            'missing' => array_values($missing),
            'message' => 'Bạn cần hoàn thiện hồ sơ trước khi thả tim. Còn thiếu: ' . implode(', ', $missing) . '.',
        );
    }
    /* ------------------------- Thích ------------------------- */

    /** Bật/tắt lượt thích. Trả về ['liked'=>bool,'matched'=>bool,'count'=>int]. */
    public function toggle_like($user_id, $target_type, $target_id)
    {
        $exists = $this->db->where(array(
            'user_id' => $user_id, 'target_type' => $target_type, 'target_id' => $target_id,
        ))->get('likes')->row_array();

        if ($exists) {
            $this->db->where('id', $exists['id'])->delete('likes');
            $liked = false;
            // Rút lại lượt thích của một cặp đã ghép đôi thì gỡ luôn ghép đôi,
            // hội thoại giữa hai người vẫn được giữ lại.
            if ($target_type === 'user') {
                $this->unmatch($user_id, $target_id);
            }
        } else {
            $error = $this->like_profile_error($user_id);
            if ($error) {
                return $error;
            }
            $this->db->insert('likes', array(
                'user_id'     => $user_id,
                'target_type' => $target_type,
                'target_id'   => $target_id,
                'status'      => 'pending',
            ));
            $liked = true;
        }

        if ($target_type === 'post') {
            $this->db->set('like_count', 'GREATEST(like_count + ' . ($liked ? 1 : -1) . ', 0)', false)
                ->where('id', $target_id)->update('posts');
        }

        $matched = false;
        if ($liked && $target_type === 'user') {
            $this->conversation_with($user_id, $target_id);
            $this->load->model('m_notification');
            $matched = $this->check_match($user_id, $target_id);
            if (!$matched) {
                $this->m_notification->push($target_id, 'like', 'Có 1 người vừa thích bạn',
                    'Thích lại để thể hiện sự quan tâm, hoặc nhắn tin ngay để làm quen.',
                    site_url('tai-khoan/quan-tam'), $user_id);
            }
        }

        if ($liked && $target_type === 'user') $this->reward_activity($matched ? array($user_id, $target_id) : array($user_id));

        return array(
            'liked'   => $liked,
            'matched' => $matched,
            'count'   => $this->count_likes($target_type, $target_id),
        );
    }

    public function count_likes($target_type, $target_id)
    {
        return (int) $this->db->where('target_type', $target_type)->where('target_id', $target_id)
            ->count_all_results('likes');
    }

    public function has_liked($user_id, $target_type, $target_id)
    {
        if (!$user_id) return false;
        return $this->db->where(array(
            'user_id' => $user_id, 'target_type' => $target_type, 'target_id' => $target_id,
        ))->count_all_results('likes') > 0;
    }

    /**
     * Ai đã thích tôi và đang chờ tôi trả lời.
     * Không lấy lượt đã ghép đôi (đã nằm ở danh sách ghép đôi) và lượt tôi đã
     * bỏ qua (coi như không còn tồn tại với tôi).
     */
    public function liked_me($user_id, $limit = 30)
    {
        $visible = $this->visible_profile_sql();
        $user_id = (int) $user_id;
        return $this->db->select('u.*, p.name AS province_name, l.created_at AS liked_at')
            ->from('likes l')->join('users u', 'u.id = l.user_id')
            ->join('provinces p', 'p.id = u.province_id', 'left')
            ->where('l.target_type', 'user')->where('l.target_id', $user_id)
            ->where('l.status', 'pending')
            ->where('u.deleted_at', null)->where($visible, null, false)
            // Lượt thích để lâu quá thì ẩn đi, danh sách mới không bị ứ đọng
            ->where('l.created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            // Đã chặn nhau thì không hiện trong danh sách nữa
            ->where("u.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $user_id)", null, false)
            ->where("u.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $user_id)", null, false)
            ->order_by('l.created_at', 'DESC')->limit($limit)->get()->result_array();
    }

    /** Số lượt thích đang chờ tôi trả lời. */
    public function liked_me_count($user_id)
    {
        $visible = $this->visible_profile_sql();
        $user_id = (int) $user_id;
        return (int) $this->db->from('likes l')->join('users u', 'u.id = l.user_id')
            ->where('l.target_type', 'user')->where('l.target_id', $user_id)
            ->where('l.status', 'pending')->where('u.deleted_at', null)->where($visible, null, false)
            ->where('l.created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->where("u.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $user_id)", null, false)
            ->where("u.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $user_id)", null, false)
            ->count_all_results();
    }

    /**
     * Tôi đã thích ai (chưa thành ghép đôi).
     * Lượt bị người kia bỏ qua vẫn hiện ở đây: người gửi không bao giờ biết
     * mình đã bị từ chối.
     */
    public function my_likes($user_id, $limit = 30)
    {
        $visible = $this->visible_profile_sql();
        return $this->db->select('u.*, p.name AS province_name')->from('likes l')->join('users u', 'u.id = l.target_id')
            ->join('provinces p', 'p.id = u.province_id', 'left')
            ->where('l.target_type', 'user')->where('l.user_id', $user_id)
            ->where('l.status !=', 'matched')
            ->where('u.deleted_at', null)->where($visible, null, false)
            ->order_by('l.created_at', 'DESC')->limit($limit)->get()->result_array();
    }

    private function reward_activity(array $user_ids)
    {
        require_once APPPATH . 'libraries/Rewards.php';
        foreach ($user_ids as $id) Rewards::run($this->db, $id);
    }

    /* ------------------------- Ghép đôi ------------------------- */

    /**
     * Nếu hai bên cùng thích nhau thì tạo match + thông báo.
     *
     * Lượt thích người kia đã bị bỏ qua ('rejected') không tính là thích lại,
     * nếu không thì người bị từ chối chỉ cần thích lại là ép được ghép đôi.
     */
    private function check_match($user_id, $other_id)
    {
        $nguoc = $this->db->where(array(
            'user_id' => $other_id, 'target_type' => 'user', 'target_id' => $user_id,
        ))->get('likes')->row_array();

        if (!$nguoc || $nguoc['status'] === 'rejected') {
            return false;
        }
        $this->create_match($user_id, $other_id);
        return true;
    }

    /**
     * Chốt ghép đôi giữa hai người: đánh dấu cả hai lượt thích là 'matched',
     * tạo bản ghi matches và báo cho cả hai. Gọi lại nhiều lần không sinh trùng.
     */
    private function create_match($user_id, $other_id)
    {
        $this->db->where('target_type', 'user')
            ->group_start()
                ->group_start()->where('user_id', $user_id)->where('target_id', $other_id)->group_end()
                ->or_group_start()->where('user_id', $other_id)->where('target_id', $user_id)->group_end()
            ->group_end()
            ->update('likes', array('status' => 'matched'));

        list($low, $high) = $this->pair($user_id, $other_id);
        $exists = $this->db->where('user_low_id', $low)->where('user_high_id', $high)
            ->count_all_results('matches') > 0;
        if ($exists) {
            return;
        }

        $this->db->insert('matches', array('user_low_id' => $low, 'user_high_id' => $high));
        $this->load->model('m_notification');
        foreach (array($user_id, $other_id) as $uid) {
            $partner_id = (int) $uid === (int) $user_id ? $other_id : $user_id;
            $this->m_notification->push($uid, 'match', 'Ghép đôi thành công!',
                'Hai bạn đã thích nhau, hãy bắt đầu trò chuyện.',
                site_url('messenger') . '?to=' . (int) $partner_id, $partner_id);
        }

        // Ghép đôi là tin đáng báo ngay, không gom vào lô cuối ngày
        $this->load->library('emailer');
        $this->emailer->matched($user_id, $other_id);
    }

    /**
     * Trả lời một lượt thích đang chờ ở mục "Người thích bạn".
     *
     *   $action = 'accept' : thích lại -> ghép đôi
     *   $action = 'skip'   : bỏ qua    -> lượt thích chuyển 'rejected', người
     *                                     gửi không nhận được thông báo gì
     *
     * Trả về ['ok'=>bool, 'matched'=>bool, 'message'=>string].
     */
    public function respond_like($user_id, $other_id, $action)
    {
        $user_id = (int) $user_id;
        $other_id = (int) $other_id;
        if ($user_id === $other_id) {
            return array('ok' => false, 'matched' => false, 'message' => 'Yêu cầu không hợp lệ.');
        }

        $cua_ho = $this->db->where(array(
            'user_id' => $other_id, 'target_type' => 'user', 'target_id' => $user_id,
        ))->get('likes')->row_array();

        if (!$cua_ho || $cua_ho['status'] !== 'pending') {
            return array('ok' => false, 'matched' => false,
                'message' => 'Lượt thích này không còn chờ trả lời.');
        }

        if ($action === 'accept') {
            $error = $this->like_profile_error($user_id);
            if ($error) {
                return $error;
            }
            if ($this->is_blocked($user_id, $other_id)) {
                return array('ok' => false, 'matched' => false,
                    'message' => 'Không thể ghép đôi với người dùng này.');
            }
            // Thích lại: bổ sung lượt thích chiều ngược lại nếu chưa có
            $cua_toi = $this->db->where(array(
                'user_id' => $user_id, 'target_type' => 'user', 'target_id' => $other_id,
            ))->count_all_results('likes') > 0;
            if (!$cua_toi) {
                $this->db->insert('likes', array(
                    'user_id'     => $user_id,
                    'target_type' => 'user',
                    'target_id'   => $other_id,
                    'status'      => 'matched',
                ));
            }
            $this->create_match($user_id, $other_id);
            $this->conversation_with($user_id, $other_id);
            $this->reward_activity(array($user_id, $other_id));
            return array('ok' => true, 'matched' => true,
                'message' => 'Ghép đôi thành công! Hai bạn có thể nhắn tin cho nhau.');
        }

        // Bỏ qua: chỉ đổi trạng thái, tuyệt đối không báo cho người gửi biết
        $this->db->where('id', $cua_ho['id'])->update('likes', array('status' => 'rejected'));
        return array('ok' => true, 'matched' => false, 'message' => 'Đã bỏ qua lượt thích này.');
    }

    /** Gỡ ghép đôi (khi một bên rút lại lượt thích). Hội thoại vẫn tiếp tục được. */
    private function unmatch($user_id, $other_id)
    {
        list($low, $high) = $this->pair($user_id, $other_id);
        $this->db->where('user_low_id', $low)->where('user_high_id', $high)->delete('matches');

        // Lượt thích còn lại của người kia quay về trạng thái chờ trả lời
        $this->db->where(array(
            'user_id' => $other_id, 'target_type' => 'user',
            'target_id' => $user_id, 'status' => 'matched',
        ))->update('likes', array('status' => 'pending'));
    }

    public function matches_count($user_id)
    {
        $visible = $this->visible_profile_sql();
        return (int) $this->db->query(
            "SELECT COUNT(*) AS total FROM matches m
             JOIN users u ON u.id = IF(m.user_low_id = ?, m.user_high_id, m.user_low_id)
             WHERE ? IN (m.user_low_id, m.user_high_id) AND u.deleted_at IS NULL AND $visible",
            array((int)$user_id, (int)$user_id)
        )->row('total');
    }

    public function matches($user_id, $limit = 50)
    {
        $visible = $this->visible_profile_sql();
        return $this->db->query(
            "SELECT u.*, p.name AS province_name FROM matches m
               JOIN users u ON u.id = IF(m.user_low_id = ?, m.user_high_id, m.user_low_id)
               LEFT JOIN provinces p ON p.id = u.province_id
              WHERE ? IN (m.user_low_id, m.user_high_id) AND u.deleted_at IS NULL AND $visible
              ORDER BY m.matched_at DESC LIMIT ?",
            array($user_id, $user_id, (int) $limit)
        )->result_array();
    }

    public function is_matched($a, $b)
    {
        list($low, $high) = $this->pair($a, $b);
        return $this->db->where('user_low_id', $low)->where('user_high_id', $high)
            ->count_all_results('matches') > 0;
    }

    /* ------------------------- Lượt xem hồ sơ ------------------------- */

    /**
     * Ghi nhận một lượt xem hồ sơ.
     *
     * Mỗi cặp chỉ giữ một dòng: xem lại thì cập nhật thời điểm chứ không thêm
     * dòng mới, nên bảng không phình theo số lần bấm F5 và câu "bao nhiêu người
     * đã xem" luôn ra đúng số người.
     */
    public function record_view($viewer_id, $owner_id)
    {
        $viewer_id = (int) $viewer_id;
        $owner_id  = (int) $owner_id;

        // Tự xem hồ sơ mình thì không tính
        if (!$viewer_id || !$owner_id || $viewer_id === $owner_id) {
            return;
        }
        if ($this->is_blocked($viewer_id, $owner_id)) {
            return;
        }

        $this->db->query(
            "INSERT INTO profile_views (viewer_id, owner_id, viewed_at, view_count) VALUES (?, ?, NOW(), 1)
             ON DUPLICATE KEY UPDATE viewed_at = NOW(), view_count = view_count + 1",
            array($viewer_id, $owner_id)
        );
    }

    /**
     * Ai đã xem hồ sơ của tôi, mới nhất trước.
     * Chỉ tính trong $ngay ngày gần đây và bỏ những người đã chặn nhau.
     */
    public function viewers($owner_id, $limit = 30, $ngay = 7)
    {
        $visible = $this->visible_profile_sql();
        $owner_id = (int) $owner_id;
        return $this->db->select('u.*, p.name AS province_name, v.viewed_at, v.view_count')
            ->from('profile_views v')
            ->join('users u', 'u.id = v.viewer_id')
            ->join('provinces p', 'p.id = u.province_id', 'left')
            ->where('v.owner_id', $owner_id)
            ->where('v.viewed_at >=', date('Y-m-d H:i:s', strtotime('-' . (int) $ngay . ' days')))
            ->where('u.deleted_at', null)->where($visible, null, false)
            ->where("u.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $owner_id)", null, false)
            ->where("u.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $owner_id)", null, false)
            ->order_by('v.viewed_at', 'DESC')->limit($limit)
            ->get()->result_array();
    }

    public function viewer_count($owner_id, $ngay = 7)
    {
        $visible = $this->visible_profile_sql();
        $owner_id = (int) $owner_id;
        return (int) $this->db->from('profile_views v')
            ->join('users u', 'u.id = v.viewer_id')
            ->where('v.owner_id', $owner_id)
            ->where('v.viewed_at >=', date('Y-m-d H:i:s', strtotime('-' . (int) $ngay . ' days')))
            ->where('u.deleted_at', null)->where($visible, null, false)
            ->where("u.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $owner_id)", null, false)
            ->where("u.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $owner_id)", null, false)
            ->count_all_results();
    }

    /* ------------------------- Chặn ------------------------- */

    public function block($user_id, $blocked_id)
    {
        return $this->db->replace('blocks', array('user_id' => $user_id, 'blocked_id' => $blocked_id));
    }

    public function unblock($user_id, $blocked_id)
    {
        return $this->db->where('user_id', $user_id)->where('blocked_id', $blocked_id)->delete('blocks');
    }

    public function is_blocked($a, $b)
    {
        return $this->db->group_start()
                ->where('user_id', $a)->where('blocked_id', $b)
            ->group_end()->or_group_start()
                ->where('user_id', $b)->where('blocked_id', $a)
            ->group_end()->count_all_results('blocks') > 0;
    }

    /* ------------------------- Nhắn tin ------------------------- */

    /** Lấy hoặc tạo hội thoại theo quyền nhận tin, không yêu cầu ghép đôi. */
    public function conversation_with($user_id, $other_id, $create = true)
    {
        if ($create && $this->message_permission($user_id, $other_id, false) !== null) return null;
        list($low, $high) = $this->pair($user_id, $other_id);
        $conv = $this->db->where('user_low_id', $low)->where('user_high_id', $high)
            ->get('conversations')->row_array();
        if (!$conv && $create) {
            $this->db->insert('conversations', array('user_low_id' => $low, 'user_high_id' => $high));
            $conv = $this->db->where('id', $this->db->insert_id())->get('conversations')->row_array();
        }
        return $conv;
    }

    /**
     * Danh sách hội thoại kèm người đối diện và tin nhắn cuối.
     *
     * Giữ cả hội thoại vừa mở chưa có tin nhắn để người dùng thấy ngay
     * người đang trò chuyện trong danh sách.
     */
    public function conversations($user_id)
    {
        $user_id = (int) $user_id;
        $has_deletions = $this->db->table_exists('conversation_deletions');
        $deletion_join = $has_deletions ? ' LEFT JOIN conversation_deletions d ON d.conversation_id = c.id AND d.user_id = ' . $user_id : '';
        $deletion_filter = $has_deletions ? ' AND (d.user_id IS NULL OR COALESCE(c.last_message_id, 0) > d.deleted_through_message_id)' : '';
        $unread_filter = $has_deletions ? ' AND x.id > COALESCE(d.deleted_through_message_id, 0)' : '';
        $has_notifications = $this->db->table_exists('conversation_notification_preferences');
        $notification_join = $has_notifications ? ' LEFT JOIN conversation_notification_preferences np
            ON np.conversation_id = c.id AND np.user_id = ' . $user_id : '';
        $notification_select = $has_notifications ? 'COALESCE(np.notifications_enabled, 1)' : '1';
        $calls_select='1';
        if ($has_notifications && $this->db->field_exists('message_muted_until','conversation_notification_preferences')
            && $this->db->field_exists('calls_notifications_enabled','conversation_notification_preferences')
            && $this->db->field_exists('calls_muted_until','conversation_notification_preferences')) {
            $notification_select='(COALESCE(np.notifications_enabled, 1) = 1 OR (np.message_muted_until IS NOT NULL AND np.message_muted_until <= UNIX_TIMESTAMP()))';
            $calls_select='(COALESCE(np.calls_notifications_enabled, 1) = 1 OR (np.calls_muted_until IS NOT NULL AND np.calls_muted_until <= UNIX_TIMESTAMP()))';
        }
        // Bổ sung liên hệ cho lượt thích cũ; không tạo tin nhắn tự động.
        $this->db->query("INSERT IGNORE INTO conversations (user_low_id, user_high_id)
            SELECT LEAST(l.user_id, l.target_id), GREATEST(l.user_id, l.target_id)
            FROM likes l JOIN users u ON u.id = l.target_id
            WHERE l.user_id = ? AND l.target_type = 'user' AND l.target_id <> l.user_id
              AND u.status = 'active' AND u.deleted_at IS NULL
              AND NOT EXISTS (SELECT 1 FROM blocks b
                WHERE (b.user_id = l.user_id AND b.blocked_id = l.target_id)
                   OR (b.user_id = l.target_id AND b.blocked_id = l.user_id))
              AND NOT EXISTS (SELECT 1 FROM conversations existing
                WHERE existing.user_low_id = LEAST(l.user_id, l.target_id)
                  AND existing.user_high_id = GREATEST(l.user_id, l.target_id))", array((int) $user_id));
        $rows = $this->db->query(
            "SELECT c.*, u.id AS other_id, u.uuid, u.display_name, u.nickname, u.slug AS user_slug, u.avatar,
                    u.gender, u.last_active_at, " . $notification_select . " AS notifications_enabled, " . $calls_select . " AS calls_notifications_enabled,
                    CASE WHEN m.deleted_at IS NULL THEN m.content ELSE 'Tin nhắn đã được thu hồi' END AS last_content,
                    m.sender_id AS last_sender_id,
                    CASE WHEN m.deleted_at IS NULL THEN m.type ELSE 'system' END AS last_type, m.created_at AS last_at,
                    (SELECT COUNT(*) FROM messages x
                      WHERE x.conversation_id = c.id AND x.sender_id <> ? AND x.read_at IS NULL" . $unread_filter . ") AS unread
               FROM conversations c
               JOIN users u ON u.id = IF(c.user_low_id = ?, c.user_high_id, c.user_low_id)
               LEFT JOIN messages m ON m.id = c.last_message_id" . $deletion_join . $notification_join . "
              WHERE ? IN (c.user_low_id, c.user_high_id) AND u.deleted_at IS NULL" . $deletion_filter . "
              ORDER BY c.last_message_at DESC, c.id DESC",
            array($user_id, $user_id, $user_id)
        )->result_array();
        $bot = require APPPATH . 'config/notification_bot.php';
        $kinds = require APPPATH . 'config/inbox_bots.php';
        foreach ($rows as &$row) {
            $row['bot_kind'] = $kinds[$row['uuid'] ?? ''] ?? '';
            $row['is_notification_bot'] = $row['bot_kind'] !== '';
            if ($row['bot_kind'] === 'notice') {
                $row['display_name'] = $bot['name'];
                $row['nickname'] = null;
            }
        }
        unset($row);
        return $rows;
    }

    public function conversation_cutoff($conversation_id, $user_id)
    {
        if (!$this->db->table_exists('conversation_deletions')) return 0;
        $query = $this->db->query(
            'SELECT deleted_through_message_id FROM conversation_deletions WHERE conversation_id = ? AND user_id = ?',
            array((int) $conversation_id, (int) $user_id)
        );
        if (!$query) throw new RuntimeException('Không tải được trạng thái hội thoại.', 503);
        $row = $query->row_array();
        return $row ? (int) $row['deleted_through_message_id'] : 0;
    }

    public function delete_conversation($conversation_id, $user_id)
    {
        foreach (array($conversation_id, $user_id) as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) === false) {
                throw new InvalidArgumentException('ID không hợp lệ.', 422);
            }
        }
        $conversation_id = (int) $conversation_id; $user_id = (int) $user_id;
        if (!$this->db->table_exists('conversation_deletions')) {
            throw new RuntimeException('Tính năng xóa hội thoại chưa sẵn sàng. Cần cập nhật cơ sở dữ liệu.', 503);
        }
        $run = function ($sql, array $params) {
            $result = $this->db->query($sql, $params);
            if (!$result) throw new RuntimeException('Không lưu được thay đổi hội thoại.', 503);
            return $result;
        };
        if (!$this->db->trans_begin()) throw new RuntimeException('Không bắt đầu được thao tác xóa hội thoại.', 503);
        try {
            $conversation = $run(
                'SELECT id FROM conversations WHERE id = ? AND ? IN (user_low_id, user_high_id) FOR UPDATE',
                array($conversation_id, $user_id)
            )->row_array();
            if (!$conversation) throw new RuntimeException('Không có quyền truy cập hội thoại này.', 403);
            $last = $run(
                'SELECT id FROM messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                array($conversation_id)
            )->row_array();
            $cutoff = $last ? (int) $last['id'] : 0;
            $run(
                'INSERT INTO conversation_deletions (conversation_id, user_id, deleted_through_message_id)
                 VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE
                 deleted_through_message_id = GREATEST(deleted_through_message_id, VALUES(deleted_through_message_id)),
                 deleted_at = CURRENT_TIMESTAMP',
                array($conversation_id, $user_id, $cutoff)
            );
            $cutoff = $this->conversation_cutoff($conversation_id, $user_id);
            if (!$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Không lưu được thay đổi hội thoại.', 503);
            }
        } catch (Throwable $e) {
            $this->db->trans_rollback(); throw $e;
        }
        return array('id' => $conversation_id, 'deleted_through_message_id' => $cutoff);
    }

    public function recall_message($conversation_id, $user_id, $message_id)
    {
        foreach (array($conversation_id, $user_id, $message_id) as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT,
                array('options' => array('min_range' => 1))) === false) {
                throw new InvalidArgumentException('ID không hợp lệ.', 422);
            }
        }
        $conversation_id = (int) $conversation_id;
        $user_id = (int) $user_id;
        $message_id = (int) $message_id;
        $run = function ($sql, array $params) {
            $result = $this->db->query($sql, $params);
            if ($result === false) {
                throw new RuntimeException('Không xử lý được thao tác thu hồi.', 503);
            }
            return $result;
        };
        if (!$this->db->trans_begin()) {
            throw new RuntimeException('Không bắt đầu được thao tác thu hồi.', 503);
        }
        try {
            $conversation = $run(
                'SELECT id FROM conversations
                 WHERE id = ? AND ? IN (user_low_id, user_high_id) FOR UPDATE',
                array($conversation_id, $user_id)
            )->row_array();
            if (!$conversation) {
                throw new RuntimeException('Không có quyền truy cập hội thoại này.', 403);
            }
            $message = $run(
                'SELECT id, sender_id, deleted_at, type FROM messages
                 WHERE conversation_id = ? AND id = ? FOR UPDATE',
                array($conversation_id, $message_id)
            )->row_array();
            if (!$message) {
                throw new RuntimeException('Không tìm thấy tin nhắn.', 404);
            }
            if ($message_id <= $this->conversation_cutoff($conversation_id, $user_id)) {
                throw new RuntimeException('Không tìm thấy tin nhắn.', 404);
            }
            if ((int) $message['sender_id'] !== $user_id) {
                throw new RuntimeException('Bạn chỉ có thể thu hồi tin nhắn của mình.', 403);
            }
            if (empty($message['deleted_at']) && $message['type'] === 'system') {
                throw new RuntimeException('Không thể sửa hoặc thu hồi lịch sử cuộc gọi.', 403);
            }
            if (empty($message['deleted_at'])) {
                $run(
                    'UPDATE messages SET deleted_at = CURRENT_TIMESTAMP,
                         type = ?, content = ?
                     WHERE id = ? AND conversation_id = ? AND sender_id = ?
                         AND deleted_at IS NULL',
                    array('system', 'Tin nhắn đã được thu hồi',
                        $message_id, $conversation_id, $user_id)
                );
            }
            if ($this->db->table_exists('conversation_pins')) {
                $run(
                    'DELETE FROM conversation_pins
                     WHERE conversation_id = ? AND message_id = ?',
                    array($conversation_id, $message_id)
                );
            }
            if (!$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Không lưu được thao tác thu hồi.', 503);
            }
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
        return array('id' => $message_id, 'recalled' => true);
    }

    public function message_for_display(array $row)
    {
        $row['recalled'] = !empty($row['deleted_at']);
        if ($row['recalled']) {
            $row['type'] = 'system';
            $row['content'] = 'Tin nhắn đã được thu hồi';
        }
        return $row;
    }

    public function with_replies(array $rows, $conversation_id, $user_id)
    {
        $ids = array();
        foreach ($rows as &$row) {
            $row = $this->message_for_display($row);
            $row['reply'] = null;
            if (!$row['recalled'] && !empty($row['reply_to_id'])) $ids[] = (int) $row['reply_to_id'];
        }
        unset($row);
        if (!$ids) return $rows;
        $ids = array_values(array_unique($ids));
        $cutoff = $this->conversation_cutoff($conversation_id, $user_id);
        $query = $this->db->query(
            'SELECT id, sender_id, type, content, deleted_at FROM messages
             WHERE conversation_id = ? AND id > ? AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            array_merge(array((int) $conversation_id, $cutoff), $ids)
        );
        if (!$query) throw new RuntimeException('Không tải được tin nhắn được trả lời.', 503);
        $parents = array();
        foreach ($query->result_array() as $parent) $parents[(int) $parent['id']] = $this->message_for_display($parent);
        foreach ($rows as &$row) {
            if ($row['recalled'] || empty($row['reply_to_id'])) continue;
            $id = (int) $row['reply_to_id']; $parent = $parents[$id] ?? null;
            $row['reply'] = array('id' => $id, 'available' => (bool) $parent,
                'mine' => $parent && (int) $parent['sender_id'] === (int) $user_id,
                'recalled' => $parent ? $parent['recalled'] : false,
                'type' => $parent ? $parent['type'] : 'system',
                'content' => !$parent ? 'Tin nhắn không còn hiển thị' : ($parent['type'] === 'image' ? '[Hình ảnh]' : mb_substr($parent['content'], 0, 120)));
        }
        unset($row);
        return $rows;
    }

    public function messages($conversation_id, $limit = 100, $user_id = 0)
    {
        $cutoff = $user_id ? $this->conversation_cutoff($conversation_id, $user_id) : 0;
        $rows = $this->db->where('conversation_id', $conversation_id)
            ->where('id >', $cutoff)
            ->order_by('id', 'ASC')->limit($limit)->get('messages')->result_array();
        return $this->with_replies($rows, $conversation_id, $user_id);
    }

    /** Trả về lý do từ chối hoặc null khi được nhắn tin. Giá trị matched cũ được hiểu là all. */
    public function message_permission($sender_id, $receiver_id, $check_vip = true)
    {
        if ((int) $sender_id <= 0 || (int) $receiver_id <= 0 || (int) $sender_id === (int) $receiver_id) {
            return 'Không thể gửi tin nhắn tới người dùng này.';
        }
        if ($this->is_blocked($sender_id, $receiver_id)) return 'Không thể gửi tin nhắn tới người dùng này.';
        $receiver = $this->db->where('id', $receiver_id)->where('deleted_at', null)->get('users')->row_array();
        if ($receiver) {
            $kinds = require APPPATH . 'config/inbox_bots.php';
            $kind = $kinds[$receiver['uuid'] ?? ''] ?? '';
            if ($kind && $kind !== 'notice') return 'Đây là hộp thư hướng dẫn tự động của Saigon Cupid.';
            if ($kind === 'notice') {
                return 'Đây là hộp thư thông báo. Chọn “Nhắn tin ngay” trong tin để trò chuyện với người đó.';
            }
        }
        if (!$receiver || $receiver['status'] !== 'active') return 'Thành viên này hiện không thể nhận tin nhắn.';
        $pref = $this->db->where('user_id', $receiver_id)->get('user_preferences')->row_array();
        if ($check_vip && ($pref['allow_message'] ?? 'all') === 'vip' && !$this->auth->is_vip()) {
            return 'Người này chỉ nhận tin nhắn từ thành viên VIP.';
        }
        return null;
    }

    /** Tổng số người tôi đã thích, gồm cả người đã ghép đôi. */
    public function my_likes_count($user_id)
    {
        $visible = $this->visible_profile_sql();
        return (int) $this->db->from('likes l')->join('users u', 'u.id = l.target_id')
            ->where('l.target_type', 'user')->where('l.user_id', (int) $user_id)
            ->where('u.deleted_at', null)->where($visible, null, false)->count_all_results();
    }

    /** Gửi tin nhắn theo quyền nhận tin và trạng thái chặn. */
    public function send_message($sender_id, $receiver_id, $content, $type = 'text', $reply_to_id = null)
    {
        $reply_id = 0;
        if ($reply_to_id !== null && $reply_to_id !== '' && $reply_to_id !== 0 && $reply_to_id !== '0') {
            $reply_id = filter_var($reply_to_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
            if ($reply_id === false) return array('ok' => false, 'status' => 422, 'message' => 'ID tin được trả lời không hợp lệ.');
            if (!$this->db->field_exists('reply_to_id', 'messages')) {
                return array('ok' => false, 'status' => 503, 'message' => 'Tính năng trả lời chưa sẵn sàng. Cần cập nhật cơ sở dữ liệu.');
            }
        }
        $error = $this->message_permission($sender_id, $receiver_id);
        if ($error !== null) return array('ok' => false, 'message' => $error);

        $conv = $this->conversation_with($sender_id, $receiver_id);
        if (!$conv) {
            return array('ok' => false, 'message' => 'Không mở được hội thoại với người này.');
        }
        $data = array(
            'conversation_id' => $conv['id'],
            'sender_id'       => $sender_id,
            'type'            => $type,
            'content'         => $content,
        );
        $transaction = false;
        try {
            if ($reply_id) {
                if (!$this->db->trans_begin()) throw new RuntimeException('Không bắt đầu được thao tác trả lời.', 503);
                $transaction = true;
                $query = $this->db->query('SELECT id FROM conversations WHERE id = ? FOR UPDATE', array((int) $conv['id']));
                if (!$query || !$query->row_array()) throw new RuntimeException('Không mở được hội thoại.', 503);
                $query = $this->db->query('SELECT id FROM messages WHERE id = ? AND conversation_id = ?
                    AND deleted_at IS NULL FOR UPDATE', array($reply_id, (int) $conv['id']));
                if (!$query) throw new RuntimeException('Không kiểm tra được tin được trả lời.', 503);
                if (!$query->row_array() || $reply_id <= $this->conversation_cutoff($conv['id'], $sender_id)) {
                    throw new RuntimeException('Tin được trả lời không còn hiển thị trong hội thoại.', 422);
                }
                $data['reply_to_id'] = $reply_id;
            }
            if (!$this->db->insert('messages', $data)) throw new RuntimeException('Không lưu được tin nhắn.', 503);
            $message_id = $this->db->insert_id();
            $updated = $this->db->query(
                'UPDATE conversations SET
                    last_message_at = CASE WHEN COALESCE(last_message_id, 0) <= ? THEN ? ELSE last_message_at END,
                    last_message_id = GREATEST(COALESCE(last_message_id, 0), ?) WHERE id = ?',
                array($message_id, date('Y-m-d H:i:s'), $message_id, $conv['id'])
            );
            if (!$updated) throw new RuntimeException('Không cập nhật được hội thoại.', 503);
            if ($transaction && (!$this->db->trans_status() || !$this->db->trans_commit())) {
                throw new RuntimeException('Không lưu được tin nhắn trả lời.', 503);
            }
        } catch (Throwable $e) {
            if ($transaction) $this->db->trans_rollback();
            $safe = $e instanceof RuntimeException && in_array($e->getCode(), array(422, 503), true);
            return array('ok' => false, 'status' => $safe ? $e->getCode() : 503, 'message' => $safe
                ? $e->getMessage() : 'Không gửi được tin nhắn. Vui lòng thử lại.');
        }
        require_once APPPATH . 'libraries/Achievements.php';
        Achievements::sync($this->db, $sender_id);
        require_once APPPATH . 'libraries/Rewards.php';
        // Lời đáp hoàn thành mốc “làm quen” cho cả hai người.
        Rewards::run($this->db, $sender_id);
        Rewards::run($this->db, $receiver_id);

        $row = $this->db->where('id', $message_id)->get('messages')->row_array();
        if ($row) $this->notify_private_message($conv['id'], $row, $sender_id, $receiver_id);

        return array('ok' => true, 'conversation_id' => (int) $conv['id'], 'message_id' => $message_id);
    }

    public function mark_read($conversation_id, $user_id)
    {
        $cutoff = $this->conversation_cutoff($conversation_id, $user_id);
        $this->db->where('conversation_id', $conversation_id)
            ->where('id >', $cutoff)
            ->where('sender_id !=', $user_id)->where('read_at', null)
            ->update('messages', array('read_at' => date('Y-m-d H:i:s')));

        // Có tin vừa chuyển sang đã đọc thì báo người gửi để hiện "Đã xem" ngay
        if ($this->db->affected_rows() > 0) {
            $conv = $this->db->where('id', $conversation_id)->get('conversations')->row_array();
            if ($conv) {
                $other = (int) $conv['user_low_id'] === (int) $user_id ? $conv['user_high_id'] : $conv['user_low_id'];
                $this->load->library('realtime');
                $this->realtime->da_doc($conversation_id, $other);
            }
        }
    }

    public function unread_count($user_id)
    {
        $deletion_filter = $this->db->table_exists('conversation_deletions')
            ? ' AND NOT EXISTS (SELECT 1 FROM conversation_deletions d WHERE d.conversation_id = c.id
                AND d.user_id = ' . (int) $user_id . ' AND m.id <= d.deleted_through_message_id)' : '';
        return (int) $this->db->query(
            "SELECT COUNT(*) AS c FROM messages m
               JOIN conversations c ON c.id = m.conversation_id
              WHERE ? IN (c.user_low_id, c.user_high_id)
                AND m.sender_id <> ? AND m.read_at IS NULL" . $deletion_filter,
            array($user_id, $user_id)
        )->row('c');
    }

    /** Bảo đảm cặp id luôn theo thứ tự (nhỏ, lớn) để khoá duy nhất hoạt động. */
    private function pair($a, $b)
    {
        $a = (int) $a; $b = (int) $b;
        return $a < $b ? array($a, $b) : array($b, $a);
    }
}
