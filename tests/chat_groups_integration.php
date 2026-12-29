<?php
/** Real InnoDB regression checks in a newly-created, isolated database.
 * Usage: php tests/chat_groups_integration.php
 * Test credentials: CHAT_TEST_DB_HOST / CHAT_TEST_DB_USER / CHAT_TEST_DB_PASS.
 * Never opens the application's database and never drops databases.
 */
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('FCPATH', dirname(__DIR__) . '/');
define('ENVIRONMENT', 'testing');
define('VIEWPATH', APPPATH . 'views/');
function check_group($ok, $message) { if (!$ok) throw new RuntimeException($message); echo "PASS $message\n"; }
function expect_group_error($fn, $code, $message) {
    try { $fn(); } catch (RuntimeException $e) { check_group($e->getCode() === $code, $message); return; }
    throw new RuntimeException('Expected error: ' . $message);
}
$testName = 'sc_chat_test_' . bin2hex(random_bytes(5));
$host = getenv('CHAT_TEST_DB_HOST') ?: '127.0.0.1';
$username = getenv('CHAT_TEST_DB_USER') ?: 'root';
$password = getenv('CHAT_TEST_DB_PASS') ?: '';
$pdo = new PDO('mysql:host=' . $host . ';charset=utf8mb4', $username, $password, array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$pdo->exec("CREATE DATABASE `$testName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$testName`"); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)?\s+`?[a-z_]+`?\s*\(.*?\) ENGINE=InnoDB[^;]*;/si', file_get_contents(FCPATH . 'database/schema.sql'), $ddl);
check_group(count($ddl[0]) > 20, 'Read only CREATE TABLE statements from schema');
foreach ($ddl[0] as $sql) $pdo->exec($sql);
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$pdo->exec("INSERT INTO users(id,uuid,email,password_hash,display_name,slug,gender,birthday,status,role) VALUES
 (1,UUID(),'chat-admin@test.invalid','unused','Quản trị','chat-admin','male','1990-01-01','active','admin'),
 (2,UUID(),'chat-member@test.invalid','unused','Tên Thành Viên','chat-member','female','1990-01-01','active','member')");
$pdo->exec("INSERT INTO room_messages(user_id,type,content) VALUES (2,'text','Tin cũ')");
$oldId = $pdo->lastInsertId();
putenv('DB_HOST=' . $host); putenv('DB_USER=' . $username); putenv('DB_PASS=' . $password); putenv('DB_NAME=' . $testName);
putenv('CHAT_GROUPS_ENABLED=1');
$argv = array('migration');
require FCPATH . 'database/migrate_chat_groups.php';
require FCPATH . 'database/migrate_chat_groups.php';
check_group((int) $pdo->query('SELECT COUNT(*) FROM chat_groups')->fetchColumn() === 2, 'Migration can run twice without duplicate rooms');
$pdo->exec("UPDATE chat_groups SET slug='renamed-anonymous-room',name='Renamed room' WHERE id=2");
require FCPATH . 'database/migrate_chat_groups.php';
check_group((int)$pdo->query('SELECT COUNT(*) FROM chat_groups')->fetchColumn() === 2 && $pdo->query('SELECT slug FROM chat_groups WHERE id=2')->fetchColumn() === 'renamed-anonymous-room', 'Migration preserves renamed rooms without recreating old slug');
check_group((int) $pdo->query("SELECT room_id FROM room_messages WHERE id=$oldId")->fetchColumn() === 1, 'Legacy ID and message stay in default room');
require BASEPATH . 'core/Common.php';
require BASEPATH . 'database/DB.php';
$db = DB(array('hostname'=>$host,'username'=>$username,'password'=>$password,'database'=>$testName,'dbdriver'=>'mysqli',
    'dbprefix'=>'','pconnect'=>false,'db_debug'=>true,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci','save_queries'=>true));
class CI_Model { public $db, $auth, $input, $config; }
class ChatTestAuth {
    public $current = null, $verified = true;
    public function user() { return $this->current; }
    public function id() { return $this->current['id'] ?? null; }
    public function da_xac_thuc() { return $this->verified; }
}
class ChatTestInput { public function ip_address() { return '127.0.0.77'; } public function cookie($name,$x=false) { return ''; } }
class ChatTestConfig { public function item($name) { return 'chat-test-secret-only'; } }
function base_url($p='') { return '/'.$p; }
function site_url($p='') { return '/'.$p; }
function display_name($r) { return $r['display_name'] ?: $r['nickname']; }
function avatar_url($a,$g) { return '/avatar/' . ($a ?: 'default'); }
function setting($key, $default = '') { global $db; $row = $db->where('key', $key)->get('settings')->row_array(); return $row['value'] ?? $default; }
function time_ago($date) { return 'Thời điểm ' . $date; }
require APPPATH . 'helpers/chat_group_helper.php';
require APPPATH . 'models/M_chat_group.php';
$m = new M_chat_group(); $m->db = $db; $m->auth = new ChatTestAuth(); $m->input = new ChatTestInput(); $m->config = new ChatTestConfig();
$guest = array('key'=>'g:100','user'=>null); $guest2 = array('key'=>'g:101','user'=>null);
$room = $m->group(2); $public = $m->group(1);
$newGuest = array('key'=>'u:2','user'=>$db->where('id', 2)->get('users')->row_array());
check_group($m->sticky(null) === array() && $m->sticky($guest) === array(), 'Sticky hides rooms a visitor has not joined');
check_group(array_column($m->sticky($guest, true), 'id') === array(2), 'Full list still offers anonymous rooms');
$m->join($room, $guest);
check_group(array_column($m->sticky($guest), 'id') === array(2), 'Sticky shows a room once joined');
$stickyMember = array('key'=>'u:2', 'user'=>$db->where('id', 2)->get('users')->row_array());
$stickyIds = array_column($m->sticky($stickyMember), 'id');
sort($stickyIds);
check_group($stickyIds === array(1, 2), 'Members from before the join button keep every room');
$db->where('id', 2)->update('chat_groups', array('status'=>'closed'));
check_group(!$m->sticky(null), 'Sticky excludes closed rooms');
$db->where('id', 2)->update('chat_groups', array('status'=>'active'));
check_group(array_column($m->saved($newGuest), 'id') === array(1), 'New visitor follows default group automatically');
$m->action($public,$newGuest,'unfollow',array());
check_group(!$m->saved($newGuest), 'Default group can be unfollowed');
$m->person(1,$newGuest,true); $m->messages($public,$newGuest);
check_group(!$m->saved($newGuest), 'Reopening default group preserves unfollow choice');
$db->where('group_id',1)->where('actor_key',$newGuest['key'])->update('chat_group_people',array('is_hidden'=>0));
check_group(array_column($m->saved($newGuest), 'id') === array(1), 'Existing visitor without explicit unfollow gets default group');
check_group(array_map('intval', array_column($m->saved($guest), 'id')) === array(2), 'Guest saved list has only the joined anonymous room');
check_group(array_map('intval', array_column($m->catalog(), 'id')) === array(2), 'Guest catalog contains anonymous rooms only');
check_group(!$m->catalog('', 'public'), 'Guest cannot reveal account-only rooms using filters');
$m->auth->current = $stickyMember['user'];
check_group(count($m->catalog()) === 2, 'Member catalog includes both room modes');
$m->auth->current = null;
expect_group_error(function () use ($m,$public,$guest) { $m->access($public,$guest); },401,'Guests cannot read account-only rooms');
expect_group_error(function () use ($m,$public,$guest) { $m->access($public,$guest,true); },401,'Guests cannot send to public-only rooms');
$first = $m->send($room,$guest,'Xin chào 👋','guest_message_key_01');
$again = $m->send($room,$guest,'Xin chào 👋','guest_message_key_01');
check_group($first['id'] === $again['id'], 'Retry creates one message');
check_group($first['sender']['guest'] && !$first['sender']['url'] && !isset($first['actor_key'],$first['user_id']), 'Guest payload exposes no account key or profile');
check_group($m->person(2,$guest)['public_id'] === $first['sender']['id'], 'Guest identity stable in room');
check_group($first['sender']['has_account'] === false && $first['sender']['can_open_profile'] === false, 'Guest avatar has no profile popup');
expect_group_error(function () use ($m,$room,$guest,$first) { $m->anonymous_profile($room,$guest,$first['sender']['id']); },404,'Guest identities cannot open profile popup');
check_group($m->person(1,$guest,true)['public_id'] !== $first['sender']['id'], 'Room identity IDs are independent');
expect_group_error(function () use ($m,$room,$guest) { $m->send($room,$guest,'Changed payload','guest_message_key_01'); },409,'Retry key cannot be reused for different content');
check_group(count($m->messages($public,$stickyMember)) === 1, 'Default room never includes other-room messages');
check_group($m->person(2,$guest)['is_following'] == 1, 'Successful first send follows room');
$m->person(2,$guest2,true); check_group(!$m->person(2,$guest2)['is_following'], 'Reading/identity allocation does not follow');
$reply = $m->send($room,$guest2,'Trả lời','guest_message_key_02',$first['id']);
$m->action($room,$guest,'react',array('message_id'=>$reply['id'], 'emoji'=>'❤️'));
check_group($m->reactions($reply['id'],$guest) === array(array('emoji'=>'❤️','count'=>1,'mine'=>true)), 'Reaction is stored without exposing account identity');
$m->action($room,$guest,'react',array('message_id'=>$reply['id'], 'emoji'=>'👍'));
check_group($m->reactions($reply['id'],$guest)[0]['emoji'] === '👍' && count($m->reactions($reply['id'],$guest)) === 1, 'Choosing another emoji replaces the previous reaction');
$changes = $m->removed($room,$guest,array($reply['id']),0);
check_group($changes['reactions'][0]['items'][0]['emoji'] === '👍', 'Polling includes reaction updates for existing messages');
$m->action($room,$guest,'react',array('message_id'=>$reply['id'], 'emoji'=>'👍'));
check_group(!$m->reactions($reply['id'],$guest), 'Choosing the same emoji removes the reaction');
expect_group_error(function () use ($m,$room,$guest,$oldId) { $m->action($room,$guest,'react',array('message_id'=>$oldId,'emoji'=>'❤️')); },404,'Cannot react to another group message');

expect_group_error(function () use ($m,$room,$guest,$oldId) { $m->send($room,$guest,'Cross room reply','cross_room_reply_key',$oldId); },422,'Cross-room reply rejected');
$m->action($room,$guest,'unfollow',array());
check_group(!$m->saved($guest), 'Unfollow hides saved group');
check_group($m->summary($room,$guest)['unread'] === 1, 'Unread includes new messages in unfollowed rooms and excludes own messages');
$stickyUnread = $m->sticky($guest);
check_group($stickyUnread[0]['unread'] === 1, 'Sticky exposes unread count for an unfollowed anonymous room');
$m->messages($room,$guest); check_group(!$m->saved($guest), 'Reading does not restore hidden group');
$m->action($room,$guest,'follow',array());
check_group(count($m->saved($guest)) === 1, 'Following restores group');
$m->action($room,$guest,'read',array('message_id'=>$reply['id']));
$m->action($room,$guest,'read',array('message_id'=>$first['id']));
check_group((int) $m->person(2,$guest)['last_read_message_id'] === $reply['id'], 'Read marker never decreases');
$m->action($room,$guest,'notifications',array('enabled'=>0));
$m->send($room,$guest2,'Tin mới','guest_message_key_03');
check_group($m->summary($room,$guest)['unread'] === 1, 'Muting notifications preserves unread');
$member = $db->where('id',2)->get('users')->row_array(); $m->auth->current = $member;
$account = array('key'=>'u:2','user'=>$member);
expect_group_error(function () use ($m,$room,$account) { $m->send($room,$account,'Before nickname','before_nickname_01'); },422,'Member must choose anonymous nickname before sending');
$m->choose_nickname($room,$account,'Mây Bí Mật');
$real = $m->send($room,$account,'Tôi đã đăng nhập','member_message_key_01');
check_group($real['sender']['name'] === 'Mây Bí Mật' && $real['sender']['guest'] && $real['sender']['url'] === null, 'Signed-in messages preserve anonymous nickname and hide real profile');
check_group($real['sender']['can_open_profile'] === true, 'Only linked member avatars can open anonymous profile information');
$anonymousId = $m->person(2,$account)['public_id'];
$db->where('id',2)->update('users',array('is_vip'=>1,'vip_expired_at'=>date('Y-m-d H:i:s',time()+86400)));
$vipMessages = array_values(array_filter($m->messages($room,$account),function ($message) use ($anonymousId) { return $message['sender']['id'] === $anonymousId; }));
check_group($vipMessages && $vipMessages[0]['sender']['is_vip'] === true && !$vipMessages[0]['sender']['url'], 'Active VIP styling is available without exposing anonymous profile');
$db->where('id',2)->update('users',array('vip_expired_at'=>'2020-01-01 00:00:00'));
$expiredMessages = array_values(array_filter($m->messages($room,$account),function ($message) use ($anonymousId) { return $message['sender']['id'] === $anonymousId; }));
check_group($expiredMessages[0]['sender']['is_vip'] === false, 'Expired VIP does not receive special styling');
$db->where('id',2)->update('users',array('role'=>'admin','is_vip'=>0));
$adminMessages = array_values(array_filter($m->messages($room,$account),function ($message) use ($anonymousId) { return $message['sender']['id'] === $anonymousId; }));
check_group($adminMessages[0]['sender']['is_vip'] === true && !isset($adminMessages[0]['sender']['sender_role']), 'Admins automatically receive VIP chat styling without exposing their role');
$db->where('id',2)->update('users',array('role'=>'member'));
$db->insert('user_streaks', array('user_id'=>2, 'current_streak'=>3, 'last_active_date'=>date('Y-m-d')));
$profile = $m->anonymous_profile($room,$guest,$anonymousId);
check_group($profile['can_view_profile'] && $profile['profile_cost'] === 20 && !isset($profile['url']), 'Real profile URL remains hidden before payment');
check_group($m->messages($room,$account)[count($m->messages($room,$account))-1]['sender']['has_account'] === true, 'Account avatar supports profile popup');
expect_group_error(function () use ($m,$room,$guest,$anonymousId) { $m->unlock_profile($room,$guest,$anonymousId); },401,'Guests cannot purchase profile access');
$buyerUser = $db->where('id',1)->get('users')->row_array();
$buyer = array('key'=>'u:1', 'user'=>$buyerUser);
$db->where('id',1)->update('users',array('coin_balance'=>19));
check_group($m->profile_quote($room,$buyer,$anonymousId) === array('balance'=>19,'cost'=>20,'balance_after'=>null), 'Insufficient balance quote never shows negative wallet');
expect_group_error(function () use ($m,$room,$buyer,$anonymousId) { $m->unlock_profile($room,$buyer,$anonymousId); },422,'Insufficient coins prevent profile disclosure');
$db->where('id',1)->update('users',array('coin_balance'=>40));
check_group($m->profile_quote($room,$buyer,$anonymousId) === array('balance'=>40,'cost'=>20,'balance_after'=>20), 'Profile quote reads fresh balance and previews cost without spending');
$unlocked = $m->unlock_profile($room,$buyer,$anonymousId);
check_group($unlocked['balance'] === 20 && $unlocked['url'] === '/profile/chat-member', 'Profile purchase deducts exactly 20 coins');
check_group((int)$db->where('id',1)->get('users')->row('coin_balance') === 20 && (int)$db->where('user_id',1)->where('ref_type','chat_profile')->get('coin_transactions')->row('amount') === -20, 'Profile purchase persists wallet and transaction');
$guestPerson = $m->person(2,$guest);
expect_group_error(function () use ($m,$room,$buyer,$guestPerson) { $m->unlock_profile($room,$buyer,$guestPerson['public_id']); },404,'Anonymous guests have no purchasable real profile');
check_group((int)$db->where('id',1)->get('users')->row('coin_balance') === 20, 'Unavailable profile does not spend coins');
check_group(array_keys($profile) === array('can_view_profile','profile_cost','badges','name','avatar','joined_at','streak') && $profile['name'] === 'Mây Bí Mật' && $profile['streak'] === 3, 'Anonymous popup keeps real identity hidden and includes purchase availability');
$m->action($room,$account,'presence',array('active'=>1));
$online = $m->online($room,$guest);
$anonymousOnline = array_values(array_filter($online, function ($p) use ($anonymousId) { return $p['id'] === $anonymousId; }));
check_group(count($anonymousOnline) === 1 && $anonymousOnline[0]['url'] === null && $anonymousOnline[0]['name'] === 'Mây Bí Mật', 'Online list hides member profile in anonymous room');
check_group($m->messages($room,$account)[0]['sender']['guest'], 'Logging in does not relabel old guest messages');
$m->auth->verified = false;
expect_group_error(function () use ($m,$room,$account) { $m->send($room,$account,'Unverified','unverified_message_key'); },403,'Unverified members cannot send');
$m->auth->verified = true;
$db->where('id',2)->update('chat_groups',array('status'=>'readonly')); $readonly = $m->group(2);
expect_group_error(function () use ($m,$readonly,$guest) { $m->send($readonly,$guest,'Readonly','readonly_message_key'); },403,'Read-only prevents sending');
$db->where('id',2)->update('chat_groups',array('status'=>'active'));
$admin = $db->where('id',1)->get('users')->row_array(); $m->auth->current = $admin;
$m->moderate($room,'pin',(string)$first['id'],'Ghim thử');
check_group($m->summary($m->group(2),$guest)['pinned']['id'] === $first['id'], 'Pin visible message');
$m->moderate($room,'delete',(string)$first['id'],'Xóa thử');
check_group(!$m->summary($m->group(2),$guest)['pinned'], 'Deleting message removes pin');
check_group(!$m->visible_message($room,$guest,$first['id']), 'Deleted content is unavailable');
$changes = $m->removed($room,$guest,array($first['id'],$reply['id']),0);
check_group(in_array($first['id'],$changes['removed'],true), 'Delete events invalidate old loaded messages');
$m->moderate($room,'ban',$m->person(2,$guest2)['public_id'],'Cấm thử');
expect_group_error(function () use ($m,$room,$guest2) { $m->messages($room,$guest2); },403,'Banned guest cannot read');
$m->moderate($room,'unban',$m->person(2,$guest2)['public_id'],'Gỡ cấm thử');
$m->action($room,$guest,'block',array('target'=>$m->person(2,$guest2)['public_id']));
check_group(!$m->visible_message($room,$guest,$reply['id']), 'Blocked identity messages filtered on server');
$db->where('id',2)->update('chat_groups',array('status'=>'closed'));
expect_group_error(function () use ($m,$guest) { $m->messages($m->group(2),$guest); },403,'Closed room denies history');
$db->where('id',2)->update('chat_groups',array('status'=>'active'));
$rateKey = hash_hmac('sha256','actor:'.$guest['key'],'chat-test-secret-only');
$db->query('INSERT INTO chat_group_rate(rate_key,bucket,hits) VALUES (?,?,8) ON DUPLICATE KEY UPDATE hits=8',array($rateKey,(int)floor(time()/60)));
expect_group_error(function () use ($m,$room,$guest) { $m->send($room,$guest,'Too fast','guest_rate_key_9999'); },429,'Guest rate limit enforced transactionally');
check_group($pdo->query('SELECT COUNT(*) FROM chat_group_outbox')->fetchColumn() > 0, 'Committed sends/moderation create outbox records');
$db->where('id',2)->update('chat_groups',array('allow_images'=>1));
$imageRoom = $m->group(2);
$imageKey = str_repeat('a',48) . '.webp';
$combined = $m->send($imageRoom,$account,$imageKey,'image_with_caption_01',0,'image','Ảnh và nội dung cùng tin');
check_group($combined['type'] === 'image' && $combined['caption'] === 'Ảnh và nội dung cùng tin', 'Image and caption serialize as one message');
$retryCombined = $m->send($imageRoom,$account,$imageKey,'image_with_caption_01',0,'image','Ảnh và nội dung cùng tin');
check_group($retryCombined['id'] === $combined['id'], 'Retry image with caption does not duplicate message');
expect_group_error(function () use ($m,$imageRoom,$account,$imageKey) { $m->send($imageRoom,$account,$imageKey,'image_with_caption_01',0,'image','Changed caption'); },409,'Retry cannot replace image caption');
check_group((int)$db->where('client_message_id','image_with_caption_01')->count_all_results('room_messages') === 1, 'Image and caption occupy a single database row');
$m->auth->current = $member;
expect_group_error(function () use ($m) { $m->delete_group(2); },403,'Members cannot delete groups');
$m->auth->current = $admin;
expect_group_error(function () use ($m) { $m->delete_group(1); },422,'Default group is protected against deletion');
$m->delete_group(2);
check_group(!$m->group(2) && $m->group(1), 'Deleting group preserves default group');
foreach (array('chat_group_people','chat_group_moderators','chat_group_reports','chat_group_outbox') as $table) check_group((int)$db->where('group_id',2)->count_all_results($table) === 0, 'Group deletion cleans ' . $table);
check_group((int)$db->where('room_id',2)->count_all_results('room_messages') === 0, 'Group deletion removes its messages');
check_group((int)$db->where('message_id',$combined['id'])->count_all_results('chat_group_reactions') === 0, 'Group deletion leaves no message reactions');
check_group((int)$db->where('group_id',2)->where('action','delete_group')->count_all_results('chat_group_logs') === 1, 'Group deletion retains an audit log');
expect_group_error(function () use ($m) { $m->delete_group(2); },404,'Deleting nonexistent group is rejected');
$groupModel = $m;
require FCPATH . 'database/migrate_chat_groups.php';
$m = $groupModel;
check_group((int)$pdo->query('SELECT COUNT(*) FROM chat_groups')->fetchColumn() === 1, 'Migration does not recreate deleted seed groups');
$db->where('id',1)->update('chat_groups',array('identity_mode'=>'guest'));
$anonymousDefault = $m->group(1);
$legacyAnonymous = $m->serialize($m->visible_message($anonymousDefault,$guest,$oldId),$guest);
check_group($legacyAnonymous['sender']['guest'] && $legacyAnonymous['sender']['url'] === null, 'Default group can hide legacy member identities in anonymous mode');
check_group($legacyAnonymous['sender']['has_account'] && !empty($legacyAnonymous['sender']['id']), 'Legacy member avatar supports anonymous profile actions in default group');
$db->where('id',$oldId)->update('room_messages',array('sender_public_id'=>str_repeat('f',32)));
$repairedDangling = $m->serialize($m->visible_message($anonymousDefault,$guest,$oldId),$guest);
check_group($repairedDangling['sender']['can_open_profile'] === true, 'Dangling legacy identity is repaired for registered sender');
$db->where('group_id',1)->where('actor_key','u:2')->update('chat_group_people',array('user_id'=>null));
$repairedAccount = $m->serialize($m->visible_message($anonymousDefault,$guest,$oldId),$guest);
check_group($repairedAccount['sender']['can_open_profile'] === true, 'Missing account link is repaired for registered sender');
$db->where('id',$oldId)->update('room_messages',array('sender_public_id'=>$anonymousId));
$repairedCrossGroup = $m->removed($anonymousDefault,$guest,array((int)$oldId),0);
check_group($repairedCrossGroup['sender_updates'][0]['message_id'] === (int)$oldId && $repairedCrossGroup['sender_updates'][0]['sender']['can_open_profile'] === true && $repairedCrossGroup['sender_updates'][0]['sender']['id'] === $legacyAnonymous['sender']['id'], 'Polling repairs wrong group identity and updates already loaded avatar by message ID');
$defaultPersonId = $legacyAnonymous['sender']['id'];
$defaultProfile = $m->anonymous_profile($anonymousDefault,$buyer,$defaultPersonId);
check_group($defaultProfile['can_view_profile'] && $defaultProfile['profile_cost'] === 20 && !isset($defaultProfile['url']), 'Converted default group offers the same 20 coin anonymous profile popup');
$db->where('id',1)->update('users',array('coin_balance'=>40));
$defaultUnlock = $m->unlock_profile($anonymousDefault,$buyer,$defaultPersonId);
check_group($defaultUnlock['balance'] === 20 && $defaultUnlock['url'] === '/profile/chat-member', 'Converted default group unlocks legacy sender profile for exactly 20 coins');
$db->insert('chat_groups',array('slug'=>'anonymous-parity','name'=>'Anonymous parity','identity_mode'=>'guest'));
$parityGroup = $m->group($db->insert_id());
$m->choose_nickname($parityGroup,$account,'Tên ở nhóm khác');
$parityMessage = $m->send($parityGroup,$account,'Same anonymous features','parity_anonymous_001');
$parityId = $parityMessage['sender']['id'];
check_group($parityId !== $defaultPersonId && $parityMessage['sender']['guest'] && $parityMessage['sender']['has_account'] && $parityMessage['sender']['url'] === null, 'New anonymous group uses independent identity with the same avatar actions');
expect_group_error(function () use ($m,$parityGroup,$buyer,$defaultPersonId) { $m->anonymous_profile($parityGroup,$buyer,$defaultPersonId); },404,'Anonymous profile identity cannot be used in another group');
$parityUnlock = $m->unlock_profile($parityGroup,$buyer,$parityId);
check_group($parityUnlock['balance'] === 0 && $parityUnlock['url'] === $defaultUnlock['url'], 'Both anonymous groups unlock the same member for 20 coins each');
require FCPATH . 'database/migrate_chat_groups.php';
$m = $groupModel;
check_group($m->group(1)['identity_mode'] === 'guest', 'Migration preserves changed default group mode');
$db->where('id',1)->update('chat_groups',array('identity_mode'=>'public'));
$publicDefault = $m->group(1);
expect_group_error(function () use ($m,$publicDefault,$guest) { $m->messages($publicDefault,$guest); },401,'Switching default group back to public revokes guest access');
$legacyPublic = $m->serialize($m->visible_message($publicDefault,$account,$oldId),$account);
check_group(!$legacyPublic['sender']['guest'] && $legacyPublic['sender']['url'] !== null && $legacyPublic['id'] === (int)$oldId, 'Switching back restores public profile and preserves original message');
$db->where('id',$parityGroup['id'])->update('chat_groups',array('identity_mode'=>'public'));
$parityPublic = $m->serialize($m->visible_message($m->group($parityGroup['id']),$buyer,$parityMessage['id']),$buyer);
check_group(!$parityPublic['sender']['guest'] && $parityPublic['sender']['url'] === $legacyPublic['sender']['url'], 'Both public groups expose the member profile directly without coin payment');

$db->where('id',1)->update('chat_groups',array('identity_mode'=>'guest'));
check_group(in_array(1, array_map('intval',array_column($m->catalog('', 'guest'),'id')),true), 'Anonymous catalog includes converted default group');
for ($i=0; $i<22; $i++) $db->insert('chat_groups',array('slug'=>'catalog-anonymous-'.$i,'name'=>'Anonymous '.$i,'identity_mode'=>'guest'));
check_group(count($m->catalog('', 'guest')) === 23, 'Anonymous catalog shows all groups beyond the old 20 group page limit');
$db->where('id',1)->update('chat_groups',array('identity_mode'=>'public'));
check_group(!in_array(1,array_map('intval',array_column($m->catalog('', 'guest'),'id')),true), 'Default group leaves anonymous catalog immediately after switching to public');
check_group(in_array(1,array_map('intval',array_column($m->catalog('', 'public'),'id')),true), 'Converted default group appears in public catalog');

echo "Isolated database retained for inspection: $testName\n";
