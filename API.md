# API cho ứng dụng di động

Ứng dụng Expo ở dự án `app-hen-ho` dùng toàn bộ API dưới đây. Mọi luật nghiệp vụ
(ghép đôi, chặn, VIP, xác thực email…) nằm ở các model dùng chung với web, nên
web và ứng dụng luôn chạy cùng một luật.

Tất cả trả về JSON. Thành công có `"ok": true`, lỗi có `"ok": false` kèm `message`.
Thân yêu cầu nhận JSON hoặc form; gửi ảnh thì dùng `multipart/form-data`.

## Xác thực

Đăng nhập (hoặc đăng ký) một lần lấy token, các lần sau gửi kèm header:

    Authorization: Bearer <token>

Token sống **90 ngày**. Máy chủ **chỉ lưu bản băm** của token — rò cơ sở dữ liệu
cũng không ai đăng nhập hộ được.

Một số màn khách cũng xem được (trang chủ, khám phá, danh sách, trang cá nhân,
phòng chat chung). Ở đó token là **không bắt buộc**: không gửi thì là khách, gửi
token hỏng thì vẫn nhận **401** để ứng dụng biết mà đăng nhập lại.

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| POST | `/api/auth/login` | `{identity, password, device}` → `token`, `expires_at`, `user`, `email_verified` |
| POST | `/api/auth/register` | `{display_name, email, password, gender, birthday (Y-m-d), agree, device, invite_code?}` → như login, mã **201** |
| POST | `/api/auth/logout` | Thu hồi token đang dùng |
| GET  | `/api/auth/me` | Hồ sơ, xu, VIP, chuỗi, mục hồ sơ còn thiếu, số chưa đọc (`counts`) |
| POST | `/api/auth/resend-verify` | Gửi lại thư xác thực (chặn bấm liên tục: **429** kèm `wait_seconds`) |
| POST | `/api/auth/forgot` | `{email}` — gửi link đặt lại mật khẩu (người dùng đặt lại trên web) |
| POST | `/api/auth/password` | `{current, password}` — đổi mật khẩu |

Email chưa xác thực **vẫn đăng nhập được**, giống web — chỉ thả tim, nhắn tin và
bình luận bị chặn bằng **403** kèm `"need_verify": true` cho tới khi bấm link
trong thư. Đăng ký lỗi kiểm tra dữ liệu trả **422** kèm `errors` theo từng trường.

---

## Danh mục & trang chủ

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET | `/api/meta` | Tỉnh thành, sở thích, nghề nghiệp, nhãn các trường chọn, thông tin site |
| GET | `/api/home` | Thống kê, gợi ý hôm nay, gợi ý ghép đôi, 5 người đã thích bạn, thành viên nổi bật |
| GET | `/api/home/more?offset=N` | Tải thêm hồ sơ trang chủ mobile (12 người/lần): `members`, `has_more`, `next_offset` |

Trang chủ mobile (web `home/_mobile.php`): `/api/home` trả thêm `members` (20 hồ sơ — 5 đầu cho dải
"Cùng phong cách của bạn", còn lại "Phù hợp với bạn") và `members_has_more`. Mỗi hồ sơ trong `members`
có `matched`, `match_score` (điểm gốc thang ~120 — app quy đổi `max(60, min(99, round(score*100/120)))`%
như web) và, khi tính được (vị trí thật trong 30 ngày hoặc tỉnh trong hồ sơ của người xem),
`distance_km` (số nguyên, đã làm tròn) cùng `distance_text` ("Ước tính · Cách bạn 12 km" /
"Cùng khu vực · Hà Nội") — không trả toạ độ. `match_score` của `suggestions` cũng là điểm gốc.

