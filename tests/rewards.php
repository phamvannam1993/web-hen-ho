<?php
/** Mốc nhận xu, mời bạn và bước đồng ý vào nhóm, qua HTTP thật trên một database riêng.
 * Usage: php tests/rewards.php   (CHAT_TEST_DB_HOST / _USER / _PASS như chat_groups_integration.php)
 * Không mở database của ứng dụng; database tạm được xoá khi xong.
 */
define('ROOT', dirname(__DIR__) . '/');
function check($ok, $message) { if (!$ok) throw new RuntimeException('FAIL ' . $message); echo "PASS $message\n"; }
$host = getenv('CHAT_TEST_DB_HOST') ?: '127.0.0.1'; $dbuser = getenv('CHAT_TEST_DB_USER') ?: 'root'; $pass = getenv('CHAT_TEST_DB_PASS') ?: '';
$testDb = 'sc_reward_test_' . bin2hex(random_bytes(5));
$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $dbuser, $pass, array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$pdo->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); $pdo->exec("USE `$testDb`");
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)?\s+`?[a-z_]+`?\s*\(.*?\) ENGINE=InnoDB[^;]*;/si', file_get_contents(ROOT . 'database/schema.sql'), $ddl);
foreach ($ddl[0] as $sql) $pdo->exec($sql);
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$port = 18951; $url = "http://127.0.0.1:$port/";
foreach (array('DB_HOST'=>$host, 'DB_USER'=>$dbuser, 'DB_PASS'=>$pass, 'DB_NAME'=>$testDb, 'CHAT_GROUPS_ENABLED'=>'1', 'APP_ENV'=>'development',
    'APP_URL'=>$url, 'APP_KEY'=>'reward-test-only', 'REALTIME_SECRET'=>'reward-test-only', 'REALTIME_HTTP_URL'=>'http://127.0.0.1:1', 'MAIL_HOST'=>'') as $k=>$v) putenv("$k=$v");
$argv = array('migration');
$outer = $pdo; require ROOT . 'database/migrate_chat_groups.php'; $pdo = $outer;
$pdo->exec("INSERT INTO settings(`key`,`value`,`group`) VALUES ('otp_register','0','security')");
$pdo->exec("INSERT INTO provinces(id,name,slug) VALUES (1,'Hà Nội','ha-noi')");
$pdo->exec("INSERT INTO interests(id,name,slug) VALUES (1,'Cà phê','ca-phe')");
$pdo->exec("INSERT INTO chat_groups(id,slug,name,description,rules) VALUES (50,'ca-phe','Hội Cà Phê','Chuyện cà phê','Tôn trọng nhau')");

// Bảng kiểu cũ (tự cộng xu): dòng đang có được coi là đã nhận, chạy lại không đổi gì
$pdo->exec("ALTER TABLE reward_claims DROP COLUMN claimed_at"); $pdo->exec("INSERT INTO users(id,uuid,email,password_hash,display_name,slug) VALUES (700,UUID(),'cu@example.com','x','Cũ','cu')");
$pdo->exec("INSERT INTO reward_claims(user_id,code,coins) VALUES (700,'profile_bio',10)");
for ($i = 0; $i < 2; $i++) (function ($pdo) { require ROOT . 'database/migrate_rewards.php'; })($pdo);
$pdo->exec("INSERT INTO reward_claims(user_id,code,coins) VALUES (700,'profile_area',5)");
check($pdo->query('SELECT code FROM reward_claims WHERE user_id=700 AND claimed_at IS NULL')->fetchAll(PDO::FETCH_COLUMN) === array('profile_area'), 'Migration keeps old rewards as already received');

