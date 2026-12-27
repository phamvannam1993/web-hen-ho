<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Registrations extends Admin_Controller
{
    public function index($page = 1)
    {
        $this->output->set_header('Cache-Control: private, no-store');
        $statuses = array('new' => 'Mới', 'contacted' => 'Đã liên hệ', 'done' => 'Đã hỗ trợ', 'closed' => 'Đã đóng');
        $status = $this->input->get('status');
        if (!is_string($status) || !isset($statuses[$status])) $status = '';
        $page = max(1, (int) $page);
        $base = 'admin/form-hen-ho';
        $token = $this->session->userdata('registration_admin_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('registration_admin_token', $token);
        }

        if ($this->input->method() === 'post') {
            $given = $this->input->post('token');
            if (!is_string($given) || !hash_equals($token, $given)) {
                show_error('Phiên không hợp lệ.', 403);
                return;
            }
            $id = $this->input->post('id');
            $next = $this->input->post('status');
            $note = $this->input->post('admin_note');
            if (!is_string($id) || !ctype_digit($id) || !is_string($next) || !isset($statuses[$next])
                || !is_string($note) || mb_strlen($note) > 2000) {
                show_error('Thông tin cập nhật không hợp lệ.', 422);
                return;
            }
            if (!$this->db->where('id', $id)->count_all_results('dating_requests')) {
                show_404();
                return;
            }
            if ($this->db->where('id', $id)->update('dating_requests', array('status' => $next, 'admin_note' => trim($note)))) {
                $this->log_action('dating_request:' . $next, 'dating_requests', $id);
                set_flash('success', 'Đã lưu đơn #' . $id . '.');
            } else {
                set_flash('danger', 'Không lưu được thay đổi.');
            }
            redirect($base . ($page > 1 ? '/trang/' . $page : '') . ($status ? '?status=' . $status : ''));
            return;
        }

        $filter = $status ? array('status' => $status) : array();
        $total = $this->db->where($filter)->count_all_results('dating_requests');
        $page = min($page, max(1, (int) ceil($total / 20)));
        $rows = $this->db->where($filter)->order_by('id', 'DESC')
            ->get('dating_requests', 20, ($page - 1) * 20)->result_array();
        $this->render('admin/registrations', compact('rows', 'token', 'total', 'statuses', 'status') + array(
            'title' => 'Đăng ký hẹn hò',
            'pagination' => pagination_links($base, $page, $total, 20, $filter),
        ));
    }
}
