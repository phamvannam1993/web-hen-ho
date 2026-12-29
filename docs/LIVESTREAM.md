# Livestream: chạy thử và cấu hình

Trang PHP lưu phòng, bình luận, quà và quyền phát. Hình và tiếng đi qua [LiveKit](https://docs.livekit.io/), một máy chủ video mã nguồn mở chạy riêng.

## Chạy thử trên máy (Windows)

1. Cập nhật database:

       php database/update.php

2. Tải `livekit_1.14.1_windows_amd64.zip` tại [trang phát hành LiveKit](https://github.com/livekit/livekit/releases/tag/v1.14.1), giải nén, mở cửa sổ lệnh trong thư mục đó và chạy:

       livekit-server.exe --dev --bind 127.0.0.1

   Để cửa sổ này mở trong lúc thử.

3. Chạy trang:

       php -S 127.0.0.1:8123 dev-server.php

   Chạy kiểu này thì không cần sửa `.env`. Nếu dùng Apache của XAMPP, thêm vào `.env`:

       LIVEKIT_URL=ws://127.0.0.1:7880
       LIVEKIT_API_KEY=devkey
       LIVEKIT_API_SECRET=secret

4. Thử một vòng, dùng hai trình duyệt khác nhau (hoặc một cửa sổ ẩn danh) để đăng nhập hai tài khoản:
   - Admin → Livestream: cấp quyền cho một thành viên bằng ID hoặc email. Tài khoản `super_admin` phát được ngay.
   - Người phát: Tài khoản → Livestream → Tạo phòng → cho phép camera và micro → Bắt đầu phát.
   - Người xem: vào Livestream trên menu, chọn phòng, bình luận, thả tim, tặng quà.
   - Người phát: Tài khoản → Quà tặng → Đổi quà lấy xu.

Trình duyệt chỉ cho dùng camera trên `localhost`, `127.0.0.1` hoặc HTTPS. Muốn thử bằng điện thoại thì cần HTTPS cho trang và `wss://` cho LiveKit; cách nhanh nhất là tạo dự án thử trên LiveKit Cloud và điền ba dòng trên bằng địa chỉ, khoá của dự án đó.

## Quy tắc

| Việc | Ai làm được |
|---|---|
| Xem | Mọi người, kể cả khách |
| Bình luận, thả tim, tặng quà | Thành viên đã xác thực email, không bị người phát chặn |
| Xin quyền phát | Đủ 18 tuổi, đã xác thực email, hồ sơ 100%, tài khoản từ 7 ngày |
| Phát | Người được admin duyệt hoặc cấp thẳng, và `super_admin` |
| Xoá bình luận, tắt bình luận, mời ra | Người phát và admin (bấm vào dòng bình luận) |
| Tắt phòng | Người phát, admin |

- Thu hồi quyền thì phòng đang phát đóng ngay.
- Phòng tự đóng khi người phát mất tín hiệu 90 giây hoặc phát quá 180 phút.
- Tặng quà trong phòng lấy quà trong kho trước, thiếu thì trừ xu. Quà vào kho của người phát.
- Báo cáo buổi live nằm ở Admin → Báo cáo vi phạm, ghi chú bắt đầu bằng `Livestream #`.

Điều kiện, thời lượng, số phòng và số người xem tối đa chỉnh ở `application/config/live.php`; quà ở `application/config/gifts.php`.

## Trước khi đưa lên server

- Cài LiveKit thật (LiveKit Cloud hoặc máy chủ riêng) với `wss://`. Không dùng `--dev` hay khoá `devkey`/`secret`.
- Điền ba biến `LIVEKIT_*` trong `.env`. Tắt khẩn cấp bằng `LIVE_ENABLED=0`.
- Đo tải thật: bản này mới thử với một người phát và hai người xem trên cùng một máy.
- Thử trên iPhone (Safari) và mạng 4G.
- Xác thực số điện thoại chưa có. Khi làm xong, bật `require_phone` trong `application/config/live.php`.
- Bình luận chưa lọc số điện thoại, đường dẫn hay từ cấm. Cần có người trực khi mở công khai.

## Kiểm tra tự động

    php tests/livestream.php

Test dùng database tạm và một LiveKit giả, không đụng tới dữ liệu của trang.
