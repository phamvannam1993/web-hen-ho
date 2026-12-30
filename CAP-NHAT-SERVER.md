# Cập nhật lên máy chủ

## Các bước

Đăng nhập SSH vào máy chủ rồi chạy lần lượt:

    # 1. Vào thư mục dự án (sửa lại cho đúng đường dẫn trên máy của bạn)
    cd /var/www/web-hen-ho

    # 2. Sao lưu cơ sở dữ liệu — luôn làm bước này trước
    mysqldump -u DB_USER -p TEN_DB > ~/backup-$(date +%F-%H%M).sql

    # 3. Lấy code mới
    git pull

    # 4. Cập nhật dữ liệu
    php database/update.php

Lệnh ở bước 4 in ra tiến trình theo từng phần:

Các thay đổi về hiển thị hồ sơ, thông báo bot và gợi ý hai lượt cần cập nhật
database cùng với code. Nếu chỉ triển khai các phần này, sau `git pull` chạy
lần lượt các migration riêng sau (đã được gọi trong `database/update.php`):

    php database/migrate_profile_visibility.php
    php database/migrate_inbox_notices.php
    php database/migrate_daily_match_slots.php

Chúng bổ sung `users.profile_visible`, bảng `inbox_notice_deliveries` và
`daily_matches.match_slot` cùng khoá duy nhất cho từng lượt. Chỉ kéo code mà
chưa chạy migration có thể gây lỗi 500 do thiếu cột/bảng. Các lệnh chạy lại
được và giữ nguyên lựa chọn hiển thị, tin nhắn và lịch sử gợi ý đã có.

Phần thưởng xu theo mốc, mời bạn và bước đồng ý tham gia nhóm cần thêm hai lệnh
(chạy lại được). Lệnh đầu cũng đã nằm trong bước 4:

    php database/update.php
    php database/migrate_chat_groups.php

Chưa chạy thì trang vẫn hoạt động như cũ: không trao xu, chưa mở quà tặng và
không hỏi đồng ý vào nhóm. Tài khoản có trước lần chạy đầu của
`migrate_chat_groups.php` giữ nguyên mọi nhóm; chỉ tài khoản đăng ký sau đó phải
bấm Tham gia thì nhóm mới hiện trong Tin nhắn. Mốc này lưu ở cấu hình
`chat_auto_join_max_user_id`, đừng xoá. Thành viên cũ đã đạt
mốc sẽ thấy chấm đỏ ở mục Nhiệm vụ và bấm Nhận để lấy xu. Phải chạy lại
`update.php` để có cột `reward_claims.claimed_at`; thiếu cột thì phần nhiệm vụ tạm nghỉ. Số xu
từng mốc chỉnh ở `application/config/rewards.php`, giá quà ở
`application/config/gifts.php`.