## Khám phá (vuốt)

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/discover` | `?view=male\|female\|gay\|les` (khách) `&province_id &age_min &age_max &page` |
| POST | `/api/discover/{id}/like` | Thích / bỏ thích — `matched: true` kèm `partner` khi hai bên cùng thích |
| POST | `/api/discover/{id}/pass` | Bỏ qua, lần sau không gợi ý lại |
| POST | `/api/discover/undo` | Hoàn tác lượt bỏ qua gần nhất, trả lại `profile` |

## Thành viên & trang cá nhân

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/members` | Danh sách có lọc (xem dưới), phân trang 24 người. `exclude_passed=1`: ẩn hồ sơ đã bỏ qua (nút X trang Hẹn hò) |
| GET  | `/api/members/{id\|slug}` | Trang cá nhân: hồ sơ đầy đủ (kèm `rank` theo kỷ lục chuỗi), ảnh, đã thích / đã ghép đôi, `my_liked_count`, `viewer_count` (dãy Thích / Đã thích / Thân mật). `comments` luôn rỗng — bình luận hồ sơ đã tắt |
| POST | `/api/members/{id}/like` | Thích / bỏ thích |
| POST | `/api/members/{id}/contact` | Mở số điện thoại — trừ `unlock_cost` xu (VIP miễn phí). Thiếu xu: **409** + `need_coins` |
| POST | `/api/members/{id}/comment` | `{content, parent_id}` + ảnh `image` |
| POST | `/api/comments/{id}/delete` | Xoá bình luận (tác giả hoặc chủ trang) |
| POST | `/api/members/{id}/block` · `/unblock` | Chặn / bỏ chặn |
| POST | `/api/report` | `{target_type: user\|comment\|message, target_id, reason, note}` |

Bộ lọc `/api/members`: `tab=nam|nu|gay|les` (như `/hen-ho/nam`, `/tam-su/gay`),
`sort=active|new|verified|listened|vip`, `q`, `gender`, `province_id`, `age_min`,
`age_max`, `height_min`, `height_max`, `marital`, `education`, `smoking`,
`drinking`, `has_children`, `online=1`, `vip=1`, `topic` (chủ đề tâm sự),
`interests[]`, `page`.

Xem trang cá nhân khi đã đăng nhập sẽ ghi một lượt "ai đã xem hồ sơ", như web.

---

## Gợi ý mỗi ngày

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/daily-match/today` | Gợi ý hôm nay. Chưa có thì hệ thống chốt luôn |
| POST | `/api/daily-match/{id}/like` | Thả tim |
| POST | `/api/daily-match/{id}/skip` | Bỏ qua |
| GET  | `/api/daily-match/history` | Lịch sử đã nhận |

`today` trả `match: null` kèm `message` khi hôm nay không tìm được ai phù hợp.
Trả lời lại một gợi ý đã trả lời hoặc đã hết hạn sẽ nhận **409**.

---

## Ai đã thích bạn

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/who-liked-me` | Danh sách |
| GET  | `/api/who-liked-me/count` | Chỉ lấy số lượng |
| POST | `/api/who-liked-me/{id}/like` | Thích lại → ghép đôi |
| POST | `/api/who-liked-me/{id}/skip` | Bỏ qua (người gửi không được báo) |

Bản thường chỉ thấy rõ **2 người đầu**; những người còn lại trả về
`"locked": true` với mọi trường bằng `null`. Việc che làm ở **máy chủ**, không
phải chỉ làm mờ ở giao diện — đọc thẳng JSON cũng không lấy được thông tin.

Thích lại không đòi VIP (giống nút "Thích lại" trên web) — bản thường chỉ biết
id của người không bị che nên cũng chỉ thích lại được những người đó. Chỉ cần đã
xác thực email.

---

## Ai đã xem hồ sơ

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET | `/api/profile-viewers` | Danh sách 7 ngày gần nhất |
| GET | `/api/profile-viewers/count` | Chỉ lấy số lượng |

Cùng quy tắc che như trên. VIP có thêm trường `viewed_ago` ("2 giờ trước").

---

