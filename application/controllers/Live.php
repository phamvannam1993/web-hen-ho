<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Danh sách phòng, phòng livestream và các thao tác trong phòng. */
class Live extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('m_live', 'm_interaction', 'm_gift'));
        if (!$this->m_live->ready()) show_404();
    }

    public function index()
    {
        $this->m_live->sweep();
        $this->render('live/index', array(
            'title'       => 'Livestream',
            'meta_desc'   => 'Xem thành viên Saigon Cupid phát trực tiếp, trò chuyện và tặng quà.',
            'seo_noindex' => true,
            'lives'       => $this->m_live->live_now($this->auth->id()),
        ));
    }

    public function room($id)
    {
        $this->m_live->sweep();
        $live = $this->m_live->find($id);
        if (!$live) { show_404(); return; }
        $user = $this->auth->user();
        $is_host = $user && (int) $user['id'] === (int) $live['user_id'];
        $denied = $this->denied($live, $user, $is_host);
        $gifts = array();
        if ($user && !$is_host) {
            $stock = array_column($this->m_gift->inventory($user['id']), 'quantity', 'code');
            foreach ($this->m_gift->catalog() as $code => $g) {
                $selling = !isset($g['selling']) || $g['selling'];
                if ($selling || !empty($stock[$code])) $gifts[] = array('code' => $code, 'name' => $g['name'], 'icon' => $g['icon'], 'price' => $g['price'], 'stock' => (int) ($stock[$code] ?? 0), 'selling' => $selling);
            }
        }
        $this->render('live/room', array(
            'title'       => $live['title'] . ' · Livestream',
            'bare'        => true,
            'seo_noindex' => true,
            'live'        => $live,
            'is_host'     => $is_host,
            'denied'      => $denied,
            'boot'        => array(
                'api'    => site_url('live/' . $live['id'] . '/'), 'token' => $this->token(), 'host' => $is_host, 'status' => $live['status'],
                'reason' => $live['end_reason'], 'staff' => $is_host || $this->auth->is_super_admin(),
                'user'   => $user ? array('id' => (int) $user['id'], 'coins' => $this->coins($user)) : null,
                'login'  => site_url('dang-nhap?next=' . urlencode('live/' . $live['id'])),
                'gifts'  => $gifts, 'quantities' => $this->m_live->rule('quantities'), 'topup' => site_url('tai-khoan/nap-xu'),
            ),
        ));
    }

    /** Thao tác JSON trong phòng. */
    public function api($id, $action)
    {
        $live = $this->m_live->find($id);
        $user = $this->auth->user();
        if (!$live) return $this->json(array('ok' => false, 'message' => 'Không tìm thấy phòng.'), 404);
        $is_host = $user && (int) $user['id'] === (int) $live['user_id'];
        $this->output->set_header('Cache-Control: private, no-store');
        try {
            if ($message = $this->denied($live, $user, $is_host)) throw new RuntimeException($message, 403);
            if ($action === 'state') return $this->json(array('ok' => true) + $this->state($live, $user, $is_host));
            $given = (string) $this->input->get_request_header('X-Live-Token');
            if ($this->input->method() !== 'post' || !hash_equals($this->token(), $given)) throw new RuntimeException('Phiên đã thay đổi. Hãy tải lại trang.', 403);
            if ($live['status'] === 'ended') throw new RuntimeException('Buổi live đã kết thúc.', 409);
            return $this->json(array('ok' => true) + $this->run($action, $live, $user, $is_host));
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            return $this->json(array('ok' => false, 'message' => $e->getMessage()), $code >= 400 && $code < 600 ? $code : 422);
        }
    }

    private function run($action, $live, $user, $is_host)
    {
        if ($action === 'ticket') {
            if (!$is_host) {
                if ($live['status'] !== 'live') throw new RuntimeException('Phòng chưa bắt đầu.', 409);
                if (!$this->m_live->viewer($live['id'], $this->viewer_key($user)) && $this->m_live->viewers($live['id']) >= $this->m_live->rule('max_viewers')) throw new RuntimeException('Phòng đã đủ người xem.', 503);
            } elseif (!$this->m_live->can_go_live($user)) throw new RuntimeException('Bạn chưa được cấp quyền livestream.', 403);
            // Người phát dùng một danh tính cố định: mở tab thứ hai thì tab cũ dừng phát.
            $identity = $is_host ? 'host' : $this->viewer_key($user) . '-' . bin2hex(random_bytes(4));
            return array('url' => $this->livekit->url(), 'ticket' => $this->livekit->ticket($live['room'], $identity, $is_host));
        }
        if (!$user) throw new RuntimeException('Hãy đăng nhập để tham gia.', 401);
        $staff = $is_host || $this->auth->is_super_admin();

        switch ($action) {
            case 'start':
                if (!$is_host || !$this->m_live->can_go_live($user)) throw new RuntimeException('Bạn không thể phát trong phòng này.', 403);
                $this->m_live->start($live);
                return array();
            case 'end':
                if (!$staff) throw new RuntimeException('Bạn không có quyền kết thúc phòng này.', 403);
                $this->m_live->end($live, $is_host ? '' : 'Ban quản trị đã kết thúc buổi live.');
                return array();
            case 'delete':
            case 'mute':
            case 'kick':
                if (!$staff) throw new RuntimeException('Bạn không có quyền thực hiện.', 403);
                if ($action === 'delete') $this->m_live->delete_comment($live, (int) $this->input->post('id'));
                else $this->m_live->restrict($live, (int) $this->input->post('user'), $action === 'mute' ? 'is_muted' : 'is_kicked');
                return array();
            case 'report':
                $reason = (string) $this->input->post('reason');
                if (!in_array($reason, array('lua_dao', 'noi_dung_xau', 'mao_danh', 'spam', 'khac'), true)) throw new RuntimeException('Hãy chọn lý do.', 422);
                $tag = 'Livestream #' . $live['id'] . ': ';
                if ($this->db->where('reporter_id', $user['id'])->where('target_type', 'user')->where('target_id', $live['user_id'])->like('note', $tag, 'after')->count_all_results('reports') === 0) {
                    $this->load->model('m_report');
                    $this->m_report->create($user['id'], 'user', $live['user_id'], $reason, $tag . $live['title']);
                }
                return array('message' => 'Đã gửi báo cáo. Ban quản trị sẽ xem xét sớm.');
        }

        // Tương tác: cần đã xác thực email và phòng đang phát.
        if (!$this->auth->da_xac_thuc()) throw new RuntimeException('Bạn cần xác thực email để tham gia.', 403);
        if ($live['status'] !== 'live') throw new RuntimeException('Phòng chưa bắt đầu.', 409);
        switch ($action) {
            case 'comment':
                if (!$is_host && !empty($this->m_live->viewer($live['id'], $this->viewer_key($user))['is_muted'])) throw new RuntimeException('Bạn đã bị tắt bình luận trong buổi này.', 403);
                return array('comment' => $this->m_live->comment($live, $user['id'], $this->input->post('text')));
            case 'like':
                if (microtime(true) - (float) $this->session->userdata('live_like_at') < 0.8) return array('likes' => (int) $live['like_count']);
                $this->session->set_userdata('live_like_at', microtime(true));
                return array('likes' => $this->m_live->like($live, $this->input->post('n')));
            case 'gift':
                $code = (string) $this->input->post('code');
                $id = $this->m_gift->give_live($user['id'], $live, $code, $this->input->post('quantity'), $this->input->post('price'), $this->input->post('request_key'));
                $row = $id ? $this->m_live->announce($live, $id) : null;
                $stock = array_column($this->m_gift->inventory($user['id']), 'quantity', 'code');
                return array('comment' => $row, 'coins' => $this->coins($this->db->where('id', $user['id'])->get('users')->row_array()), 'stock' => (int) ($stock[$code] ?? 0));
        }
        throw new RuntimeException('Thao tác không hợp lệ.', 404);
    }

    private function state($live, $user, $is_host)
    {
        $after = (int) $this->input->get('after');
        if ($live['status'] !== 'ended') {
            $this->m_live->sweep();
            if ($is_host && !$this->m_live->can_go_live($user)) $this->m_live->end($live, 'Quyền phát đã bị thu hồi.');
            $live = $this->m_live->find($live['id']);
        }
        $key = $is_host ? null : $this->viewer_key($user);
        session_write_close();
        $viewers = $live['status'] === 'ended' ? 0 : $this->m_live->touch($live, $key, $user['id'] ?? 0);
        return array('status' => $live['status'], 'reason' => $live['end_reason'], 'viewers' => $viewers, 'peak' => max((int) $live['peak_viewers'], $viewers), 'likes' => (int) $live['like_count'],
            'started' => $live['started_at'] ? time() - strtotime($live['started_at']) : 0, 'comments' => $this->m_live->comments($live, $after),
            'deleted' => $this->m_live->deleted($live['id']), 'top' => $this->m_live->top($live['id']));
    }

    /** Lý do không được vào phòng, hoặc rỗng. */
    private function denied($live, $user, $is_host)
    {
        if ($is_host || !$user || $this->auth->is_super_admin()) return '';
        if ($user['status'] !== 'active') return 'Tài khoản của bạn đang bị hạn chế.';
        if ($this->m_interaction->is_blocked($live['user_id'], $user['id'])) return 'Bạn không thể xem buổi live này.';
        return !empty($this->m_live->viewer($live['id'], 'u' . (int) $user['id'])['is_kicked']) ? 'Bạn đã bị mời ra khỏi buổi live này.' : '';
    }

    private function viewer_key($user)
    {
        if ($user) return 'u' . (int) $user['id'];
        $key = $this->session->userdata('live_guest');
        if (!$key) { $key = 'g' . bin2hex(random_bytes(12)); $this->session->set_userdata('live_guest', $key); }
        return $key;
    }

    private function token()
    {
        $token = $this->session->userdata('live_token');
        if (!$token) { $token = bin2hex(random_bytes(32)); $this->session->set_userdata('live_token', $token); }
        return $token;
    }

    /** null: tài khoản quản trị dùng xu không giới hạn. */
    private function coins($user) { return super_admin_unlimited($user, 'coins') ? null : (int) $user['coin_balance']; }
}
