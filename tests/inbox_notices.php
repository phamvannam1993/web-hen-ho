<?php
// Disposable MySQL DB; exercises real notification and bot-inbox writes.
$noticeLogs = array();
function log_message($level,$message) { global $noticeLogs; $noticeLogs[]=$message; }
function gender_label($gender) { return $gender === 'female' ? 'Nữ' : 'Nam'; }
function unique_slug($table,$slug) { return $slug; }
define('PROFILE_HTTP_FIXTURE_ONLY', true);
require __DIR__ . '/profile_access.php';
require APPPATH . 'models/M_user.php';
require APPPATH . 'models/M_inbox_notice.php';
require APPPATH . 'models/M_notification.php';
class NoticeLoader { function model($name) {} function library($name) {} }
class NoticeRealtime {
    public $rows=array();
    function tin_rieng($conversation,$row,$sender,$receiver) { $this->rows[]=array($conversation,$row,$sender,$receiver); }
}
class NoticeInbox extends M_inbox_notice { public $load,$m_user,$realtime,$emailer; }
class NoticeNotifications extends M_notification { public $load,$m_inbox_notice; }
$users = new M_user(); $users->db=$db;
$inbox = new NoticeInbox(); $inbox->db=$db; $inbox->load=new NoticeLoader();
$inbox->emailer = new class {
    public $rows = array();
    function new_message($recipient, $sender, $conversation) { $this->rows[] = array($recipient, $sender['id'], $conversation); }
};
$inbox->m_user=$users; $inbox->realtime=new NoticeRealtime();
$notifications = new NoticeNotifications(); $notifications->db=$db;
$notifications->load=new NoticeLoader(); $notifications->m_inbox_notice=$inbox;
$pdo->exec("UPDATE users SET charge_enabled=0,job='Giáo viên',bio='<script>unsafe</script> Thích đọc sách',phone='PRIVATE_PHONE',shared_email='PRIVATE_EMAIL' WHERE id=2");
$pdo->exec("INSERT INTO likes(user_id,target_type,target_id) VALUES (2,'user',1)");
function notice_count() { global $pdo; return (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(); }
$notifications->push(1,'like','Like',null,null,2);
check_group(notice_count()===1, 'Like notification creates a real bot inbox message');
$row=$pdo->query('SELECT * FROM messages ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$content=$row['content'];
foreach (array('VIP Member vừa thích bạn','Nữ · 30 tuổi · Test Province','Nghề nghiệp: Giáo viên','Thích đọc sách','Nhắn tin: /messenger?to=2','Xem hồ sơ: /profile/vip-member') as $text) {
    check_group(strpos($content,$text)!==false, 'Bot summary includes '.$text);
}
check_group(strpos($content,'PRIVATE_')===false && strpos($content,'<script>')===false,'Summary excludes private contact fields and HTML');
$bot=$pdo->query('SELECT * FROM users WHERE id='.(int)$row['sender_id'])->fetch(PDO::FETCH_ASSOC);
$botConfig=require APPPATH.'config/notification_bot.php';
check_group($bot['uuid']===$botConfig['uuid'] && $bot['status']==='locked','Dedicated bot cannot sign in or appear as a dating member');
check_group($pdo->query('SELECT last_message_id FROM conversations WHERE id='.(int)$row['conversation_id'])->fetchColumn()==$row['id'],'Notice updates inbox ordering and preview');
check_group(count($inbox->realtime->rows)===1,'Committed notice is published in realtime');
$notifications->push(1,'like','Like',null,null,2);
check_group(notice_count()===1 && count($inbox->realtime->rows)===1,'Repeated like notification does not duplicate inbox message or realtime');
check_group($inbox->emailer->rows == array(array(1, $bot['id'], $row['conversation_id'])), 'One message email for a deduplicated bot notice');
$notifications->push(1,'system','Unrelated event');
check_group(notice_count()===1,'Unrelated notices remain outside bot inbox');
$pdo->exec('UPDATE inbox_notice_deliveries SET sent_on=DATE_SUB(CURDATE(),INTERVAL 2 DAY)');
check_group($inbox->deliver(1,2,'like')!==null && notice_count()===2,'A later-day event may send another notice');
$pdo->exec('DELETE FROM inbox_notice_deliveries');
foreach (array(array('profile_visible'=>0),array('avatar'=>null),array('status'=>'banned')) as $update) {
    $db->where('id',2)->update('users',$update);
    check_group($inbox->deliver(1,2,'like')===null && notice_count()===2,'Unavailable actor never gets a summary');
    $db->where('id',2)->update('users',array('profile_visible'=>1,'avatar'=>'avatar.png','status'=>'active'));
}
foreach (array(array(1,2),array(2,1),array(1,(int)$bot['id']),array((int)$bot['id'],1)) as $block) {
    $db->insert('blocks',array('user_id'=>$block[0],'blocked_id'=>$block[1]));
    check_group($inbox->deliver(1,2,'like')===null && notice_count()===2,'Blocks in either direction suppress bot notices');
    $pdo->exec('DELETE FROM blocks');
}
$db->where('id',1)->update('users',array('status'=>'locked'));
check_group($inbox->deliver(1,2,'like')===null,'Unavailable recipient never gets a bot notice');
$db->where('id',1)->update('users',array('status'=>'active'));
check_group($inbox->deliver(1,1,'like')===null && $inbox->deliver(1,2,'view')===null,'Self and unsupported events cannot send');
$pdo->exec("DELETE FROM likes");
check_group($inbox->deliver(1,2,'like')===null,'A stale event cannot send after the like disappears');
$pdo->exec("INSERT INTO likes(user_id,target_type,target_id) VALUES (2,'user',1)");
$pdo->exec("CREATE TRIGGER fail_inbox_notice BEFORE INSERT ON messages FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='notice fixture failure'");
$notifications->push(1,'like','Like',null,null,2);
check_group(notice_count()===2 && (int)$pdo->query('SELECT COUNT(*) FROM inbox_notice_deliveries')->fetchColumn()===0,'Failed bot write rolls back its reservation and message');
check_group(count($noticeLogs)>0,'Bot failure is logged without failing the original notification');
$pdo->exec('DROP TRIGGER fail_inbox_notice');
$notifications->push(1,'like','Like',null,null,2);
check_group(notice_count()===3,'Delivery can succeed after a rolled-back failure');
$pdo->exec('INSERT INTO matches(user_low_id,user_high_id) VALUES (1,2)');
$notifications->push(1,'match','Match',null,null,2);
$notifications->push(2,'match','Match',null,null,1);
check_group(notice_count()===5,'Successful match notifies both participants with a partner summary');
$notifications->push(1,'match','Match',null,null,2);
check_group(notice_count()===5,'Match notice is deduplicated independently of like notices');
// Migration reruns retain delivery history.
require FCPATH.'database/migrate_inbox_notices.php';
check_group((int)$pdo->query('SELECT COUNT(*) FROM inbox_notice_deliveries')->fetchColumn()===3,'Migration rerun preserves deduplication records');
echo "PASS: inbox summaries, direct actions, privacy, event filtering, deduplication, rollback and realtime.\n";

// Exercise the entry point used by web, API and daily-match likes.
require APPPATH.'models/M_interaction.php';
class NoticeEmailer { public $matches=0; function matched($a,$b) { $this->matches++; } }
class NoticeInteraction extends M_interaction {
    public $load,$m_notification,$emailer;
    function like_profile_error($id) { return null; } // Completion is tested separately.
}
$interaction=new NoticeInteraction(); $interaction->db=$db; $interaction->load=new NoticeLoader();
$interaction->m_notification=$notifications; $interaction->emailer=new NoticeEmailer();
$pdo->exec('DELETE FROM likes'); $pdo->exec('DELETE FROM matches'); $pdo->exec('DELETE FROM inbox_notice_deliveries');
$before=notice_count();
$like=$interaction->toggle_like(2,'user',1);
check_group($like['liked'] && !$like['matched'] && notice_count()===$before+1,'A real incoming like sends the new bot summary');
$unlike=$interaction->toggle_like(2,'user',1);
check_group(!$unlike['liked'] && notice_count()===$before+1,'Unliking sends no bot message');
$interaction->toggle_like(2,'user',1);
check_group(notice_count()===$before+1,'Unliking and liking again cannot spam inbox summaries');
$match=$interaction->toggle_like(1,'user',2);
check_group($match['matched'] && notice_count()===$before+3 && $interaction->emailer->matches===1,'Like-back sends exactly two match summaries and preserves match email');
check_group((int)$pdo->query('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE c.user_low_id=1 AND c.user_high_id=2')->fetchColumn()===0,'Bot never impersonates either person in their direct conversation');
check_group(strpos($interaction->message_permission(1,(int)$bot['id']),'Nhắn tin ngay')!==false,'Bot inbox guides user to message the actual person');
$pdo->prepare('UPDATE users SET display_name=?,nickname=?,status=? WHERE id=?')->execute(array('Old bot name','Old nickname','active',$bot['id']));
check_group($interaction->message_permission(1,(int)$bot['id'])!==null, 'Bot rejects replies even if its status was accidentally changed');
foreach (array('text','image') as $type) {
    $before=notice_count();
    $sent=$interaction->send_message(1,(int)$bot['id'],'Reply test',$type);
    check_group(!$sent['ok'] && notice_count()===$before, 'Bot rejects '.$type.' writes without storing messages');
}
$users->notification_bot_id();
$renamed=$pdo->query('SELECT * FROM users WHERE id='.(int)$bot['id'])->fetch(PDO::FETCH_ASSOC);
check_group($renamed['display_name']==='Saigon Cupid Sticker' && !$renamed['nickname'] && $renamed['status']==='locked', 'Existing bot is renamed in place and remains locked');
$botRows=array_values(array_filter($interaction->conversations(1),function ($r) use ($bot) { return (int)$r['other_id']===(int)$bot['id']; }));
check_group(count($botRows)===1 && $botRows[0]['is_notification_bot'] && $botRows[0]['display_name']==='Saigon Cupid Sticker', 'Existing conversation history is preserved and marked read-only');
require APPPATH . 'libraries/Voice.php';
function setting($key, $default = '') { return $default; }
function get_instance() { return $GLOBALS['noticeVoiceCi']; }
$GLOBALS['noticeVoiceCi']=(object)array('db'=>$db,'load'=>new NoticeLoader(),'m_interaction'=>$interaction);
$voice=new Voice();
$pdo->exec('UPDATE users SET status="active",email_verified_at=NOW() WHERE id IN (1,2,'.(int)$bot['id'].')');
check_group($voice->peer((int)$botRows[0]['id'],1)===null && $voice->peer((int)$botRows[0]['id'],(int)$bot['id'])===null, 'Audio and video authorization rejects the bot in both directions even if accidentally active');
$normalConversation=$interaction->conversation_with(1,2);
check_group($voice->peer((int)$normalConversation['id'],1)!==null, 'Normal verified users retain call authorization');
