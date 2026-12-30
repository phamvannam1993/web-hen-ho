<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('m_user', 'm_interaction', 'm_daily'));
    }

    public function index()
    {
        $data = array(
            'allow_index'    => true,
            // Tiêu đề riêng cho trang chủ, sửa được ở Quản trị -> Cấu hình
            'meta_title'     => 'Saigon Cupid - Cộng đồng tìm kiếm đối tượng hẹn hò và bạn bè',
            'stats'          => $this->m_user->stats(),
            // Con số cho dải thống kê cuối trang
            'couple_count'   => (int) $this->db->count_all('matches'),
            'province_count' => count($this->data['provinces']),
            'liked_me'       => array(),
            'liked_me_total' => 0,
            'daily'          => null,
            'suggestions'    => array(),
            'matched_ids'    => array(),
        );

        // Người đã đăng nhập thấy thêm hai khối riêng: ai đã thích mình và
        // gợi ý ghép đôi tính theo hồ sơ của chính họ.
        if ($this->auth->check()) {
            $me = $this->auth->user();
            // Gợi ý hôm nay: chưa có thì chốt luôn, để người mới đăng ký cũng
            // thấy ngay trong ngày đầu chứ không phải chờ tới 8h sáng mai.
            $data['daily']          = $this->m_daily->today($me['id']) ?: $this->m_daily->tao_cho($me['id']);
            $data['suggestions']    = $this->m_user->suggestions($me, 10);
            $data['liked_me']       = $this->m_interaction->liked_me($me['id'], 5);
            $data['liked_me_total'] = $this->m_interaction->liked_me_count($me['id']);

            // Đánh dấu ai trong danh sách gợi ý đã ghép đôi với mình, để đổi
            // nút "Thả tim" thành "Nhắn tin". Lấy một lần rồi tra bằng mảng,
            // thay vì hỏi cơ sở dữ liệu cho từng dòng.
            foreach ($this->m_interaction->matches($me['id'], 200) as $u) {
                $data['matched_ids'][] = (int) $u['id'];
            }
        }

        // Khách cũng xem được các hồ sơ công khai qua bộ lọc hiện có.
        $data['mobile_members'] = $this->auth->check()
            ? $this->m_user->suggestions($me, 21)
            : $this->m_user->search(array('sort' => 'active'), 21);
        $data['mobile_members_has_more'] = count($data['mobile_members']) > 20;
        $data['mobile_members'] = array_slice($data['mobile_members'], 0, 20);
        $data['mobile_members'] = $this->m_user->home_distances($data['mobile_members'], $me ?? null, $this->session->userdata('dating_guest_location'));

        // Tạm ẩn bảng vinh danh trên trang chủ. Bỏ dấu // ở dòng dưới để hiện lại.
        // $data['leaderboard'] = $this->leaderboard();
        $this->render('home/index', $data);
    }

    /** Bảng vinh danh tuần, giữ lại 2 phút vì trang chủ được mở nhiều nhất. */
    private function leaderboard()
    {
        if (!chat_groups_enabled()) return array();
        $this->load->driver('cache', array('adapter' => 'file'));
        $key = 'home_leaderboard_' . md5($this->db->database . base_url() . date('o-W'));
        $rows = $this->cache->get($key);
        if (is_array($rows)) return $rows;
        require_once APPPATH . 'libraries/Rewards.php';
        $rows = Rewards::leaderboard($this->db);
        $this->cache->save($key, $rows, 120);
        return $rows;
    }

    public function explore()
    {
        $this->render('home/explore', array(
            'title' => 'Khám phá',
            'meta_desc' => 'Khám phá ghép đôi, trò chuyện ẩn danh và những người thích bạn trên Saigon Cupid.',
            'bare' => true,
        ));
    }

    public function not_found()
    {
        $this->output->set_status_header(404);
        $this->render('errors/not_found', array('title' => 'Không tìm thấy trang'));
    }
}
