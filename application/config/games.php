<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Danh mục là nguồn chung cho sảnh và trang chơi.
$config['games'] = array(
    'tien-len-mien-nam' => array(
        'name' => 'Tiến lên miền Nam',
        'description' => 'Chơi với 3 máy hoặc vào phòng cùng bạn bè.',
        'view' => 'game/tien-len-mien-nam',
        'css' => array('assets/site/css/game/common.css', 'assets/site/css/game/tien-len.css'),
        'js' => array(
            'assets/site/js/game/tien-len/engine.js',
            'assets/site/js/game/tien-len/bot.js',
            'assets/site/js/game/tien-len/config.js',
            'assets/site/js/game/common/store.js',
            'assets/site/js/game/common/effects.js',
            'assets/site/js/game/tien-len/table.js',
            'assets/site/js/game/tien-len/local.js',
            'assets/site/js/game/common/online.js',
            'assets/site/js/game/common/menu.js',
            'assets/site/js/game/common/ui.js',
        ),
        'art' => 'assets/site/img/game/tien-len.svg',
        'label' => '1 người + 3 máy',
        'players' => 4,
        'status' => 'ready',
    ),
    'co-caro' => array(
        'name' => 'Cờ caro',
        'description' => 'Nối 5 quân trên bàn 15 × 15. Chơi với máy hoặc rủ bạn vào phòng.',
        'view' => 'game/co-caro',
        'css' => array('assets/site/css/game/common.css', 'assets/site/css/game/caro.css'),
        'js' => array(
            'assets/site/js/game/caro/engine.js',
            'assets/site/js/game/caro/bot.js',
            'assets/site/js/game/caro/config.js',
            'assets/site/js/game/common/store.js',
            'assets/site/js/game/common/effects.js',
            'assets/site/js/game/caro/table.js',
            'assets/site/js/game/caro/local.js',
            'assets/site/js/game/common/online.js',
            'assets/site/js/game/common/menu.js',
            'assets/site/js/game/common/ui.js',
        ),
        'art' => 'assets/site/img/game/caro.svg',
        'label' => '2 người hoặc chơi với máy',
        'players' => 2,
        'status' => 'ready',
    ),
);
