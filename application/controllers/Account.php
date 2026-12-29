<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Khu vực thành viên: hồ sơ, tin đăng, tin nhắn, ví xu. */
class Account extends Member_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('m_user', 'm_post', 'm_category', 'm_interaction',
                                 'm_notification', 'm_billing', 'm_job', 'm_daily', 'm_interest_badge'));

        // Số liệu cho khung chung của khu Tài khoản (cột trái, thanh trên và
        // thanh dưới trên điện thoại) — trang nào cũng cần nên nạp một lần ở đây.
        $id = $this->auth->id();
        $this->data['tk'] = array('me' => $this->m_user->find($id));
    }

    public function index()
    {
        $me = $this->auth->user();
        $earnings_token = $this->session->userdata('earnings_token');
        if (!$earnings_token) {
            $earnings_token = bin2hex(random_bytes(32));
            $this->session->set_userdata('earnings_token', $earnings_token);
        }
        $this->render('account/index', array(
            'earnings_token' => $earnings_token,
            'title'         => 'Tài khoản của tôi',
            'me'            => $me,
            'post_count'    => $this->db->where('user_id', $me['id'])->where('deleted_at', null)->count_all_results('posts'),
            'viewer_count'  => $this->m_interaction->viewer_count($me['id']),
            'liked_count'   => $this->m_interaction->liked_me_count($me['id']),
            'my_liked_count'=> $this->m_interaction->my_likes_count($me['id']),
            'match_count'   => $this->m_interaction->matches_count($me['id']),
            'unread_msg'    => $this->m_interaction->unread_count($me['id']),
            'unread_noti'   => $this->m_notification->unread_count($me['id']),
        ));
    }

    public function earnings()
    {
        return $this->save_profile_setting('charge_enabled');
    }

    public function visibility()
    {
        return $this->save_profile_setting('profile_visible');
    }

    private function save_profile_setting($field)
    {
        if ($this->input->method() !== 'post') { show_404(); return; }
        $token = $this->session->userdata('earnings_token');
        $given = $this->input->post('earnings_token');
        if (!is_string($token) || $token === '' || !is_string($given) || !hash_equals($token, $given)) {
            show_error('Phiên đã thay đổi. Hãy tải lại trang.', 403); return;
        }
        $value = $this->input->post($field);
        if (!in_array($value, array(null, '0', '1'), true)) {
            show_error('Trạng thái không hợp lệ.', 422); return;
        }
        $enabled = $value === '1' ? 1 : 0;
        if (!$this->db->where('id', $this->auth->id())->update('users', array($field => $enabled))) {
            show_error('Chưa lưu được. Vui lòng thử lại.', 503); return;
        }
        if ($this->input->is_ajax_request()) {
            return $this->json(array('ok' => true, 'enabled' => (bool) $enabled));
        }
        redirect('tai-khoan');
    }

    /** Cập nhật hồ sơ cá nhân + tiêu chí tìm kiếm. */
    /** Số điện thoại phải là số di động Việt Nam và chưa ai dùng. */
    public function dien_thoai_hop_le($so)
    {
        // Không bắt buộc: bỏ trống là hợp lệ, có nhập thì phải đúng
        if (trim((string) $so) === '') {
            return true;
        }
        $chuan = chuan_hoa_dien_thoai($so);
        if ($chuan === '') {
            $this->form_validation->set_message('dien_thoai_hop_le',
                'Số điện thoại không đúng. Nhập số di động Việt Nam 10 chữ số, VD: 0912345678.');
            return false;
        }
        if ($this->m_user->phone_exists($chuan, $this->auth->id())) {
            $this->form_validation->set_message('dien_thoai_hop_le',
                'Số điện thoại này đã có người dùng.');
            return false;
        }
        return true;
    }

    public function email_hop_le($email)
    {
        if ($email === '') {
            if (!empty($this->auth->user()['email'])) {
                $this->form_validation->set_message('email_hop_le', 'Vui lòng nhập email mới, không được xoá email hiện tại.');
                return false;
            }
            return true;
        }
        if ($this->m_user->email_exists($email, $this->auth->id())) {
            $this->data['email_bi_trung'] = true;
            $this->form_validation->set_message('email_hop_le',
                'Email này đã được dùng cho tài khoản khác. Chưa lưu thay đổi; email hiện tại của bạn được giữ nguyên. Vui lòng chọn email khác.');
            return false;
        }
        return true;
    }

    public function check_profile_email()
    {
        $email = trim((string) $this->input->get('email'));
        $valid = ($email === '' && empty($this->auth->user()['email']))
            || (strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL)
                && !$this->m_user->email_exists($email, $this->auth->id()));
        $this->output->set_content_type('application/json')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode(array('available' => (bool) $valid)));
    }

    public function profile()
    {
        $me = $this->auth->user();
        if (($me['role'] ?? '') === 'super_admin') {
            $token = $this->session->userdata('super_benefits_token');
            if (!$token) {
                $token = bin2hex(random_bytes(32));
                $this->session->set_userdata('super_benefits_token', $token);
            }
            $this->data['super_benefits_token'] = $token;
        }
        if ($this->input->method() === 'post' && $this->input->post('save_profile_frame') !== null) {
            redirect('tai-khoan/ho-so#kho-khung');
            return;
        }

        if ($this->input->method() === 'post') {
            if ($this->input->post('super_benefits_settings') === '1') {
                if (!$this->auth->is_super_admin()) { show_error('Bạn không có quyền thay đổi chế độ này.', 403); return; }
                if (!hash_equals($token, (string) $this->input->post('super_benefits_token'))) { show_error('Phiên đã thay đổi. Hãy tải lại trang.', 403); return; }
                if (!$this->db->field_exists('super_unlimited_coins', 'users') || !$this->db->field_exists('super_unlimited_vip', 'users')) {
                    set_flash('warning', 'Chế độ đặc quyền chưa sẵn sàng. Vui lòng thử lại sau.');
                    redirect('tai-khoan/ho-so#dac-quyen'); return;
                }
            }
            // Hoàn thiện hồ sơ dần dần: chỉ bắt những mục mà đăng ký đã có sẵn
            // (để không ai xoá trắng được) và tiêu chí ghép đôi. Ảnh, khu vực,
            // giới thiệu, số điện thoại… khai lúc nào cũng được — thiếu ảnh hoặc
            // khu vực thì hồ sơ chỉ bị ẩn khỏi danh sách công khai, có banner nhắc.
            $bat_buoc = array(
                'display_name'   => 'Tên hiển thị',
                'gender'         => 'Giới tính',
                'birthday'       => 'Ngày sinh',
                'seeking_gender' => 'Muốn tìm',
                'purpose'        => 'Mục đích',
            );
            foreach ($bat_buoc as $o => $ten) {
                $this->form_validation->set_rules($o, $ten, 'required');
            }
            $this->form_validation->set_rules('phone', 'Số điện thoại', 'trim|callback_dien_thoai_hop_le');
            if ($this->input->post('email') !== null) {
                $this->form_validation->set_rules('email', 'Email', 'trim|max_length[190]|valid_email|callback_email_hop_le');
            }
            $this->form_validation->set_rules('bio', 'Giới thiệu bản thân', 'max_length[500]');
            if ($this->input->post('profile_access_settings') === '1') {
                $this->form_validation->set_rules('shared_email','Email chia sẻ','trim|max_length[190]|valid_email');
            }

            if ($this->form_validation->run()) {
                $data = array(
                    'display_name'   => $this->input->post('display_name', true),
                    'phone'          => chuan_hoa_dien_thoai($this->input->post('phone')) ?: null,
                    'nickname'       => $this->input->post('nickname', true) ?: null,
                    'gender'         => $this->input->post('gender'),
                    'birthday'       => $this->input->post('birthday') ?: null,
                    'province_id'    => $this->input->post('province_id') ?: null,
                    'bio'            => $this->input->post('bio', true),
                    // Nghề nghiệp giờ chọn trong danh mục, không nhận chữ tự gõ
                    'job'            => $this->m_job->valid_name($this->input->post('job', true), $me['job']),
                    'height_cm'      => $this->input->post('height_cm') ?: null,
                    'weight_kg'      => $this->input->post('weight_kg') ?: null,
                    'education'      => $this->input->post('education') ?: null,
                    'marital_status' => $this->input->post('marital_status') ?: null,
                    'smoking'        => $this->input->post('smoking') ?: null,
                    'drinking'       => $this->input->post('drinking') ?: null,
                    'confide_topic'  => $this->input->post('confide_topic') ?: null,
                );
                if ($this->auth->is_super_admin() && $this->input->post('super_benefits_settings') === '1') {
                    $data['super_unlimited_coins'] = $this->input->post('super_unlimited_coins') === '1' ? 1 : 0;
                    $data['super_unlimited_vip'] = $this->input->post('super_unlimited_vip') === '1' ? 1 : 0;
                }
                if ($this->input->post('profile_access_settings')==='1') {
                $data['contact_vip_required'] = $this->input->post('contact_vip_required') === '1' ? 1 : 0;
                $sharedEmail=trim((string)$this->input->post('shared_email',true));
                $data['shared_email'] = filter_var($sharedEmail,FILTER_VALIDATE_EMAIL) ? $sharedEmail : null;
                }
                $email_changed = false;
                if ($this->input->post('email') !== null) {
                    $data['email'] = trim((string) $this->input->post('email')) ?: null;
                    $email_changed = (string) $data['email'] !== (string) ($me['email'] ?? '');
                }
                if ($this->input->post('has_children') !== null && $this->input->post('has_children') !== '') {
                    $data['has_children'] = (int) $this->input->post('has_children');
                }

                if (!empty($_FILES['cover_image']['name']) && !$this->db->field_exists('cover_image', 'users')) {
                    log_message('error', 'Profile cover upload: users.cover_image is missing; run database/migrate_profile_cover.php');
                    set_flash('warning', 'Chưa lưu được ảnh bìa vì hệ thống chưa cập nhật dữ liệu ảnh bìa. Vui lòng liên hệ quản trị viên.');
                    redirect('tai-khoan/ho-so');
                    return;
                }
                $cover = $this->upload_image('cover_image');
                if (!empty($_FILES['cover_image']['name']) && !$cover) {
                    redirect('tai-khoan/ho-so');
                    return;
                }
                if ($cover) {
                    $data['cover_image'] = $cover;
                }
                $avatar = $this->upload_image('avatar');
                if ($avatar) {
                    $data['avatar'] = $avatar;
                }
                $this->m_user->update_profile($me['id'], $data);
                if ($cover) {
                    $saved_profile = $this->m_user->find($me['id']);
                    if (($saved_profile['cover_image'] ?? null) !== $cover) {
                        log_message('error', 'Profile cover upload: database did not persist cover for user ' . (int) $me['id']);
                        set_flash('warning', 'Ảnh đã tải lên nhưng chưa lưu được ảnh bìa. Vui lòng thử lại.');
                        redirect('tai-khoan/ho-so');
                        return;
                    }
                }

                // tiêu chí ghép đôi
                $pref = array(
                    'seeking_gender' => $this->input->post('seeking_gender'),
                    'age_min'        => (int) $this->input->post('age_min') ?: 18,
                    'age_max'        => (int) $this->input->post('age_max') ?: 60,
                    'purpose'        => $this->input->post('purpose'),
                    'allow_message'  => $this->input->post('allow_message'),
                    'show_online'    => (int) (bool) $this->input->post('show_online'),
                );
                // Sở thích: ghi lại toàn bộ lựa chọn hiện tại
                $this->db->where('user_id', $me['id'])->delete('user_interests');
                foreach ((array) $this->input->post('interests') as $iid) {
                    $iid = (int) $iid;
                    if ($iid > 0) {
                        $this->db->replace('user_interests', array('user_id' => $me['id'], 'interest_id' => $iid));
                    }
                }

                $exists = $this->db->where('user_id', $me['id'])->count_all_results('user_preferences') > 0;
                if ($exists) {
                    $this->db->where('user_id', $me['id'])->update('user_preferences', $pref);
                } else {
                    $pref['user_id'] = $me['id'];
                    $this->db->insert('user_preferences', $pref);
                }

                // Tính lại sau khi đã lưu sở thích (sở thích là một mục của điểm)
                $this->m_user->recalc_profile_score($me['id']);

                set_flash('success', $email_changed
                    ? 'Đã cập nhật hồ sơ và email. Từ nay hãy dùng email mới để đăng nhập.'
                        . (setting('otp_register', '1') === '1'
                            ? ' Vui lòng bấm “Xác thực email / Gửi lại link xác thực” trong hồ sơ để xác thực email mới.'
                            : '')
                    : 'Đã cập nhật hồ sơ.');
                redirect('tai-khoan/ho-so');
            }
        }

        $this->render('account/profile', array(
            'title'         => 'Hồ sơ của tôi',
            // Danh sách mục còn trống, để hiện bảng nhắc ngay đầu trang
            'thieu'         => $this->m_user->thieu_thong_tin($me['id']),
            'tong_muc'      => $this->m_user->so_muc_bat_buoc(),
            'me'            => $this->m_user->find($me['id']),
            'jobs'          => $this->m_job->names(),
            'pref'          => $this->db->where('user_id', $me['id'])->get('user_preferences')->row_array(),
            'all_interests' => $this->db->order_by('name')->get('interests')->result_array(),
            'my_interests'  => array_map('intval', array_column(
                $this->db->select('interest_id')->where('user_id', $me['id'])
                    ->get('user_interests')->result_array(), 'interest_id')),
        ));
    }

    /** Quản lý album ảnh cá nhân. */
    public function photos()
    {
        $me = $this->auth->user();

        if ($this->input->method() === 'post') {
            $paths = $this->upload_gallery('photos');
            foreach ($paths as $path) {
                $this->db->insert('user_photos', array(
                    'user_id' => $me['id'],
                    'path'    => $path,
                    'status'  => 'approved',
                ));
            }
            if ($paths) {
                set_flash('success', 'Đã tải ảnh lên.');
            } else {
                set_flash('warning', 'Chưa tải được ảnh. Hãy kiểm tra định dạng và dung lượng tệp.');
            }
            redirect('tai-khoan/anh');
        }

        $this->render('account/photos', array(
            'title'  => 'Ảnh của tôi',
            'photos' => $this->db->where('user_id', $me['id'])->order_by('sort')->get('user_photos')->result_array(),
        ));
    }

    public function delete_photo($id)
    {
        $this->db->where('id', $id)->where('user_id', $this->auth->id())->delete('user_photos');
        redirect('tai-khoan/anh');
    }

    /** Danh sách tin của tôi. */
    public function posts()
    {
        $this->require_posts_enabled();
        $this->render('account/posts', array(
            'title' => 'Tin đăng của tôi',
            'posts' => $this->m_post->by_user($this->auth->id(), null, 50),
        ));
    }

    public function create_post()
    {
        $this->require_posts_enabled();
        return $this->edit_post(null);
    }

    public function edit_post($id = null)
    {
        $this->require_posts_enabled();
        $me   = $this->auth->user();
        $post = $id ? $this->m_post->find($id) : null;
        if ($id && (!$post || (int) $post['user_id'] !== (int) $me['id'])) {
            show_404();
        }

        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('title', 'Tiêu đề', 'required|min_length[10]|max_length[255]');
            $this->form_validation->set_rules('content', 'Nội dung', 'required|min_length[30]');

            if ($this->form_validation->run()) {
                $data = array(
                    'category_id'    => $this->input->post('category_id') ?: null,
                    'province_id'    => $this->input->post('province_id') ?: null,
                    'title'          => $this->input->post('title', true),
                    'content'        => $this->input->post('content'),
                    'nickname'       => $this->input->post('nickname', true),
                    'district'       => $this->input->post('district', true),
                    'intro'          => $this->input->post('intro', true),
                    'job'            => $this->input->post('job', true),
                    'wish'           => $this->input->post('wish', true),
                    'personality'    => $this->input->post('personality', true),
                    'gender'         => $this->input->post('gender'),
                    'seeking'        => $this->input->post('seeking'),
                    'age'            => $this->input->post('age') ?: null,
                    'height_cm'      => $this->input->post('height_cm') ?: null,
                    'weight_kg'      => $this->input->post('weight_kg') ?: null,
                    'marital_status' => $this->input->post('marital_status') ?: null,
                    'purpose'        => $this->input->post('purpose'),
                    'contact_type'   => $this->input->post('contact_type'),
                    'contact_value'  => $this->input->post('contact_value', true),
                );

                $cover = $this->upload_image('cover');
                if ($cover) {
                    $data['cover'] = $cover;
                }

                if ($id) {
                    // sửa tin đã duyệt thì đưa về chờ duyệt lại
                    $data['status'] = 'pending';
                    $this->m_post->update_post($id, $data);
                } else {
                    $data['user_id'] = $me['id'];
                    $id = $this->m_post->create($data);
                }

                foreach ($this->upload_gallery('images') as $i => $path) {
                    $this->db->insert('post_images', array('post_id' => $id, 'path' => $path, 'sort' => $i));
                }

                set_flash('success', 'Đã lưu tin. Tin sẽ hiển thị sau khi ban quản trị duyệt.');
                redirect('tai-khoan/tin-dang');
            }
        }

        $this->render('account/post_form', array(
            'title'      => $id ? 'Sửa tin đăng' : 'Đăng tin hẹn hò',
            'p'          => $post,
            'images'     => $id ? $this->m_post->images($id) : array(),
            'post_categories' => $this->m_category->all('post'),
        ));
    }

    public function delete_post($id)
    {
        $this->require_posts_enabled();
        $this->m_post->soft_delete($id, $this->auth->id());
        set_flash('success', 'Đã xoá tin.');
        redirect('tai-khoan/tin-dang');
    }

    /** Ai thích tôi / tôi thích ai / ghép đôi. */
    public function likes()
    {
        $me = $this->auth->user();
        $tab = (string) $this->input->get('tab');
        if (!in_array($tab, $this->m_interest_badge->tabs(), true)) $tab = 'ban-thich';
        $this->m_interest_badge->mark_seen($me['id'], $tab);
        $token = $this->session->userdata('interest_seen_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('interest_seen_token', $token);
        }
        $this->render('account/likes', array(
            'interest_seen_token' => $token,
            'interest_totals' => $this->m_interest_badge->counts($me['id'], false),
            'title'    => 'Quan tâm & ghép đôi',
            'liked_me' => $this->m_interaction->liked_me($me['id']),
            'my_likes' => $this->m_interaction->my_likes($me['id']),
            'matches'  => $this->m_interaction->matches($me['id']),
            'viewers'  => $this->m_interaction->viewers($me['id'], 12),
        ));
    }

    public function messages($conversation_id = null)
    {
        $me = $this->auth->user();
        $messages = array();
        $partner  = null;
        $can_send = false;
        $blocked_by_me = false;
        $message_action_token = '';
        $private_group_id = filter_var($this->input->get('nhom'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) ?: 0;

        // Bấm "Nhắn tin" ở trang cá nhân sẽ tới đây kèm ?to=ID:
        // mở sẵn (hoặc tạo mới) hội thoại với người đó.
        $to = (int) $this->input->get('to');
        if ($to && $to !== (int) $me['id']) {
            $error = $this->m_interaction->message_permission($me['id'], $to);
            $conv = $this->m_interaction->conversation_with($me['id'], $to);
            if ($conv) {
                redirect('messenger/' . $conv['id']);
            }
            set_flash('danger', $error ?: 'Không mở được hội thoại với người này.');
            redirect('tai-khoan/quan-tam');
        }

        if ($conversation_id) {
            $conv = $this->db->where('id', $conversation_id)->get('conversations')->row_array();
            if (!$conv || !in_array((int) $me['id'], array((int) $conv['user_low_id'], (int) $conv['user_high_id']), true)) {
                show_404();
            }
            $other_id = (int) $conv['user_low_id'] === (int) $me['id'] ? $conv['user_high_id'] : $conv['user_low_id'];
            $partner  = $this->m_user->find($other_id);
            $send_error = $this->m_interaction->message_permission($me['id'], $other_id);
            $can_send = $send_error === null;
            $messages = $this->m_interaction->messages($conversation_id, 100, $me['id']);
            $this->m_interaction->mark_read($conversation_id, $me['id']);
            $blocked_by_me = $this->db->where('user_id', (int) $me['id'])->where('blocked_id', (int) $other_id)
                ->count_all_results('blocks') > 0;
        }

        $message_action_token = $this->session->userdata('private_message_action_token');
        if (!is_string($message_action_token) || !preg_match('/^[a-f0-9]{64}$/D', $message_action_token)) {
            $message_action_token = bin2hex(random_bytes(32));
            $this->session->set_userdata('private_message_action_token', $message_action_token);
        }
        $conversations = $this->m_interaction->conversations($me['id']);
        $blocked_user_ids = array_map('intval', array_column($this->db->select('blocked_id')
            ->where('user_id', (int) $me['id'])->get('blocks')->result_array(), 'blocked_id'));
        $chat_groups = array();
        $this->load->helper('chat_group');
        if (chat_groups_enabled()) {
            $this->load->model('m_chat_group');
            $chat_groups = $this->m_chat_group->sticky($this->m_chat_group->actor());
        }
        $this->render('account/messages', array(
            'title'         => 'Tin nhắn',
            'chat_groups'   => $chat_groups,
            'conversations' => $conversations,
            'messages'      => $messages,
            'partner'       => $partner,
            'can_send'      => $can_send,
            'send_error'    => $send_error ?? '',
            'conversation_id' => $conversation_id,
            'blocked_by_me' => $blocked_by_me,
            'blocked_user_ids' => $blocked_user_ids,
            'message_action_token' => $message_action_token,
            'private_group_id' => $private_group_id,
        ));
    }

    /* ============ Ai đã thích bạn ============ */

    public function who_liked_me()
    {
        $me = $this->auth->user();
        $this->m_interest_badge->mark_seen($me['id'], 'thich-ban');
        $this->render('account/who_liked_me', array(
            'title'   => 'Ai đã thích bạn',
            'list'    => $this->m_interaction->liked_me($me['id'], 60),
            'tong'    => $this->m_interaction->liked_me_count($me['id']),
            'la_vip'  => (bool) $this->auth->is_vip(),
        ));
    }

    /** Lịch sử các gợi ý đã nhận. */
    public function daily_history()
    {
        $me = $this->auth->user();
        $this->load->model('m_daily');
        $today = $this->m_daily->today($me['id']);
        $list = $this->m_daily->history($me['id'], 60, true);
        foreach ($list as &$entry) {
            $entry['id'] = (int) $entry['match_user_id'];
            if ($entry['status'] === 'pending' && strtotime($entry['expires_at']) <= time()) {
                $entry['status'] = 'expired';
            }
        }
        unset($entry);
        $this->render('account/daily_history', array(
            'title' => 'Lịch sử gợi ý',
            'list'  => $this->m_user->home_distances($list, $me),
            'today' => $today,
        ));
    }

    /* ============ Ai đã xem hồ sơ ============ */

    public function profile_viewers()
    {
        $me = $this->auth->user();
        $this->m_interest_badge->mark_seen($me['id'], 'da-xem');
        $this->render('account/profile_viewers', array(
            'title'  => 'Ai đã xem hồ sơ bạn',
            'list'   => $this->m_interaction->viewers($me['id'], 60),
            'tong'   => $this->m_interaction->viewer_count($me['id']),
            'la_vip' => (bool) $this->auth->is_vip(),
        ));
    }

    /* ============ Chuỗi ngày hoạt động ============ */

    public function streak()
    {
        $me = $this->auth->user();
        $this->load->model('m_streak');
        $s = $this->m_streak->get($me['id']);

        if ($this->input->method() === 'post') {
            $kq = $this->input->post('mua')
                ? $this->m_streak->mua_freeze($me['id'])
                : $this->m_streak->dung_freeze($me['id']);
            set_flash($kq['ok'] ? 'success' : 'danger', $kq['message']);
            redirect('tai-khoan/chuoi');
        }

        require_once APPPATH . 'libraries/Achievements.php';
        $this->render('account/streak', array(
            'achievements' => Achievements::sync($this->db, $me['id']),
            'title'     => 'Chuỗi hoạt động',
            's'         => $s,
            'badges'    => $this->m_streak->badges($me['id']),
            'ke_tiep'   => $this->m_streak->moc_ke_tiep((int) $s['current_streak']),
            'boost'     => $this->m_streak->boost($me['id']),
            'tat_ca_moc' => M_streak::MOC,
        ));
    }

    /** Mốc hồ sơ, nhiệm vụ Clubs, liên kết mời bạn và bảng vinh danh tuần. */
    public function missions()
    {
        $me = $this->auth->user();
        require_once APPPATH . 'libraries/Rewards.php';
        $this->load->helper('chat_group');
        $rewards = Rewards::run($this->db, $me['id']);
        $token = $this->session->userdata('mission_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('mission_token', $token);
        }
        $this->render('account/missions', array(
            'title'       => 'Nhiệm vụ nhận xu',
            'mission_token' => $token,
            'rewards'     => $rewards,
            'leaderboard' => chat_groups_enabled() ? Rewards::leaderboard($this->db) : array(),
            'invite_url'  => site_url('moi-ban/' . $me['uuid']),
        ));
    }

    /** POST: bấm Nhận xu của một nhiệm vụ đã xong. */
    public function claim_mission()
    {
        $token = $this->session->userdata('mission_token');
        $given = $this->input->post('mission_token');
        if ($this->input->method() !== 'post' || !is_string($token) || !is_string($given) || !hash_equals($token, $given)) {
            return $this->json(array('ok' => false, 'message' => 'Phiên đã thay đổi. Hãy tải lại trang.'), 403);
        }
        require_once APPPATH . 'libraries/Rewards.php';
        try {
            $result = Rewards::claim($this->db, $this->auth->id(), $this->input->post('code'));
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            return $this->json(array('ok' => false, 'message' => $e->getMessage()), $code >= 400 && $code < 600 ? $code : 500);
        }
        if (super_admin_unlimited($this->auth->user(), 'coins')) $result['balance'] = null;   // xu không giới hạn
        return $this->json(array('ok' => true) + $result);
    }

    /** Kho quà, cửa hàng và lịch sử tặng. ?to=ID: chọn sẵn người nhận. */
    public function gifts()
    {
        $me = $this->auth->user();
        $this->load->model('m_gift');
        if (!$this->m_gift->ready()) {   // chưa chạy database/update.php
            set_flash('info', 'Tính năng quà tặng đang được chuẩn bị.');
            redirect('tai-khoan');
            return;
        }
        $token = $this->session->userdata('gift_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('gift_token', $token);
        }
        $receiver = null;
        if ($to = (int) $this->input->get('to')) {
            $error = $this->m_interaction->message_permission($me['id'], $to);
            if ($error === null) $receiver = $this->m_user->find($to);
            else set_flash('warning', 'Hiện không thể tặng quà cho người này.');
        }
        $people = array();
        foreach ($receiver ? array() : $this->m_interaction->conversations($me['id']) as $c) {
            if ($this->m_interaction->message_permission($me['id'], $c['other_id']) === null) $people[] = array('id' => (int) $c['other_id'], 'name' => display_name($c));
        }
        $this->render('account/gifts', array(
            'title'           => 'Quà tặng',
            'gift_token'      => $token,
            'catalog'         => $this->m_gift->catalog(),
            'inventory'       => $this->m_gift->inventory($me['id']),
            'receiver'        => $receiver,
            'people'          => $people,
            'received'        => $this->m_gift->history($me['id'], 'receiver'),
            'received_totals' => $this->m_gift->received_totals($me['id']),
            'sent'            => $this->m_gift->history($me['id'], 'sender'),
        ));
    }

    public function buy_gift()
    {
        return $this->gift_action(function ($me) {
            $gift = $this->m_gift->buy($me['id'], $this->input->post('code'), $this->input->post('quantity'), $this->input->post('price'), $this->input->post('request_key'));
            return 'Đã thêm ' . $gift['icon'] . ' ' . $gift['name'] . ' vào kho quà.';
        }, true);
    }

    public function sell_gift()
    {
        return $this->gift_action(function ($me) {
            $gift = $this->m_gift->sell($me['id'], $this->input->post('code'), $this->input->post('quantity'), $this->input->post('coins'), $this->input->post('request_key'));
            return 'Đã bán ' . $gift['icon'] . ' ' . $gift['name'] . ', ví nhận ' . number_format($gift['coins'], 0, ',', '.') . ' xu.';
        }, false);
    }

    /** Điều kiện, yêu cầu cấp quyền và tạo phòng livestream. */
    public function livestream()
    {
        $this->load->model('m_live');
        if (!$this->m_live->ready()) { show_404(); return; }
        $me = $this->auth->user();
        $token = $this->session->userdata('live_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('live_token', $token);
        }
        if ($this->input->method() === 'post') {
            $given = $this->input->post('live_token');
            $to = 'tai-khoan/livestream';
            try {
                if (!is_string($given) || !hash_equals($token, $given)) throw new RuntimeException('Phiên đã thay đổi. Hãy thử lại.');
                if ($this->input->post('do') === 'request') {
                    $this->m_live->request($me);
                    set_flash('success', 'Đã gửi yêu cầu. Bạn sẽ nhận thông báo khi được duyệt.');
                } else {
                    $cover = $this->upload_image('cover');
                    if (!$cover && !empty($_FILES['cover']['name'])) throw new RuntimeException('Không tải được ảnh bìa. Hãy chọn ảnh JPG, PNG hoặc WebP dưới 5 MB.');
                    $to = 'live/' . $this->m_live->create($me, $this->input->post('title'), $cover);
                }
            } catch (RuntimeException $e) { set_flash('danger', $e->getMessage()); }
            redirect($to);
            return;
        }
        $this->m_live->sweep();
        $this->render('account/livestream', array(
            'title'        => 'Livestream của tôi',
            'live_token'   => $token,
            'allowed'      => $this->m_live->can_go_live($me),
            'permission'   => $this->m_live->permission($me['id']),
            'requirements' => $this->m_live->requirements($me),
            'open'         => $this->db->where('user_id', $me['id'])->where('status', 'live')->get('live_sessions')->row_array(),
            'history'      => $this->m_live->history($me['id']),
        ));
    }

    public function send_gift()
    {
        return $this->gift_action(function ($me) {
            if (!$this->auth->da_xac_thuc()) throw new RuntimeException('Bạn cần xác thực email trước khi tặng quà.', 403);
            $gift = $this->m_gift->send($me['id'], (int) $this->input->post('to'), $this->input->post('code'), $this->input->post('note'), $this->input->post('request_key'));
            return 'Đã tặng ' . $gift['icon'] . ' ' . $gift['name'] . '. Người nhận sẽ thấy trong thông báo.';
        }, false);
    }

    private function gift_action($run, $keep_receiver)
    {
        $this->load->model('m_gift');
        if ($this->input->method() !== 'post' || !$this->m_gift->ready()) { show_404(); return; }
        $token = $this->session->userdata('gift_token');
        $given = $this->input->post('gift_token');
        $ok = false;
        if (!is_string($token) || $token === '' || !is_string($given) || !hash_equals($token, $given)) {
            set_flash('danger', 'Phiên đã thay đổi. Hãy thử lại.');
        } else {
            try { set_flash('success', $run($this->auth->user())); $ok = true; }
            catch (RuntimeException $e) { set_flash('danger', $e->getMessage()); }
        }
        $to = (int) $this->input->post('to');
        redirect('tai-khoan/qua-tang' . ($to && ($keep_receiver || !$ok) ? '?to=' . $to : ''));
    }

    /** Trang cài đặt email: bật/tắt từng loại và chọn tần suất gợi ý. */
    public function email_prefs()
    {
        $me = $this->auth->user();
        $this->load->model('m_email');

        if ($this->input->method() === 'post') {
            if ($this->input->post('huy_tat_ca')) {
                $this->m_email->unsubscribe_all($me['id']);
                set_flash('success', 'Đã huỷ nhận toàn bộ email.');
                redirect('tai-khoan/email');
            }

            $this->m_email->save_prefs($me['id'], array(
                'new_message'      => (int) (bool) $this->input->post('new_message'),
                'notification'     => (int) (bool) $this->input->post('notification'),
                'match_suggest'    => (int) (bool) $this->input->post('match_suggest'),
                're_engage'        => (int) (bool) $this->input->post('re_engage'),
                // Tần suất chung của email gợi ý và nhắc quay lại.
                'match_every_days' => in_array((int) $this->input->post('match_every_days'), array(1, 2, 3, 7), true)
                    ? (int) $this->input->post('match_every_days') : 2,
                'disabled_at'      => null,
            ));
            set_flash('success', 'Đã lưu cài đặt email.');
            redirect('tai-khoan/email');
        }

        $this->render('account/email_prefs', array(
            'title' => 'Cài đặt email',
            'p'     => $this->m_email->prefs($me['id']),
        ));
    }

    public function notifications()
    {
        $me = $this->auth->user();
        $list = $this->m_notification->for_user($me['id']);
        $this->m_notification->mark_all_read($me['id']);

        $this->render('account/notifications', array(
            'title'         => 'Thông báo',
            'notifications' => $list,
        ));
    }

    /** Ví xu, gói VIP và lịch sử đơn. */
    public function wallet()
    {
        $me = $this->auth->user();

        if ($this->input->method() === 'post') {
            $order = $this->m_billing->create_order($me['id'], $this->input->post('package_id'), $this->input->post('method'));
            if ($order) {
                set_flash('info', 'Đã tạo đơn ' . $order['code'] . '. Vui lòng chuyển khoản với nội dung là mã đơn, '
                    . 'hệ thống sẽ cộng xu/VIP sau khi xác nhận.');
            } else {
                set_flash('danger', 'Gói không hợp lệ.');
            }
            redirect('tai-khoan/nap-xu');
        }

        $this->render('account/wallet', array(
            'title'    => 'Nạp xu / VIP',
            'me'       => $this->m_user->find($me['id']),
            'packages' => $this->m_billing->packages(),
            'orders'   => $this->m_billing->orders_of($me['id']),
            'coins'    => $this->m_billing->coin_history($me['id']),
        ));
    }

    public function password()
    {
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('current', 'Mật khẩu hiện tại', 'required');
            $this->form_validation->set_rules('password', 'Mật khẩu mới', 'required|min_length[6]');
            $this->form_validation->set_rules('password_confirm', 'Xác nhận', 'required|matches[password]');

            if ($this->form_validation->run()) {
                $me = $this->auth->user();
                if (!password_verify($this->input->post('current'), $me['password_hash'])) {
                    set_flash('danger', 'Mật khẩu hiện tại không đúng.');
                } else {
                    $this->m_user->change_password($me['id'], $this->input->post('password'));
                    set_flash('success', 'Đã đổi mật khẩu.');
                    redirect('tai-khoan');
                }
            }
        }

        $this->render('account/password', array('title' => 'Đổi mật khẩu'));
    }

    /* ------------------------- Tải ảnh ------------------------- */

    private function upload_config()
    {
        $dir = FCPATH . 'uploads/' . date('Y/m');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return array(
            'upload_path'   => $dir,
            'allowed_types' => 'jpg|jpeg|png|webp|gif',
            'max_size'      => 5120,
            'encrypt_name'  => true,
        );
    }

    /**
     * Bước "Bắt đầu" ngay sau đăng ký: ba việc nhỏ (thêm ảnh, chọn khu vực,
     * viết một câu giới thiệu), việc nào làm cũng được, có nút "Bỏ qua, để sau".
     * Thay cho cơ chế cũ bắt khai đủ hồ sơ mới cho đi tiếp.
     */
    public function onboarding()
    {
        $me = $this->m_user->find($this->auth->id());

        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('bio', 'Giới thiệu bản thân', 'trim|max_length[500]');
            $this->form_validation->set_rules('province_id', 'Khu vực', 'integer');

            if ($this->form_validation->run()) {
                $data = array();
                $avatar = $this->upload_image('avatar');
                if ($avatar) {
                    $data['avatar'] = $avatar;
                }
                $tinh = (int) $this->input->post('province_id');
                if ($tinh > 0 && $this->m_province->find($tinh)) {
                    $data['province_id'] = $tinh;
                }
                $bio = trim((string) $this->input->post('bio', true));
                if ($bio !== '') {
                    $data['bio'] = $bio;
                }

                if ($data) {
                    $this->m_user->update_profile($me['id'], $data);
                }
                // upload_image() tự đặt flash khi ảnh lỗi — giữ người dùng ở lại sửa
                if (!empty($_FILES['avatar']['name']) && !$avatar) {
                    redirect('tai-khoan/bat-dau');
                }
                if ($this->m_user->thieu_thong_tin($me['id'])) {
                    set_flash('success', 'Đã lưu! Còn vài bước nữa là hồ sơ hiện với mọi người — làm tiếp lúc nào cũng được.');
                } else {
                    set_flash('success', 'Tuyệt! Hồ sơ của bạn đã hiển thị với mọi người.');
                }
                redirect('tai-khoan');
            }
        }

        $this->render('account/onboarding', array(
            'title' => 'Bắt đầu',
            'me'    => $me,
        ));
    }

    private function upload_image($field)
    {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }
        $this->load->library('upload');
        $this->upload->initialize($this->upload_config());
        if (!$this->upload->do_upload($field)) {
            set_flash('warning', strip_tags($this->upload->display_errors()));
            return null;
        }
        $data = $this->upload->data();
        return 'uploads/' . date('Y/m') . '/' . $data['file_name'];
    }

    private function upload_gallery($field)
    {
        if (empty($_FILES[$field]['name'][0])) {
            return array();
        }
        $this->load->library('upload', $this->upload_config());
        $paths = array();
        for ($i = 0; $i < count($_FILES[$field]['name']); $i++) {
            $_FILES['single'] = array(
                'name'     => $_FILES[$field]['name'][$i],
                'type'     => $_FILES[$field]['type'][$i],
                'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                'error'    => $_FILES[$field]['error'][$i],
                'size'     => $_FILES[$field]['size'][$i],
            );
            if ($this->upload->do_upload('single')) {
                $data = $this->upload->data();
                $paths[] = 'uploads/' . date('Y/m') . '/' . $data['file_name'];
            }
        }
        return $paths;
    }
}