## Chuỗi hoạt động

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/streak` | Chuỗi hiện tại, kỷ lục, huy hiệu, mốc kế tiếp, toàn bộ mốc (`milestones`) |
| GET  | `/api/rewards` | Mốc nhận xu: `{rewards: [{code, group, name, hint, coins, goal, progress, done, claimed, url}], invite_code, invite_url, leaderboard}`. `done` là đã xong, `claimed` là đã nhận xu |
| POST | `/api/rewards/claim` | Nhận xu của một mốc đã xong. Gửi `{"code": "profile_bio"}`, trả `{name, coins, balance, waiting}`. Chưa xong: **422**, đã nhận: **409** |
| POST | `/api/streak/freeze` | Dùng lượt giữ chuỗi. Gửi `{"buy": 1}` để mua thêm (30 xu) |

Mỗi lần gọi API có token hợp lệ đều **tự chấm công chuỗi**, giống như vào web.

---

## Tài khoản

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/account` | Trang Tổng quan: số liệu, hoạt động gần đây, gợi ý |
| GET  | `/api/account/profile` | Dữ liệu form hồ sơ + tiêu chí ghép đôi + id sở thích |
| POST | `/api/account/profile` | Lưu cả form (JSON). Bắt buộc như web: `display_name, gender, birthday, seeking_gender, purpose` |
| POST | `/api/account/avatar` | Ảnh đại diện — multipart, trường `avatar` |
| POST | `/api/account/onboarding` | Bước "Bắt đầu": `province_id`, `bio`, ảnh `avatar` — việc nào cũng được |
| GET  | `/api/account/photos` | Album ảnh (kèm trạng thái duyệt) |
| POST | `/api/account/photos` | Thêm ảnh — multipart, trường `photo` |
| POST | `/api/account/photos/{id}/delete` | Xoá ảnh |
| GET  | `/api/account/likes` | Đã ghép đôi, bạn đã thích, tổng người thích bạn / xem hồ sơ |
| POST | `/api/account/likes/seen` | `{tab}` — đánh dấu một thẻ đã xem khi đổi thẻ tại chỗ, trả `counts` |
| GET  | `/api/account/notifications` | 50 thông báo gần nhất — mở là đánh dấu đã đọc hết, như web |
| POST | `/api/account/notifications/read` | Đánh dấu đã đọc hết |
| POST | `/api/account/visibility` | `{profile_visible: true\|false}` — công tắc "Hiển thị hồ sơ" (`GET /api/account` trả `profile_visible`) |
| GET/POST | `/api/account/dating-request` | Form Đăng ký hẹn hò (`/form-hen-ho`). GET → giá trị điền sẵn + `genders`. POST `{name, phone, age, gender, location, wishes, consent}`; gửi lại trong 1 phút → **429** |
| GET  | `/api/account/wallet` | Số dư, gói, đơn nạp, biến động xu, thông tin chuyển khoản |
| POST | `/api/account/wallet` | `{package_id, method}` — tạo đơn chuyển khoản, trả về `order` |
| GET/POST | `/api/account/email-prefs` | Cài đặt email; gửi `{"unsubscribe_all": 1}` để huỷ nhận hết |

`GET /api/account/likes?tab=ban-thich|thich-ban|ghep-doi|da-xem` trả `tab, is_vip, totals, unread,
my_likes, liked_me, matches, viewers` (GET đánh dấu thẻ `tab` đã xem). Mỗi hồ sơ trong bốn danh sách
là `ho_so` đầy đủ (hoặc `detail_locked`) thêm các trường của thẻ Quan tâm (members/_card.php):

- `charge_enabled` (bool) — chủ hồ sơ bật thu phí xem (`profile_access_card()['charge']`), vẫn `true`
  khi mình đã mua; dùng để vẽ viền vàng. Không suy ra từ `is_vip`/`locked`/`detail_locked`.
- `marital_status` (mã `doc_than|ly_hon|goa|phuc_tap`), `marital_label` (nhãn) và `weight_kg` —
  chỉ khi được xem chi tiết (không `detail_locked`, cùng luật với `height_cm`), không thì `null`.
- `meta` ở `liked_me` ("Thích bạn …") và `viewers` ("Đã xem …", chỉ VIP).

Không che theo VIP (như web): mọi tài khoản thấy đủ `liked_me`, `viewers` kèm `meta` ("Thích bạn …" / "Đã xem …"); `locked` luôn `false`.

