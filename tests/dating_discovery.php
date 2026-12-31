<?php
// Run: php tests/dating_discovery.php
define('BASEPATH', __DIR__);
define('APPPATH', dirname(__DIR__) . '/application/');
class MY_Controller {
    public $data, $input, $session, $m_user, $rendered, $db;
    public function render($view, $data) { $this->rendered = $data; }
    public function render_member_list($view, $page, $data) { $this->render($view, $data); }
    public $output, $auth, $reply;
    public function json($data, $status = 200) { $this->reply = array($data, $status); }
}
require __DIR__ . '/../application/controllers/Dating.php';
class DiscoveryInput {
    public $query = array();
    public function get($key = null) { return $key === null ? $this->query : ($this->query[$key] ?? null); }
}
class DiscoverySession {
    public $values = array();
    public function userdata($key) { return $this->values[$key] ?? null; }
    public function set_userdata($key, $value) { $this->values[$key] = $value; }
    public function unset_userdata($key) { unset($this->values[$key]); }
}
class DiscoveryModel {
    public $count_filters, $search_filters;
    public function location_ready() { return true; }
    public function province_coordinates($province) { return array(21.0, 105.0); }
    public function count_search($filters) { $this->count_filters = $filters; return 0; }
    public function search($filters, $limit, $offset) { $this->search_filters = $filters; return array(); }
}
function pagination_links(...$args) { return ''; }
function check_discovery($condition, $message) { if (!$condition) throw new Exception($message); }
$controller = (new ReflectionClass(Dating::class))->newInstanceWithoutConstructor();
$controller->data = array('settings' => array(), 'user' => null, 'provinces' => array(array('id' => 1, 'name' => 'Hà Nội')));
$controller->input = new DiscoveryInput();
$controller->session = new DiscoverySession();
$controller->m_user = new DiscoveryModel();
$controller->input->query = array('q' => '  Hà Nội  ', 'gender' => 'female', 'age_min' => '45', 'age_max' => '25', 'marital' => 'ly_hon', 'province_id' => '1', 'distance_max' => '50', 'sort' => 'new');
$controller->index();
$filters = $controller->m_user->search_filters;
check_discovery($filters === $controller->m_user->count_filters, 'Count and results must apply identical filters');
check_discovery($filters['keyword'] === 'Hà Nội' && $filters['gender'] === 'female' && $filters['marital'] === 'ly_hon', 'Text, gender and marital filters reach the model');
check_discovery($filters['age_min'] === 25 && $filters['age_max'] === 45, 'Reversed age range is normalized');
check_discovery($filters['distance_origin']['real'] === false && $filters['distance_max'] === 50, 'Selected province supports estimated radius');
check_discovery($controller->rendered['heading'] === 'Cộng đồng tìm kiếm đối tượng hẹn hò và bạn bè', 'Main heading matches the discovery page');
$controller->input->query = array('gender' => 'invalid', 'marital' => 'invalid', 'age_min' => '2', 'age_max' => '999');
$controller->index();
$filters = $controller->m_user->search_filters;
foreach (array('gender', 'marital', 'age_min', 'age_max') as $key) {
    check_discovery(!isset($filters[$key]), 'Invalid ' . $key . ' is discarded');
}
$controller->session->values['dating_guest_location'] = array('lat' => 10.77123, 'lng' => 106.69123, 'updated_at' => time());
$controller->index();
check_discovery($controller->m_user->search_filters['distance_origin']['real'] === true, 'Guest location is used during its session lifetime');
$controller->session->values['dating_guest_location']['updated_at'] = time() - 90000;
$controller->index();
check_discovery($controller->m_user->search_filters['distance_origin'] === null, 'Expired guest location is ignored');
foreach (array(5, 10, 25, 50, 100, 200, 500, 7) as $km) {
    $controller->input->query = array('province_id' => '1', 'distance_max' => (string) $km, 'gender' => 'other');
    $controller->index();
    check_discovery($controller->m_user->search_filters['distance_max'] === ($km === 7 ? 0 : $km), 'Only offered radii are accepted: ' . $km);
}
check_discovery($controller->m_user->search_filters['gender'] === 'other', 'Members of another gender can be selected');
check_discovery($controller->rendered['filter_count'] === 1, 'Collapsed search reports only the criteria hidden inside it');

