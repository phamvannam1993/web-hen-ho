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
class DailyNoticeInbox extends M_inbox_notice { public $load,$m_user,$m_daily,$m_notification,$realtime,$emailer; }
class DailyNoticeNotifications extends M_notification { public $load,$m_inbox_notice; }
$users=new M_user(); $users->db=$db;
$daily=new DailyNoticeModel(); $daily->db=$db; $daily->load=new DailyNoticeLoader(); $daily->m_user=$users;
$inbox=new DailyNoticeInbox(); $inbox->db=$db; $inbox->load=new DailyNoticeLoader();
$inbox->m_user=$users; $inbox->m_daily=$daily; $inbox->realtime=new DailyNoticeRealtime();
$inbox->emailer = new class { function new_message(...$args) {} };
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
check_group($pdo->query("SELECT sent_on FROM inbox_notice_deliveries WHERE kind LIKE 'daily_match%'")->fetchColumn()===$record['match_date'],'Deduplication follows the recommendation slot instead of midnight');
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
    "UPDATE user_preferences SET age_min=50 WHERE user_id=1",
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

// Two independent rounds, opposite-sex delivery and recommendation priority.
class SlotNoticeDaily extends DailyNoticeModel { public $clock; protected function now() { return $this->clock; } }
$daily=new SlotNoticeDaily(); $daily->db=$db; $daily->load=new DailyNoticeLoader();
$daily->m_user=$users; $daily->m_inbox_notice=$inbox; $inbox->m_daily=$daily;
$zone=new DateTimeZone('Asia/Ho_Chi_Minh');
$morningTime=(new DateTimeImmutable('today',$zone))->setTime(8,0);
$daily->clock=$morningTime->getTimestamp();
reset_daily_fixture();
$pdo->exec("UPDATE user_preferences SET seeking_gender='male' WHERE user_id=1");
$pdo->exec("UPDATE user_preferences SET seeking_gender='female' WHERE user_id=2");
$pdo->exec("UPDATE users SET bio=REPEAT('A',80),last_active_at=NOW() WHERE id=2");
$db->insert('users',array('uuid'=>'703f066a-1855-4b2a-887a-21c3812dbf94','slug'=>'evening-person',
    'display_name'=>'Evening Person','password_hash'=>'fixture','gender'=>'female','birthday'=>'1990-01-01',
    'avatar'=>'avatar.png','province_id'=>1,'status'=>'active','role'=>'member','last_active_at'=>date('Y-m-d H:i:s',strtotime('-20 days'))));
$extra=(int)$db->insert_id();
$db->insert('user_preferences',array('user_id'=>$extra,'seeking_gender'=>'all','purpose'=>'hen_ho'));
$before=daily_counts();
$morning=$daily->tao_cho(1);
check_group($morning && (int)$morning['match_user_id']===2 && (int)$morning['match_slot']===8,
    'Male recipient gets the highest-scoring eligible female in the morning');
check_group($morning['expires_at']===$morningTime->setTime(20,0)->format('Y-m-d H:i:s'), 'Morning round expires at 20:00');
$daily->clock=$morningTime->setTime(19,59,59)->getTimestamp();
check_group($daily->tao_cho(1)['id']===$morning['id'] && daily_counts()===array($before[0]+1,$before[1]+1),
    'Repeated morning requests do not send extra alerts');
$daily->clock=$morningTime->setTime(20,0)->getTimestamp();
$evening=$daily->tao_cho(1);
check_group($evening && (int)$evening['match_user_id']===$extra && (int)$evening['match_slot']===20
    && $evening['id']!==$morning['id'],'Evening round chooses another eligible female profile');
check_group($evening['expires_at']===$morningTime->modify('+1 day')->format('Y-m-d H:i:s')
    && daily_counts()===array($before[0]+2,$before[1]+2),'Each round delivers one alert and one bot message, with a 12-hour expiry');
$daily->tao_cho(1);
check_group(daily_counts()===array($before[0]+2,$before[1]+2),'Evening cron reruns are deduplicated');
$kinds=$pdo->query("SELECT kind FROM inbox_notice_deliveries WHERE user_id=1 ORDER BY kind")->fetchAll(PDO::FETCH_COLUMN);
sort($kinds);
check_group($kinds===array('daily_match_20','daily_match_8'),'Morning and evening have separate delivery keys');
$history=$daily->history(1,30,true);
check_group((int)$history[0]['match_slot']===20 && (int)$history[1]['match_slot']===8,'History shows both rounds in newest-first order');
$daily->clock=$morningTime->modify('+1 day')->setTime(0,15)->getTimestamp();
check_group($daily->tao_cho(1)['id']===$evening['id'] && daily_counts()===array($before[0]+2,$before[1]+2),
    'Midnight does not create a third recommendation or another alert');
$daily->clock=$morningTime->getTimestamp();
$female=$daily->tao_cho(2);
check_group($female && $female['gender']==='male','Female recipient gets a male profile even when her browsing preference is female');
$daily->clock=$morningTime->modify('+1 day')->getTimestamp();
$before=daily_counts();
check_group($daily->tao_cho(1)===null && daily_counts()===$before,'No fresh eligible opposite-sex profile means no forced or repeated recommendation');

// Upgrade the legacy one-round schema without dropping message or alert history.
$pdo->exec('DELETE FROM daily_matches');
$pdo->exec('ALTER TABLE daily_matches DROP INDEX uq_daily_user_slot, DROP COLUMN match_slot, ADD UNIQUE KEY uq_daily_user_date(user_id,match_date)');
$insert=$pdo->prepare('INSERT INTO daily_matches(user_id,match_user_id,match_date,expires_at) VALUES(1,2,?,?)');
$insert->execute(array($morningTime->format('Y-m-d'),$morningTime->modify('+1 day')->format('Y-m-d H:i:s')));
$pdo->exec('DELETE FROM inbox_notice_deliveries');
$insert=$pdo->prepare("INSERT INTO inbox_notice_deliveries(user_id,actor_user_id,kind,sent_on) VALUES(1,2,'daily_match',?)");
$insert->execute(array($morningTime->format('Y-m-d')));
$before=daily_counts();
require FCPATH.'database/migrate_daily_match_slots.php';
$legacy=$pdo->query('SELECT * FROM daily_matches')->fetch(PDO::FETCH_ASSOC);
check_group((int)$legacy['match_slot']===8 && $legacy['expires_at']===$morningTime->setTime(20,0)->format('Y-m-d H:i:s'),
    'Legacy recommendation becomes the morning round with the corrected expiry');
check_group($pdo->query('SELECT kind FROM inbox_notice_deliveries')->fetchColumn()==='daily_match_8','Upgrade retains the old morning delivery deduplication');
$insert=$pdo->prepare('INSERT INTO daily_matches(user_id,match_user_id,match_date,match_slot,expires_at) VALUES(1,?,?,20,?)');
$insert->execute(array($extra,$morningTime->format('Y-m-d'),$morningTime->modify('+1 day')->format('Y-m-d H:i:s')));
require FCPATH.'database/migrate_daily_match_slots.php';
check_group((int)$pdo->query('SELECT COUNT(*) FROM daily_matches')->fetchColumn()===2 && daily_counts()===$before,
    'Migration reruns preserve both rounds and all existing inbox and notification history');
echo "PASS: morning/evening rounds, opposite-sex matching, priority, unique sends, expiry and safe legacy migration.\n";
