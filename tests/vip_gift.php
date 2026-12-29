<?php
/** Real database checks, isolated from the configured application database. */
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('FCPATH', dirname(__DIR__) . '/');
define('ENVIRONMENT', 'testing');
function check_group($ok, $message) { if (!$ok) throw new RuntimeException($message); echo "PASS $message\n"; }
$testName = 'sc_vip_test_' . bin2hex(random_bytes(5));
$host = getenv('CHAT_TEST_DB_HOST') ?: '127.0.0.1';
$username = getenv('CHAT_TEST_DB_USER') ?: 'root';
$password = getenv('CHAT_TEST_DB_PASS') ?: '';
$pdo = new PDO('mysql:host=' . $host . ';charset=utf8mb4', $username, $password, array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$pdo->exec("CREATE DATABASE `$testName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$testName`"); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)?\s+`?[a-z_]+`?\s*\(.*?\) ENGINE=InnoDB[^;]*;/si', file_get_contents(FCPATH . 'database/schema.sql'), $ddl);
foreach ($ddl[0] as $sql) $pdo->exec($sql);
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$pdo->exec("INSERT INTO users(id,uuid,email,password_hash,display_name,slug,gender,birthday,status,role) VALUES (1,UUID(),'vip-admin@test.invalid','unused','VIP Admin','vip-admin','male','1990-01-01','active','admin'),(2,UUID(),'vip-member@test.invalid','unused','VIP Member','vip-member','female','1990-01-01','active','member')");
require BASEPATH . 'core/Common.php';
require BASEPATH . 'database/DB.php';
$db = DB(array('hostname'=>$host,'username'=>$username,'password'=>$password,'database'=>$testName,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>true,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'));
class CI_Model { public $db; }
function base_url($path='') { return '/' . $path; }

$pdo->exec("INSERT INTO users(id,uuid,email,password_hash,display_name,slug,gender,birthday,status,role) VALUES (3,UUID(),'vip-free@test.invalid','unused','Free Member','vip-free','male','1990-01-01','active','member')");
$db->where('id',1)->update('users', array('is_vip'=>1,'vip_expired_at'=>null));
$future = date('Y-m-d H:i:s', strtotime('+10 days'));
$db->where('id',2)->update('users', array('is_vip'=>1,'vip_expired_at'=>$future));
require FCPATH . 'database/migrate_vip_gift.php';
$vipMember = $db->where('id',2)->get('users')->row_array();
check_group($vipMember['is_vip'] == 1 && $vipMember['vip_expired_at'] === date('Y-m-d H:i:s', strtotime($future . ' +30 days')), 'Existing VIP gets thirty extra days');
$vipLifetime = $db->where('id',1)->get('users')->row_array();
check_group($vipLifetime['vip_expired_at'] === null, 'Lifetime VIP is never downgraded');
$freeUser = $db->where('id',3)->get('users')->row_array();
check_group($freeUser['is_vip'] == 1 && abs(strtotime($freeUser['vip_expired_at']) - strtotime('+30 days')) < 5, 'Existing non-VIP member receives thirty days');
check_group($db->where('user_id',3)->count_all_results('notifications') === 1, 'Existing member receives one gift notification');

$notificationsBefore = $db->count_all_results('notifications');
require FCPATH . 'database/migrate_vip_gift.php';
check_group($db->count_all_results('notifications') === $notificationsBefore, 'Rerunning campaign never duplicates notifications');
check_group($db->where('id',2)->get('users')->row_array()['vip_expired_at'] === $vipMember['vip_expired_at'], 'Rerunning campaign never extends VIP twice');
function app_install_enabled() { return false; }
function setting($key, $default = null) { return $default; }
function unique_slug($table, $slug) { return $slug; }
require APPPATH . 'models/M_user.php';
class GiftTestUser extends M_user {
    public $load, $realtime, $emailer, $events = array(), $emails = array();
    public function recalc_profile_score($id) {}
    public function library($name) {}
    public function tin_rieng($conversation, $row, $sender, $recipient) {
        $this->events[] = array($row['id'], $recipient);
    }
    public function new_message($recipient, $sender, $conversation) {
        $this->emails[] = array($conversation, $recipient);
    }
}
$giftModel = new GiftTestUser(); $giftModel->db = $db;
$giftModel->load = $giftModel->realtime = $giftModel->emailer = $giftModel;
$newId = $giftModel->register(array('email'=>'gift-test@example.invalid','phone'=>null,'password'=>'test-password','display_name'=>'VIP Welcome','gender'=>'female','birthday'=>'1995-01-01','province_id'=>null));
function signup_messages($id) {
    global $db;
    return $db->query('SELECT m.*, c.last_message_id, u.uuid, u.status, u.email, u.phone
        FROM messages m JOIN conversations c ON c.id=m.conversation_id JOIN users u ON u.id=m.sender_id
        WHERE ? IN (c.user_low_id, c.user_high_id) ORDER BY m.id', array($id))->result_array();
}
$botUuids = require APPPATH . 'config/signup_bots.php';
$inbox = signup_messages($newId);
check_group(count($inbox) === 4 && array_column($inbox, 'uuid') === array_values($botUuids), 'Signup without a super admin has four distinct bot conversations');
foreach ($inbox as $message) {
    check_group($message['type'] === 'system' && $message['id'] == $message['last_message_id'] && $message['read_at'] === null
        && $message['status'] === 'locked' && $message['email'] === null && $message['phone'] === null, 'Bot message is unread and its sender cannot sign in');
}
check_group(strpos($inbox[3]['content'], '/tro-giup') !== false && strpos($inbox[3]['content'], 'đổi quà') === false, 'Guide links to help and describes available features');
$guideBody = require APPPATH . 'config/signup_guide.php';
check_group(strpos($inbox[3]['content'], $guideBody) !== false && strpos($guideBody, '/hen-ho') !== false
    && strpos($guideBody, '/messenger') !== false && strpos($guideBody, '/cai-dat-ung-dung') === false,
    'Guide covers web features and leaves the unreleased app out');
$sendSignup = new ReflectionMethod(M_user::class, 'send_signup_messages');
$sendSignup->invoke($giftModel, $newId);
check_group(count(signup_messages($newId)) === 4, 'Repeating signup delivery keeps only four messages');
check_group(count($giftModel->events) === 4 && count($giftModel->emails) === 4, 'Retry never duplicates bot realtime or email notifications');
foreach ($inbox as $i => $message) {
    check_group($giftModel->events[$i] == array($message['id'], $newId)
        && $giftModel->emails[$i] == array($message['conversation_id'], $newId), 'Bot alerts point to the correct member and conversation');
}
$newUser = $db->where('id',$newId)->get('users')->row_array();
check_group($newUser['is_vip'] == 1 && abs(strtotime($newUser['vip_expired_at']) - strtotime('+30 days')) < 5, 'New registration receives thirty days of VIP immediately');
require FCPATH . 'database/migrate_vip_gift.php';
check_group($db->where('id',$newId)->get('users')->row_array()['vip_expired_at'] === $newUser['vip_expired_at'], 'Signup gift cannot be granted again by existing-member migration');
check_group($db->where('user_id',$newId)->count_all_results('notifications') === 0, 'New user uses welcome popup rather than existing-member notification');
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function tk_icon($name) { return ''; }
class GiftTestSession {
    public $id;
    public function userdata($key) { return $this->id; }
    public function unset_userdata($key) { $this->id = null; }
}
class GiftTestView {
    public $session;
    public function render($user) { ob_start(); require APPPATH . 'views/layouts/_signup_vip_gift.php'; return ob_get_clean(); }
}
$giftView = new GiftTestView(); $giftView->session = new GiftTestSession(); $giftView->session->id = $newId;
check_group(strpos($giftView->render($newUser), 'Bạn đã nhận được 30 ngày VIP!') !== false, 'New user sees welcome VIP popup');
check_group($giftView->render($newUser) === '', 'VIP welcome popup appears once');
check_group($giftView->render($vipMember) === '', 'Existing member never receives signup popup');

function site_url($path='') { return '/' . $path; }
$db->where('id',3)->update('users',array('is_vip'=>0,'vip_expired_at'=>date('Y-m-d H:i:s',strtotime('-2 days'))));
$beforeBulk = $db->where('id',2)->get('users')->row_array()['vip_expired_at'];
$operation = bin2hex(random_bytes(16));
$bulk = $giftModel->grant_vip_all(60, $operation);
check_group($bulk['granted'] === 3 && $bulk['lifetime'] === 1, 'Admin operation grants every eligible member and preserves lifetime VIP');
check_group($db->where('id',2)->get('users')->row_array()['vip_expired_at'] === date('Y-m-d H:i:s',strtotime($beforeBulk . ' +60 days')), 'Admin sixty-day grant extends active VIP');
check_group(abs(strtotime($db->where('id',3)->get('users')->row_array()['vip_expired_at'])-strtotime('+60 days')) < 5, 'Expired VIP restarts from current date');
$bulkNotifications = $db->count_all_results('notifications');
$repeat = $giftModel->grant_vip_all(60, $operation);
check_group($repeat['granted'] === 0 && $bulkNotifications === $db->count_all_results('notifications'), 'Double-submit never grants or notifies twice');
$next = $giftModel->grant_vip_all(30, bin2hex(random_bytes(16)));
check_group($next['granted'] === 3, 'A separately confirmed admin operation can grant another duration');
foreach (array(0, -1, 3651) as $invalidDays) {
    $rejected = false;
    try { $giftModel->grant_vip_all($invalidDays, bin2hex(random_bytes(16))); }
    catch (InvalidArgumentException $e) { $rejected = true; }
    check_group($rejected, 'Invalid grant duration is rejected: ' . $invalidDays);
}
$db->where('id',1)->update('users', array('role'=>'super_admin'));
$withAdmin = $giftModel->register(array('email'=>'guide-test@example.invalid','phone'=>null,'password'=>'test-password','display_name'=>'Guide Member','gender'=>'male','birthday'=>'1995-01-01','province_id'=>null));
$inbox = signup_messages($withAdmin);
check_group(count($inbox) === 4 && array_column($inbox, 'uuid') === array_values($botUuids), 'All four bots send independently of the active super admin');
check_group(strpos($inbox[1]['content'], '/cai-dat-ung-dung') === false && strpos($inbox[2]['content'], '/tai-khoan/ho-so') !== false, 'Intro bot leaves the app out and profile bot links to the relevant screens');
