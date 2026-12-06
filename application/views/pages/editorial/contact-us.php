<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p>Gửi yêu cầu tới <a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a> hoặc gọi <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $contact['phone'])) ?>"><?= e($contact['phone']) ?></a>. Đơn vị vận hành là <?= e($contact['company']) ?>.</p>
<h2>Thông tin nên gửi</h2>
<ul>
<li><strong>Tài khoản:</strong> Email đăng ký, tên hiển thị, thao tác gặp lỗi, thiết bị và nội dung lỗi.</li>
<li><strong>Thanh toán:</strong> Mã đơn, số tiền, thời điểm và mã giao dịch. Che số dư, số tài khoản đầy đủ và giao dịch không liên quan trong ảnh.</li>
<li><strong>Vi phạm:</strong> Liên kết hồ sơ hoặc phòng, tên hiển thị, thời điểm và bằng chứng liên quan. Xem <a href="<?= site_url('bao-cao-vi-pham') ?>">cách báo cáo</a>.</li>
<li><strong>Dữ liệu cá nhân:</strong> Gửi từ email đăng ký và nêu rõ muốn truy cập, sửa hay xoá dữ liệu nào. Xem <a href="<?= site_url('xoa-tai-khoan') ?>">hướng dẫn xoá tài khoản</a>.</li>
<li><strong>Hợp tác:</strong> Tên đơn vị, mục tiêu, hình thức đề xuất và đầu mối phản hồi. Xem <a href="<?= site_url('hop-tac') ?>">thông tin hợp tác</a>.</li>
</ul>
<p>Không gửi mật khẩu, mã OTP, liên kết đặt lại mật khẩu hoặc thông tin đăng nhập ngân hàng.</p>
