<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p>Chọn hướng dẫn theo việc bạn muốn làm. Nếu cần hỗ trợ riêng, hãy chuẩn bị email đăng ký và mô tả vấn đề.</p>
<h2>Tài khoản và kết nối</h2>
<ul><li><a href="<?= site_url('huong-dan/dang-ky') ?>">Tạo tài khoản, xác thực và lấy lại mật khẩu</a></li><li><a href="<?= site_url('huong-dan/ho-so') ?>">Cập nhật hồ sơ và quyền riêng tư</a></li><li><a href="<?= site_url('huong-dan/ghep-doi') ?>">Thả tim, ghép đôi và nhắn tin</a></li><li><a href="<?= site_url('huong-dan/nhom-chat') ?>">Tham gia nhóm trò chuyện</a></li><?php if (app_install_enabled()): ?><li><a href="<?= site_url('cai-dat-ung-dung') ?>">Thêm website vào màn hình chính</a></li><?php endif; ?></ul>
<h2>Xu, an toàn và dữ liệu</h2>
<ul><li><a href="<?= site_url('xu-va-vip') ?>">Xu, VIP và kiểm tra đơn nạp</a></li><li><a href="<?= site_url('huong-dan/mo-ho-so') ?>">Phí mở hồ sơ và quyền xem liên hệ</a></li><li><a href="<?= site_url('huong-dan/tang-qua') ?>">Mua quà và tặng quà</a></li><li><a href="<?= site_url('phan-thuong') ?>">Phần thưởng và chuỗi hoạt động</a></li><li><a href="<?= site_url('bao-cao-vi-pham') ?>">Báo cáo vi phạm</a></li><li><a href="<?= site_url('xoa-tai-khoan') ?>">Yêu cầu xoá tài khoản</a></li></ul>
<h2>Câu hỏi thường gặp</h2>
<h3>Vì sao hồ sơ chưa xuất hiện?</h3><p>Kiểm tra thông tin bắt buộc, ảnh và tiêu chí tìm bạn trong Chỉnh sửa hồ sơ. Trang tài khoản hiển thị mức độ hoàn thiện.</p>
<h3>Có cần ghép đôi mới nhắn tin được không?</h3><p>Bạn có thể mở Nhắn tin từ hồ sơ nếu tài khoản và thiết lập của người nhận cho phép.</p>
<h3>Đã chuyển khoản mà chưa thấy xu?</h3><p>Kiểm tra trạng thái trong Nạp xu / VIP và gửi mã đơn, mã giao dịch cho bộ phận hỗ trợ. Tránh chuyển thêm để thử.</p>
