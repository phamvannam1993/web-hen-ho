<?php
/** Quyền phát, phòng, bình luận, quà và quản lý người xem, qua HTTP thật trên một database riêng.
 * Usage: php tests/livestream.php   (CHAT_TEST_DB_HOST / _USER / _PASS như rewards.php)
 * LiveKit được thay bằng một máy chủ giả ghi lại lời gọi. Không mở database của ứng dụng.
 */
if (PHP_SAPI === 'cli-server') {   // LiveKit giả
    file_put_contents(getenv('LIVE_FAKE_LOG'), json_encode(array('path'=>$_SERVER['REQUEST_URI'], 'auth'=>$_SERVER['HTTP_AUTHORIZATION'] ?? '', 'body'=>json_decode(file_get_contents('php://input'), true))) . "\n", FILE_APPEND | LOCK_EX);
    header('Content-Type: application/json');
    echo strpos($_SERVER['REQUEST_URI'], 'ListParticipants') ? '{"participants":[{"identity":"host"},{"identity":"' . getenv('LIVE_FAKE_VIEWER') . '"}]}' : '{}';
    return;
}
define('ROOT', dirname(__DIR__) . '/');
function check($ok, $message) { if (!$ok) throw new RuntimeException('FAIL ' . $message); echo "PASS $message\n"; }
$host = getenv('CHAT_TEST_DB_HOST') ?: '127.0.0.1'; $dbuser = getenv('CHAT_TEST_DB_USER') ?: 'root'; $pass = getenv('CHAT_TEST_DB_PASS') ?: '';
$testDb = 'sc_live_test_' . bin2hex(random_bytes(5));
$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $dbuser, $pass, array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$pdo->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); $pdo->exec("USE `$testDb`");
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)?\s+`?[a-z_]+`?\s*\(.*?\) ENGINE=InnoDB[^;]*;/si', file_get_contents(ROOT . 'database/schema.sql'), $ddl);
foreach ($ddl[0] as $sql) $pdo->exec($sql);
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$port = 18955; $url = "http://127.0.0.1:$port/"; $fakeLog = tempnam(sys_get_temp_dir(), 'lk-');
foreach (array('DB_HOST'=>$host, 'DB_USER'=>$dbuser, 'DB_PASS'=>$pass, 'DB_NAME'=>$testDb, 'CHAT_GROUPS_ENABLED'=>'0', 'APP_ENV'=>'development', 'APP_URL'=>$url, 'APP_KEY'=>'live-test-only',
    'REALTIME_SECRET'=>'live-test-only', 'REALTIME_HTTP_URL'=>'http://127.0.0.1:1', 'MAIL_HOST'=>'', 'LIVE_ENABLED'=>'1', 'LIVEKIT_URL'=>'ws://127.0.0.1:18956', 'LIVEKIT_API_KEY'=>'testkey', 'LIVEKIT_API_SECRET'=>'testsecret', 'LIVE_FAKE_LOG'=>$fakeLog, 'LIVE_FAKE_VIEWER'=>'u11-abcd') as $k=>$v) putenv("$k=$v");
function value($sql) { global $pdo; return $pdo->query($sql)->fetchColumn(); }

// Bảng tặng quà bản cũ được nâng cấp, chạy hai lần không lỗi
$pdo->exec('ALTER TABLE gift_transfers DROP KEY idx_gift_live, DROP COLUMN quantity, DROP COLUMN coins, DROP COLUMN live_id');
for ($i = 0; $i < 2; $i++) (function ($pdo) { require ROOT . 'database/migrate_live.php'; })($pdo);
check((int) value("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='gift_transfers' AND column_name IN ('quantity','coins','live_id')") === 3, 'Migration upgrades the first gift table and can run again');

