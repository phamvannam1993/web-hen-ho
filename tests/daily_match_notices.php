<?php
// Real queries in a disposable MySQL DB. No real notifications or email delivery.
$dailyLogs=array();
function log_message($level,$message) { global $dailyLogs; $dailyLogs[]=$message; }
function gender_label($gender) { return $gender==='female'?'Nữ':'Nam'; }
function unique_slug($table,$slug) { return $slug; }
define('PROFILE_HTTP_FIXTURE_ONLY',true);
require __DIR__.'/profile_access.php';
require APPPATH.'models/M_user.php';
require APPPATH.'models/M_daily.php';
require APPPATH.'models/M_inbox_notice.php';
require APPPATH.'models/M_notification.php';
class DailyNoticeLoader { function model($name) {} function library($name) {} }
class DailyNoticeRealtime { public $rows=array(); function tin_rieng(...$args) { $this->rows[]=$args; } }
class DailyNoticeModel extends M_daily { public $load,$m_user,$m_inbox_notice; }
class DailyNoticeInbox extends M_inbox_notice { public $load,$m_user,$m_daily,$m_notification,$realtime; }
class DailyNoticeNotifications extends M_notification { public $load,$m_inbox_notice; }
$users=new M_user(); $users->db=$db;
$daily=new DailyNoticeModel(); $daily->db=$db; $daily->load=new DailyNoticeLoader(); $daily->m_user=$users;
$inbox=new DailyNoticeInbox(); $inbox->db=$db; $inbox->load=new DailyNoticeLoader();
$inbox->m_user=$users; $inbox->m_daily=$daily; $inbox->realtime=new DailyNoticeRealtime();
$notifications=new DailyNoticeNotifications(); $notifications->db=$db; $notifications->load=new DailyNoticeLoader();
$notifications->m_inbox_notice=$inbox; $inbox->m_notification=$notifications; $daily->m_inbox_notice=$inbox;
$pdo->exec("UPDATE users SET role='member',last_active_at=NOW(),bio='Một người bạn thích đọc sách',job='Giáo viên'");
function daily_counts() {
    global $pdo;
    return array((int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE type='daily_match'")->fetchColumn(),
        (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn());
}
function reset_daily_fixture() {
    global $pdo;
    $pdo->exec('DELETE FROM daily_matches'); $pdo->exec('DELETE FROM inbox_notice_deliveries');
    $pdo->exec('DELETE FROM likes'); $pdo->exec('DELETE FROM matches'); $pdo->exec('DELETE FROM blocks');
    $pdo->exec("UPDATE users SET profile_visible=1,avatar='avatar.png',birthday='1990-01-01',status='active',last_active_at=NOW() WHERE id IN (1,2)");
    $pdo->exec("UPDATE user_preferences SET seeking_gender='all',age_min=18,age_max=60 WHERE user_id IN (1,2)");
}
$record=$daily->tao_cho(1);
check_group($record && $daily->vua_tao && daily_counts()===array(1,1),'New suitable daily recommendation sends both an alert and a bot message');
$alert=$pdo->query("SELECT * FROM notifications WHERE type='daily_match'")->fetch(PDO::FETCH_ASSOC);
$message=$pdo->query('SELECT * FROM messages')->fetch(PDO::FETCH_ASSOC);
check_group(strpos($alert['title'],'Gợi ý ghép đôi')!==false && (int)$alert['actor_user_id']===2 && strpos($alert['url'],'tai-khoan/goi-y')!==false,'Alert identifies the recommended person and opens daily suggestions');
check_group(strpos($message['content'],'Gợi ý ghép đôi hôm nay: VIP Member')!==false
    && strpos($message['content'],'Nhắn tin: /messenger?to=2')!==false
    && strpos($message['content'],'đã ghép đôi!')===false,'Bot includes a profile summary and chat link without claiming a mutual match');
check_group($pdo->query("SELECT sent_on FROM inbox_notice_deliveries WHERE kind='daily_match'")->fetchColumn()===$record['match_date'],'Deduplication follows the 08:00 cycle instead of midnight');
$again=$daily->tao_cho(1);
check_group($again['id']===$record['id'] && !$daily->vua_tao && daily_counts()===array(1,1),'Repeated cron keeps the same recommendation and does not resend either channel');
check_group($inbox->deliver(1,2,'daily_match',(int)$record['id']+999)===null,'Wrong or stale daily event cannot send');
foreach (array('skipped','liked','matched','expired') as $status) {
    $db->where('id',$record['id'])->update('daily_matches',array('status'=>$status));
    check_group($daily->notify_today(1)===null && daily_counts()===array(1,1),'No reminders for already-handled daily status '.$status);
}
reset_daily_fixture();
$excluded=array(
    "UPDATE users SET profile_visible=0 WHERE id=2",
    "UPDATE users SET avatar=NULL WHERE id=2",
    "UPDATE users SET birthday=DATE_SUB(CURDATE(),INTERVAL 17 YEAR) WHERE id=2",
    "UPDATE users SET status='banned' WHERE id=2",
    "UPDATE users SET last_active_at=DATE_SUB(NOW(),INTERVAL 31 DAY) WHERE id=2",
    "UPDATE user_preferences SET seeking_gender='male' WHERE user_id=1",
    "INSERT INTO blocks(user_id,blocked_id) VALUES(1,2)",
    "INSERT INTO blocks(user_id,blocked_id) VALUES(2,1)",
    "INSERT INTO likes(user_id,target_type,target_id) VALUES(1,'user',2)",
);
foreach ($excluded as $sql) {
    reset_daily_fixture(); $pdo->exec($sql); $before=daily_counts();
    check_group($daily->tao_cho(1)===null && daily_counts()===$before,'No suitable user means no alert and no bot message: '.$sql);
}
foreach (array('messages','notifications') as $table) {
    reset_daily_fixture(); $before=daily_counts();
    $pdo->exec("CREATE TRIGGER fail_daily_notice BEFORE INSERT ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='daily notice fixture failure'");
    $record=$daily->tao_cho(1);
    check_group($record && daily_counts()===$before && (int)$pdo->query('SELECT COUNT(*) FROM inbox_notice_deliveries')->fetchColumn()===0,'Failure in '.$table.' rolls back both channels and deduplication');
    $pdo->exec('DROP TRIGGER fail_daily_notice');
    $daily->tao_cho(1);
    check_group(daily_counts()===array($before[0]+1,$before[1]+1),'Retry after '.$table.' failure sends both channels once');
    $daily->tao_cho(1);
    check_group(daily_counts()===array($before[0]+1,$before[1]+1),'Successful retry is not repeated');
}
reset_daily_fixture();
$bot=$users->notification_bot_id();
$db->insert('blocks',array('user_id'=>1,'blocked_id'=>$bot));
$before=daily_counts(); $daily->tao_cho(1);
check_group(daily_counts()===array($before[0]+1,$before[1]),'Blocking the bot is respected while the ordinary daily alert is still delivered');
$daily->tao_cho(1);
check_group(daily_counts()===array($before[0]+1,$before[1]),'A blocked bot does not cause repeated ordinary alerts');
check_group(count($dailyLogs)>=2,'Delivery failures are logged and leave the recommendation available');
echo "PASS: daily recommendation alerts, bot summaries, eligibility, cycle deduplication and atomic retry.\n";

// The scheduled entry point uses the same delivery path and is safe to rerun.
class CI_Controller { public $load,$db,$m_daily; }
require APPPATH.'controllers/Cron.php';
$cron=(new ReflectionClass('Cron'))->newInstanceWithoutConstructor();
$cron->load=new DailyNoticeLoader(); $cron->db=$db; $cron->m_daily=$daily;
ob_start(); $cron->goi_y_ngay(); $firstRun=ob_get_clean();
$afterCron=daily_counts();
check_group(strpos($firstRun,'chốt mới 1')!==false,'Scheduled task creates the remaining member recommendation');
ob_start(); $cron->goi_y_ngay(); $secondRun=ob_get_clean();
check_group(daily_counts()===$afterCron && strpos($secondRun,'chốt mới 0')!==false,'Running the daily cron twice does not resend either channel');
