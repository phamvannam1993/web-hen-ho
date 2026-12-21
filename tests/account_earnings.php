<?php
// Controller fixtures; never connects to the application database.
define('BASEPATH', __DIR__);
class Member_Controller {
    public $input, $session, $auth, $db, $response;
    protected function json($value) { $this->response = $value; }
}
class EarningsInput {
    public $verb = 'post', $values = array();
    public function method() { return $this->verb; }
    public function post($key) { return $this->values[$key] ?? null; }
    public function is_ajax_request() { return true; }
}
class EarningsSession {
    public $token = 'session-secret';
    public function userdata($key) { return $this->token; }
}
class EarningsAuth { public function id() { return 7; } }
class EarningsDb {
    public $where, $saved = array(), $success = true;
    public function where($key, $value) { $this->where = array($key, $value); return $this; }
    public function update($table, $data) { if ($this->success) $this->saved[] = array($table, $this->where, $data); return $this->success; }
}
function show_error($message, $code) { throw new RuntimeException($message, $code); }
function show_404() { throw new RuntimeException('Not found', 404); }
function earnings_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
require __DIR__ . '/../application/controllers/Account.php';
foreach (array('earnings'=>'charge_enabled', 'visibility'=>'profile_visible') as $method=>$field) {
    $account = (new ReflectionClass('Account'))->newInstanceWithoutConstructor();
    $account->input = new EarningsInput(); $account->session = new EarningsSession();
    $account->auth = new EarningsAuth(); $account->db = new EarningsDb();
    foreach (array('1', '0', null) as $value) {
        $account->input->values = array('earnings_token'=>'session-secret', $field=>$value, 'user_id'=>99);
        $account->$method();
        earnings_check(end($account->db->saved) === array('users', array('id', 7), array($field=>$value === '1' ? 1 : 0)), 'Only the authenticated member may change their own preference');
        earnings_check($account->response === array('ok'=>true, 'enabled'=>$value === '1'), 'Response reports saved preference');
    }
    $before = count($account->db->saved);
    foreach (array(
        array('post', array($field=>'1'), 403),
        array('post', array('earnings_token'=>'wrong', $field=>'1'), 403),
        array('post', array('earnings_token'=>'session-secret', $field=>array('1')), 422),
        array('get', array('earnings_token'=>'session-secret', $field=>'1'), 404),
    ) as $case) {
        $account->input->verb = $case[0]; $account->input->values = $case[1];
        try { $account->$method(); throw new RuntimeException('Expected rejection'); }
        catch (RuntimeException $e) { earnings_check($e->getCode() === $case[2], 'Reject invalid method, token or value'); }
    }
    earnings_check(count($account->db->saved) === $before, 'Rejected requests cannot change earnings');
    $account->input->verb = 'post';
    $account->input->values = array('earnings_token'=>'session-secret', $field=>'1');
    $account->db->success = false;
    try { $account->$method(); throw new RuntimeException('Expected save failure'); }
    catch (RuntimeException $e) { earnings_check($e->getCode() === 503, 'Do not report success after a database failure'); }
}
echo "PASS: earnings and visibility on/off, owner isolation, CSRF, invalid inputs and failed saves.\n";
