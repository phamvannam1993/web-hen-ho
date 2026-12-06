<?php if (!defined('BASEPATH')) { http_response_code(404); exit; } ?>
<h1>Phần bổ sung cho chính sách bảo mật</h1>
<h2>Lưu giữ và xử lý yêu cầu xoá</h2>
<p>Khi nhận yêu cầu, bộ phận hỗ trợ xác minh người gửi và phạm vi dữ liệu cần xử lý. Nếu có dữ liệu phải giữ lại, phản hồi cho người dùng phạm vi, lý do và thời điểm có thể xử lý tiếp theo từng nhóm dữ liệu.</p>
<h2>Dịch vụ hỗ trợ vận hành</h2>
<p>Bản công bố sẽ nêu danh tính và mục đích của các bên xử lý dữ liệu thực tế, gồm hạ tầng, dịch vụ gửi thư và đo lường truy cập. Người dùng có thể gửi yêu cầu về dữ liệu qua kênh liên hệ.</p>
<?php
// Duyệt nội bộ: xác nhận nhà cung cấp, cookie và cách quản lý lựa chọn,
// log/hạ tầng, vị trí dữ liệu, lịch lưu bản sao và quy trình xoá từng loại.
?>