## Tin nhắn

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/conversations` | Hội thoại + `new_matches` (đã ghép đôi nhưng chưa nhắn). Mỗi mục có `bot_kind` (`welcome`, `intro`, `profile`, `guide`, `notice` hoặc rỗng) và `read_only` |
| POST | `/api/conversations/open/{user_id}` | Mở / tạo hội thoại — chỉ khi đã ghép đôi (**403** + `need_match`) |
| GET  | `/api/conversations/{id}?after=` | Lần đầu: 50 tin gần nhất + `partner`, `can_send`, `blocked_by_me`, `has_more`, `bot_kind`, `read_only` (hộp thư bot chỉ đọc). Sau đó chỉ tin mới hơn `after` |
| GET  | `/api/conversations/{id}?before=` | 50 tin cũ hơn `before` + `has_more` (kéo xem lịch sử, nhảy tới kết quả tìm kiếm) |
| POST | `/api/messages` | `{receiver_id, content}` + ảnh `image` |
| GET  | `/api/room?after=` | Phòng chat chung = nhóm 1 của Clubs Chat's. Sau `migrate_chat_groups.php` phải đăng nhập (**403** "Đăng nhập để truy cập nhóm này.") |
| POST | `/api/room/send` | `{content}` + ảnh `image`. Tối đa 15 tin/phút (**429**) |
| GET  | `/api/realtime` | Địa chỉ + mã WebSocket nếu máy chủ realtime đang bật |

Tin mới tới tức thời qua WebSocket (`GET /api/realtime` cấp địa chỉ + mã; máy
chủ ở thư mục `websoket/`, sự kiện xem `websoket/README.md`). Khi WebSocket không
dùng được, ứng dụng quay về hỏi mỗi 4 giây bằng `?after=<id tin cuối>`. Mở hội
thoại là đánh dấu đã đọc phần của đối phương, như web — người gửi nhận
`chat.seen` ngay.

`POST /api/realtime/read` chỉ dành cho máy chủ Node (header `X-Realtime-Secret`).

### Thao tác trên hội thoại riêng

Bản API của `Message_actions` (web), cùng model nên cùng luật. Thân POST là JSON.

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| POST | `/api/messages` | Thêm `reply_to_id` để trả lời một tin. Mỗi tin trả về có `recalled` và `reply` `{id, available, mine, recalled, type, content}` |
| GET/POST | `/api/conversations/{id}/pin` | GET → `{pinned: {id, mine, type, content} \| null}`. POST `{action: "pin"\|"unpin", message_id}` (mỗi hội thoại ghim 1 tin) |
| POST | `/api/conversations/{id}/recall` | `{message_id}` — chỉ thu hồi tin của mình. Phát `chat.recalled {conversationId, messageId}` cho cả hai bên |
| GET  | `/api/conversations/{id}/recall?ids=1,2` | `{recalled_ids}` — kiểm tra tin đang hiện đã bị thu hồi chưa (tối đa 100 id) |
| GET/POST | `/api/conversations/{id}/notifications` | GET → `{notifications_enabled, calls_notifications_enabled, muted, message_muted_until, calls_muted_until, server_time}`. POST `{enabled, scope?: "messages"\|"calls"\|"both", duration?: 0\|900\|3600\|28800\|86400}` (giây; 0 = đến khi bật lại) |
| POST | `/api/conversations/{id}/delete` | Xoá lịch sử phía mình (người kia vẫn còn). Trả `deleted_through_message_id` |
| POST | `/api/conversations/{id}/block` | `{action: "block"\|"unblock"}` — chặn người đang chat |
| GET  | `/api/conversations/{id}/call-config` | Cấu hình gọi thoại/video: `{peer: {id, name}, rtc: {enabled, expiresAt, iceTransportPolicy: "relay", iceServers}}` (TURN tạm 1 giờ). **503** chưa bật gọi, **403** không được gọi người này. Báo hiệu qua WebSocket như web: `voice.invite {callId, conversationId, video}`; gửi `voice.connected {callId}` khi WebRTC đã kết nối để tính thời lượng. Kết thúc/gọi nhỡ tự lưu một tin `type: system` trong hội thoại, không sửa/thu hồi được. Xem `VOICE-CALLS-DEPLOYMENT.md` |
| GET  | `/api/conversations/{id}/search?q=&before=` | Tìm tin chữ (2–100 ký tự), 20 tin/lần mới trước; `has_more`, `next_before` |
| GET  | `/api/conversations/{id}/search?around={message_id}` | Đoạn ngữ cảnh quanh một tin (15 trước + 16 từ tin đích), cùng dạng tin như `/api/conversations/{id}`, kèm `target_id`. **404** nếu tin đã thu hồi / đã xoá phía mình |

`GET /api/conversations` có thêm `notifications_enabled`, `calls_notifications_enabled` cho mỗi hội thoại.

### Nhóm chat riêng trong hộp thư

Bản API của `Inbox_groups` (web), model `M_inbox_group` — tách khỏi Clubs. Cần chạy
`php database/migrate_inbox_groups.php` (thiếu bảng → **503**).

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/inbox-groups?before=` | Nhóm của tôi: `{groups: [{id, name, owner_id, member_count, last_content, last_at, unread}], has_more, next_before}` |
| POST | `/api/inbox-groups/create` | `{name, user_ids: [..]}` (tên 2–120 ký tự, tối đa 50 người) |
| GET  | `/api/inbox-groups/users?q=&after=&group_id=` | Tìm người theo tên/biệt danh (≥ 2 ký tự); có `group_id` thì bỏ người đã trong nhóm |
| GET  | `/api/inbox-groups/common/{user_id}` | Nhóm chung với một người |
| GET  | `/api/inbox-groups/{id}` | `{group: {id, name, owner_id, can_manage, members: [{id, name, avatar}]}}` |
| POST | `/api/inbox-groups/{id}/add` | `{user_ids}` — mọi thành viên đều thêm được |
| POST | `/api/inbox-groups/{id}/rename` | `{name}` — chỉ người tạo |
| POST | `/api/inbox-groups/{id}/remove-member` | `{user_id}` — chỉ người tạo, không gỡ được chính mình |
| GET  | `/api/inbox-groups/{id}/messages?before=` \| `?after=` | 30 tin/lần: `{messages: [{id, mine, sender_id, sender_name, content, created_at}], has_more, next_before}` |
| POST | `/api/inbox-groups/{id}/send` | `{content, client_message_id}` (16–62 ký tự `[A-Za-z0-9_-]`; gửi lại cùng mã không bị trùng). Gửi ảnh: multipart tệp `image` (≤ 10 MB), có thể kèm `content`. Trả `messages` + `message` (tin cuối); tin có `type: text\|image` (ảnh: `content` là URL) |
| POST | `/api/inbox-groups/{id}/leave` | Tự rời nhóm. Người tạo rời → quyền chuyển cho người vào sớm nhất; hết người → đóng nhóm |
| POST | `/api/inbox-groups/{id}/read` | `{message_id}` — đánh dấu đã đọc tới tin này |