$jars = array();
function http($who, $path, $data = null, $headers = array()) {
    global $jars, $url;
    if (!isset($jars[$who])) $jars[$who] = tempnam(sys_get_temp_dir(), 'rw-');
    $ch = curl_init($url . $path);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>$jars[$who], CURLOPT_COOKIEJAR=>$jars[$who], CURLOPT_TIMEOUT=>20, CURLOPT_HTTPHEADER=>$headers));
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $text = curl_exec($ch);
    return array('code'=>curl_getinfo($ch, CURLINFO_HTTP_CODE), 'to'=>curl_getinfo($ch, CURLINFO_REDIRECT_URL), 'text'=>$text, 'json'=>json_decode($text, true));
}
function register($who) {
    $r = http($who, 'dang-ky', array('display_name'=>'Bạn ' . $who, 'email'=>$who . '@example.com', 'password'=>'secret123', 'gender'=>'female', 'birthday'=>'1995-01-01', 'agree'=>'1'));
    check($r['code'] < 400 && strpos((string) $r['to'], 'bat-dau') !== false, "$who registers");
    return (int) value("SELECT id FROM users WHERE email='$who@example.com'");
}
function value($sql) { global $pdo; return $pdo->query($sql)->fetchColumn(); }
function claims($id) { global $pdo; return $pdo->query("SELECT code FROM reward_claims WHERE user_id=$id ORDER BY code")->fetchAll(PDO::FETCH_COLUMN); }
function mission($who) { static $t = array(); if (!isset($t[$who])) { preg_match('/mission_token: "([a-f0-9]+)"/', http($who, 'nhiem-vu')['text'], $m); $t[$who] = $m[1] ?? ''; } return $t[$who]; }
function claim($who, $code) { return http($who, 'nhiem-vu/nhan', array('mission_token'=>mission($who), 'code'=>$code)); }
function csrf($who, $slug) { preg_match('/data-csrf="([a-f0-9]+)"/', http($who, 'clubs/' . $slug)['text'], $m); return array('X-Chat-CSRF: ' . ($m[1] ?? '')); }