define('FCPATH', __DIR__ . '/../');
require __DIR__ . '/../application/helpers/app_helper.php';
function site_url($path = '') { return '/' . $path; }
function base_url($path = '') { return '/' . $path; }
class DiscoverySecurity {
    public function get_csrf_token_name() { return 'csrf'; }
    public function get_csrf_hash() { return 'token'; }
}
class DiscoveryLoader {
    public function view($view, $data = array()) { $GLOBALS['discovery_views'][] = $view; }
}
class DiscoveryView {
    public $security, $input, $load;
    public function render($data) {
        extract($data);
        $sorts = array('nearby' => 'Gần bạn nhất', 'new' => 'Mới tham gia');
        $provinces = array(array('id' => 1, 'name' => 'Hà Nội'));
        $GLOBALS['discovery_views'] = array();
        ob_start();
        include __DIR__ . '/../application/views/dating/_discovery.php';
        return ob_get_clean();
    }
}
$view = new DiscoveryView();
$view->security = new DiscoverySecurity();
$view->input = $controller->input;
$view->load = new DiscoveryLoader();
$controller->input->query = array('province_id' => '1', 'distance_max' => '5', 'gender' => 'other');
$controller->index();
$html = $view->render($controller->rendered);
foreach (array('q', 'gender', 'distance_max', 'province_id', 'age_min', 'age_max', 'marital', 'sort') as $key) {
    check_discovery(strpos($html, 'name="' . $key . '"') !== false, 'Rendered form keeps ' . $key);
}
check_discovery(substr_count($html, '<h1') === 1 && strpos($html, e($controller->rendered['heading'])) !== false, 'Discovery has exactly one H1');
check_discovery(strpos($html, 'id="dating-location"') !== false && strpos($html, 'data-near-later') !== false, 'Guests can allow or postpone sharing their location');
check_discovery(strpos($html, 'data-has-location="0"') !== false && strpos($html, 'data-near-ask') !== false
    && !in_array('dating/_radar', $GLOBALS['discovery_views'], true), 'An estimated origin is never presented as a shared location');
foreach (array(5, 10, 25, 50, 0) as $km) {
    check_discovery(strpos($html, 'data-near-range="' . $km . '"') !== false, 'Radius ' . $km . ' is offered');
}
check_discovery(preg_match('/data-near-range="5" aria-current="true"/', $html) === 1, 'The selected radius is marked');
check_discovery(preg_match('/<div class="near-panel"[^>]*hidden>/', $html) === 1, 'Search panel starts collapsed');
$controller->session->values['dating_guest_location'] = array('lat' => 10.77123, 'lng' => 106.69123, 'updated_at' => time());
$controller->index();
$html = $view->render($controller->rendered);
check_discovery(strpos($html, 'data-has-location="1"') !== false && strpos($html, 'data-near-clear') !== false
    && in_array('dating/_radar', $GLOBALS['discovery_views'], true), 'A shared location shows the radar and can be withdrawn');
check_discovery(strpos($html, '10.77') === false && strpos($html, '106.69') === false, 'Coordinates are never printed');

// Saving and withdrawing a guest location.
class DiscoveryOutput { public function set_header($header) {} }
class DiscoveryAuth { public function check() { return false; } public function id() { return null; } }
class DiscoveryPost {
    public $post = array(); public $method = 'post';
    public function method() { return $this->method; }
    public function post($key) { return $this->post[$key] ?? null; }
}
$controller->output = new DiscoveryOutput();
$controller->auth = new DiscoveryAuth();
$browse = $controller->input;
$controller->input = new DiscoveryPost();
$token = $controller->session->values['dating_location_token'];
$controller->input->post = array('location_token' => 'wrong', 'clear' => '1');
$controller->location();
check_discovery($controller->reply === array(array('ok' => false), 403) && isset($controller->session->values['dating_guest_location']), 'A wrong token cannot withdraw a location');
$controller->input->post = array('location_token' => $token, 'clear' => '1');
$controller->location();
check_discovery($controller->reply[0] === array('ok' => true) && !isset($controller->session->values['dating_guest_location']), 'Withdrawing removes the guest location');
$controller->input->post = array('location_token' => $token, 'lat' => '95', 'lng' => '106');
$controller->location();
check_discovery($controller->reply[1] === 422 && !isset($controller->session->values['dating_guest_location']), 'Impossible coordinates are rejected');
$controller->input->post = array('location_token' => $token, 'lat' => '10.77', 'lng' => '106.69');
$controller->location();
check_discovery($controller->reply[0] === array('ok' => true) && $controller->session->values['dating_guest_location']['lat'] === 10.77, 'Allowed guest location is stored');
$controller->input = $browse;
echo "PASS: discovery filters, count consistency, age normalization, province radius, heading and guest location expiry.\n";

function redirect($uri, $method = 'auto', $code = null) {
    $GLOBALS['directory_redirect'] = array($uri, $method, $code);
}
$controller->input->query = array();
$controller->members();
check_discovery($GLOBALS['directory_redirect'] === array('hen-ho', 'location', 301), 'Old member directory permanently redirects to dating');
$controller->input->query = array('gender'=>'female', 'q'=>'Trang', 'interests'=>array(2,3));
$controller->members(2);
check_discovery($GLOBALS['directory_redirect'] === array('hen-ho/trang/2?' . http_build_query($controller->input->query), 'location', 301), 'Old pagination preserves page and query filters');
$controller->input->query = array();
$controller->members(-5);
check_discovery($GLOBALS['directory_redirect'][0] === 'hen-ho', 'Invalid old page falls back to dating root');
$controller->index();
check_discovery(!empty($controller->rendered['filters']['exclude_passed']), 'Dating hides passed profiles on every visit');
$route = array(); require __DIR__.'/../application/config/routes.php';
check_discovery($route['thanh-vien']==='dating/members' && $route['thanh-vien/trang/(:num)']==='dating/members/$1'
    && $route['thanh-vien/(:any)']==='members/legacy_profile/$1','Old directory routes reach redirects while shared profile URLs remain intact');
echo "PASS: old member directory redirects permanently, pagination and filters survive, profile links remain intact.\n";
