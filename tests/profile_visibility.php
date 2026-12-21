<?php
// Real SQL against a disposable database; never modifies application accounts.
define('PROFILE_HTTP_FIXTURE_ONLY', true);
require __DIR__ . '/profile_access.php';
require APPPATH . 'models/M_user.php';
require APPPATH . 'models/M_province.php';
class VisibilityUser extends M_user { public $auth, $load, $m_setting; }
class VisibilityProvince extends M_province { public $load, $m_user; }
class VisibilitySettings { public function all() { return array(); } }
class VisibilityLoader { public function model($name) {} }
class VisibilityAuth { public function check() { return false; } }
$model = new VisibilityUser();
$model->db = $db; $model->auth = new VisibilityAuth();
$model->load = new VisibilityLoader(); $model->m_setting = new VisibilitySettings();
$province = new VisibilityProvince();
$province->db = $db; $province->load = new VisibilityLoader(); $province->m_user = $model;
$pdo->exec('ALTER TABLE users DROP COLUMN profile_visible');
require FCPATH . 'database/migrate_profile_visibility.php';
check_group((int)$pdo->query('SELECT SUM(profile_visible) FROM users')->fetchColumn() === 2, 'Migration preserves existing visibility by default');
$pdo->exec("UPDATE users SET created_at='2020-01-01', last_active_at=NOW()");
foreach (array(1, 0, 1) as $visible) {
    $db->where('id', 2)->update('users', array('profile_visible'=>$visible));
    check_group(count($model->search(array('keyword'=>'VIP Member'))) === $visible, 'Search respects visibility '.$visible);
    check_group($model->count_search(array('keyword'=>'VIP Member')) === $visible, 'Search count agrees with results '.$visible);
    check_group(count($model->deck(null, 'female')) === $visible, 'Swipe deck respects visibility '.$visible);
    check_group($model->count_deck(null, 'female') === $visible, 'Swipe deck count agrees '.$visible);
    check_group(count($model->dating_hero_members()) === $visible, 'Hero portraits respect visibility '.$visible);
    check_group(count($model->by_purpose('hen_ho')) === $visible, 'Purpose recommendations respect visibility '.$visible);
    check_group((int)$province->with_member_count()[0]['member_count'] === $visible, 'Province totals respect visibility '.$visible);
    check_group($model->find(2)['id'] == 2 && $model->by_slug('vip-member')['id'] == 2, 'Hidden member remains available to owner and internal account operations');
}
$pdo->exec('UPDATE users SET profile_visible=0 WHERE id=2');
require FCPATH . 'database/migrate_profile_visibility.php';
check_group((int)$pdo->query('SELECT profile_visible FROM users WHERE id=2')->fetchColumn() === 0, 'Rerunning migration preserves user opt-out');
check_group((int)$pdo->query("SHOW COLUMNS FROM users LIKE 'profile_visible'")->fetch(PDO::FETCH_ASSOC)['Default'] === 1, 'Future users default to visible');
echo "PASS: profile visibility migration, search, swipe, recommendations, province counts and restoration.\n";

// Stored relationship cards must obey the same rule as discovery, even locally.
require APPPATH . 'models/M_interaction.php';
require APPPATH . 'models/M_interest_badge.php';
require APPPATH . 'models/M_daily.php';
class VisibilityInteraction extends M_interaction { public $load, $m_user; }
class VisibilityBadge extends M_interest_badge { public $load, $m_user; }
class VisibilityDaily extends M_daily { public $load, $m_user; }
$relations = new VisibilityInteraction();
$badges = new VisibilityBadge();
$daily = new VisibilityDaily();
foreach (array($relations, $badges, $daily) as $part) {
    $part->db = $db; $part->load = new VisibilityLoader(); $part->m_user = $model;
}
$pdo->exec("INSERT INTO likes(user_id,target_type,target_id) VALUES (1,'user',2),(2,'user',1)");
$pdo->exec('INSERT INTO matches(user_low_id,user_high_id) VALUES (1,2)');
$pdo->exec('INSERT INTO profile_views(viewer_id,owner_id) VALUES (2,1)');
$pdo->exec("INSERT INTO daily_matches(user_id,match_user_id,match_date,expires_at) VALUES (1,2,CURDATE(),DATE_ADD(NOW(),INTERVAL 1 DAY))");
$base = array('profile_visible'=>1, 'avatar'=>'avatar.png', 'province_id'=>1,
    'birthday'=>'1990-01-01', 'display_name'=>'VIP Member', 'status'=>'active');
$_SERVER['HTTP_HOST'] = 'localhost:8080';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$cases = array(
    'complete'=>array(), 'hidden'=>array('profile_visible'=>0),
    'no avatar'=>array('avatar'=>null), 'empty avatar'=>array('avatar'=>''),
    'blank avatar'=>array('avatar'=>'   '), 'no province'=>array('province_id'=>null),
    'no birthday'=>array('birthday'=>null), 'underage'=>array('birthday'=>date('Y-m-d',strtotime('-17 years'))),
    'empty name'=>array('display_name'=>''), 'blank name'=>array('display_name'=>'   '),
    'inactive'=>array('status'=>'pending'), 'no preferences'=>array(), 'restored'=>array(),
);
foreach ($cases as $label=>$changes) {
    $db->where('id',2)->update('users',array_merge($base,$changes));
    $db->where('user_id',2)->delete('user_preferences');
    if ($label !== 'no preferences') $db->insert('user_preferences',array('user_id'=>2,'seeking_gender'=>'all','purpose'=>'hen_ho'));
    $expected = in_array($label, array('complete','restored'), true) ? 1 : 0;
    $actual = array(
        count($model->search(array('keyword'=>'VIP Member'))), $model->count_search(array('keyword'=>'VIP Member')),
        count($model->deck(null,'female')), $model->count_deck(null,'female'),
        count($model->dating_hero_members()), count($model->by_purpose('hen_ho')),
        (int)$province->with_member_count()[0]['member_count'],
        count($relations->liked_me(1)), $relations->liked_me_count(1),
        count($relations->my_likes(1)), $relations->my_likes_count(1),
        count($relations->matches(1)), $relations->matches_count(1),
        count($relations->viewers(1)), $relations->viewer_count(1),
        count($daily->history(1,30,true)),
    );
    foreach ($badges->counts(1,false) as $value) $actual[] = $value;
    check_group(count(array_filter($actual, function ($count) use ($expected) { return $count !== $expected; })) === 0,
        'All discovery, interest lists, history and badges agree: '.$label);
}
check_group((int)$pdo->query('SELECT COUNT(*) FROM likes')->fetchColumn() === 2
    && (int)$pdo->query('SELECT COUNT(*) FROM matches')->fetchColumn() === 1,
    'Filtering preserves likes and matches for restoration');
