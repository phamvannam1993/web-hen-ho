<?php
// Run: php tests/notification_bot_view.php. No database or network writes.
define('BASEPATH', __DIR__);
define('APPPATH', dirname(__DIR__) . '/application/');
define('FCPATH', dirname(__DIR__) . '/');
function base_url($path = '') { return '/' . $path; }
function site_url($path = '') { return '/' . $path; }
require APPPATH . 'helpers/app_helper.php';
putenv('VOICE_ENABLED=1');
function render_notice_view($uuid) {
    $user = array('id' => 1);
    $partner = array('id' => 2, 'uuid' => $uuid, 'slug' => 'old-bot-slug', 'display_name' => 'Old bot name', 'nickname' => 'Old nickname');
    $can_send = true;
    $blocked_by_me = false;
    $blocked_user_ids = $conversations = $chat_groups = array();
    $conversation_id = 9;
    $message_action_token = 'fixture-token';
    $messages = array(array('id' => 1, 'sender_id' => 2, 'type' => 'system', 'content' => 'Bạn có thông báo mới', 'created_at' => '2026-12-21 08:00:00'));
    ob_start();
    include APPPATH . 'views/account/messages.php';
    return ob_get_clean();
}
function check_notice_view($ok, $message) { if (!$ok) throw new RuntimeException($message); }
$config = require APPPATH . 'config/notification_bot.php';
$bot = render_notice_view($config['uuid']);
check_notice_view(strpos($bot, 'Saigon Cupid Sticker') !== false && strpos($bot, 'Old nickname') === false, 'Existing bot identity must use the configured new name');
foreach (array('class="chat-form ', 'data-voice-call=', 'data-ig-add-peer=', 'data-ig-common=', 'name="receiver_id"', 'Chặn người này', '/profile/old-bot-slug') as $control) {
    check_notice_view(strpos($bot, $control) === false, 'Bot must not expose ' . $control);
}
check_notice_view(strpos($bot, 'data-read-only="1"') !== false && strpos($bot, 'data-pin-url=""') !== false, 'Bot message actions must be read-only');
check_notice_view(strpos($bot, 'Bạn có thông báo mới') !== false && strpos($bot, 'data-message-history=') !== false, 'Bot messages and history search remain available');
$normal = render_notice_view('ordinary-user');
foreach (array('class="chat-form ', 'data-voice-call=', 'data-ig-add-peer=', 'data-ig-common=') as $control) {
    check_notice_view(strpos($normal, $control) !== false, 'Normal conversation must keep ' . $control);
}
echo "PASS: Saigon Cupid Sticker renders read-only in Messenger; normal messaging and call controls remain intact.\n";