$pdo->exec("INSERT INTO settings(`key`,`value`,`group`) VALUES ('otp_register','1','security')");
$pdo->exec("INSERT INTO provinces(id,name,slug) VALUES (1,'Hà Nội','ha-noi')"); $pdo->exec("INSERT INTO interests(id,name,slug) VALUES (1,'Cà phê','ca-phe')");
$hash = password_hash('secret123', PASSWORD_BCRYPT);
$add = $pdo->prepare("INSERT INTO users(id,uuid,email,password_hash,display_name,slug,gender,birthday,status,role,avatar,bio,province_id,email_verified_at,coin_balance,created_at,charge_enabled) VALUES (?,UUID(),?,?,?,?,'female','1996-01-01','active',?,?,'Chào bạn',1,?,?,?,0)");
$now = date('Y-m-d H:i:s'); $old = date('Y-m-d H:i:s', time() - 30 * 86400);
foreach (array(array(10, 'chu', 'member', 'uploads/a.webp', $now, 0, $old), array(11, 'xem', 'member', null, $now, 1500, $old), array(12, 'moi', 'member', null, null, 100, $now), array(13, 'chan', 'member', null, $now, 100, $old), array(14, 'admin', 'super_admin', null, $now, 0, $old)) as $u) {
    $add->execute(array($u[0], $u[1] . '@example.com', $hash, 'Bạn <' . $u[1] . '>', 'ban-' . $u[1], $u[2], $u[3], $u[4], $u[5], $u[6]));
}
$pdo->exec('INSERT INTO user_interests(user_id,interest_id) VALUES (10,1)'); $pdo->exec('INSERT INTO blocks(user_id,blocked_id) VALUES (10,13)');

