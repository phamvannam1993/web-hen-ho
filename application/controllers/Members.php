<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Members extends MY_Controller
{
    private $per_page = 10;

    public function __construct()
    {
        parent::__construct();
        $this->output->set_header('Cache-Control: private, no-store');
        $this->load->model(array('m_user', 'm_post', 'm_interaction', 'm_user_comment'));
    }

    public function index($page = 1)
    {
        $page = max(1, (int) $page);
        $query = http_build_query((array) $this->input->get());
        return redirect('hen-ho' . ($page > 1 ? '/trang/' . $page : '')
            . ($query !== '' ? '?' . $query : ''), 'location', 301);
    }

    /**
     * Ô tìm kiếm ở trang chủ đổ về đây. Trước kia đường dẫn này tìm trong tin đăng,
     * nhưng từ khi chuyển sang mô hình hồ sơ thì phải tìm trong thành viên.
     */
    public function search($page = 1)
    {
        $this->show_list('Kết quả tìm kiếm', 'tim-kiem', $page);
    }

    /** Phần dùng chung của trang danh sách và trang kết quả tìm kiếm. */
    private function show_list($title, $base_url, $page)
    {
        $filters = array_filter(array(
            'keyword'     => $this->input->get('q', true),
            'gender'      => $this->input->get('gender'),
            'province_id' => $this->input->get('province_id'),
            'age_min'     => $this->input->get('age_min'),
            'age_max'     => $this->input->get('age_max'),
            'height_min'  => $this->input->get('height_min'),
            'height_max'  => $this->input->get('height_max'),
            'marital'     => $this->input->get('marital'),
            'education'   => $this->input->get('education'),
            'smoking'     => $this->input->get('smoking'),
            'drinking'    => $this->input->get('drinking'),
            'interests'   => $this->input->get('interests'),
            'online'      => $this->input->get('online'),
            'vip'         => $this->input->get('vip'),
            'sort'        => $this->input->get('sort'),
        ));
        // has_children nhận giá trị 0 nên không đi qua array_filter được
        if ($this->input->get('has_children') !== null && $this->input->get('has_children') !== '') {
            $filters['has_children'] = $this->input->get('has_children');
        }
        $page  = max(1, (int) $page);
        $total = $this->m_user->count_search($filters);

        $this->render_member_list('members/index', $page, array(
            'title'      => $title,
            'keyword'    => $this->input->get('q', true),
            'filters'    => $filters,
            'base_url'   => $base_url,
            'view_mode'  => $this->input->get('view') === 'list' ? 'list' : 'grid',
            'interests'  => $this->db->order_by('name')->get('interests')->result_array(),
            'members'    => $this->m_user->search($filters, $this->per_page, ($page - 1) * $this->per_page),
            'total'      => $total,
            'pagination' => pagination_links($base_url, $page, $total, $this->per_page, $this->input->get()),
        ));
    }

    /** Đường dẫn hồ sơ cũ /thanh-vien/{slug}: chuyển hướng vĩnh viễn sang /profile/{slug}. */
    public function legacy_profile($slug)
    {
        redirect('profile/' . $slug, 'location', 301);
    }

    public function profile($slug)
    {
        $member = $this->m_user->by_slug($slug);
        if (!$member || $member['status'] === 'banned') {
            show_404();
        }

        $me = $this->auth->user();
        if ($me && $this->m_interaction->is_blocked($me['id'], $member['id'])) {
            set_flash('warning', 'Bạn không thể xem trang cá nhân này.');
            redirect('hen-ho');
        }
        $this->load->model('m_profile_access');
        try { $this->m_profile_access->allowed_target($member, $me['id'] ?? 0); }
        catch (RuntimeException $e) { show_error($e->getMessage(), $e->getCode()); return; }
        if (!$this->m_profile_access->can_detail($member, $me['id'] ?? 0)) {
            $this->render('members/profile_locked', array('title'=>'Xem hồ sơ', 'preview'=>$this->m_profile_access->quote($member,$me['id'] ?? 0)));
            return;
        }
        try { $contacts = $this->m_profile_access->contacts($member, $me['id'] ?? 0); }
        catch (RuntimeException $e) { $contacts = null; }
        $member['phone'] = $member['email'] = null;
        $this->auth->touch_active();

        // Ghi lượt xem để gom thành thông báo "N người đã xem hồ sơ bạn"
        if ($me) {
            $this->m_interaction->record_view($me['id'], $member['id']);
        }

        $this->render('members/profile', array(
            'profile_contacts' => $contacts,
            'title'      => $member['display_name'],
            'meta_desc'  => excerpt($member['bio'], 160),
            'm'          => $member,
            'photos'     => $this->db->where('user_id', $member['id'])->where('status', 'approved')
                ->order_by('sort')->get('user_photos')->result_array(),
            'interests'  => $this->db->select('i.name')->from('user_interests ui')
                ->join('interests i', 'i.id = ui.interest_id')
                ->where('ui.user_id', $member['id'])->get()->result_array(),
            // Mục tiêu hẹn hò nằm ở bảng riêng, khung hồ sơ cần nên nạp kèm
            'prefs'      => $this->db->where('user_id', $member['id'])
                ->get('user_preferences')->row_array(),
            'liked'      => $me ? $this->m_interaction->has_liked($me['id'], 'user', $member['id']) : false,
            'liked_me'   => $me ? $this->m_interaction->has_liked($member['id'], 'user', $me['id']) : false,
            'like_count' => $this->m_interaction->count_likes('user', $member['id']),
            'my_liked_count' => $this->m_interaction->my_likes_count($member['id']),
            'match_count' => $this->m_interaction->matches_count($member['id']),
            'viewer_count' => $this->m_interaction->viewer_count($member['id']),
            'matched'    => $me ? $this->m_interaction->is_matched($me['id'], $member['id']) : false,
        ));
    }

    public function preview($slug)
    {
        $this->load->model('m_profile_access');
        try {
            $member=$this->m_user->by_slug($slug);
            $quote=$this->m_profile_access->quote($member,$this->auth->id());
            $token=$this->session->userdata('profile_purchase_csrf');
            if (!$token) { $token=bin2hex(random_bytes(32)); $this->session->set_userdata('profile_purchase_csrf',$token); }
            return $this->json(array('ok'=>true,'preview'=>$quote,'csrf'=>$token));
        } catch (RuntimeException $e) { return $this->json(array('ok'=>false,'message'=>$e->getMessage()),$e->getCode() ?: 400); }
    }
    public function purchase($slug)
    {
        if ($this->input->method()!=='post') return $this->json(array('ok'=>false,'message'=>'Yêu cầu POST.'),405);
        $token=(string)$this->session->userdata('profile_purchase_csrf');
        if (!$token || !hash_equals($token,(string)$this->input->post('csrf'))) return $this->json(array('ok'=>false,'message'=>'Phiên không hợp lệ. Mở lại popup.'),403);
        $this->load->model('m_profile_access');
        try {
            $member=$this->m_user->by_slug($slug);
            if (!$member) throw new RuntimeException('Không tìm thấy hồ sơ.',404);
            return $this->json(array('ok'=>true)+$this->m_profile_access->purchase($member['id'],$this->auth->id(),$this->input->post('version')));
        } catch (RuntimeException $e) { return $this->json(array('ok'=>false,'message'=>$e->getMessage()),$e->getCode() ?: 400); }
    }
    public function get_pass($slug) { return $this->reveal($slug); }
    public function reveal($slug)
    {
        $this->load->model('m_profile_access');
        try { return $this->json(array('ok'=>true,'contacts'=>$this->m_profile_access->contacts($this->m_user->by_slug($slug),$this->auth->id()))); }
        catch (RuntimeException $e) { return $this->json(array('ok'=>false,'message'=>$e->getMessage()),$e->getCode() ?: 400); }
    }

    /** Kept for old clients; profile comments are disabled. */
    public function comment($slug)
    {
        show_error('Bình luận hồ sơ đã được tắt.', 403);
    }

    public function delete_comment($slug, $id)
    {
        if ($this->auth->check()) {
            $this->m_user_comment->delete_own($id, $this->auth->id());
        }
        redirect('profile/' . $slug . '#binh-luan');
    }
}
