<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Trang Hẹn hò: gom hồ sơ theo nhu cầu tìm kiếm, chia thành các tab con
 * /hen-ho, /hen-ho/nam, /hen-ho/nu, /hen-ho/gay, /hen-ho/les.
 *
 * Khách chưa đăng nhập vẫn xem được danh sách, chỉ khi thích hoặc nhắn tin
 * mới cần đăng nhập.
 */
class Dating extends MY_Controller
{
    private $per_page = 10;

    /**
     * Cấu hình từng tab: nhãn hiển thị, bộ lọc áp dụng, và phần thẻ tiêu đề
     * cùng mô tả dành cho công cụ tìm kiếm.
     */
    private function tabs()
    {
        $site = $this->data['settings']['site_name'] ?? 'Saigon Cupid';

        return array(
            '' => array(
                'label'   => 'Tất cả',
                'filters' => array(),
                'title'   => 'Cộng đồng tìm kiếm đối tượng hẹn hò nghiêm túc',
                'desc'    => 'Cộng đồng hẹn hò và kết đôi uy tín. Tìm bạn đời, bạn gái, bạn trai '
                           . 'nghiêm túc, ly hôn hay Việt kiều nhanh chóng. Đăng ký kết nối an toàn ngay!',
                'heading' => 'Cộng đồng tìm kiếm đối tượng hẹn hò và bạn bè',
            ),
            'nam' => array(
                'label'   => 'Tìm bạn trai',
                'filters' => array('gender' => 'male'),
                'title'   => 'Tìm Bạn Trai Hẹn Hò Nghiêm Túc',
                'desc'    => 'Danh sách bạn trai độc thân đang tìm người yêu nghiêm túc. '
                           . 'Xem hồ sơ, kết nối và trò chuyện an toàn ngay hôm nay.',
                'heading' => 'Tìm bạn trai hẹn hò nghiêm túc',
            ),
            'nu' => array(
                'label'   => 'Tìm bạn gái',
                'filters' => array('gender' => 'female'),
                'title'   => 'Tìm Bạn Gái Hẹn Hò Nghiêm Túc',
                'desc'    => 'Danh sách bạn gái độc thân đang tìm người yêu nghiêm túc. '
                           . 'Xem hồ sơ, kết nối và trò chuyện an toàn ngay hôm nay.',
                'heading' => 'Tìm bạn gái hẹn hò nghiêm túc',
            ),
            'gay' => array(
                'label'   => 'Gay',
                'filters' => array('gender' => 'male', 'seeking' => 'male'),
                'title'   => 'Tìm Bạn Gay Hẹn Hò Nghiêm Túc',
                'desc'    => 'Cộng đồng hẹn hò dành cho người đồng tính nam, kết bạn và '
                           . 'tìm mối quan hệ nghiêm túc trong môi trường tôn trọng, an toàn.',
                'heading' => 'Tìm bạn gay hẹn hò nghiêm túc',
            ),
            'les' => array(
                'label'   => 'Les',
                'filters' => array('gender' => 'female', 'seeking' => 'female'),
                'title'   => 'Tìm Bạn Les Hẹn Hò Nghiêm Túc',
                'desc'    => 'Cộng đồng hẹn hò dành cho người đồng tính nữ, kết bạn và '
                           . 'tìm mối quan hệ nghiêm túc trong môi trường tôn trọng, an toàn.',
                'heading' => 'Tìm bạn les hẹn hò nghiêm túc',
            ),
        );
    }

    public function __construct()
    {
        parent::__construct();
        $this->load->model('m_user');
    }

    public function index($tab = '', $page = 1)
    {
        return $this->show_discovery($tab, $page);
    }

    public function members($page = 1)
    {
        $page = max(1, (int) $page);
        $query = http_build_query((array) $this->input->get());
        return redirect('hen-ho' . ($page > 1 ? '/trang/' . $page : '')
            . ($query !== '' ? '?' . $query : ''), 'location', 301);
    }