$log = tempnam(sys_get_temp_dir(), 'rw-log-');
// PHP 8.5 trên Windows có thể sập (0xC0000409) khi nhiều server dev dùng chung opcache.
$ini = array('-d', 'opcache.enable=0'); foreach (array('gd') as $ext) if (!extension_loaded($ext)) $ini = array_merge($ini, array('-d', "extension=$ext"));
$server = proc_open(array_merge(array(PHP_BINARY), $ini, array('-S', "127.0.0.1:$port", 'dev-server.php')), array(1=>array('file', $log, 'a'), 2=>array('file', $log, 'a')), $pipes, ROOT);
try {
    for ($i = 0; $i < 50 && !($probe = @fsockopen('127.0.0.1', $port)); $i++) usleep(100000);

    // Hồ sơ
    $an = register('an');
    check(claims($an) === array(), 'New account starts without milestones');
    $start = (int) value("SELECT coin_balance FROM users WHERE id=$an");
    http('an', 'tai-khoan/bat-dau', array('province_id'=>1, 'bio'=>'Thích cà phê sáng'));
    check(claims($an) === array('profile_area', 'profile_bio'), 'Each finished profile step is recorded');
    $wallet = function () use ($an) { return (int) value("SELECT coin_balance FROM users WHERE id=$an"); };
    $dot = function ($who) { return preg_match('/class="mission-dot"[^>]*hidden/', http($who, '')['text']) === 0; };
    check($wallet() === $start && $dot('an'), 'Finished steps wait for a click and show the red dot');
    check(claim('an', 'profile_avatar')['code'] === 422 && claim('an', 'nope')['code'] === 404, 'Unfinished or unknown missions pay nothing');
    check(http('an', 'nhiem-vu/nhan', array('mission_token'=>'x', 'code'=>'profile_bio'))['code'] === 403 && $wallet() === $start, 'Claiming needs the session token');
    $r = claim('an', 'profile_area')['json'];
    check($r['coins'] === 5 && $r['balance'] === $start + 5 && $r['waiting'] === 1 && $wallet() === $start + 5, 'Claiming returns the coins and the new balance');
    check(claim('an', 'profile_area')['code'] === 409 && $wallet() === $start + 5, 'A mission is claimed once');
    check(claim('an', 'profile_bio')['json']['waiting'] === 0 && !$dot('an'), 'The dot leaves after the last claim');
    check((int) value("SELECT COUNT(*) FROM notifications WHERE user_id=$an AND type='coin'") === 2, 'Every step sends one notification');
    check((int) value("SELECT balance_after FROM coin_transactions WHERE user_id=$an ORDER BY id DESC LIMIT 1") === $start + 15, 'Ledger matches the balance');
    http('an', 'tai-khoan/bat-dau', array('province_id'=>1, 'bio'=>'Đổi lời giới thiệu'));
    check((int) value("SELECT coin_balance FROM users WHERE id=$an") === $start + 15, 'Saving again never pays twice');
    $pdo->exec("UPDATE users SET avatar='uploads/x.webp' WHERE id=$an"); $pdo->exec("INSERT INTO user_interests(user_id,interest_id) VALUES ($an,1)");
    $page = http('an', 'nhiem-vu');
    check($page['code'] === 200 && in_array('profile_full', claims($an), true), 'Mission page records the completed profile');
    foreach (array('profile_avatar', 'profile_interests', 'profile_full') as $code) claim('an', $code);
    check((int) value("SELECT coin_balance FROM users WHERE id=$an") === $start + 55, 'Complete profile pays 55 coins in total');
    check(strpos($page['text'], 'moi-ban/') !== false && strpos($page['text'], 'href="' . $url . 'leaderboard"') !== false && strpos($page['text'], 'rw-board') === false && stripos($page['text'], 'PHP Error') === false, 'Mission page shows invite link and links to the weekly leaderboard');

    // /phan-thuong dùng chung khối phần thưởng với trang Nhiệm vụ
    $guest = http('khach', 'phan-thuong')['text'];
    check(substr_count($guest, 'data-reward-state="open"') === 14 && strpos($guest, 'mission_token') === false && strpos($guest, 'data-claim') === false, 'Guests see every mission but cannot claim');
    $pdo->exec("UPDATE reward_claims SET claimed_at=NULL WHERE user_id=$an AND code='profile_bio'");
    $old = http('an', 'tai-khoan/nhiem-vu'); $alone = http('an', 'nhiem-vu')['text'];
    check($old['code'] === 301 && $old['to'] === $url . 'nhiem-vu', 'Old missions address moves to the new page');
    check(strpos($alone, 'tk-side') === false && strpos(http('an', 'tai-khoan')['text'], 'tk-side') !== false, 'Missions page stands outside the account area');
    check(strpos((string) http('khach', 'nhiem-vu')['to'], 'dang-nhap?next=nhiem-vu') !== false, 'Guests log in and come back to missions');
    check(strpos((string) http('khach', 'leaderboard')['to'], 'dang-nhap?next=leaderboard') !== false, 'Guests log in and come back to the leaderboard');
    foreach (array('phan-thuong', 'nhiem-vu') as $p) {
        $hub = http('an', $p)['text'];
        check(substr_count($hub, 'data-claim="profile_bio"') === 1 && substr_count($hub, 'data-reward-state="claimed"') === 4 && preg_match('/mission_token: "[a-f0-9]{64}"/', $hub) === 1 && stripos($hub, 'PHP Error') === false, "$p offers the waiting reward and lists received ones");
    }
    $pdo->exec("UPDATE reward_claims SET claimed_at=NOW() WHERE user_id=$an AND code='profile_bio'");

    // Mời bạn
    $uuid = value("SELECT uuid FROM users WHERE id=$an");
    check(strpos(http('binh', 'moi-ban/' . $uuid)['to'], 'dang-ky') !== false, 'Invite link leads to registration');
    $binh = register('binh');
    check((int) value("SELECT inviter_id FROM referrals WHERE invitee_id=$binh") === $an, 'Registration remembers the inviter');
    check(!in_array('club_invite', claims($an), true), 'Empty invited account pays nothing yet');
    $pdo->exec("UPDATE users SET avatar='uploads/y.webp' WHERE id=$binh");
    http('binh', 'tai-khoan/bat-dau', array('province_id'=>1, 'bio'=>''));
    check(in_array('club_invite', claims($an), true), 'Inviter mission completes once the friend has a usable profile');

    // Đồng ý vào nhóm
    $landing = http('an', 'clubs/ca-phe');
    check(strpos($landing['text'], 'data-group-join') !== false && strpos($landing['text'], 'data-group-chat') === false, 'Group asks for consent first');
    $a = csrf('an', 'ca-phe'); $b = csrf('binh', 'ca-phe');
    foreach (array('messages', 'online', 'search?q=ab') as $read) check(http('an', 'ajax/nhom/50/' . $read)['code'] === 403, "Reading $read needs consent");
    check(http('an', 'ajax/nhom/50/open', array('x'=>1), $a)['code'] === 403, 'Realtime ticket needs consent');
    check(http('an', 'ajax/nhom/50/send', array('content'=>'Chưa vào nhóm', 'client_message_id'=>'reward_test_msg_00'), $a)['code'] === 403, 'Sending needs consent');
    check(http('an', 'ajax/phong-chat')['code'] === 403, 'Old shared-room endpoint needs consent');
    check(http('an', 'ajax/nhom/50/join', array('x'=>1))['code'] === 403 && !in_array('club_join', claims($an), true), 'Joining needs the CSRF token');
    $joined = http('an', 'ajax/nhom/50/join', array('x'=>1), $a);
    check($joined['code'] === 200 && ($joined['json']['ok'] ?? false) === true && in_array('club_join', claims($an), true), 'Joining returns clean JSON and completes the join mission: ' . substr($joined['text'], 0, 600));
    check(strpos(http('an', 'ajax/nhom-panel/50')['text'], 'data-group-chat') !== false, 'Chat opens after joining');
    http('binh', 'ajax/nhom/50/join', array('x'=>1), $b);

    // Tin có nội dung, trả lời, bảng vinh danh
    $send = function ($who, $h, $n, $text, $reply = '') { return http($who, 'ajax/nhom/50/send', array('content'=>$text, 'client_message_id'=>'reward_test_msg_' . $n, 'reply_to_id'=>$reply), $h); };
    $first = $send('an', $a, '01', 'Chào cả nhà, mình là An');
    check($first['code'] === 200, 'Member can send after joining');
    $send('an', $a, '02', 'ok'); $send('an', $a, '03', 'Chào cả nhà, mình là An');
    check(!in_array('club_messages', claims($an), true), 'Short and repeated messages do not count');
    $send('an', $a, '04', 'Quán nào yên tĩnh nhỉ?'); $own = $send('an', $a, '05', 'Mình hay uống bạc xỉu', $first['json']['message']['id']);
    check(in_array('club_messages', claims($an), true), 'Three meaningful messages count');
    check(!in_array('club_topic', claims($an), true), 'Replying to yourself is not a discussion');
    $send('binh', $b, '06', 'Quán ở Hồ Tây rất yên tĩnh', $own['json']['message']['id']);
    check(in_array('club_topic', claims($binh), true), 'Replying to another member counts');
    $list = array_column(http('an', 'ajax/nhom/0/sticky')['json']['groups'], null, 'id');
    check(array_keys($list) === array(50), 'Message list only has joined groups');

    // Làm quen: chỉ tính khi hai bên cùng nhắn
    http('an', 'ajax/send-message', array('receiver_id'=>$binh, 'content'=>'Chào Bình nhé'));
    check((int) value("SELECT COUNT(*) FROM messages WHERE sender_id=$an") === 1 && !in_array('club_friend', claims($an), true), 'One-sided message is not a new friend');
    http('binh', 'ajax/send-message', array('receiver_id'=>$an, 'content'=>'Chào An'));
    check(in_array('club_friend', claims($an), true) && in_array('club_friend', claims($binh), true), 'A reply completes the mission for both people');
    $board = http('an', 'leaderboard');
    check($board['code'] === 200 && substr_count($board['text'], 'rw-card rw-board') === 4 && strpos($board['text'], 'Hội Cà Phê') !== false && stripos($board['text'], 'PHP Error') === false, 'Weekly leaderboard lists real activity on its own page');
    check((int) value("SELECT coin_balance-(SELECT SUM(amount) FROM coin_transactions WHERE user_id=$an) FROM users WHERE id=$an") === 0, 'Wallet equals the sum of its ledger');

    // Tài khoản có từ trước nút tham gia: giữ mọi nhóm, kể cả nhóm chưa mở lần nào
    check(strpos(http('an', 'messenger')['text'], 'data-inbox-group="1"') === false, 'New account does not see an unjoined group in Messages');
    check((int) value("SELECT COUNT(*) FROM chat_group_people WHERE group_id=1") === 0, 'Nobody is added to a group automatically');
    check(strpos(http('an', 'clubs')['text'], 'cg-card-join is-joined') !== false && strpos(http('an', 'clubs')['text'], '>Tham gia</span>') !== false, 'Clubs page offers joining per group');
    $pdo->exec("UPDATE settings SET `value`='$an' WHERE `key`='chat_auto_join_max_user_id'");
    check(strpos(http('an', 'messenger')['text'], 'data-inbox-group="1"') !== false, 'Existing account keeps every group');
    check(strpos(http('an', 'clubs/hen-ho-4-phuong')['text'], 'data-group-join') === false, 'Existing account is not asked to join');
    check(strpos(http('binh', 'messenger')['text'], 'data-inbox-group="1"') === false, 'Newer account is unaffected');
    $pdo->exec("UPDATE settings SET `value`='0' WHERE `key`='chat_auto_join_max_user_id'"); $pdo->exec("DELETE FROM chat_group_people WHERE group_id=1");

    // Quà tặng
    $giftPage = function ($who, $to = 0) { $t = http($who, 'tai-khoan/qua-tang' . ($to ? '?to=' . $to : ''))['text']; preg_match('/name="gift_token" value="([a-f0-9]+)"/', $t, $m); return array($t, $m[1] ?? ''); };
    list($text, $token) = $giftPage('an', $binh);
    check($token !== '' && strpos($text, 'Cửa hàng') !== false && stripos($text, 'PHP Error') === false, 'Gift page renders');
    $coins = function ($id) { return (int) value("SELECT coin_balance FROM users WHERE id=$id"); };
    $stock = function ($id) { return (int) value("SELECT COALESCE(SUM(quantity),0) FROM gift_inventory WHERE user_id=$id"); };
    $before = $coins($an); $buy = array('gift_token'=>$token, 'request_key'=>str_repeat('a', 32), 'code'=>'rose', 'price'=>5, 'quantity'=>2);
    http('an', 'tai-khoan/qua-tang/mua', array('gift_token'=>'x') + $buy);
    check($coins($an) === $before && $stock($an) === 0, 'Buying needs the session token');
    http('an', 'tai-khoan/qua-tang/mua', $buy); http('an', 'tai-khoan/qua-tang/mua', $buy);
    check($coins($an) === $before - 10 && $stock($an) === 2, 'Double submit buys once');
    foreach (array(array('price'=>1), array('quantity'=>-3), array('quantity'=>9999), array('code'=>'crown', 'price'=>300), array('code'=>'none')) as $i => $bad)
        http('an', 'tai-khoan/qua-tang/mua', $bad + array('request_key'=>str_repeat((string) $i, 32)) + $buy);
    check($coins($an) === $before - 10 && $stock($an) === 2 && (int) value("SELECT COUNT(*) FROM gift_purchases WHERE user_id=$an") === 1, 'Wrong price, quantity, code or too few coins change nothing');
    $gift = array('gift_token'=>$token, 'request_key'=>str_repeat('b', 32), 'code'=>'rose', 'to'=>$binh, 'note'=>'Tặng <b>Bình</b>');
    http('an', 'tai-khoan/qua-tang/tang', array('to'=>$an, 'request_key'=>str_repeat('c', 32)) + $gift);
    $pdo->exec("INSERT INTO blocks(user_id,blocked_id) VALUES ($binh,$an)"); http('an', 'tai-khoan/qua-tang/tang', $gift);
    check($stock($an) === 2 && (int) value('SELECT COUNT(*) FROM gift_transfers') === 0, 'No gifts to yourself or to someone who blocked you');
    $pdo->exec('DELETE FROM blocks'); $before = $coins($an); $binhCoins = $coins($binh);
    http('an', 'tai-khoan/qua-tang/tang', $gift); http('an', 'tai-khoan/qua-tang/tang', $gift);
    check($stock($an) === 1 && (int) value("SELECT COUNT(*) FROM gift_transfers WHERE receiver_id=$binh") === 1, 'Double submit gives one gift');
    check((int) value("SELECT COUNT(*) FROM notifications WHERE user_id=$binh AND type='gift'") === 1, 'Receiver gets one notification');
    check(in_array('gift_first', claims($an), true) && $coins($an) === $before && claim('an', 'gift_first')['json']['balance'] === $before + 5 && $coins($binh) === $binhCoins, 'First gift completes its mission; receiver gets no coins');
    list($text) = $giftPage('binh');
    check(strpos($text, 'Tặng &lt;b&gt;Bình') !== false && strpos($text, 'Hoa hồng × 1') !== false, 'Receiver sees the gift with an escaped note');
    http('an', 'tai-khoan/qua-tang/tang', array('request_key'=>str_repeat('d', 32)) + $gift); http('an', 'tai-khoan/qua-tang/tang', array('request_key'=>str_repeat('e', 32)) + $gift);
    check($stock($an) === 0 && (int) value('SELECT COUNT(*) FROM gift_transfers') === 2, 'An empty stock cannot be given away');
    list($text, $token) = $giftPage('binh'); $sell = array('gift_token'=>$token, 'request_key'=>str_repeat('1', 32), 'code'=>'rose', 'quantity'=>2, 'coins'=>10);
    check($stock($binh) === 2 && strpos($text, 'Bán hết') !== false, 'Received gifts join the stock and can be sold');
    http('binh', 'tai-khoan/qua-tang/ban', array('coins'=>999) + $sell); http('binh', 'tai-khoan/qua-tang/ban', array('request_key'=>str_repeat('2', 32), 'quantity'=>3, 'coins'=>15) + $sell);
    check($stock($binh) === 2 && $coins($binh) === $binhCoins, 'Wrong value or more than the stock sells nothing');
    http('binh', 'tai-khoan/qua-tang/ban', $sell); http('binh', 'tai-khoan/qua-tang/ban', $sell);
    check($stock($binh) === 0 && $coins($binh) === $binhCoins + 10, 'Selling pays the full price once');
    check((int) value("SELECT coin_balance-(SELECT SUM(amount) FROM coin_transactions WHERE user_id=$an) FROM users WHERE id=$an") === 0, 'Wallet still equals its ledger');

    // Lời mời tải app đang ẩn, bật lại bằng cấu hình
    check(strpos(http('new', '')['text'], 'data-install-app') === false && strpos(http('new', '')['text'], 'install-dialog') !== false, 'App prompts are hidden');
    $pdo->exec("INSERT INTO settings(`key`,`value`,`group`) VALUES ('show_app_install','1','moderation')");
    check(substr_count(http('new', '')['text'], 'data-install-app') >= 3, 'Setting brings app prompts back');
    $pdo->exec("DELETE FROM settings WHERE `key`='show_app_install'");

    // Nhóm ẩn danh: khách cũng phải đồng ý, bảng vinh danh không lộ tên thật
    $g = csrf('khach', 'phong-chat-an-danh');
    check(http('khach', 'ajax/nhom/2/messages')['code'] === 403, 'Guest needs consent too');
    check(http('khach', 'ajax/nhom/2/join', array('x'=>1), $g)['code'] === 200 && http('khach', 'ajax/nhom/2/messages')['code'] === 200, 'Guest can join without an account');
    $pdo->exec('DELETE FROM room_messages WHERE room_id=50');
    http('an', 'ajax/nhom/2/join', array('x'=>1), $a); http('an', 'ajax/nhom/2/nickname', array('nickname'=>'Mây Bí Mật'), $a);
    http('an', 'ajax/nhom/2/send', array('content'=>'Tâm sự ẩn danh đêm nay', 'client_message_id'=>'reward_test_msg_10'), $a);
    $page = http('binh', 'leaderboard')['text'];
    check(strpos($page, 'Mây Bí Mật') !== false && strpos($page, 'Bạn an') === false, 'Weekly titles keep anonymous names');
    $home = http('new', '');
    check($home['code'] === 200 && strpos($home['text'], 'home-mobile-banner') !== false && strpos($home['text'], 'home-honor') === false, 'Weekly titles are hidden on the home page for now');

    // Bài viết và trang công khai
    $article = http('new', 'vua-tim-nguoi-thuong-vua-tang-thu-nhap');
    check($article['code'] === 200 && strpos($article['text'], 'banner-income-20261227') !== false && strpos($article['text'], '{{') === false, 'Banner article renders');
    check(strpos(http('new', '')['text'], 'href="' . $url . 'vua-tim-nguoi-thuong-vua-tang-thu-nhap"') !== false, 'Home banner opens the article');
    foreach (array('clubs', 'phan-thuong', 'cong-hien', 'nguoi-la-thanh-quen-xa-la-thanh-thuong', 'huong-dan/tang-qua', 'tro-giup', 'xu-va-vip', 'huong-dan/nhom-chat') as $p) {
        $r = http('new', $p); check($r['code'] === 200 && stripos($r['text'], 'PHP Error') === false, "$p renders");
    }
    echo "Rewards checks passed.\n";
} catch (Throwable $e) {
    echo $e->getMessage(), "\n", implode("\n", array_slice(preg_grep('/Accepted|Closing/', file($log), PREG_GREP_INVERT), -15)); $failed = true;
} finally {
    proc_terminate($server); proc_close($server);
    $pdo->exec("DROP DATABASE `$testDb`");
    foreach ($jars as $jar) @unlink($jar);
}
exit(empty($failed) ? 0 : 1);
