<?php
// Run: php tests/dating_distance.php
define('BASEPATH', __DIR__);
class CI_Model {}
require __DIR__ . '/../application/models/M_user.php';
class DistanceDb {
    public $ready = true, $selects = array(), $orders = array(), $conditions = array(), $where_values = array();
    public function field_exists($field, $table) { return $this->ready; }
    public function select($sql, $escape = true) { $this->selects[] = $sql; return $this; }
    public function order_by($sql, $direction = '', $escape = true) { $this->orders[] = array($sql, $direction); return $this; }
    public function where($sql, $value = null, $escape = true) { $this->conditions[] = $sql; $this->where_values[] = array($sql, $value); return $this; }
    public function from($table) { return $this; }
    public function join($table, $on, $type) { return $this; }
    public function limit($limit, $offset) { return $this; }
    public function get() { return $this; }
    public function result_array() { return array(); }
    public function count_all_results() { return 0; }
}
class DistanceAuth { public $logged_in = false; public function check() { return $this->logged_in; } public function id() { return 7; } }
class DistanceLoad { public function model($model) {} }
class DistanceSettings { public function all() { return array('only_online' => 0); } }
class DistanceUser extends M_user { public $db, $auth, $load, $m_setting; }
function verify_distance($condition, $message) { if (!$condition) throw new Exception($message); }
$user = new DistanceUser();
$user->db = new DistanceDb();
$user->auth = new DistanceAuth();
$user->load = new DistanceLoad();
$user->m_setting = new DistanceSettings();
$origin = array('lat' => 21.028511, 'lng' => 105.804817, 'real' => false);
$filters = array('sort' => 'nearby', 'distance_origin' => $origin, 'distance_max' => 100);
$user->search($filters, 24, 24);
verify_distance(strpos($user->db->orders[0][0], 'IS NULL') !== false, 'Unknown distances must sort last');
verify_distance($user->db->orders[1][1] === 'ASC', 'Nearest first before pagination');
verify_distance($user->db->orders[2] === array('u.last_active_at', 'DESC'), 'Equally near profiles prioritize most recent activity');
verify_distance(!in_array('u.id !=', $user->db->conditions, true), 'Guests can browse all eligible members');
verify_distance(strpos(implode(' ', $user->db->selects), '0 AS distance_real') !== false, 'Province origin is always estimated');
$where = $user->db->conditions;
$user->db->conditions = array();
$user->count_search($filters);
verify_distance($where === $user->db->conditions, 'Count and results apply identical radius filters');
$user->auth->logged_in = true;
$filters['exclude_passed'] = true;
$user->db->conditions = array();
$user->db->where_values = array();
$user->count_search($filters);
verify_distance(in_array(array('u.id !=', 7), $user->db->where_values, true), 'Count excludes the signed-in viewer');
verify_distance(strpos(implode(' ', $user->db->conditions), 'browse_pass.user_id = 7 AND browse_pass.passed_id = u.id') !== false, 'Dating excludes saved passes before counting and paginating');
verify_distance(strpos(implode(' ', $user->db->conditions), "browse_like.user_id = 7 AND browse_like.target_type = 'user'") !== false, 'Browse excludes only profiles liked by current viewer before counting');
$where = $user->db->conditions;
$user->db->conditions = array();
$user->db->where_values = array();
$user->search($filters, 24, 24);
verify_distance(in_array(array('u.id !=', 7), $user->db->where_values, true), 'Paginated results exclude the signed-in viewer');
verify_distance($where === $user->db->conditions, 'Signed-in count and results use identical filters');
$user->auth->logged_in = false;
$sql = $user->distance_sql($origin);
verify_distance(strpos($sql, 'location_updated_at') !== false && strpos($sql, '30 DAY') !== false, 'Only recent consented coordinates count as real');
verify_distance(strpos($sql, 'ROUND(u.lat, 2), COALESCE(p.lat, CASE p.slug') !== false, 'Unverified synthetic coordinates fall back to province');
verify_distance(strpos($sql, 'GREATEST(-1, LEAST(1,') !== false, 'Clamp floating point error before ACOS');
$user->db->selects = array();
$origin['real'] = true;
$user->search(array('sort' => 'active', 'distance_origin' => $origin));
verify_distance(strpos(implode(' ', $user->db->selects), 'u.location_updated_at') !== false, 'Real label requires both users to have real coordinates');
verify_distance($user->distance_sql(null) === 'NULL', 'No origin gives unknown distance');
$user->db->ready = false;
verify_distance(strpos($user->distance_sql($origin), 'u.lat') === false, 'Unmigrated databases estimate without referencing missing user coordinates');
verify_distance(strpos($user->distance_sql($origin), "WHEN 'hung-yen'") !== false, 'Province estimates work before migration');
verify_distance($user->province_coordinates(array('slug' => 'ha-noi')) === array(21.028511, 105.804817), 'Origin coordinates fall back by slug');
echo "PASS: nearest ordering, radius/count consistency, coordinate source, stale locations and missing data.\n";

class HomeDistanceDb extends DistanceDb {
    public $ids, $rows = array(), $province = array('slug'=>'ha-noi');
    public function where_in($field, $ids) { $this->ids = $ids; return $this; }
    public function get($table = null) { return $this; }
    public function row_array() { return $this->province; }
    public function result_array() { return $this->rows; }
}
$batch = array(array('id'=>9, 'display_name'=>'First'), array('id'=>3, 'display_name'=>'Second'));
$user->db = new HomeDistanceDb();
verify_distance($user->home_distances($batch) === $batch && !$user->db->selects, 'No saved location means no invented homepage distance');
$me = array('province_id'=>1, 'lat'=>10.5, 'lng'=>106.5, 'location_updated_at'=>date('Y-m-d H:i:s'));
$user->db->rows = array(array('id'=>3, 'distance_km'=>'120.3', 'distance_real'=>1, 'distance_same_province'=>0),
    array('id'=>9, 'distance_km'=>null, 'distance_real'=>0, 'distance_same_province'=>0));
$enriched = $user->home_distances($batch, $me);
verify_distance(array_column($enriched, 'id') === array(9,3) && $enriched[1]['distance_km'] === '120.3', 'Enrichment preserves recommendation order and unknown distances');
verify_distance($user->db->ids === array(9,3) && count($user->db->selects) === 1, 'One distance query covers exactly the current batch');
verify_distance(strpos($user->db->selects[0], 'RADIANS(10.5)') !== false, 'Homepage uses fresh saved coordinates');
$me['location_updated_at'] = date('Y-m-d H:i:s', time()-31*86400);
$user->db->selects = array(); $user->home_distances($batch, $me);
verify_distance(strpos($user->db->selects[0], 'RADIANS(21.028511)') !== false
    && strpos($user->db->selects[0], '0 AS distance_real') !== false, 'Expired location falls back to configured province estimate');
$user->db->selects = array();
$user->home_distances($batch, null, array('lat'=>10.5,'lng'=>106.5,'updated_at'=>time()-86401));
verify_distance(!$user->db->selects, 'Expired guest position never produces a distance');
$user->home_distances($batch, null, array('lat'=>10.5,'lng'=>106.5,'updated_at'=>time()));
verify_distance(count($user->db->selects) === 1, 'Fresh guest position also supports homepage lazy-loaded results');
echo "PASS: homepage distance batches, order, fresh/stale positions, province fallback and missing location.\n";
