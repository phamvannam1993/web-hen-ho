<?php if (!defined('BASEPATH')) { http_response_code(404); exit; } ?>
<h1>Thanh toán và hoàn tiền</h1>
<h2>Tạo đơn và kiểm tra giao dịch</h2>
<p>Đăng nhập và mở <a href="<?= site_url('tai-khoan/nap-xu') ?>">Nạp xu / VIP</a>. Chọn gói đang mở bán, kiểm tra giá, phương thức và mã đơn. Nếu dùng chuyển khoản, làm theo thông tin tài khoản và nội dung thanh toán hiển thị tại ví. Hệ thống ghi nhận xu hoặc VIP sau khi đơn được xác nhận.</p>
<p>Kiểm tra trạng thái đơn và lịch sử xu tại ví. Nếu đã trả tiền nhưng đơn còn chờ, giao dịch bị trùng hoặc nội dung chuyển khoản sai, giữ chứng từ và tránh tạo lại giao dịch trước khi được hướng dẫn.</p>
<h2>Gửi yêu cầu đối soát hoặc hoàn tiền</h2>
<p>Dùng email đăng ký để <a href="<?= site_url('contact-us') ?>">liên hệ hỗ trợ</a>. Cung cấp mã đơn, phương thức, thời điểm, số tiền, mã giao dịch và lý do yêu cầu. Che thông tin không liên quan trên chứng từ. Không gửi OTP, mật khẩu hoặc thông tin đăng nhập ngân hàng.</p>
<p>Yêu cầu được đối chiếu với đơn và lịch sử ghi nhận, bao gồm trường hợp giao dịch trùng hoặc sai. Bộ phận hỗ trợ phản hồi sau khi xác minh giao dịch và hướng dẫn bước tiếp theo.</p>
<?php
// Duyệt nội bộ trước công bố: kênh thanh toán thực tế, đầu mối đối soát,
// trường hợp đủ điều kiện hoàn, phí, thời hạn, phương thức hoàn và quyền lợi đã dùng.
?>
