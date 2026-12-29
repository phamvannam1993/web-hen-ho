<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Duyệt quyền livestream và tắt phòng đang phát. */
class Live extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('m_live', 'm_notification'));
        if (!$this->m_live->ready()) show_error('Livestream chưa được bật. Xem hướng dẫn trong docs/LIVESTREAM.md.', 503);
    }

    private function token()
    {
        $t = $this->session->userdata('live_admin_token');
        if (!$t) { $t = bin2hex(random_bytes(32)); $this->session->set_userdata('live_admin_token', $t); }
        return $t;
    }

    private function guard()
    {
        if ($this->input->method() !== 'post' || !hash_equals($this->token(), (string) $this->input->post('live_csrf'))) show_error('Phiên không hợp lệ.', 403);
    }

    public function index()
    {
        $this->m_live->sweep();
        $this->render('admin/live/index', array(
            'title'    => 'Livestream',
            'csrf'     => $this->token(),
            'lives'    => $this->m_live->live_now(),
            'pending'  => $this->m_live->permissions('pending'),
            'approved' => $this->m_live->permissions('approved'),
            'revoked'  => $this->m_live->permissions('revoked'),
        ));
    }

    public function decide()
    {
        $this->guard();
        $who = trim((string) $this->input->post('user'));
        $status = (string) $this->input->post('status');
        // Ô cấp quyền nhận ID, email hoặc tên đường dẫn hồ sơ.
        if (!ctype_digit($who)) {
            $row = $who === '' ? null : $this->db->select('id')->where('deleted_at', null)->group_start()->where('email', $who)->or_where('slug', $who)->group_end()->get('users')->row_array();
            $who = $row['id'] ?? 0;
        }
        try {
            $this->m_live->decide((int) $who, $status, $this->input->post('reason'), $this->auth->id());
            $this->log_action('live_' . $status, 'users', (int) $who);
            set_flash('success', array('approved' => 'Đã cấp quyền livestream.', 'rejected' => 'Đã từ chối yêu cầu.', 'revoked' => 'Đã thu hồi quyền livestream.')[$status]);
        } catch (RuntimeException $e) { set_flash('danger', $e->getMessage()); }
        redirect('admin/live');
    }

    public function stop($id)
    {
        $this->guard();
        $live = $this->m_live->find($id);
        if (!$live) show_404();
        $this->m_live->end($live, 'Ban quản trị đã kết thúc buổi live.');
        $this->log_action('live_stop', 'live_sessions', (int) $id);
        set_flash('success', 'Đã tắt phòng.');
        redirect('admin/live');
    }
}
