<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends Admin_Controller
{
    /** Các khoá cấu hình được phép sửa, kèm nhãn và nhóm. */
    private $fields = array(
        'general'    => array(
            'site_name'   => 'Tên website',
            'site_slogan' => 'Khẩu hiệu (hiển thị ở đầu trang)',
            'site_desc'   => 'Mô tả website (SEO)',
        ),
        'seo'        => array(
            'home_title'   => 'Tiêu đề trang chủ (thẻ title)',
            'site_noindex' => 'Chặn Google lập chỉ mục (1 = chặn, 0 = cho phép)',
        ),
        'contact'    => array(
            'hotline'       => 'Hotline',
            'contact_email' => 'Email hỗ trợ',
            'zalo'          => 'Zalo',
        ),
        'company'    => array(
            'company_name' => 'Tên công ty (hiển thị cuối trang)',
            'tax_code'     => 'Mã số thuế',
            'address'      => 'Địa chỉ',
        ),
        'social'     => array(
            'facebook_url'  => 'Facebook',
            'youtube_url'   => 'YouTube',
            'tiktok_url'    => 'TikTok',
            'instagram_url' => 'Instagram',
        ),
        'moderation' => array(
            'auto_approve_user' => 'Tự động kích hoạt thành viên mới (1/0)',
            'auto_approve_post' => 'Tự động duyệt tin đăng (1/0)',
            'post_expire_days'  => 'Số ngày tin hết hạn',
            'enable_posts'      => 'Bật tính năng đăng tin hẹn hò (1 = bật, 0 = tắt)',
            'show_app_install'  => 'Hiện lời mời tải ứng dụng điện thoại (1 = hiện, 0 = ẩn)',
            'only_online'       => 'Chỉ hiện thành viên đang online ở các trang danh sách (1/0)',
        ),
        'security'   => array(
            'otp_register' => 'Bắt xác thực email (bấm link trong thư) mới được thả tim / nhắn tin (1 = bật, 0 = tắt)',
        ),
        'coin'       => array(
            'unlock_cost'       => 'Xu để mở liên hệ',
            'signup_bonus_coin' => 'Xu tặng khi đăng ký',
            'gift_sell_percent' => '% xu nhận lại khi thành viên bán quà (0–100, để trống = 100)',
        ),
        'payment'    => array(
            'bank_info' => 'Thông tin chuyển khoản',
        ),
    );

    public function reminders()
    {
        require_once APPPATH.'libraries/Inbox_guide.php';
        $token = $this->session->userdata('guide_token');
        if (!$token) {
            $token = bin2hex(random_bytes(24));
            $this->session->set_userdata('guide_token',$token);
        }
        $config = Inbox_guide::read($this->data['settings']['inbox_guide'] ?? '');
        if ($this->input->method() === 'post') {
            if (!hash_equals($token,(string)$this->input->post('token'))) return show_error('Phiên đã hết hạn. Hãy tải lại trang.',403);
            try {
                $config = Inbox_guide::validate($this->input->post());
                $this->m_setting->set('inbox_guide',json_encode($config,JSON_UNESCAPED_UNICODE),'general');
                $this->log_action('update_inbox_guide','settings');
                set_flash('success','Đã lưu lịch và nội dung nhắc qua tin nhắn.');
            } catch (InvalidArgumentException $error) {
                set_flash('danger',$error->getMessage());
            }
            return redirect('admin/settings/reminders');
        }
        $this->render('admin/settings/reminders',array('title'=>'Bot hướng dẫn thành viên','guide'=>$config,'token'=>$token));
    }

    public function index()
    {
        if ($this->input->method() === 'post') {
            if ($this->input->post('site_name') === null) {
                set_flash('danger', 'Dữ liệu không hợp lệ hoặc tệp tải lên quá lớn. Cấu hình chưa được lưu.');
                return redirect('admin/settings');
            }

            $banner_image = null;
            if (isset($_FILES['home_banner']['error']) && $_FILES['home_banner']['error'] !== UPLOAD_ERR_NO_FILE) {
                $dir = FCPATH . 'uploads/banners';
                if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
                    set_flash('danger', 'Không tạo được thư mục lưu banner.');
                    return redirect('admin/settings');
                }
                $this->load->library('upload', array(
                    'upload_path' => $dir,
                    'allowed_types' => 'jpg|jpeg|png|webp|gif',
                    'max_size' => 5120,
                    'encrypt_name' => true,
                ));
                if (!$this->upload->do_upload('home_banner')) {
                    set_flash('danger', 'Không tải được banner: ' . strip_tags($this->upload->display_errors('', '')));
                    return redirect('admin/settings');
                }
                $upload = $this->upload->data();
                $banner_image = 'uploads/banners/' . $upload['file_name'];
            }

            foreach ($this->fields as $group => $keys) {
                foreach ($keys as $key => $label) {
                    $this->m_setting->set($key, $this->input->post($key, true), $group);
                }
            }
            if ($banner_image !== null) {
                $this->m_setting->set('home_banner_image', $banner_image, 'home_banner');
            }
            $this->write_robots();
            $this->log_action('update_settings', 'settings', null);
            set_flash('success', 'Đã lưu cấu hình.');
            redirect('admin/settings');
        }

        $this->render('admin/settings/index', array(
            'title'  => 'Cấu hình hệ thống',
            'fields' => $this->fields,
            'values' => $this->m_setting->all(),
        ));
    }

    /**
     * Ghi file robots.txt tĩnh ở thư mục gốc.
     *
     * Vẫn có controller Robots sinh động, nhưng file tĩnh chắc chắn hoạt động
     * trên mọi máy chủ kể cả khi rewrite chưa cấu hình đúng.
     */
    private function write_robots()
    {
        $noindex = $this->input->post('site_noindex', true) === '1';
        @file_put_contents(FCPATH . 'robots.txt', robots_content($noindex));
    }

    /** Nhật ký thao tác quản trị. */
    public function logs()
    {
        $this->render('admin/settings/logs', array(
            'title' => 'Nhật ký quản trị',
            'logs'  => $this->db->select('l.*, u.display_name')
                ->from('admin_logs l')->join('users u', 'u.id = l.admin_id', 'left')
                ->order_by('l.id', 'DESC')->limit(200)->get()->result_array(),
        ));
    }
}
