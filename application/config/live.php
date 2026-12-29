<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Giới hạn livestream. Admin cấp quyền trực tiếp thì bỏ qua các điều kiện xin. */
return array(
    'min_account_days' => 7,
    'require_kyc'      => false,   // bật khi quy trình xác minh hồ sơ đã sẵn sàng
    'require_phone'    => false,   // bật khi đã có xác thực số điện thoại qua SMS
    'max_minutes'      => 180,     // quá thời lượng này phòng tự kết thúc
    'max_rooms'        => 20,
    'max_viewers'      => 500,     // mỗi phòng
    'host_timeout'     => 90,      // giây mất tín hiệu người phát thì kết thúc phòng
    'quantities'       => array(1, 5, 10, 50),   // số lượng quà mỗi lần tặng trong phòng
);