Tin mới hỏi định kỳ bằng `?after=` (web: 4 giây). Web hiện được ảnh gửi từ ứng dụng; nút gửi ảnh / rời nhóm hiện chỉ có trên ứng dụng.

## Clubs Chat's (nhóm chat)

Cùng luật với `/clubs` của web (`M_chat_group`), xác thực bằng token thay cho session + CSRF
(`application/controllers/api/Groups.php`). Cần `CHAT_GROUPS_ENABLED=1` (tắt → **404**). Mọi đường dẫn bắt buộc
token: ứng dụng không có cookie khách `sc_chat_guest`, nên trong nhóm ẩn danh thành viên trò chuyện bằng tên giả.

| Phương thức | Đường dẫn | Việc |
|---|---|---|
| GET  | `/api/groups` | `{groups: [Summary]}` — mọi nhóm xem được, kèm `unread`, `last`, `online` |
| GET  | `/api/groups/saved` | Nhóm đang theo dõi |
| GET  | `/api/groups/random` | `{group}` — một nhóm ẩn danh vào được (không có → **404**) |
| GET  | `/api/groups/{id}` | `{group: Summary}` |
| POST | `/api/groups/{id}/join` | Đồng ý tham gia nhóm → `{group}`. `Summary` có `joined`: khi `false`, app nên hiện nội quy (`rules`) và nút đồng ý rồi mới mở nhóm. `GET /api/groups` gồm cả nhóm chưa tham gia (không kèm nội dung), `GET /api/groups/saved` chỉ gồm nhóm đã tham gia. Tài khoản có từ trước khi có nút tham gia luôn `joined: true`. API chưa chặn thao tác khi chưa `join` |
| POST | `/api/groups/{id}/open` | `{identity: {id, needs_nickname, name, avatar, guest}, ticket, ws_url, group}` |
| GET  | `/api/groups/{id}/messages` | `?before_id` \| `after_id`, `known_ids`, `events_cursor` → `{messages, group, removed, events_cursor, senders, sender_updates, reactions}` |
| GET  | `/api/groups/{id}/online` | `{people: [{id, name, avatar, url}]}` |
| POST | `/api/groups/{id}/nickname` | `{nickname}` — chọn tên giả (bắt buộc trước khi gửi trong nhóm ẩn danh, **422**) |
| POST | `/api/groups/{id}/send` | `{content, client_message_id, reply_to_id?}` → `{message}` |
| POST | `/api/groups/{id}/image` | multipart `image` + `client_message_id`, `content` (chú thích), `reply_to_id` |
| POST | `/api/groups/{id}/follow` · `unfollow` · `hide` · `notifications {enabled}` · `read {message_id}` · `presence {active}` | |
| POST | `/api/groups/{id}/react` · `block` · `report` · `moderate` | như `ajax/nhom` của web |
| GET  | `/api/groups/{id}/profile?person=` · `profile-quote?person=` | Thẻ thành viên ẩn danh / báo giá mở hồ sơ thật |
| POST | `/api/groups/{id}/profile-unlock` | `{person, version}` → `{url, charged}` |
| GET  | `/api/groups/media/{message_id}` | Ảnh nhóm (`image/webp`) cho người xem được tin đó |

