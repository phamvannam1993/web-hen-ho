<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tin nhắn riêng và phòng chat chung — bản API của các hàm chat trong
 * controllers/Ajax.php. Ứng dụng hỏi định kỳ bằng ?after=<id tin cuối>.
 */
class Chat extends Api_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('m_interaction');
        $this->load->library('realtime');
    }

    /** GET /api/conversations */
    public function conversations()
    {
        if (!$this->can_auth()) {
            return;
        }
        $me = (int) $this->me['id'];
        $items = array();
        foreach ($this->m_interaction->conversations($me) as $r) {
            $bot = !empty($r['is_notification_bot']);
            $items[] = array(
                'id'      => (int) $r['id'],
                // Hộp thư bot (chào mừng, hướng dẫn, Saigon Cupid Sticker): chỉ đọc, không mở hồ sơ
                'bot_kind'  => $r['bot_kind'] ?? '',
                'read_only' => $bot,
                'user'    => array(
                    'id'       => (int) $r['other_id'],
                    'name'     => display_name($r),
                    'slug'     => $bot ? null : $r['user_slug'],
                    'avatar'   => avatar_url($r['avatar'], $r['gender']),
                    'online'   => (bool) is_online($r['last_active_at']),
                    'activity' => $this->hoat_dong($r['last_active_at']),
                ),
                // Thả tim là có hội thoại ngay (chưa có tin nào) — như web
                'last'    => !$r['last_message_id'] ? 'Bắt đầu trò chuyện'
                    : $this->tom_tat($r['last_type'], $r['last_content'], (int) $r['last_sender_id'] === $me),
                'empty'   => !$r['last_message_id'],
                'time'    => $r['last_at'] ? time_ago($r['last_at']) : '',
                'last_at' => $r['last_at'] ?: null,
                'unread'  => (int) $r['unread'],
                'notifications_enabled' => !isset($r['notifications_enabled']) || (bool)$r['notifications_enabled'],
                'calls_notifications_enabled' => !isset($r['calls_notifications_enabled']) || (bool)$r['calls_notifications_enabled'],
            );
        }

        return $this->ok(array(
            'items'  => $items,
            'unread' => (int) $this->m_interaction->unread_count($me),
        ));
    }

    /** POST /api/conversations/open/{user_id} — mở (hoặc tạo) hội thoại, chỉ khi đã ghép đôi. */
    public function open($user_id = 0)
    {
        if (!$this->can_auth() || !$this->can_xac_thuc('nhắn tin')) {
            return;
        }
        $user_id = (int) $user_id;
        if ($user_id === (int) $this->me['id']) {
            return $this->loi('Không thể tự nhắn cho mình.', 422);
        }
        $other = $this->m_user->find($user_id);
        if (!$other) {
            return $this->loi('Không tìm thấy thành viên.', 404);
        }
        // Nhắn tin không cần ghép đôi nữa — chỉ vướng chặn hoặc "chỉ nhận tin từ VIP"
        $loi = $this->m_interaction->message_permission($this->me['id'], $user_id);
        if ($loi !== null) {
            return $this->loi($loi, 403);
        }
        $conv = $this->m_interaction->conversation_with($this->me['id'], $user_id);
        if (!$conv) {
            return $this->loi('Không mở được hội thoại với người này.', 403);
        }
        return $this->ok(array('id' => (int) $conv['id'], 'user' => $this->ho_so($other)));
    }

    /**
     * GET /api/conversations/{id}?after=<id>
     * Lần đầu (after=0): 50 tin gần nhất. Sau đó chỉ tin mới hơn after.
     */
    public function messages($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) {
            return;
        }
        $me   = (int) $this->me['id'];
        $conv = $this->db->where('id', (int) $conversation_id)->get('conversations')->row_array();
        if (!$conv || !in_array($me, array((int) $conv['user_low_id'], (int) $conv['user_high_id']), true)) {
            return $this->loi('Không có quyền xem hội thoại này.', 403);
        }
        $other_id = (int) $conv['user_low_id'] === $me ? (int) $conv['user_high_id'] : (int) $conv['user_low_id'];

        $cutoff = $this->m_interaction->conversation_cutoff($conv['id'], $me);
        $after = (int) $this->input->get('after');
        // ?before=<id>: trang tin cũ hơn (kéo lên xem lịch sử / nhảy tới kết quả tìm kiếm)
        $before = (int) $this->input->get('before');
        $has_more = false;
        $this->db->select('*')
            ->from('messages')->where('conversation_id', $conv['id'])->where('id >', $cutoff);
        if ($after > 0) {
            $rows = $this->db->where('id >', $after)->order_by('id', 'ASC')->limit(50)->get()->result_array();
        } else {
            if ($before > 0) $this->db->where('id <', $before);
            $rows = $this->db->order_by('id', 'DESC')->limit(51)->get()->result_array();
            $has_more = count($rows) > 50;
            if ($has_more) array_pop($rows);
            $rows = array_reverse($rows);
        }

        // đánh dấu đã đọc phần của đối phương
        $rows = $this->m_interaction->with_replies($rows, $conv['id'], $me);
        $this->m_interaction->mark_read($conv['id'], $me);

        $ds = array();
        foreach ($rows as $r) {
            $cua_toi = (int) $r['sender_id'] === $me;
            $ds[] = $this->tin($r, $cua_toi) + array('seen' => $cua_toi && !empty($r['read_at']));
        }

        // đối phương đã đọc hết tin của tôi chưa
        $seen = (int) $this->db->from('messages')->where('conversation_id', $conv['id'])
            ->where('id >', $cutoff)
            ->where('sender_id', $me)->where('read_at', null)->count_all_results() === 0;

        $ra = array('messages' => $ds, 'seen' => $seen, 'deleted_through_message_id' => $cutoff);
        if ($after <= 0) $ra['has_more'] = $has_more;
        if ($after <= 0 && $before <= 0) {
            $other = $this->m_user->find($other_id);
            $ra['partner']  = $other ? $this->ho_so($other) + array('activity' => $this->hoat_dong($other['last_active_at'])) : null;
            // Hộp thư bot: chỉ đọc — ứng dụng ẩn ô nhập, nút gọi, xem hồ sơ, ghim/trả lời
            $bot_kinds = require APPPATH . 'config/inbox_bots.php';
            $ra['bot_kind'] = $other ? ($bot_kinds[$other['uuid'] ?? ''] ?? '') : '';
            $ra['read_only'] = $ra['bot_kind'] !== '';
            if ($ra['read_only'] && $ra['partner']) $ra['partner']['slug'] = null;
            $loi = $this->m_interaction->message_permission($me, $other_id);
            $ra['can_send']   = $loi === null;
            $ra['send_error'] = $loi;
            // Tôi đã chặn người này chưa (menu hiện "Bỏ chặn" khi mở lại hội thoại)
            $ra['blocked_by_me'] = (bool) $this->db->where('user_id', $me)->where('blocked_id', $other_id)
                ->count_all_results('blocks');
        }
        return $this->ok($ra);
    }

    /** POST /api/messages {receiver_id, content} (+ "image" multipart) */
    public function send()
    {
        if (!$this->can_auth() || !$this->can_xac_thuc('nhắn tin')) {
            return;
        }
        $nhan    = (int) $this->body('receiver_id');
        $content = trim(strip_tags((string) $this->body('content')));
        $reply_to_id = $this->body('reply_to_id');
        $image   = $this->tai_anh('image', 'chat', 10240);

        if ($content === '' && !$image) {
            return $this->loi($this->loi_anh ?: 'Hãy nhập nội dung hoặc chọn ảnh.', 422);
        }

        $gui = array();
        // Ảnh gửi kèm được lưu thành một tin riêng loại "image", như web
        if ($image) {
            $kq = $this->m_interaction->send_message($this->me['id'], $nhan, $image, 'image', $reply_to_id);
            if (!$kq['ok']) {
                return $this->loi($kq['message'], $kq['status'] ?? 403);
            }
            $gui[] = $kq['message_id'];
            $image_conversation_id = (int) $kq['conversation_id'];
        }
        if ($content !== '') {
            $kq = $this->m_interaction->send_message($this->me['id'], $nhan, mb_substr($content, 0, 2000), 'text', $reply_to_id);
            if (!$kq['ok']) {
                if ($gui) return $this->loi('Ảnh đã gửi. Phần chữ chưa gửi: '.$kq['message'],
                    $kq['status'] ?? 403, array('image_sent'=>true,'message_ids'=>$gui,'conversation_id'=>$image_conversation_id));
                return $this->loi($kq['message'], $kq['status'] ?? 403);
            }
            $gui[] = $kq['message_id'];
        }

        $rows = $this->db->where_in('id', $gui)->order_by('id')->get('messages')->result_array();
        $rows = $this->m_interaction->with_replies($rows, $kq['conversation_id'], $this->me['id']);
        return $this->ok(array(
            'conversation_id' => (int) $kq['conversation_id'],
            'messages'        => array_map(function ($r) {
                return $this->tin($r, true) + array('seen' => false);
            }, $rows),
        ), 201);
    }

    /* ====================== Phòng chat chung ====================== */

    /** GET /api/room?after=<id> — khách cũng xem được. */
    public function room()
    {
        if (!$this->thu_auth()) {
            return;
        }
        if (function_exists('chat_group_legacy_error') && ($error = chat_group_legacy_error())) return $this->loi($error, 403);
        $me    = $this->me ? (int) $this->me['id'] : 0;
        $after = (int) $this->input->get('after');

        if (function_exists('chat_group_default_scope')) chat_group_default_scope($this->db);
        $this->db->select('r.id, r.user_id, r.type, r.content, r.created_at,
                           u.display_name, u.nickname, u.avatar, u.gender, u.slug')
            ->from('room_messages r')->join('users u', 'u.id = r.user_id')
            ->where('r.deleted_at', null);
        if ($after > 0) {
            $rows = $this->db->where('r.id >', $after)->order_by('r.id', 'ASC')->limit(50)->get()->result_array();
        } else {
            $rows = array_reverse($this->db->order_by('r.id', 'DESC')->limit(30)->get()->result_array());
        }

        $ds = array();
        foreach ($rows as $r) {
            $ds[] = $this->tin($r, $me && (int) $r['user_id'] === $me) + array(
                'user' => array(
                    'id'     => (int) $r['user_id'],
                    'name'   => display_name($r),
                    'slug'   => $r['slug'],
                    'avatar' => avatar_url($r['avatar'], $r['gender']),
                ),
            );
        }

        $online = (int) $this->db->where('last_active_at >', date('Y-m-d H:i:s', time() - 300))
            ->where('status', 'active')->where('deleted_at', null)->count_all_results('users');

        return $this->ok(array('messages' => $ds, 'online' => $online, 'guest' => !$me));
    }

    /** POST /api/room {content} (+ "image") */
    public function room_send()
    {
        if (!$this->can_auth() || !$this->can_xac_thuc('nhắn tin')) {
            return;
        }
        if (function_exists('chat_group_legacy_error') && ($error = chat_group_legacy_error(true))) return $this->loi($error, 403);
        $me      = (int) $this->me['id'];
        $content = trim(strip_tags((string) $this->body('content')));
        $image   = $this->tai_anh('image', 'chat', 10240);
        if ($content === '' && !$image) {
            return $this->loi($this->loi_anh ?: 'Hãy nhập nội dung hoặc chọn ảnh.', 422);
        }
        // Chống spam: tối đa 15 tin mỗi phút cho một người
        $gan_day = (int) $this->db->where('user_id', $me)
            ->where('created_at >', date('Y-m-d H:i:s', time() - 60))
            ->count_all_results('room_messages');
        if ($gan_day >= 15) {
            return $this->loi('Bạn nhắn hơi nhanh, nghỉ một chút nhé.', 429);
        }
        if ($image) {
            $this->db->insert('room_messages', array('user_id' => $me, 'type' => 'image', 'content' => $image));
            $this->realtime->phong_moi($this->db->insert_id());
        }
        if ($content !== '') {
            $this->db->insert('room_messages', array('user_id' => $me, 'type' => 'text',
                'content' => mb_substr($content, 0, 1000)));
            $this->realtime->phong_moi($this->db->insert_id());
        }
        return $this->ok(array(), 201);
    }

    /**
     * POST /api/realtime/read {uid, conversation_id} — chỉ máy chủ Node gọi
     * (header X-Realtime-Secret), khi khung chat web gửi chat.read qua WebSocket.
     */
    public function realtime_read()
    {
        if (!$this->realtime->la_may_chu($this->input->get_request_header('X-Realtime-Secret', true))) {
            return $this->loi('Không có quyền.', 403);
        }
        $uid  = (int) $this->body('uid');
        $conv = $this->db->where('id', (int) $this->body('conversation_id'))->get('conversations')->row_array();
        if (!$conv || !in_array($uid, array((int) $conv['user_low_id'], (int) $conv['user_high_id']), true)) {
            return $this->loi('Không có hội thoại này.', 404);
        }
        $this->m_interaction->mark_read($conv['id'], $uid);
        return $this->ok();
    }

    /** GET /api/realtime — địa chỉ + mã WebSocket nếu máy chủ realtime đang bật. */
    public function realtime()
    {
        if (!$this->can_auth()) {
            return;
        }
        $bat = $this->realtime->enabled() && $this->auth->da_xac_thuc();
        return $this->ok(array(
            'enabled' => $bat,
            'url'     => $bat ? $this->realtime->url() : null,
            'token'   => $bat ? $this->realtime->token($this->me['id']) : null,
        ));
    }

    /**
     * GET /api/online-members?after=<id> — người đang online (5 phút), như
     * ajax/online-members của khung chat web. Chỉ thông tin công khai.
     */
    public function online_members()
    {
        if (!$this->thu_auth()) {
            return;
        }
        $this->load->model('m_user');
        $after = max(0, (int) $this->input->get('after'));
        $me = $this->me ? (int) $this->me['id'] : 0;
        $this->db->select('id, display_name, nickname, avatar, gender, slug')
            ->from('users')->where('status', 'active')->where('deleted_at', null)->where($this->m_user->dieu_kien_ho_so_du('users'), null, false)
            ->where('last_active_at >', date('Y-m-d H:i:s', time() - 300))
            ->where('birthday <=', date('Y-m-d', strtotime('-18 years')))
            ->where_in('role', array('member', 'super_admin', 'admin', 'moderator'))
            ->where('id >', $after);
        if ($me) {
            $this->db->where("id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $me)", null, false)
                ->where("id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $me)", null, false);
        }
        $rows = $this->db->order_by('id', 'ASC')->limit(61)->get()->result_array();
        $more = count($rows) > 60;
        $rows = array_slice($rows, 0, 60);

        $ds = array();
        foreach ($rows as $r) {
            $ds[] = array('id' => (int) $r['id'], 'name' => display_name($r), 'slug' => $r['slug'],
                'avatar' => avatar_url($r['avatar'], $r['gender']), 'mine' => (int) $r['id'] === $me);
        }
        return $this->ok(array('members' => $ds, 'next' => $more && $rows ? (int) end($rows)['id'] : null));
    }

    /* ---------------------------------------------------------------- */

    /** "Hoạt động 5 phút trước" — giống dòng trạng thái khung chat web. */
    private function hoat_dong($last_active_at)
    {
        if (is_online($last_active_at)) {
            return 'Đang online';
        }
        return $last_active_at ? 'Hoạt động ' . time_ago($last_active_at) : 'Chưa có thông tin hoạt động';
    }

    private function tin(array $r, $cua_toi)
    {
        $r = $this->m_interaction->message_for_display($r);
        return array(
            'id'      => (int) $r['id'],
            'mine'    => (bool) $cua_toi,
            'recalled' => $r['recalled'],
            'reply' => $r['reply'] ?? null,
            'type'    => $r['type'],
            'content' => $r['type'] === 'image' ? (function_exists('chat_group_image_url') ? chat_group_image_url($r) : base_url(ltrim($r['content'], '/'))) : $r['content'],
            'time'    => date('H:i', strtotime($r['created_at'])),
            'day'     => $this->nhan_ngay($r['created_at']),
        );
    }

    /* ───── Thao tác trên hội thoại riêng (bản API của controllers/Message_actions.php) ───── */

    /** Lỗi của model → {ok:false, message} cùng mã như web. */
    private function xu_ly($fn)
    {
        try {
            return $this->ok($fn());
        } catch (InvalidArgumentException $e) {
            return $this->loi($e->getMessage(), 422);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), array(403, 404, 409, 422, 503), true) ? $e->getCode() : 500;
            return $this->loi($code === 500 ? 'Chưa xử lý được thao tác. Vui lòng thử lại.' : $e->getMessage(), $code);
        } catch (Throwable $e) {
            return $this->loi('Chưa xử lý được thao tác. Vui lòng thử lại.', 500);
        }
    }

    /** Hội thoại của tôi → id người kia; không phải của tôi thì báo 403. */
    private function nguoi_kia($conversation_id)
    {
        $me = (int) $this->me['id'];
        $conv = $this->db->select('id, user_low_id, user_high_id')->where('id', (int) $conversation_id)
            ->get('conversations')->row_array();
        if (!$conv || !in_array($me, array((int) $conv['user_low_id'], (int) $conv['user_high_id']), true)) {
            throw new RuntimeException('Không có quyền xem hội thoại này.', 403);
        }
        return (int) $conv['user_low_id'] === $me ? (int) $conv['user_high_id'] : (int) $conv['user_low_id'];
    }

    /**
     * GET  /api/conversations/{id}/pin → {pinned: tin đang ghim | null}
     * POST /api/conversations/{id}/pin {action: pin|unpin, message_id}
     */
    public function pin($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) return;
        $this->load->model('m_conversation_pin');
        return $this->xu_ly(function () use ($conversation_id) {
            $me = (int) $this->me['id'];
            if ($this->input->method() === 'post') {
                $action = $this->body('action');
                if (!in_array($action, array('pin', 'unpin'), true)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
                $state = $this->m_conversation_pin->save($conversation_id, $me, (string) $this->body('message_id'), $action === 'pin');
            } else {
                $state = $this->m_conversation_pin->state($conversation_id, $me);
            }
            return $this->tin_ghim($state);
        });
    }

    private function tin_ghim(array $state)
    {
        $p = $state['pinned'] ?? null;
        $state['pinned'] = $p ? array(
            'id' => (int) $p['id'],
            'mine' => (int) $p['sender_id'] === (int) $this->me['id'],
            'type' => $p['type'],
            'content' => $p['type'] === 'image' ? '[Hình ảnh]' : mb_substr((string) $p['content'], 0, 200),
        ) : null;
        return $state;
    }

    /**
     * POST /api/conversations/{id}/recall {message_id} — thu hồi tin của mình.
     * GET  /api/conversations/{id}/recall?ids=1,2,3 → {recalled_ids} để máy đối phương cập nhật tin đã hiện.
     */
    public function recall($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) return;
        return $this->xu_ly(function () use ($conversation_id) {
            $me = (int) $this->me['id'];
            $other = $this->nguoi_kia($conversation_id);
            if ($this->input->method() === 'post') {
                $kq = $this->m_interaction->recall_message($conversation_id, $me, (string) $this->body('message_id'));
                try {
                    foreach (array($me, $other) as $uid) {
                        $this->realtime->publish($uid, array('t' => 'chat.recalled',
                            'conversationId' => (int) $conversation_id, 'messageId' => $kq['id']));
                    }
                } catch (Throwable $e) { /* đã lưu; máy kia tự đồng bộ qua GET */ }
                return $kq;
            }
            $raw = (string) $this->input->get('ids');
            $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', $raw)))), 0, 100);
            $cutoff = $this->m_interaction->conversation_cutoff($conversation_id, $me);
            $recalled = array();
            if ($ids) {
                $rows = $this->db->select('id')->where('conversation_id', (int) $conversation_id)->where('id >', $cutoff)
                    ->where_in('id', $ids)->where('deleted_at IS NOT NULL', null, false)->get('messages')->result_array();
                foreach ($rows as $r) $recalled[] = (int) $r['id'];
            }
            return array('recalled_ids' => $recalled, 'deleted_through_message_id' => $cutoff);
        });
    }

    /**
     * GET  /api/conversations/{id}/notifications → trạng thái tắt thông báo
     * POST /api/conversations/{id}/notifications {enabled: bool, scope?: messages|calls|both, duration?: 0|900|3600|28800|86400}
     */
    public function notifications($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) return;
        $this->load->model('m_conversation_notification');
        return $this->xu_ly(function () use ($conversation_id) {
            $me = (int) $this->me['id'];
            $m = $this->m_conversation_notification;
            if ($this->input->method() !== 'post') return $m->state($conversation_id, $me);
            $enabled = $this->body('enabled');
            if (!is_bool($enabled) && !in_array($enabled, array('0', '1', 0, 1), true)) {
                throw new InvalidArgumentException('Trạng thái thông báo không hợp lệ.');
            }
            $enabled = (bool) $enabled;
            $scope = $this->body('scope');
            $duration = $this->body('duration');
            if ($scope !== null || $duration !== null) {
                $duration = (int) $duration;
                $state = $m->configure($conversation_id, $me, $scope ?? 'messages', $duration, $enabled);
            } else {
                $state = $m->save($conversation_id, $me, $enabled);
            }
            try {
                $this->realtime->publish($me, array('t' => 'chat.notification-preference', 'conversationId' => $state['id'],
                    'notifications_enabled' => $state['notifications_enabled'])
                    + array_intersect_key($state, array_flip(array('calls_notifications_enabled', 'muted', 'message_muted_until', 'calls_muted_until', 'server_time'))));
            } catch (Throwable $e) { /* đã lưu */ }
            return $state;
        });
    }

    /** POST /api/conversations/{id}/delete — xoá lịch sử phía tôi (người kia vẫn còn). */
    public function delete_conversation($conversation_id = 0)
    {
        if (!$this->can_auth()) return;
        if ($this->input->method() !== 'post') return $this->loi('Yêu cầu POST.', 405);
        return $this->xu_ly(function () use ($conversation_id) {
            $kq = $this->m_interaction->delete_conversation($conversation_id, (int) $this->me['id']);
            try {
                $this->realtime->publish((int) $this->me['id'], array('t' => 'chat.deleted',
                    'conversationId' => $kq['id'], 'deleted_through_message_id' => $kq['deleted_through_message_id']));
            } catch (Throwable $e) { /* đã lưu */ }
            return $kq;
        });
    }

    /** POST /api/conversations/{id}/block {action: block|unblock} — chặn người đang chat. */
    public function block($conversation_id = 0)
    {
        if (!$this->can_auth()) return;
        if ($this->input->method() !== 'post') return $this->loi('Yêu cầu POST.', 405);
        return $this->xu_ly(function () use ($conversation_id) {
            $action = $this->body('action', 'block');
            if (!in_array($action, array('block', 'unblock'), true)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
            $me = (int) $this->me['id'];
            $other = $this->nguoi_kia($conversation_id);
            if ($other <= 0 || $other === $me) throw new InvalidArgumentException('Thao tác không hợp lệ.');
            $ok = $action === 'block' ? $this->m_interaction->block($me, $other) : $this->m_interaction->unblock($me, $other);
            if (!$ok) throw new RuntimeException('Chưa lưu được thay đổi. Vui lòng thử lại.', 503);
            return array('blocked' => $action === 'block', 'user_id' => $other);
        });
    }

    /**
     * GET /api/conversations/{id}/call-config — cấu hình WebRTC (TURN tạm 1 giờ) để gọi thoại/video
     * người kia, như ajax/voice-config của web. 503: chưa bật gọi; 403: không được gọi người này.
     */
    public function call_config($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) return;
        $this->load->library('voice');
        $uid = (int) $this->me['id'];
        $config = $this->voice->config($uid);
        if (!$this->realtime->enabled() || !$config['enabled']) {
            return $this->loi('Tính năng gọi chưa được bật.', 503);
        }
        $peer = $this->voice->peer($conversation_id, $uid);
        if (!$peer) return $this->loi('Hiện không thể gọi người dùng này.', 403);
        return $this->ok(array('conversation_id' => (int) $conversation_id, 'peer' => $peer, 'rtc' => $config));
    }

    /** GET /api/conversations/{id}/search?q=&before= — tìm tin chữ trong hội thoại (20 tin/lần, mới trước). */
    public function search($conversation_id = 0)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if (!$this->can_auth()) return;
        return $this->xu_ly(function () use ($conversation_id) {
            $me = (int) $this->me['id'];
            $this->nguoi_kia($conversation_id);
            /* ?around=<id>: đoạn ngữ cảnh quanh một tin (15 tin trước + 16 tin từ tin đích) để nhảy tới kết quả
             * tìm kiếm — như ajax/tin-nhan/{id}/tim-kiem?around= của web. Bỏ tin đã thu hồi / trước mốc đã xoá. */
            $around = $this->input->get('around');
            if ($around !== null) {
                $target = filter_var($around, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
                if ($target === false) throw new InvalidArgumentException('ID tin nhắn không hợp lệ.');
                $cutoff = $this->m_interaction->conversation_cutoff($conversation_id, $me);
                $visible = function () use ($conversation_id, $cutoff) {
                    return $this->db->select('*')->from('messages')
                        ->where('conversation_id', (int) $conversation_id)->where('id >', $cutoff)->where('deleted_at', null);
                };
                if (!$visible()->where('id', $target)->get()->row_array()) throw new RuntimeException('Tin nhắn không còn khả dụng.', 404);
                $truoc = $visible()->where('id <', $target)->order_by('id', 'DESC')->limit(15)->get()->result_array();
                $sau = $visible()->where('id >=', $target)->order_by('id', 'ASC')->limit(16)->get()->result_array();
                $rows = $this->m_interaction->with_replies(array_merge(array_reverse($truoc), $sau), (int) $conversation_id, $me);
                return array(
                    'messages' => array_map(function ($r) use ($me) {
                        $cua_toi = (int) $r['sender_id'] === $me;
                        return $this->tin($r, $cua_toi) + array('seen' => $cua_toi && !empty($r['read_at']));
                    }, $rows),
                    'target_id' => $target,
                );
            }
            $q = trim((string) $this->input->get('q'));
            $before = max(0, (int) $this->input->get('before'));
            if (mb_strlen($q) < 2 || mb_strlen($q) > 100) throw new InvalidArgumentException('Nhập từ 2 đến 100 ký tự.');
            $cutoff = $this->m_interaction->conversation_cutoff($conversation_id, $me);
            $this->db->select('id, sender_id, type, content, created_at')->from('messages')
                ->where('conversation_id', (int) $conversation_id)->where('id >', $cutoff)
                ->where('deleted_at', null)->where('type', 'text')->like('content', $q);
            if ($before) $this->db->where('id <', $before);
            $rows = $this->db->order_by('id', 'DESC')->limit(21)->get()->result_array();
            $has_more = count($rows) > 20;
            if ($has_more) array_pop($rows);
            return array(
                'messages' => array_map(function ($r) use ($me) {
                    return array('id' => (int) $r['id'], 'mine' => (int) $r['sender_id'] === $me,
                        'content' => $r['content'], 'time' => date('H:i', strtotime($r['created_at'])),
                        'day' => $this->nhan_ngay($r['created_at']));
                }, $rows),
                'has_more' => $has_more,
                'next_before' => $rows ? (int) $rows[count($rows) - 1]['id'] : 0,
            );
        });
    }

    /** Nhãn ngày để chèn vạch ngăn khi cuộn qua ngày khác. */
    private function nhan_ngay($datetime)
    {
        $ngay = date('Y-m-d', strtotime($datetime));
        if ($ngay === date('Y-m-d')) {
            return 'Hôm nay';
        }
        if ($ngay === date('Y-m-d', strtotime('-1 day'))) {
            return 'Hôm qua';
        }
        return date('d/m/Y', strtotime($datetime));
    }

    /** Một dòng xem trước cho tin cuối — tin ảnh không hiện đường dẫn tệp. */
    private function tom_tat($type, $content, $cua_minh)
    {
        $dau = $cua_minh ? 'Bạn: ' : '';
        if ($type === 'image') {
            return $dau . 'Đã gửi một ảnh';
        }
        if ($type === 'system') {
            return excerpt((string) $content, 60);
        }
        return $dau . excerpt(trim((string) $content), 60);
    }
}
