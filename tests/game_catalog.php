<?php
// Danh mục thuần PHP, không khởi động CodeIgniter hay kết nối database.
define('BASEPATH', __DIR__);
$root = dirname(__DIR__) . '/';
$config = array();
require $root . 'application/config/games.php';
function check_game($ok, $message) {
    if (!$ok) { fwrite(STDERR, 'FAIL: ' . $message . "\n"); exit(1); }
}
check_game(!empty($config['games']), 'Danh mục trống');
foreach ($config['games'] as $slug => $game) {
    check_game((bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug), 'Slug: ' . $slug);
    foreach (array('name', 'description', 'view', 'css', 'js', 'label', 'art', 'players', 'status') as $key) {
        check_game(isset($game[$key]) && $game[$key] !== '', $slug . ' thiếu ' . $key);
    }
    check_game(in_array($game['status'], array('ready', 'soon'), true), 'Trạng thái');
    check_game(is_file($root . $game['art']) && substr($game['art'], -4) === '.svg', 'Hình ' . $slug);
    check_game(is_int($game['players']) && $game['players'] > 0, 'Số người');
    check_game(strpos($game['view'], '..') === false && is_file($root . 'application/views/' . $game['view'] . '.php'), 'View ' . $slug);
    foreach (array('css', 'js') as $type) {
        check_game(is_array($game[$type]) && count($game[$type]) > 0, $type . ' trống');
        foreach ($game[$type] as $asset) {
            check_game(strpos($asset, 'assets/site/' . $type . '/game/') === 0 && strpos($asset, '..') === false && is_file($root . $asset), 'Asset ' . $asset);
        }
    }
}
check_game(is_file($root . 'assets/site/css/game/hub.css'), 'CSS sảnh');
$routes = file_get_contents($root . 'application/config/routes.php');
check_game(strpos($routes, "\$route['game'] = 'game/index'") !== false, 'Route sảnh');
check_game(strpos($routes, "\$route['game/([a-z0-9-]+)'] = 'game/play/\$1'") !== false, 'Route chơi');
echo 'PASS: ' . count($config['games']) . " game, slug, metadata, view, CSS/JS và routes.\n";
