# Bàn giao trang tĩnh Saigon Cupid

- [x] Đối chiếu route, CMS, sitemap, header và footer. Đọc luồng tài khoản, quyền hồ sơ, chat, ví xu, báo cáo, xoá và cài ứng dụng web.
- [x] Hoàn thiện sáu trang hiện có tại URL cũ. Thêm mười hai trang công khai và một bản nháp thanh toán.
- [x] Dùng chung bảng danh mục cho định tuyến và lập chỉ mục. Nội dung mặc định nằm trong source. Bản CMS đang xuất bản và có nội dung biên tập được ưu tiên. Hai bản seed ngắn của Nội quy và Điều khoản cùng bản liên hệ mẫu được nhận diện theo đúng nội dung cũ để dùng bản mặc định mới. Không có thao tác ghi vào bảng `pages`.
- [x] Sắp lại footer, thay liên kết tạm bằng đích thật và kiểm tra định dạng đường dẫn mạng xã hội.
- [ ] Chủ website duyệt thông tin vận hành và các bản nháp nội bộ bên dưới.

## Nội dung đã triển khai

| URL | Nội dung |
| --- | --- |
| `/gioi-thieu` | Cộng đồng, các cách kết nối, cách bắt đầu và đơn vị vận hành |
| `/contact-us` | Kênh liên hệ hiện có và thông tin cần gửi theo từng yêu cầu |
| `/policies-center` | Giới hạn tuổi, hồ sơ, nội dung, trò chuyện, xử lý và phản ánh |
| `/dieu-khoan` | Trách nhiệm sử dụng, nội dung, xu, VIP và tài khoản |
| `/bao-mat` | Phạm vi xử lý dữ liệu theo chức năng thực tế, cookie, Analytics và yêu cầu dữ liệu |
| `/an-toan` | Lừa đảo, gặp mặt, bảo vệ dữ liệu, chặn và báo cáo |
| `/tro-giup` | Danh mục hướng dẫn và câu hỏi thường gặp |
| `/huong-dan/dang-ky` | Tạo tài khoản, xác thực, đăng nhập, đặt lại mật khẩu |
| `/huong-dan/ho-so` | Thông tin hồ sơ, ảnh chờ duyệt và quyền riêng tư |
| `/huong-dan/ghep-doi` | Thích, bỏ qua, nhắn tin và phân biệt các quyền |
| `/huong-dan/nhom-chat` | Clubs, tên giả, quản trị và nhóm riêng trong Tin nhắn |
| `/xu-va-vip` | Số dư, quyền lợi VIP, đơn nạp và đối soát cơ bản |
| `/huong-dan/mo-ho-so` | Giá lấy từ cấu hình, tiền chuyển cho chủ hồ sơ và quyền mở đã mua |
| `/xoa-tai-khoan` | Gửi yêu cầu xác minh và phân biệt xoá tài khoản với xoá hội thoại |
| `/bao-cao-vi-pham` | Báo cáo hồ sơ, tin nhóm và gửi bằng chứng tin riêng |
| `/phan-thuong` | Chuỗi hoạt động, mốc thưởng và xu thưởng |
| `/cai-dat-ung-dung` | Thêm website vào màn hình chính |
| `/hop-tac` | Tiếp nhận đề xuất hợp tác và quảng cáo |

## Chủ website cần xác nhận

- Kiểm tra tên pháp nhân, địa chỉ, thông tin thuế, email, hotline và URL tài khoản mạng xã hội chính thức trong cấu hình trước khi phát hành. Email và hotline dự phòng lấy từ trang liên hệ hiện có.
- Xác nhận phương thức thanh toán đang vận hành, đầu mối đối soát, điều kiện hoàn, phí và thời hạn nếu có. Ví hiển thị lựa chọn MoMo/VNPay nhưng luồng đã đọc chỉ tạo đơn chờ xác nhận. Bản thanh toán và hoàn tiền ở `application/views/pages/drafts/thanh-toan-va-hoan-tien.php`. URL tương ứng trả 404 và chưa có trong sitemap.
- Xác nhận nhà cung cấp lưu trữ, email, thời gian lưu từng nhóm dữ liệu, bản sao lưu, log, cách quản lý cookie và quy trình xử lý dữ liệu còn lại sau khi xoá tài khoản. Phần bổ sung nội bộ ở `application/views/pages/drafts/bao-mat-van-hanh.php`. Bản công khai chỉ trình bày điều có thể kiểm chứng từ chức năng hiện có.
- Phí mở hồ sơ mặc định là 20 xu, giá thực tế đọc từ `profile_unlock_cost`. Mở hồ sơ thật trong nhóm dùng chung báo giá và quyền đã mua. Một số dữ liệu/nhãn cũ của nhóm còn nhắc 20 xu, vì vậy hướng dẫn dùng giá trong hộp xác nhận.
- Nếu một trang đã có bản CMS tự biên tập, đối chiếu với bản mặc định mới trong `application/views/pages/editorial/` rồi hợp nhất qua CMS khi cần. Trang quản trị nhận cả URL hướng dẫn có dấu gạch chéo. Lần phát hành này không cần migration. Khi chỉnh bản mặc định về sau, cập nhật ngày nội dung tương ứng trong sitemap. Bản CMS dùng ngày cập nhật của hàng dữ liệu.

Header giữ nhãn cũ. Mục “Thông báo” dẫn tới `/policies-center`. Đường dẫn Nội quy cũ chuyển hướng 301. Footer có bốn nhóm liên kết và không dùng liên kết tạm cho Văn hóa doanh nghiệp, Đội ngũ phát triển hay tải ứng dụng. Hướng dẫn tạo tài khoản, ghép đôi, Phần thưởng và Hợp tác trỏ đúng trang nội dung. Tài khoản mạng xã hội sai nền tảng, thiếu đường dẫn hồ sơ hoặc không dùng HTTPS được ẩn.

## Kiểm tra local

- [x] 18 URL công khai trả HTTP 200, mỗi trang có một H1, title, meta description và canonical đúng.
- [x] 33 đích liên kết nội bộ, sitemap không trùng, URL cũ trả 301, URL thiếu và bản nháp trả 404 hoặc bị chặn khỏi truy cập.
- [x] Chrome kiểm tra độ tràn ngang của bốn trang đại diện và footer ở 320, 375 và 1.366 px.
- [x] Kiểm tra cú pháp PHP, SEO, điều kiện thả tim, mua quyền mở hồ sơ và xoá hội thoại.
- [ ] Hai kiểm thử có sẵn cần sửa fixture riêng. `public_profile_render.php` thiếu hàm `profile_frame_catalog()` trong fixture. `install_app.js` kiểm tra đường dẫn tệp trực tiếp mà không bỏ query cache của icon PWA.