    private function show_discovery($tab, $page, $directory_mode = false)
    {
        $tabs = $this->tabs();
        if ($directory_mode) {
            $tabs['']['title'] = 'Thành viên';
            $tabs['']['heading'] = 'Khám phá các thành viên';
            $tabs['']['desc'] = 'Tìm kiếm thành viên theo khu vực, độ tuổi và những tiêu chí phù hợp với bạn.';
        }
        if (!array_key_exists($tab, $tabs)) {
            show_404();
        }
        $current = $tabs[$tab];

        // Sắp xếp: mới tham gia / vừa online / đã xác thực
        $sort = $this->input->get('sort');
        $allowed_sorts = $directory_mode ? array('nearby', 'new', 'active', 'verified', 'vip', 'listened') : array('nearby', 'new', 'active', 'verified');
        if (!in_array($sort, $allowed_sorts, true)) {
            $sort = 'nearby';
        }

        $origin = null;
        $me = $this->data['user'];
        $origin_province = (int) $this->input->get('origin_province');
        if ((int) $this->input->get('province_id')) $origin_province = (int) $this->input->get('province_id');
        if (!$origin_province) $origin_province = (int) ($me['province_id'] ?? 0);
        if (!$origin_province) $origin_province = (int) $this->input->get('province_id');
            if ($this->m_user->location_ready() && $me && !empty($me['location_updated_at'])
                && strtotime($me['location_updated_at']) >= time() - 30 * 86400
                && is_numeric($me['lat']) && is_numeric($me['lng'])
                && abs($me['lat']) <= 90 && abs($me['lng']) <= 180) {
                $origin = array('lat' => $me['lat'], 'lng' => $me['lng'], 'real' => true, 'province_id' => (int) ($me['province_id'] ?? 0));
            } else {
                foreach ($this->data['provinces'] as $province) {
                    $coordinates = $this->m_user->province_coordinates($province);
                    if ((int) $province['id'] === $origin_province && $coordinates) {
                        $origin = array('lat' => $coordinates[0], 'lng' => $coordinates[1], 'real' => false, 'province_id' => $origin_province);
                        break;
                    }
                }
            }
        $distance_max = (int) $this->input->get('distance_max');
        $guest_location = $this->session->userdata('dating_guest_location');
        if (!$me && is_array($guest_location) && ($guest_location['updated_at'] ?? 0) >= time() - 86400) {
            $origin = array('lat' => $guest_location['lat'], 'lng' => $guest_location['lng'], 'real' => true);
        }
        if (!in_array($distance_max, array(5, 10, 25, 50, 100, 200, 500), true)) $distance_max = 0;
        $filters = array_merge($current['filters'], array('sort' => $sort, 'distance_origin' => $origin, 'distance_max' => $distance_max));
        if (!$directory_mode) $filters['exclude_passed'] = true;
        $gender = $this->input->get('gender');
        if ($gender === '' || in_array($gender, array('male', 'female', 'other'), true)) {
            // A submitted selection replaces the tab's default, including "all".
            unset($filters['gender'], $filters['seeking']);
            if ($gender !== '') $filters['gender'] = $gender;
        }
        $marital = $this->input->get('marital');
        if (in_array($marital, array('doc_than', 'ly_hon', 'goa', 'phuc_tap'), true)) $filters['marital'] = $marital;
        foreach (array('age_min', 'age_max') as $key) {
            $age = (int) $this->input->get($key);
            if ($age >= 18 && $age <= 80) $filters[$key] = $age;
        }
        if (isset($filters['age_min'], $filters['age_max']) && $filters['age_min'] > $filters['age_max']) {
            list($filters['age_min'], $filters['age_max']) = array($filters['age_max'], $filters['age_min']);
        }
        $keyword = $this->input->get('q');
        if (is_string($keyword)) $filters['keyword'] = mb_substr(trim($keyword), 0, 100);
        // Keep existing directory filter links working with the shared presentation.
        if ($directory_mode) {
            foreach (array('height_min','height_max','education','smoking','drinking','online','vip','has_children') as $key) {
                $value = $this->input->get($key);
                if (is_scalar($value) && (string)$value !== '') $filters[$key] = $value;
            }
            $interests = $this->input->get('interests');
            if (is_array($interests)) $filters['interests'] = array_values(array_filter(array_map('intval', $interests), function ($id) { return $id > 0; }));
        }
        $token = $this->session->userdata('dating_location_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('dating_location_token', $token);
        }
        if ($this->input->get('province_id')) {
            $filters['province_id'] = $this->input->get('province_id');
        }

        // Thời điểm lưu vị trí đang dùng; null khi chưa chia sẻ và chỉ ước tính theo tỉnh.
        $location_at = null;
        if (!empty($origin['real'])) {
            $location_at = $me ? $me['location_updated_at'] : date('Y-m-d H:i:s', $guest_location['updated_at']);
        }
        // Số tiêu chí đang bật trong khung tìm kiếm thu gọn, để báo cho người dùng biết.
        $filter_count = ($sort !== 'nearby' ? 1 : 0) + (($filters['keyword'] ?? '') !== '' ? 1 : 0);
        foreach (array('gender', 'distance_max', 'province_id', 'age_min', 'age_max', 'marital') as $key) {
            if (!empty($filters[$key])) $filter_count++;
        }

        $page  = max(1, (int) $page);
        $total = $this->m_user->count_search($filters);
        $base  = $directory_mode ? 'thanh-vien' : 'hen-ho' . ($tab ? '/' . $tab : '');

        $this->render_member_list('dating/index', $page, array(
            'allow_index'    => true,
            'directory_mode' => $directory_mode,
            'title'      => $current['title'],
            'meta_desc'  => $current['desc'],
            'heading'    => $current['heading'],
            'filters'    => $filters,
            'tabs'       => $tabs,
            'tab'        => $tab,
            'sort'       => $sort,
            'distance_origin' => $origin,
            'origin_province' => $origin_province,
            'distance_max' => $distance_max,
            'location_token' => $token,
            'location_at' => $location_at,
            'filter_count' => $filter_count,
            'members'    => $this->m_user->search($filters, $this->per_page, ($page - 1) * $this->per_page),
            'total'      => $total,
            'base_url'   => $base,
            'pagination' => pagination_links($base, $page, $total, $this->per_page, $this->input->get()),
        ));
    }