$jars = array();
function http($who, $path, $data = null, $headers = array()) {
    global $jars, $url;
    if (!isset($jars[$who])) $jars[$who] = tempnam(sys_get_temp_dir(), 'lv-');
    $ch = curl_init($url . $path);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>$jars[$who], CURLOPT_COOKIEJAR=>$jars[$who], CURLOPT_TIMEOUT=>20, CURLOPT_HTTPHEADER=>$headers));
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $text = curl_exec($ch);
    return array('code'=>curl_getinfo($ch, CURLINFO_HTTP_CODE), 'to'=>(string) curl_getinfo($ch, CURLINFO_REDIRECT_URL), 'text'=>$text, 'json'=>json_decode($text, true));
}
function field($text, $name) { preg_match('/name="' . $name . '" value="([a-f0-9]+)"/', $text, $m); return $m[1] ?? ''; }
function act($who, $live, $action, $data = array()) {
    static $tokens = array();
    if (!isset($tokens[$who])) { preg_match('/"token":"([a-f0-9]+)"/', http($who, "live/$live")['text'], $m); $tokens[$who] = $m[1] ?? ''; }
    return http($who, "live/$live/$action", $data, array('X-Live-Token: ' . $tokens[$who]));
}
function sent($what) { global $fakeLog; $n = array(); foreach (file($fakeLog) as $l) { $r = json_decode($l, true); $r['event'] = isset($r['body']['data']) ? json_decode(base64_decode($r['body']['data']), true) : null; if (substr($r['path'], -strlen("/$what")) === "/$what" || ($r['event']['t'] ?? '') === $what) $n[] = $r; } return $n; }
function claims_of($jwt) { list($h, $b, $s) = explode('.', $jwt); check(hash_equals(rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$b", 'testsecret', true)), '+/', '-_'), '='), $s), 'Ticket is signed with the secret'); return json_decode(base64_decode(strtr($b, '-_', '+/')), true); }

$log = tempnam(sys_get_temp_dir(), 'lv-log-');
$ini = array('-d', 'opcache.enable=0'); foreach (array('gd') as $ext) if (!extension_loaded($ext)) $ini = array_merge($ini, array('-d', "extension=$ext"));
$out = array(1=>array('file', $log, 'a'), 2=>array('file', $log, 'a'));
$server = proc_open(array_merge(array(PHP_BINARY), $ini, array('-S', "127.0.0.1:$port", 'dev-server.php')), $out, $p1, ROOT);
$fake = proc_open(array(PHP_BINARY, '-S', '127.0.0.1:18956', __FILE__), $out, $p2, ROOT);
try {
    foreach (array($port, 18956) as $p) for ($i = 0; $i < 50 && !($probe = @fsockopen('127.0.0.1', $p)); $i++) usleep(100000);
    foreach (array('chu', 'xem', 'moi', 'chan', 'admin') as $who) {
        $r = http($who, 'dang-nhap', array('identity'=>$who . '@example.com', 'password'=>'secret123'));
        if ($r['code'] >= 400 || $r['to'] === '' || strpos($r['to'], 'dang-nhap') !== false) throw new RuntimeException("FAIL login $who " . $r['code'] . ' ' . $r['to']);
    }

    // Xin và duyệt quyền
    $page = http('moi', 'tai-khoan/livestream'); http('moi', 'tai-khoan/livestream', array('live_token'=>field($page['text'], 'live_token'), 'do'=>'request'));
    check((int) value('SELECT COUNT(*) FROM live_permissions') === 0 && strpos($page['text'], 'Chưa đạt') !== false, 'New account does not meet the conditions');
    $page = http('chu', 'tai-khoan/livestream'); $token = field($page['text'], 'live_token');
    http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'title'=>'Lén phát'));
    check((int) value('SELECT COUNT(*) FROM live_sessions') === 0, 'No room without permission');
    http('chu', 'tai-khoan/livestream', array('live_token'=>'x', 'do'=>'request')); check((int) value('SELECT COUNT(*) FROM live_permissions') === 0, 'Request needs the form token');
    http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'do'=>'request')); check(value('SELECT status FROM live_permissions WHERE user_id=10') === 'pending', 'Eligible member can request');
    check(strpos(http('xem', 'admin/live')['to'], 'admin/dang-nhap') !== false, 'Members cannot open the admin page');
    $admin = http('admin', 'admin/live'); $csrf = field($admin['text'], 'live_csrf');
    check(strpos($admin['text'], 'Bạn &lt;chu&gt;') !== false && stripos($admin['text'], 'PHP Error') === false, 'Admin sees the request');
    check(http('admin', 'admin/live/decide', array('live_csrf'=>'x', 'user'=>10, 'status'=>'approved'))['code'] === 403, 'Admin decision needs the token');
    http('admin', 'admin/live/decide', array('live_csrf'=>$csrf, 'user'=>10, 'status'=>'approved'));
    check(value('SELECT status FROM live_permissions WHERE user_id=10') === 'approved' && (int) value("SELECT COUNT(*) FROM notifications WHERE user_id=10 AND type='system'") === 1, 'Approval notifies the member');
    http('admin', 'admin/live/decide', array('live_csrf'=>$csrf, 'user'=>'moi@example.com', 'status'=>'approved')); check(value('SELECT status FROM live_permissions WHERE user_id=12') === 'approved', 'Admin can grant by email, without conditions');

    // Phòng
    $to = http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'title'=>'Tối <b>muộn</b>'))['to']; $id = (int) basename($to);
    check($id > 0 && strpos($to, 'live/') !== false, 'Host gets a room');
    check(strpos(http('khach', 'live')['text'], 'live/' . $id) === false && act('xem', $id, 'ticket')['code'] === 409, 'Room is hidden until it starts');
    $ticket = act('chu', $id, 'ticket')['json']; $c = claims_of($ticket['ticket']);
    check($ticket['url'] === 'ws://127.0.0.1:18956' && $c['iss'] === 'testkey' && $c['video']['canPublish'] === true && $c['video']['canPublishData'] === false && $c['exp'] <= time() + 600, 'Host ticket can publish');
    check(act('xem', $id, 'start')['code'] === 403 && act('chu', $id, 'start')['code'] === 200 && value("SELECT status FROM live_sessions WHERE id=$id") === 'live', 'Only the host starts');
    $list = http('khach', 'live')['text']; check(strpos($list, 'live/' . $id) !== false && strpos($list, 'Tối &lt;b&gt;') !== false, 'Guests see the live room, title escaped');
    $room = http('khach', "live/$id"); check($room['code'] === 200 && strpos($room['text'], 'lr-form') === false && stripos($room['text'], 'PHP Error') === false, 'Guests can open the room without a comment box');
    $c = claims_of(act('khach', $id, 'ticket')['json']['ticket']); check($c['video']['canPublish'] === false && $c['video']['canSubscribe'] === true && $c['sub'][0] === 'g', 'Viewer ticket can only watch');
    check(act('khach', $id, 'comment', array('text'=>'hi'))['code'] === 401 && act('moi', $id, 'comment', array('text'=>'hi'))['code'] === 403, 'Commenting needs a verified login');
    check(act('chan', $id, 'state')['code'] === 403 && strpos(http('chan', "live/$id")['text'], 'không thể xem') !== false, 'A blocked member cannot enter');

    // Bình luận, tim
    check(http('xem', "live/$id/comment", array('text'=>'x'), array('X-Live-Token: bad'))['code'] === 403, 'Actions need the token');
    $r = act('xem', $id, 'comment', array('text'=>'  Chào <script>  chị '));
    check($r['json']['comment']['text'] === 'Chào <script> chị' && count(sent('c')) === 1 && strpos(sent('c')[0]['auth'], 'Bearer ') === 0, 'Comment is saved and broadcast');
    check(act('xem', $id, 'comment', array('text'=>str_repeat('a', 201)))['code'] === 422 && act('xem', $id, 'comment', array('text'=>' '))['code'] === 422, 'Comment length is checked');
    for ($i = 0; $i < 6; $i++) $r = act('xem', $id, 'comment', array('text'=>"tin $i")); check($r['code'] === 429, 'Fast comments are limited');
    act('xem', $id, 'state'); $s = act('chu', $id, 'state')['json']; check($s['viewers'] === 1 && count($s['comments']) === 5 && $s['comments'][0]['id'] < $s['comments'][4]['id'], 'State lists viewers and comments in order');
    check(count(act('chu', $id, "state?after=" . $s['comments'][3]['id'])['json']['comments']) === 1, 'State returns only newer comments');
    check(act('xem', $id, 'like', array('n'=>900))['json']['likes'] === 20 && act('xem', $id, 'like', array('n'=>20))['json']['likes'] === 20, 'Likes are capped and throttled');

    // Quà
    $coins = function ($u) { return (int) value("SELECT coin_balance FROM users WHERE id=$u"); }; $stock = function ($u) { return (int) value("SELECT COALESCE(SUM(quantity),0) FROM gift_inventory WHERE user_id=$u"); };
    $pdo->exec("INSERT INTO gift_inventory VALUES (11,'bouquet',2)");
    $before = $coins(11); $gift = array('code'=>'bouquet', 'quantity'=>5, 'price'=>100, 'request_key'=>str_repeat('a', 32));
    check(act('xem', $id, 'gift', array('price'=>1) + $gift)['code'] === 409 && act('xem', $id, 'gift', array('quantity'=>-5) + $gift)['code'] === 422, 'Wrong price or quantity is refused');
    $r = act('xem', $id, 'gift', $gift)['json']; act('xem', $id, 'gift', $gift);
    $mission = (int) value("SELECT COALESCE(SUM(amount),0) FROM coin_transactions WHERE user_id=11 AND amount>0");
    check($coins(11) === $before - 300 + $mission && $stock(11) === 0 && $stock(10) === 5, 'Stock is used first, the rest is paid once');
    check($r['comment']['gift']['coins'] === 500 && count(array_filter(sent('c'), function ($e) { return isset($e['event']['c']['gift']); })) === 1, 'Gift appears once in the room');
    check(act('xem', $id, 'gift', array('code'=>'castle', 'quantity'=>1, 'price'=>5000, 'request_key'=>str_repeat('b', 32)))['code'] === 422 && $stock(10) === 5 && (int) value('SELECT COUNT(*) FROM gift_transfers') === 1, 'Too few coins sends nothing');
    check(act('chu', $id, 'gift', array('request_key'=>str_repeat('c', 32)) + $gift)['code'] === 422, 'Host cannot gift themselves');
    $s = act('chu', $id, 'state')['json']; check($s['top'][0]['coins'] === 500, 'Top list counts the gift value');
    $page = http('chu', 'tai-khoan/qua-tang')['text'];
    http('chu', 'tai-khoan/qua-tang/ban', array('gift_token'=>field($page, 'gift_token'), 'request_key'=>str_repeat('d', 32), 'code'=>'bouquet', 'quantity'=>5, 'coins'=>500));
    check($stock(10) === 0 && $coins(10) === 500, 'Host sells the gifts for coins');

    // Quản lý
    $cid = (int) value("SELECT MIN(id) FROM live_comments"); check(act('xem', $id, 'delete', array('id'=>$cid))['code'] === 403, 'Viewers cannot moderate');
    act('chu', $id, 'delete', array('id'=>$cid)); check(count(sent('del')) === 1 && in_array($cid, act('xem', $id, 'state')['json']['deleted'], true), 'Host deletes a comment');
    $pdo->exec('UPDATE live_comments SET created_at=created_at - INTERVAL 1 MINUTE');
    act('chu', $id, 'mute', array('user'=>11)); check(act('xem', $id, 'comment', array('text'=>'hi'))['code'] === 403, 'Muted viewer cannot comment');
    act('chu', $id, 'kick', array('user'=>11)); $k = sent('RemoveParticipant');
    check(count($k) === 1 && $k[0]['body']['identity'] === 'u11-abcd' && act('xem', $id, 'ticket')['code'] === 403 && act('xem', $id, 'state')['code'] === 403, 'Kicked viewer is disconnected and cannot return');
    act('admin', $id, 'report', array('reason'=>'spam')); act('admin', $id, 'report', array('reason'=>'spam')); check((int) value("SELECT COUNT(*) FROM reports WHERE target_type='user' AND target_id=10 AND note LIKE 'Livestream #$id:%'") === 1, 'Report reaches the admin list once');
    $admin = http('admin', 'admin/live')['text']; check(strpos($admin, "admin/live/stop/$id") !== false && stripos($admin, 'PHP Error') === false, 'Admin sees the running room');
    http('admin', "admin/live/stop/$id", array('live_csrf'=>$csrf));
    check(value("SELECT status FROM live_sessions WHERE id=$id") === 'ended' && count(sent('DeleteRoom')) === 1 && count(sent('end')) === 1, 'Admin stops the room');
    check(act('chu', $id, 'comment', array('text'=>'hi'))['code'] === 409 && act('chu', $id, 'state')['json']['status'] === 'ended', 'An ended room accepts nothing');
    check(strpos(http('chu', 'tai-khoan/livestream')['text'], 'Quà 500 xu') !== false, 'History shows the gift value');

    // Mất tín hiệu và thu hồi quyền
    $new = function () use ($token) { $id = (int) basename(http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'title'=>'Phòng'))['to']); act('chu', $id, 'start'); return $id; };
    $id = $new(); $pdo->exec("UPDATE live_sessions SET host_seen_at=host_seen_at - INTERVAL 5 MINUTE WHERE id=$id"); http('khach', 'live'); check(value("SELECT end_reason FROM live_sessions WHERE id=$id") === 'Người phát đã mất kết nối.', 'A lost host closes the room');
    $id = $new(); $next = $new(); check(value("SELECT status FROM live_sessions WHERE id=$id") === 'ended' && value("SELECT status FROM live_sessions WHERE id=$next") === 'live', 'A new room closes the old one');
    http('admin', 'admin/live/decide', array('live_csrf'=>$csrf, 'user'=>10, 'status'=>'revoked', 'reason'=>'Vi phạm')); check(value("SELECT status FROM live_sessions WHERE id=$next") === 'ended', 'Revoking closes the room');
    http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'title'=>'Phòng')); http('chu', 'tai-khoan/livestream', array('live_token'=>$token, 'do'=>'request'));
    check((int) value("SELECT COUNT(*) FROM live_sessions WHERE status<>'ended'") === 0 && value('SELECT status FROM live_permissions WHERE user_id=10') === 'revoked', 'Revoked member can neither stream nor request again');
    echo "ALL PASS\n";
} catch (Throwable $e) {
    echo $e->getMessage() . ' @' . $e->getLine() . "\n" . implode('', array_slice(file($log), -8)); $failed = true;
} finally {
    foreach (array($server, $fake) as $p) { proc_terminate($p); proc_close($p); }
    $pdo->exec("DROP DATABASE `$testDb`"); foreach (array_merge($jars, array($log, $fakeLog)) as $f) @unlink($f);
}
exit(empty($failed) ? 0 : 1);