Quà bán lại được lấy xu. Tỉ lệ nhận lại chỉnh ở Admin → Cấu hình ("% xu nhận lại
khi thành viên bán quà"), mặc định 100. `update.php` cũng tạo bảng bán quà và
livestream.

Livestream **tắt** trên server cho tới khi `.env` có đủ `LIVEKIT_URL`,
`LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`. Cách chạy thử và cách bật:
[docs/LIVESTREAM.md](docs/LIVESTREAM.md).

Lời mời tải ứng dụng đang ẩn. Khi có app, vào Admin → Cấu hình và đặt "Hiện lời
mời tải ứng dụng điện thoại" thành 1.

Trang `/hen-ho` cần chạy bước 4 để bổ sung `users.location_updated_at` và tọa độ tỉnh/thành. Tọa độ thành viên cũ chưa có thời điểm cấp quyền được xem là dữ liệu ước tính; trang dùng tọa độ tỉnh/thành thay thế. Vị trí trình duyệt được ưu tiên trong 30 ngày sau khi người dùng bấm “Dùng vị trí hiện tại” và cấp quyền. Khoảng cách tính theo đường chim bay, không phải quãng đường di chuyển. Trình duyệt cần HTTPS (hoặc localhost) để lấy vị trí.

Badge chưa xem của “Quan tâm & ghép đôi” cần bảng `account_interest_seen`. Ứng dụng tự tạo bảng khi thiếu nếu tài khoản DB có quyền CREATE. Nếu máy chủ giới hạn quyền này, chạy `php database/update.php`, hoặc chỉ nhập [database/interest_seen.sql](database/interest_seen.sql). Trạng thái lưu theo tài khoản và từng tab; dữ liệu cũ chưa xem được tính lần đầu.

    == 1. Khoá cấu hình mới ==
    == 2. Danh mục tỉnh/thành ==
    == 3. Cột dữ liệu mới ==
    == 4. Toạ độ để tính khoảng cách ==
    == 5. Dọn trạng thái online giả ==
    == 6. Trạng thái lượt thích ==
    == 7. Danh mục nghề nghiệp ==
    == 8. Mã OTP qua email ==
    == 9. Hệ thống email ==
    == 10. Hồ sơ thành viên ==

Chạy lại nhiều lần vẫn an toàn: lần thứ hai trở đi mọi mục sẽ báo `0`,
nghĩa là không có gì phải làm thêm.

---

## 5. Khai báo trong `.env`

Mở tệp `.env` ở thư mục gốc và kiểm tra đủ các khoá sau.

### Bắt buộc

    APP_URL=https://saigoncupid.com/     # BỎ HẲN dòng này nếu chạy nhiều tên miền
    APP_KEY=<chuỗi ngẫu nhiên 32+ ký tự>

    DB_HOST=localhost
    DB_NAME=...
    DB_USER=...
    DB_PASS=...

**`APP_KEY`**: sinh một chuỗi riêng cho máy chủ thật, đừng dùng giá trị mặc định
trong mã nguồn. Khoá này vừa dùng để mã hoá, vừa là phần bí mật bảo vệ mã OTP —
để nguyên mặc định là ai đọc được mã nguồn cũng đoán được mã OTP.

    php -r 'echo bin2hex(random_bytes(24)), "\n";'

**`APP_URL`**: mọi đường dẫn ảnh và liên kết trong email đều sinh theo giá trị
này. Khai sai cổng hoặc sai tên miền là ảnh hỏng và link trong thư dẫn sai chỗ.
Bỏ trống thì hệ thống tự nhận theo tên miền người dùng đang truy cập.

### Gửi email (bắt buộc nếu muốn có OTP và thông báo)

    MAIL_HOST=smtp.gmail.com
    MAIL_PORT=587
    MAIL_USERNAME=...
    MAIL_PASSWORD=...
    MAIL_ENCRYPTION=tls
    MAIL_FROM_ADDRESS=hello@saigoncupid.com
    MAIL_FROM_NAME="Saigon Cupid"

Thiếu nhóm này thì tiến trình gửi thư **tự dừng và giữ nguyên hàng đợi**, không
làm hỏng dữ liệu — nhưng người dùng mới sẽ không nhận được mã xác thực để đăng ký.

### Chat thời gian thực (tuỳ chọn)

    REALTIME_WS_URL=wss://.../ws
    REALTIME_SECRET=...
    REALTIME_HTTP_URL=http://127.0.0.1:3001

Bỏ trống thì khung chat vẫn chạy, chỉ là tải tin mới theo chu kỳ 4 giây thay vì
tức thời.

Có điền thì phải chạy thêm máy chủ Node ở thư mục `websoket/` (dùng chung cho
web và ứng dụng di động) và cho nginx chuyển `/ws` sang nó — làm theo
`websoket/README.md`.

---

## 6. Múi giờ

Kiểm tra PHP và MySQL có cùng múi giờ không:

    php -r 'echo "PHP: ", date("Y-m-d H:i:s"), "\n";'
    mysql -u DB_USER -p TEN_DB -e "SELECT NOW();"

Hai giờ này **phải khớp nhau**. Hệ thống đã tự đồng bộ múi giờ MySQL theo PHP ở
mỗi request, nhưng nếu lệch thì các script chạy bằng cron vẫn có thể sai giờ.
Nên đặt luôn múi giờ hệ thống cho chắc:

    sudo timedatectl set-timezone Asia/Ho_Chi_Minh

---

## 7. Hẹn giờ chạy nền (cron)

### Bước 1 — tìm đường dẫn php và thư mục dự án

Cron không dùng `PATH` như lúc bạn gõ tay, nên phải ghi đường dẫn tuyệt đối:

    which php          # ví dụ: /usr/bin/php
    pwd                # ví dụ: /var/www/web-hen-ho

### Bước 2 — chạy thử bằng tay trước

Chưa vội hẹn giờ. Chạy tay một lượt xem có ra kết quả không:

    cd /var/www/web-hen-ho
    php index.php cron worker

Không in gì nghĩa là hàng đợi rỗng — bình thường. Nếu báo
*"chưa cấu hình MAIL_* trong .env"* thì quay lại mục 5.

### Bước 3 — thêm vào crontab

    crontab -e

Dán bốn dòng sau, **thay `/usr/bin/php` và `/var/www/web-hen-ho` cho đúng máy
của bạn**:

    # ===== Saigon Cupid =====
    # Gửi thư đang chờ trong hàng đợi — mỗi phút
    * * * * *  cd /var/www/web-hen-ho && /usr/bin/php index.php cron worker >> /var/log/cupid-mail.log 2>&1

    # Chốt hồ sơ phù hợp, gửi thông báo và chạy bot hướng dẫn nếu đã bật.
    # Vào Cấu hình → Bot hướng dẫn thành viên để chọn lượt 8h hoặc 20h,
    # khoảng cách giữa các tin, thứ tự và nội dung. Mặc định bot hướng dẫn tắt.
    # Dùng bảng inbox_notice_deliveries hiện có. Đặt APP_URL đúng tên miền web
    # để các nút trong tin nhắn mở đúng trang khi chạy từ CLI.
    0 8,20 * * *  cd /var/www/web-hen-ho && /usr/bin/php index.php cron goi_y_ngay >> /var/log/cupid-mail.log 2>&1

    # Email quay lại: xác nhận email / bổ sung hồ sơ / gợi ý / khám phá — 8h05 sáng
    5 8 * * *  cd /var/www/web-hen-ho && /usr/bin/php index.php cron goi_y >> /var/log/cupid-mail.log 2>&1

    # Không cần lịch keo_lai riêng: đã hợp nhất vào goi_y.

    # Gom lượt thích và lượt xem trong ngày — 20h
    0 20 * * * cd /var/www/web-hen-ho && /usr/bin/php index.php cron gom_thong_bao >> /var/log/cupid-mail.log 2>&1

    # Nhắc người sắp mất chuỗi ngày hoạt động — 20h
    0 20 * * * cd /var/www/web-hen-ho && /usr/bin/php index.php cron nhac_chuoi >> /var/log/cupid-mail.log 2>&1

    # Không cần lịch nhac_ho_so riêng: đã hợp nhất vào goi_y.

Lưu lại rồi kiểm tra đã nhận chưa:

    crontab -l

### Bước 4 — tạo tệp log và cho phép ghi

    sudo touch /var/log/cupid-mail.log
    sudo chown $(whoami) /var/log/cupid-mail.log

### Bước 5 — xem có chạy không

Đợi vài phút rồi:

    tail -f /var/log/cupid-mail.log

Mỗi lượt gửi được sẽ in ra dạng:

    21:10:02  worker: gửi 3, bỏ qua 1, hỏng 0

### Những điều cần biết

- **Bốn lệnh này chỉ chạy được từ dòng lệnh.** Gọi qua trình duyệt
  (`/cron/worker`) sẽ trả 404, không ai ép gửi thư hàng loạt được.
- **Chạy chồng đã được chặn sẵn.** `worker` hẹn mỗi phút mà SMTP có lúc chậm hơn
  một phút; hệ thống dùng khoá tệp nên lượt sau tự bỏ qua, không bao giờ gửi
  trùng thư.
- **Múi giờ của cron** là múi giờ hệ thống, không phải của PHP. Nếu máy chủ chạy
  UTC thì `0 8 * * *` là 15h giờ Việt Nam. Xem mục 6 để đặt lại.
- **Nếu dùng cPanel / DirectAdmin**: vào mục *Cron Jobs* và dán đúng phần lệnh
  (từ `cd` trở đi), phần `* * * * *` điền vào các ô thời gian riêng.

### Gỡ cron khi cần

    crontab -e      # xoá bốn dòng rồi lưu lại

### Chạy thử trước khi bật cron

Ba lệnh `goi_y`, `keo_lai`, `gom_thong_bao` chỉ **xếp thư vào hàng đợi**, chưa
gửi đi. Nên chạy tay một lần rồi vào **Quản trị → Email** xem nội dung và số
lượng trước khi bật `worker`:

    php index.php cron goi_y          # xem xếp bao nhiêu thư
    # vào /admin/emails kiểm tra, thấy ổn thì mới bật cron worker

Muốn huỷ hết thư đang chờ:

    mysql -u DB_USER -p TEN_DB -e "DELETE FROM email_queue WHERE status='pending';"

---

## 8. Kiểm tra sau khi cài

- Vào **Quản trị → Cấu hình** điền: tên công ty, mã số thuế, địa chỉ, hotline,
  email hỗ trợ, link mạng xã hội. Mấy thông tin này **bắt buộc phải có** vì
  chân mọi email đều in ra (yêu cầu của CAN-SPAM và Nghị định 13/2023/NĐ-CP).
- Thử đăng ký một tài khoản mới xem có nhận được mã OTP qua email không.
- Vào **Quản trị → Email** xem hàng đợi có chạy không.
- Nhấn `Ctrl+Shift+R` trên trình duyệt để nạp lại CSS mới.

---

## Muốn tạo thêm thành viên mẫu

    php database/update.php 30

Số `30` là số tài khoản cần tạo. Chúng có email dạng `@demo.local`,
mật khẩu `123456`, và được điền sẵn hồ sơ đầy đủ để hiện lên các trang.

Gỡ khi không cần nữa:

    mysql -u DB_USER -p TEN_DB -e "DELETE FROM users WHERE email LIKE '%@demo.local';"

> **Đừng tạo tài khoản mẫu trên máy chủ thật nếu đã bật cron gửi thư.** Hệ thống
> sẽ gửi email gợi ý ghép đôi tới các địa chỉ `@demo.local` không có thật, làm
> tăng tỉ lệ thư bị trả về và ảnh hưởng uy tín tên miền khi gửi thư.

---

## Nếu cần quay lại

    mysql -u DB_USER -p TEN_DB < ~/backup-YYYY-MM-DD-HHMM.sql

---

## Lưu ý

- **Không chạy `database/schema.sql` trên máy chủ đang có dữ liệu.** Tệp đó chứa
  lệnh `DROP TABLE` và tự trỏ vào cơ sở dữ liệu `web_hen_ho`, chạy vào là mất sạch.
  Chỉ dùng khi cài mới hoàn toàn.
- Lệnh `php` phải là bản CLI có sẵn extension `pdo_mysql`. Kiểm tra nhanh:

      php -m | grep pdo_mysql

- Thông số kết nối lấy từ tệp `.env` ở thư mục gốc dự án. Nếu báo
  *"Không kết nối được cơ sở dữ liệu"*, kiểm tra `DB_HOST`, `DB_NAME`,
  `DB_USER`, `DB_PASS` trong đó.
- Thư mục `uploads/` và `writable/` phải cho web server ghi được:

      sudo chown -R www-data:www-data uploads writable

- Tệp `.env` không được để lộ ra ngoài. Kiểm tra bằng cách mở
  `https://tên-miền/.env` — phải trả về 403 hoặc 404, không được hiện nội dung.

### Quà VIP 30 ngày cho thành viên

Sau khi pull bản có quà VIP, chạy trước khi mở lại đăng ký:

```bash
php database/migrate_vip_gift.php
```

Lệnh tạo bảng `vip_gift_grants`, tặng VIP 30 ngày cho tài khoản hiện có chưa bị xóa và gửi notification. VIP đang còn hạn được cộng tiếp 30 ngày; VIP vĩnh viễn giữ nguyên. Chạy lại không cấp trùng. `database/update.php` cũng bao gồm bước này. Người đăng ký mới tự nhận VIP 30 ngày và popup chào mừng; không cần cron.

### Xem nhanh hồ sơ, mở chi tiết Xu và liên hệ VIP

Sau khi pull code, chạy migration trước khi mở lại website:

```bash
php database/migrate_profile_access.php
```

`database/update.php` cũng chạy bước này. Migration thêm hai công tắc mặc định bật (`charge_enabled`, `contact_vip_required`), ba trường liên hệ chủ động chia sẻ, số xu đủ điều kiện chuyển, bảng `profile_purchases` và dấu mốc migration. Không thay đổi tổng số dư, không xóa lịch sử giao dịch. Các khoản mở hồ sơ Xu cũ có `ref_type=chat_profile` được giữ dưới dạng quyền mở một lần cho cặp người dùng.

Xu đủ điều kiện chuyển được khôi phục thận trọng từ lịch sử nạp có đơn/gói đối chiếu được, không bao gồm phần xu tặng. Các khoản thưởng hoặc khoản cũ không xác định được nguồn vẫn giữ trong tổng số dư nhưng không dùng để chuyển cho chủ hồ sơ. Các lần nạp mới ghi riêng phần xu đủ điều kiện chuyển; chi cho tiện ích khác ưu tiên dùng phần thưởng/khóa trước.

Người dùng chỉnh hai công tắc độc lập tại **Tài khoản → Hồ sơ**. Liên hệ Zalo dùng trực tiếp ô **Số điện thoại Zalo** hiện có, không cần nhập thêm điện thoại/Zalo chia sẻ. Email chia sẻ vẫn nhập riêng, không tự dùng email đăng nhập. Mỗi cặp người xem → chủ hồ sơ thanh toán tối đa một lần; chủ hồ sơ nhận đủ Xu trong cùng transaction. VIP chỉ kiểm soát liên hệ, không miễn phí mở chi tiết nếu chủ hồ sơ bật thu xu.

URL chuẩn là `/profile/{slug}`. Liên kết hồ sơ cũ `/user/{slug}` chuyển hướng 301 về URL chuẩn. API thêm `GET /api/members/{slug}/preview` và `POST /api/members/{slug}/purchase` (token xác thực, gửi `version` từ báo giá). Khi điều kiện thay đổi, trả 409 để người dùng xem lại và xác nhận; không tự thanh toán sau đăng nhập/nạp xu.

Kiểm thử độc lập: `php tests/profile_access_http.php`. Lệnh tạo database test riêng và kiểm tra chuyển xu, hai giao dịch đồng thời, bốn tổ hợp công tắc, VIP hết hạn, CSRF, link trực tiếp và dữ liệu liên hệ.