Ảnh nhóm trong `content` trả về dạng `/api/groups/media/{id}` (thay `/nhom-media/{id}` chỉ đọc session) —
ứng dụng gửi kèm header `Authorization` khi tải ảnh. `client_message_id`: 16–80 ký tự `[a-zA-Z0-9_-]`, gửi lại
cùng mã không tạo tin trùng. Tin mới: WebSocket `ws_url` đổi đuôi `/ws` thành `/ws/groups?ticket=<ticket>`
(vé hết hạn sau 10 phút — gọi lại `open`), sự kiện `{"t":"group.changed","groupId":N}` rồi tải `messages?after_id=`;
không có WebSocket thì hỏi mỗi 4 giây.

---

Thêm (như web): `GET /api/groups/{id}/search?q=&before_id=` tìm tin trong nhóm (`?around={id}` → đoạn ngữ cảnh 15 + 16 tin, `target_id`);
`GET /api/groups/{id}/members?q=&before_id=` danh sách thành viên (chỉ nhóm ẩn danh).

## Mã lỗi

| Mã | Nghĩa |
|---|---|
| 401 | Thiếu token, token sai hoặc đã hết hạn / bị thu hồi |
| 403 | Tài khoản bị khoá, chưa xác thực email (`need_verify`), chưa ghép đôi (`need_match`), bị chặn |
| 404 | Không tìm thấy thành viên / gợi ý |
| 409 | Thao tác không còn hợp lệ (đã trả lời rồi, hết hạn, không đủ xu…) |
| 422 | Thiếu / sai tham số (kèm `errors` theo từng trường khi có) |
| 429 | Gửi quá nhanh |

## Ví dụ

    # Đăng nhập
    curl -X POST https://saigoncupid.com/api/auth/login \
         -H "Content-Type: application/json" \
         -d '{"identity":"a@b.com","password":"...","device":"iPhone 15"}'

    # Endpoint cần đăng nhập
    curl https://saigoncupid.com/api/daily-match/today \
         -H "Authorization: Bearer <token>"

    # Gửi ảnh trong tin nhắn
    curl -X POST https://saigoncupid.com/api/messages \
         -H "Authorization: Bearer <token>" \
         -F receiver_id=12 -F content="Chào bạn" -F image=@anh.jpg

## Ghi chú

- Token gắn vào `$this->auth` (Userauth::dung_cho_api) cho mỗi yêu cầu, nên mọi
  model đang hỏi `$this->auth->is_vip()`, `->id()`… chạy đúng như trên web mà
  không cần phiên đăng nhập.
- API mở CORS cho mọi tên miền (`Access-Control-Allow-Origin: *`) vì ứng dụng
  chạy ở tên miền khác. Token nằm trong header chứ không phải cookie nên không
  bị tấn công CSRF.
- Chưa có giới hạn số lần gọi (rate limit) chung. Nếu mở API ra công khai thì nên
  thêm ở tầng máy chủ web hoặc CDN.
