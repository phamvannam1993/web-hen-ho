<?php
defined('BASEPATH') OR exit('No direct script access allowed');

return implode("\n", array_merge(array(
    '1. Dùng trên web',
    'Chọn việc bạn muốn làm để mở ngay tính năng tương ứng.',
    'Thêm ảnh và giới thiệu bản thân: ' . site_url('tai-khoan/ho-so'),
    'Tìm bạn theo khu vực và thả tim: ' . site_url('hen-ho'),
    'Xem gợi ý ghép đôi mỗi ngày: ' . site_url('tai-khoan/goi-y'),
    'Xem lượt thích và các cặp đã ghép: ' . site_url('tai-khoan/quan-tam'),
    'Đọc và gửi tin nhắn: ' . site_url('messenger'),
    'Trò chuyện nhóm trong Clubs: ' . site_url('clubs'),
    'Tìm người tâm sự theo chủ đề: ' . site_url('tam-su'),
    'Nhờ ban quản trị hỗ trợ hẹn hò: ' . site_url('form-hen-ho'),
    'Trung tâm trợ giúp: ' . site_url('tro-giup'),
    'Hẹn hò an toàn: ' . site_url('an-toan'),
), !app_install_enabled() ? array() : array(
    '',
    '2. Cài ứng dụng trên điện thoại',
    'Trên iPhone, mở Saigon Cupid bằng Safari, nhấn Chia sẻ rồi chọn “Thêm vào màn hình chính”.',
    '',
    'Trên Android, mở bằng Chrome, nhấn ⋮ rồi chọn “Cài đặt ứng dụng” hoặc “Thêm vào màn hình chính”.',
    'Cài đặt ứng dụng: ' . site_url('cai-dat-ung-dung'),
)));
