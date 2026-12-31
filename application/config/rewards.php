<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Xu thưởng cho từng mốc. Mỗi mốc chỉ trao một lần cho mỗi tài khoản.
 * Đổi số xu ở đây là đủ; ĐỪNG đổi mã mốc (khoá mảng) vì mã đã lưu trong reward_claims.
 */
return array(
    'profile_avatar'    => array('group'=>'profile', 'name'=>'Thêm ảnh đại diện',    'coins'=>10, 'goal'=>1, 'url'=>'tai-khoan/ho-so', 'hint'=>'Chọn một ảnh rõ mặt của bạn.'),
    'profile_area'      => array('group'=>'profile', 'name'=>'Chọn khu vực',         'coins'=>5,  'goal'=>1, 'url'=>'tai-khoan/ho-so', 'hint'=>'Để được gợi ý người ở gần.'),
    'profile_bio'       => array('group'=>'profile', 'name'=>'Viết lời giới thiệu',  'coins'=>10, 'goal'=>1, 'url'=>'tai-khoan/ho-so', 'hint'=>'Một câu về bản thân là đủ.'),
    'profile_interests' => array('group'=>'profile', 'name'=>'Chọn sở thích',        'coins'=>10, 'goal'=>1, 'url'=>'tai-khoan/ho-so', 'hint'=>'Chọn ít nhất một sở thích.'),
    'profile_full'      => array('group'=>'profile', 'name'=>'Hoàn thiện hồ sơ',     'coins'=>20, 'goal'=>4, 'url'=>'tai-khoan/ho-so', 'hint'=>'Đủ ảnh đại diện, khu vực, giới thiệu và sở thích.'),

    'club_join'     => array('group'=>'club', 'name'=>'Tham gia 1 nhóm chat',            'coins'=>5,  'goal'=>1, 'url'=>'clubs', 'hint'=>'Chọn một nhóm và bấm “Đồng ý và tham gia”.'),
    'club_messages' => array('group'=>'club', 'name'=>'Gửi 3 tin nhắn có nội dung',      'coins'=>10, 'goal'=>3, 'url'=>'clubs', 'hint'=>'Trong nhóm chat, mỗi tin từ 10 ký tự và không trùng nhau.'),
    'club_friend'   => array('group'=>'club', 'name'=>'Làm quen 1 người mới',            'coins'=>10, 'goal'=>1, 'url'=>'hen-ho', 'hint'=>'Nhắn tin riêng và được người ấy trả lời.'),
    'club_topic'    => array('group'=>'club', 'name'=>'Tham gia một chủ đề thảo luận',   'coins'=>10, 'goal'=>1, 'url'=>'clubs', 'hint'=>'Dùng “Trả lời” để đáp lại tin của người khác trong nhóm.'),
    'club_invite'   => array('group'=>'club', 'name'=>'Mời bạn bè tham gia',             'coins'=>30, 'goal'=>1, 'url'=>'nhiem-vu#moi-ban', 'hint'=>'Bạn của bạn đăng ký qua liên kết mời, xác thực email, thêm ảnh và khu vực.'),

    'connect_likes' => array('group'=>'connect', 'name'=>'Thả tim 5 người',               'coins'=>5,  'goal'=>5, 'url'=>'hen-ho', 'hint'=>'Thả tim những hồ sơ khiến bạn tò mò.'),
    'connect_match' => array('group'=>'connect', 'name'=>'Ghép đôi lần đầu',              'coins'=>10, 'goal'=>1, 'url'=>'swipe-match', 'hint'=>'Hai người cùng thả tim cho nhau.'),
    'gift_first'    => array('group'=>'connect', 'name'=>'Tặng món quà đầu tiên',         'coins'=>5,  'goal'=>1, 'url'=>'tai-khoan/qua-tang', 'hint'=>'Mua một món trong cửa hàng rồi tặng người bạn quý.'),
    'gift_three'    => array('group'=>'connect', 'name'=>'Tặng quà cho 3 người khác nhau','coins'=>15, 'goal'=>3, 'url'=>'tai-khoan/qua-tang', 'hint'=>'Món nào cũng được tính.'),
);