    public function register()
    {
        $token = $this->session->userdata('dating_request_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('dating_request_token', $token);
        }
        $user = $this->data['user'];
        $fields = array('name' => $user['display_name'] ?? '', 'phone' => $user['phone'] ?? '',
            'age' => '', 'gender' => '', 'location' => '', 'wishes' => '');
        $genders = array('Nam', 'Nữ', 'Khác');
        $error = '';
        if ($this->input->method() === 'post') {
            $given = $this->input->post('token');
            if (!is_string($given) || !hash_equals($token, $given)) {
                show_error('Phiên đã hết hạn. Vui lòng tải lại trang đăng ký.', 403);
                return;
            }
            foreach ($fields as $key => $value) {
                $input = $this->input->post($key);
                $fields[$key] = is_string($input) ? trim($input) : '';
            }
            $phone = preg_replace('/[\s().-]+/', '', $fields['phone']);
            $phone = preg_replace('/^\+84/', '0', $phone);
            if (in_array('', $fields, true) || !in_array($fields['gender'], $genders, true)) {
                $error = 'Vui lòng điền đầy đủ thông tin.';
            } elseif (!preg_match('/^\+?[0-9]{9,15}$/D', $phone)) {
                $error = 'Vui lòng kiểm tra lại số điện thoại.';
            } elseif (!ctype_digit($fields['age']) || $fields['age'] < 18 || $fields['age'] > 120) {
                $error = 'Tuổi phải từ 18 đến 120.';
            } elseif (mb_strlen($fields['name']) > 100 || mb_strlen($fields['location']) > 100
                || mb_strlen($fields['wishes']) > 2000) {
                $error = 'Tên và nơi ở tối đa 100 ký tự, mong muốn tối đa 2.000 ký tự.';
            } elseif ($this->input->post('consent') !== '1') {
                $error = 'Bạn cần đồng ý để ban quản trị liên hệ hỗ trợ.';
            } elseif ($this->session->userdata('dating_sent_at') > time() - 60) {
                $error = 'Bạn vừa gửi đăng ký. Vui lòng chờ một phút trước khi gửi lại.';
            } else {
                $fields['phone'] = $phone;
                $fields['user_id'] = $this->auth->id();
                if ($this->db->insert('dating_requests', $fields)) {
                    $this->session->unset_userdata('dating_request_token');
                    $this->session->set_userdata('dating_sent_at', time());
                    $this->session->set_flashdata('dating_sent', true);
                    redirect('form-hen-ho');
                    return;
                }
                $error = 'Chưa lưu được đăng ký. Vui lòng thử lại sau.';
            }
        }
        $this->render('dating/register', compact('fields', 'genders', 'error', 'token') + array(
            'title' => 'Đăng ký hẹn hò',
            'sent' => $this->session->flashdata('dating_sent'),
        ));
    }

    public function location()
    {
        $this->output->set_header('Cache-Control: private, no-store');
        if ($this->input->method() !== 'post') return $this->json(array('ok' => false), 405);
        $token = $this->input->post('location_token');
        $expected = $this->session->userdata('dating_location_token');
        if (!is_string($token) || !$expected || !hash_equals($expected, $token)) return $this->json(array('ok' => false), 403);
        if ($this->input->post('clear') === '1') return $this->clear_location();
        $lat = $this->input->post('lat');
        $lng = $this->input->post('lng');
        if (!is_numeric($lat) || !is_numeric($lng) || !is_finite((float) $lat) || !is_finite((float) $lng)
            || abs((float) $lat) > 90 || abs((float) $lng) > 180) return $this->json(array('ok' => false), 422);
        if (!$this->auth->check()) {
            $this->session->set_userdata('dating_guest_location', array('lat' => (float) $lat, 'lng' => (float) $lng, 'updated_at' => time()));
            return $this->json(array('ok' => true));
        }
        if (!$this->m_user->location_ready()) return $this->json(array('ok' => false), 503);
        $saved = $this->db->where('id', $this->auth->id())->update('users', array(
            'lat' => (float) $lat, 'lng' => (float) $lng, 'location_updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->json(array('ok' => (bool) $saved), $saved ? 200 : 500);
    }

    /** Ngừng chia sẻ vị trí: xoá hẳn toạ độ đã lưu của chính người đang bấm. */
    private function clear_location()
    {
        $this->session->unset_userdata('dating_guest_location');
        if (!$this->auth->check() || !$this->m_user->location_ready()) return $this->json(array('ok' => true));
        $cleared = $this->db->where('id', $this->auth->id())->update('users', array(
            'lat' => null, 'lng' => null, 'location_updated_at' => null,
        ));
        return $this->json(array('ok' => (bool) $cleared), $cleared ? 200 : 500);
    }
}
