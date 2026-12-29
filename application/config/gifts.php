<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Quà là gói xu có hình: mua bằng xu, tặng được, và bán lại lấy xu (tỉ lệ ở Admin → Cấu hình).
 * Đổi tên hay biểu tượng ở đây là đủ; ĐỪNG đổi hoặc xoá mã đã bán vì mã nằm trong kho của thành viên.
 * Quà trong kho bán lại theo giá HIỆN TẠI, nên tăng giá là làm tăng giá trị kho đang có:
 * muốn đổi giá thì thêm món mới và cho món cũ 'selling'=>false (ngừng bán, ai đã có vẫn tặng và bán lại được).
 */
return array(
    'rose'      => array('name'=>'Hoa hồng',     'icon'=>'🌹', 'price'=>5),
    'coffee'    => array('name'=>'Ly cà phê',    'icon'=>'☕', 'price'=>10),
    'chocolate' => array('name'=>'Sô-cô-la',     'icon'=>'🍫', 'price'=>20),
    'cake'      => array('name'=>'Bánh kem',     'icon'=>'🎂', 'price'=>30),
    'bear'      => array('name'=>'Gấu bông',     'icon'=>'🧸', 'price'=>50),
    'bouquet'   => array('name'=>'Bó hoa hồng',  'icon'=>'💐', 'price'=>100),
    'ring'      => array('name'=>'Nhẫn đôi',     'icon'=>'💍', 'price'=>300),
    'car'       => array('name'=>'Siêu xe',      'icon'=>'🏎️', 'price'=>500),
    'rocket'    => array('name'=>'Tên lửa',      'icon'=>'🚀', 'price'=>1000),
    'crown'     => array('name'=>'Vương miện',   'icon'=>'👑', 'price'=>2000),
    'castle'    => array('name'=>'Lâu đài',      'icon'=>'🏰', 'price'=>5000),
);
