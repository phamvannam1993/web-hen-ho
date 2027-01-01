# Kế hoạch: khu Game trên Saigon Cupid

## 1. Mục tiêu

- `/game`: sảnh game, liệt kê các game. Hiện có 1 game, sau này thêm tiếp.
- `/game/tien-len-mien-nam`: Tiến lên miền Nam, bấm là chơi ngay như game trên Facebook: không cài đặt, không bắt đăng nhập, ván ngắn, có hình động, âm thanh, cấp độ và nút rủ bạn.

### Chia giai đoạn

| Giai đoạn | Nội dung | Cần database / máy chủ thời gian thực |
|---|---|---|
| 1 (làm bây giờ) | Sảnh game + Tiến lên miền Nam, 1 người chơi với 3 máy | Không |
| 2 | Bàn online giữa thành viên (tạo bàn, mời bạn, chia bài ở máy chủ) | Có |
| 3 | Bảng xếp hạng game, nhiệm vụ hằng ngày, game mới | Có |

Luật bài viết thành module độc lập với giao diện để giai đoạn 2 chạy lại nguyên vẹn trên máy chủ Node (`websoket/`).

### Ràng buộc bắt buộc

1. **Không cược, không liên quan tới Xu.** Xu trên web mua bằng tiền thật, nên đặt cược Xu là đánh bạc. Game chỉ dùng "điểm" và "cấp" để vui, lưu trong `localStorage`. Không dùng các từ "cược", "tiền", "Xu" và không dùng biểu tượng đồng xu trong game.
2. **Không đụng database**: không thêm bảng, không migration, không ghi dữ liệu người chơi lên máy chủ.
3. **Máy phải ghi rõ là máy.** Ba đối thủ có tên nhân vật vui và nhãn "Máy". Đây là web hẹn hò, không được để người chơi tưởng đó là thành viên thật. Không dùng ảnh người.
4. **Tone hồng của web** (`--pink:#d1273f`, `--pink-dark:#b21f35`, nền nhạt `#ffe3e9`, `#fff0f3`). Mặt bàn tông hồng đỏ đậm, không dùng bàn xanh lá và không dùng vàng kim làm màu chủ đạo.
5. PHP + CodeIgniter 3, HTML/CSS/JavaScript thuần. Không thêm thư viện, không build, không CDN. Hình bài vẽ bằng HTML/CSS/SVG; âm thanh tạo bằng WebAudio. Không chép hình, âm thanh hay logo của game khác.
6. Chữ trên giao diện là tiếng Việt, ngắn, dễ hiểu.

## 2. Cấu trúc file

| File | Việc |
|---|---|
| `application/config/games.php` | Danh mục game: slug → tên, mô tả ngắn, view, css, js, số người, trạng thái. Thêm game mới = thêm một mục + view + css/js, không sửa controller. |
| `application/controllers/Game.php` | `index()` và `play($slug)`; slug lạ → 404. Kế thừa `MY_Controller`, khách cũng vào được. |
| `application/config/routes.php` | `game` và `game/([a-z0-9-]+)`. |
| `application/views/game/index.php` | Sảnh game. |
| `application/views/game/tien-len-mien-nam.php` | Khung trang chơi. |
| `assets/site/css/game/hub.css`, `assets/site/css/game/tien-len.css` | Giao diện. |
| `assets/site/js/game/tien-len/engine.js` | Luật bài, trạng thái ván. Không đụng DOM, không `Math.random` trực tiếp (nhận hàm ngẫu nhiên từ ngoài để test được). Chạy được cả ở trình duyệt (`window.TienLen`) lẫn Node (`module.exports`). |
| `assets/site/js/game/tien-len/bot.js` | Máy chọn nước. Chỉ được nhìn bài của chính nó, số lá còn lại và các lá đã đánh. |
| `assets/site/js/game/tien-len/ui.js` | Vẽ bàn, thao tác, hình động, âm thanh. |
| `tests/game_tien_len.js` | Test luật và máy, chạy bằng `node tests/game_tien_len.js`, lỗi thì thoát khác 0. |
| `tests/game_catalog.php` | Test danh mục: mọi game có đủ view/css/js tồn tại, slug hợp lệ. Không cần database. |

Lối vào: thêm mục "Game" vào `$nav_items` trong `layouts/main.php` (cạnh "Nhiệm vụ", có biểu tượng trong `tk_icon`, hiện trên thanh menu máy tính và không làm vỡ thanh menu ở 1024px, kể cả khi mục Livestream đang bật), một dòng trong `home/explore.php`, và hai URL trong sitemap-pages.

## 3. Luật Tiến lên miền Nam

- 52 lá, 4 người, mỗi người 13 lá, đánh ngược chiều kim đồng hồ.
- Thứ tự số: 3 < 4 < … < K < A < 2. Thứ tự chất: bích < chuồn (tép) < rô < cơ.
- **Ván đầu**: ai giữ 3 bích đi trước và lượt đầu phải có 3 bích. **Ván sau**: người về nhất ván trước đi trước, đánh gì cũng được.
- **Bộ hợp lệ**: lẻ; đôi; sám (3 lá cùng số); sảnh từ 3 lá trở lên liên tiếp, không chứa 2; đôi thông (3 đôi liên tiếp trở lên, không chứa 2); tứ quý.
- **Chặn**: cùng loại, cùng số lá, lá cao nhất lớn hơn (so số rồi tới chất).
- **Chặt**:
  - 3 đôi thông: chặt một con 2, và 3 đôi thông nhỏ hơn.
  - Tứ quý: chặt một con 2, đôi 2, 3 đôi thông, và tứ quý nhỏ hơn.
  - 4 đôi thông: chặt một con 2, đôi 2, 3 đôi thông, tứ quý, và 4 đôi thông nhỏ hơn. Được chặt kể cả khi đã bỏ lượt trong vòng đó.
  - Sám 2 không bị chặt.
  - Từ 5 đôi thông trở lên đã là tới trắng nên không xuất hiện lúc đánh.
- **Bỏ lượt**: đã bỏ thì nghỉ tới hết vòng (trừ 4 đôi thông ở trên). Người đi đầu vòng không được bỏ. Khi mọi người còn bài đều bỏ, người đánh cuối cùng mở vòng mới. Nếu người đó vừa hết bài thì người kế tiếp còn bài được mở vòng ("hưởng sái").
- **Tới trắng** ngay sau khi chia: sảnh rồng (3 tới A), tứ quý 2, 5 đôi thông, 6 đôi. Nhiều người cùng tới trắng thì người đứng trước theo lượt thắng.
- **Kết thúc**: chơi tới khi còn 1 người có bài, xếp nhất, nhì, ba, bét.
- **Cóng**: khi có người về nhất mà ai chưa đánh được lá nào thì người đó bị cóng, xử thua ngay. Cả ba cùng cóng thì hết ván.

### Điểm vui của mỗi ván (tổng bốn người luôn bằng 0)

- Nhất +3, nhì +1, ba −1, bét −3.
- Cóng: mỗi người bị cóng −6, người về nhất nhận. Người bị cóng không còn tính điểm hạng; phần điểm hạng được tính lại sao cho tổng bằng 0 (ghi rõ cách tính trong engine và test).
- Tới trắng: người thắng +18, ba người kia −6 mỗi người.
- Chặt 2: người bị chặt trả người chặt, 2 đen 2 điểm, 2 đỏ 4 điểm; đôi 2 cộng hai lá. Chặt 3 đôi thông 4 điểm, tứ quý 6, 4 đôi thông 8. Chặt chồng thì người bị chặt sau cùng trả hết số dồn.
- Thối: người về bét (và người bị cóng) còn 2, tứ quý hay đôi thông thì trả người về nhất theo bảng trên.
- Điểm của người chơi trong `localStorage` không bao giờ xuống dưới 0. Mỗi ván cho kinh nghiệm theo hạng để lên cấp, kể cả khi thua.

## 4. Trải nghiệm

- **Sảnh `/game`**: tiêu đề, thẻ game lớn có hình minh hoạ tự vẽ bằng SVG/CSS, nút "Chơi ngay"; một thẻ mờ "Sắp có game mới" (không phải link).
- **Vào game**: màn chào có tên game, cấp, điểm, chuỗi thắng, 3 mức máy (Dễ, Vừa, Khó) và nút "Chơi ngay". Bấm là chia bài, không có bước thừa.
- **Bàn chơi** chiếm trọn màn hình (ẩn header, footer, thanh dưới, khung chat, banner khách), có nút quay lại sảnh. Ba máy ở trái, trên, phải; mỗi người có hình nhân vật, tên, nhãn "Máy", số lá còn lại, vòng đếm giờ và trạng thái (bỏ lượt, nhất, nhì, cóng…). Bài của người chơi xoè ở dưới.
- **Thao tác**: chạm để nhấc lá; kéo ngang để chọn nhiều lá; nút "Đánh", "Bỏ lượt", "Xếp bài" (theo số / theo bộ), "Gợi ý" (bấm nhiều lần thì xoay qua các nước). Nút "Đánh" chỉ sáng khi nước đi hợp lệ; nước sai thì báo lý do ngắn. Phím tắt máy tính: Enter đánh, Space bỏ lượt, H gợi ý.
- **Đếm giờ** 20 giây mỗi lượt. Hết giờ: bỏ lượt, hoặc đánh lá nhỏ nhất hợp lệ nếu đang mở vòng. Tạm dừng khi ẩn tab.
- **Hình động**: chia bài, lá bay ra giữa bàn, chặt thì rung bàn và hiện chữ "Chặt!", thắng có pháo giấy. Tôn trọng `prefers-reduced-motion`.
- **Âm thanh** WebAudio ngắn: chia, đánh, bỏ lượt, chặt, thắng, thua; có nút tắt và nhớ lựa chọn. Chỉ bật tiếng sau thao tác đầu tiên của người chơi.
- **Biểu cảm**: 6 biểu cảm bấm nhanh hiện bong bóng trên hình người chơi; máy thỉnh thoảng đáp lại.
- **Hết ván**: bảng hạng 4 người, điểm từng khoản (hạng, chặt, thối, cóng), thanh kinh nghiệm, nút "Ván nữa", "Rủ bạn chơi" (Web Share, không có thì sao chép link) và "Về sảnh". Bài còn lại của mọi người được lật.
- **Hướng dẫn luật** trong hộp thoại, chữ ngắn, có hình lá bài minh hoạ.
- Đang chơi mà tải lại trang thì được tiếp tục ván đó.
- **Khổ màn hình**: điện thoại dọc 320×568 tới 430×932, ngang 568×320 trở lên, máy tính. 13 lá luôn nằm trọn trong màn hình, vùng chạm mỗi lá ít nhất 22px bề ngang ở 320px, không có thanh cuộn ngang, chừa vùng an toàn của iPhone. Chạy được trên Safari iOS 15.
- **Dễ dùng**: nút là `<button>`, lá bài có nhãn đọc ("3 bích"), có `aria-live` cho lượt đi, thấy rõ vị trí khi dùng bàn phím.

### Máy

- Dễ: đánh bộ nhỏ nhất hợp lệ, hay bỏ lượt. Vừa: tách bài thành bộ hợp lý, không phá bộ nếu không cần, giữ 2 và hàng. Khó: thêm theo dõi lá đã ra, chặn người sắp hết bài, biết lúc nào nên chặt.
- Nghĩ 0,6 tới 1,6 giây rồi mới đánh. Không bao giờ đi sai luật và không bao giờ nhìn bài người khác.

## 5. Nghiệm thu

- `node tests/game_tien_len.js` đạt: nhận dạng đủ loại bộ và các trường hợp sai; bảng chặt đầy đủ hai chiều; 3 bích ván đầu; bỏ lượt, mở vòng, hưởng sái; 4 đôi thông chặt sau khi đã bỏ; tới trắng; cóng; thối; chặt chồng; tổng điểm bằng 0; và ít nhất 2.000 ván máy tự đánh với hạt giống cố định, không ván nào sai luật hay kẹt, chạy dưới 30 giây.
- Trong các ván tự đánh, mức Khó về nhất nhiều hơn mức Dễ một cách rõ rệt.
- `php tests/game_catalog.php` đạt; `php -l` sạch cho mọi file PHP đã sửa.

---

# Giai đoạn 2: menu trong game và chơi online theo phòng

## 6. Nguyên tắc

- **Vẫn không đụng database.** Phòng nằm trong bộ nhớ của máy chủ Node có sẵn (`websoket/`, trên server chạy bằng dịch vụ `henho-realtime`, nginx đã chuyển mọi đường bắt đầu bằng `/ws`). Node khởi động lại thì phòng mất; người chơi được báo và đưa về menu.
- **Máy chủ làm trọng tài.** Node chia bài bằng `crypto`, giữ toàn bộ tay bài, kiểm tra mọi nước bằng chính `engine.js`. Mỗi người chỉ nhận bài của mình và số lá của người khác. Không gói tin nào được chứa bài của người khác trước khi hết ván.
- **Chat và gọi thoại đang chạy chung tiến trình đó.** Lỗi trong game không bao giờ được làm sập tiến trình: bọc mọi điểm vào (tin nhắn, đồng hồ, đóng kết nối) và chỉ hỏng đúng phòng bị lỗi.
- **Đăng nhập mới chơi online.** Khách vẫn chơi với máy; bấm Chơi online thì được mời đăng nhập và quay lại đúng phòng. Tài khoản bị khoá không lấy được vé.
- Không cược, không Xu, không ô chat chữ trong bàn (chỉ 6 biểu cảm có sẵn). Ghế do máy đánh luôn ghi "Máy".
- Lần đầu vào online, báo rõ: người trong phòng thấy tên và ảnh đại diện của bạn.

## 7. Menu trong game

Thay màn chào hiện tại bằng menu thật, dùng chung cho điện thoại và máy tính:

- **Menu chính**: khung hồ sơ (ảnh, tên, cấp, thanh kinh nghiệm, điểm); hai nút lớn **Chơi với máy** và **Chơi online**; hàng nút phụ có biểu tượng: **Thành tích**, **Luật chơi**, **Cài đặt**, **Rủ bạn**; link về sảnh game. Có ván dở với máy thì hiện thêm nút **Chơi tiếp**.
- **Chơi với máy**: chọn Dễ / Vừa / Khó kèm một dòng mô tả, rồi Bắt đầu.
- **Chơi online**: **Vào bàn ngay** (tự ghép vào phòng công khai còn chỗ, không có thì tạo mới), **Tạo phòng**, **Nhập mã phòng**, và danh sách phòng công khai đang chờ (tên chủ phòng, số người, nút Vào), tự cập nhật.
- **Tạo phòng**: công khai hoặc riêng tư (chỉ vào bằng mã/link), thời gian mỗi lượt 15 / 20 / 30 giây, mức máy lấp chỗ trống.
- **Trong ván** có nút menu (☰): Tiếp tục, Luật chơi, Cài đặt, Ván mới (chỉ khi chơi với máy), Rời bàn (hỏi lại). Chơi với máy thì mở menu là tạm dừng; chơi online thì đồng hồ vẫn chạy và phải ghi rõ điều đó.
- **Cài đặt**: âm thanh và âm lượng, rung (nếu thiết bị hỗ trợ), cách xếp bài mặc định, tự bỏ lượt khi không có nước chặn, giảm hình động.
- **Thành tích**: số ván, số lần về nhất, tỉ lệ, chuỗi thắng hiện tại và dài nhất, số lần chặt, số lần tới trắng; tách với máy và online. Lưu trên thiết bị. Dữ liệu cũ của giai đoạn 1 phải được giữ (điểm, kinh nghiệm, chuỗi thắng, ván dở).
- Nút Back của trình duyệt / điện thoại: đang ở màn con thì về màn trước, đang trong ván thì mở hộp hỏi rời bàn, không thoát trang đột ngột.

## 8. Phòng online

- Mã phòng 6 chữ số, không đoán được theo thứ tự. Link mời: `/game/tien-len-mien-nam?phong=123456`. Mở link là vào thẳng phòng (sau khi đăng nhập nếu cần). Trong phòng có nút sao chép mã, sao chép link và chia sẻ.
- 4 ghế. Người tạo là **chủ phòng**: đổi công khai/riêng tư, mời ra khỏi phòng, bắt đầu ván. Người khác bấm **Sẵn sàng**. Bắt đầu được khi có từ 2 người thật và mọi người đã sẵn sàng; ghế trống do máy lấp. Người bị mời ra không vào lại phòng đó được.
- Chủ phòng rời đi thì người vào sớm nhất tiếp theo làm chủ.
- Trong ván: đồng hồ do máy chủ giữ. Hết giờ thì bỏ lượt, hoặc đánh lá nhỏ nhất hợp lệ nếu đang mở vòng. Mất mạng thì giữ ghế; hết giờ 2 lượt liên tiếp thì máy đánh hộ (ghi "Máy đánh hộ") tới khi người đó quay lại. Rời hẳn giữa ván thì máy đánh nốt ván.
- Kết nối lại (tải lại trang, rớt mạng, khoá màn hình) thì về đúng phòng, đúng ván, đúng bài. Cùng tài khoản mở hai tab: tab mới được dùng, tab cũ báo đã mở ở nơi khác.
- Hết ván: bảng điểm như giai đoạn 1, cộng bảng tổng điểm của phòng; mọi người bấm Ván nữa (= sẵn sàng). Người mới vào phòng đang chơi thì ngồi chờ ván sau nếu còn ghế (ghế máy được nhường ở ván sau). Người về nhất đi trước ván sau nếu vẫn còn ngồi; nếu không thì dùng luật 3 bích.
- Dọn phòng: không còn ai kết nối thì giữ phòng thêm 10 phút rồi mới xoá, vì trên điện thoại người tạo phòng thường chuyển sang Zalo để gửi link và trình duyệt bị ngắt mạng trong lúc đó. Phòng không có ai đang kết nối thì không hiện trong danh sách và không được ghép nhanh. Phòng chờ không ai thao tác 15 phút thì xoá và báo lý do.
- Phòng đang chờ (không trong ván) mà một người mất mạng quá 90 giây trong khi có người khác đang kết nối: cho người đó ra khỏi phòng, **không cấm**, chủ phòng chuyển cho người kế tiếp. Người đó quay lại thì tự vào lại phòng bằng mã đã nhớ.
- Sẵn sàng bấm lại được để huỷ.
- Giới hạn chống phá: mỗi tài khoản một phòng; tối đa 200 phòng; gói tin tối đa 4KB; tối đa 10 gói/giây mỗi kết nối, vượt nhiều lần thì ngắt; nhập sai mã phòng quá 10 lần/phút thì tạm khoá 1 phút; biểu cảm tối đa 1 lần/1,5 giây.

## 9. Kỹ thuật giai đoạn 2

| File | Việc |
|---|---|
| `application/libraries/Realtime.php` | Thêm `game_ticket()`: ký cùng kiểu `group_ticket`, `scope` là `game`, sống 60 giây, chứa uid, tên hiển thị, ảnh đại diện. |
| `application/controllers/Game.php`, `routes.php` | `GET ajax/game/ve` trả JSON `{ok, ticket, url}`; khách 401; realtime chưa cấu hình thì `{ok:false}` và menu hiện "Chơi online đang bảo trì". Không cho cache. |
| `websoket/src/game/rooms.js` | Toàn bộ logic phòng và ván, **thuần**: nhận đồng hồ, hàm ngẫu nhiên và hàm gửi từ ngoài, không đụng socket, để test nhanh bằng đồng hồ giả. |
| `websoket/src/game/index.js` | Cầu nối WebSocket `/ws/game?ticket=`: kiểm tra vé (kể cả `scope`; vé chat không dùng được cho game và ngược lại), giới hạn, ping/pong, gọi `rooms.js`. |
| `websoket/src/server.js` | Chỉ thêm nhánh `/ws/game` và khởi tạo; không đổi luồng chat, nhóm, gọi thoại. |
| `assets/site/js/game/tien-len/` | Tách `ui.js`: phần vẽ bàn dùng chung (`table.js`), chơi với máy (`local.js`), chơi online (`online.js`), menu và cài đặt (`menu.js`), lưu trữ (`store.js`). Chơi với máy phải giữ nguyên hành vi. |
| `tests/game_rooms.js` | Test logic phòng bằng đồng hồ giả. |
| `tests/game_online.js` | Test qua WebSocket thật, tự mở máy chủ ở cổng tạm với secret thử và tự ký vé. |

- Node nạp luật bằng `require('../../../assets/site/js/game/tien-len/engine')` và máy bằng `bot.js`: một bản luật duy nhất cho cả hai nơi.
- Máy chủ gửi cho mỗi người đúng đối tượng `engine.observation()` của họ cộng phần công khai (ghế, tên, trạng thái, nước vừa đi, hạn giờ tính theo số mili giây còn lại). Giao diện dùng lại `reason()`/`moves()` cho nút Đánh và Gợi ý.
- Mỗi trạng thái có số thứ tự; client bỏ gói cũ. Gói nước đi kèm số ván và số lượt để nước bấm trễ không bị áp vào lượt sau.
- Tên và ảnh của người khác luôn vẽ bằng `textContent` và `img.src` đã kiểm tra là đường dẫn cùng web hoặc https.

## 10. Nghiệm thu giai đoạn 2

- `node tests/game_rooms.js` đạt, gồm: tạo/vào/rời/mời ra/chuyển chủ phòng; công khai và riêng tư; ghép nhanh; điều kiện bắt đầu; nước sai, sai lượt, bấm trễ, giả ghế bị từ chối và không đổi trạng thái; 4 đôi thông chặt sau khi đã bỏ; hết giờ; máy đánh hộ và trả lại; rời giữa ván; kết nối lại; hai tab; dọn phòng; mọi giới hạn; lỗi ở một phòng không ảnh hưởng phòng khác; 300 ván có người rớt mạng ngẫu nhiên đều kết thúc, điểm tổng bằng 0.
- **Kiểm tra lộ bài**: trong mọi gói gửi cho một người trước khi hết ván, không có lá nào của người khác ngoài các lá đã đánh. Kiểm tra trên toàn bộ gói của 300 ván trên.
- `node tests/game_online.js` đạt: vé giả, vé hết hạn, vé sai loại bị từ chối; 4 người chơi trọn ván qua mạng; rớt và vào lại; chat `/ws` vẫn hoạt động song song.
- `node tests/game_tien_len.js`, `php tests/game_catalog.php`, `php -l` vẫn đạt. Mỗi file test dưới 45 giây.

---

# Giai đoạn 3: Cờ caro (X O)

## 11. Phạm vi

- Đường dẫn `/game/co-caro`, thêm vào sảnh `/game` và sitemap. Tên hiện: **Cờ caro**.
- Có menu đầy đủ giống Tiến lên: khung hồ sơ, **Chơi với máy**, **Chơi online**, Thành tích, Luật chơi, Cài đặt, Rủ bạn, Chơi tiếp khi có ván dở.
- Giữ mọi ràng buộc ở mục 1 và 6: không cược, không Xu, không database, tone hồng, không thư viện, máy luôn ghi "Máy", đăng nhập mới chơi online, không chat chữ.
- Tiến lên **không được đổi hành vi hay hình dáng**. Dữ liệu đã lưu trên máy người chơi vẫn đọc được.

## 12. Dùng chung, không chép đôi

Phòng online, kết nối lại, menu, cài đặt, thành tích đang nằm trong thư mục của Tiến lên. Tách phần không dính tới bài ra dùng chung, để game thứ ba chỉ phải viết luật, bàn và máy:

| Nơi | Việc |
|---|---|
| `websoket/src/game/rooms.js` | Chỉ còn việc của phòng: vào, rời, mời ra, sẵn sàng, đồng hồ, kết nối lại, dọn phòng, giới hạn. Nhận một bộ luật từ ngoài. Không có chữ nào về bài hay cờ. |
| `websoket/src/game/rules/tien-len.js`, `rules/caro.js` | Bộ luật: số ghế, số người tối thiểu, có máy lấp chỗ không, các lựa chọn khi tạo phòng, tạo ván, phần nhìn riêng của từng ghế, kiểm tra và đi một nước, hết giờ, rời giữa ván, điểm. Không đụng socket hay phòng. |
| `websoket/src/game/index.js` | Mỗi game một bộ phòng riêng, chọn bằng `&game=<slug>` trên đường nối `/ws/game`. Slug lạ hoặc thiếu thì từ chối. Một tài khoản một phòng trong mỗi game. |
| `assets/site/js/game/common/` | `store.js`, `online.js`, `menu.js`, và phần dùng chung khác (âm thanh, hộp thoại, biểu cảm, pháo giấy). Mỗi game truyền vào cấu hình của mình. |
| `assets/site/css/game/common.css` | Nút, khung, menu, phòng chờ, hộp thoại. Tên class dùng chung bắt đầu bằng `g-`; `tl-` chỉ còn cho bàn bài, `cr-` cho bàn cờ. |
| `application/views/game/_menu.php` | Khung menu, trang con, hộp kết quả dùng chung cho hai view. |

Mã phòng của game này nhập vào game kia phải báo "Không tìm thấy phòng.", không được vào nhầm.

## 13. Luật cờ caro

- Bàn 15 × 15. X đi trước, hai bên lần lượt đặt một quân vào ô trống.
- Thắng khi có **từ 5 quân liền nhau** theo hàng ngang, dọc hoặc chéo.
- Hai kiểu luật, chọn khi bắt đầu: **Chặn hai đầu** (mặc định, kiểu Việt Nam: 5 quân mà cả hai đầu đều bị quân đối phương chặn thì chưa thắng; 6 quân trở lên luôn thắng; mép bàn không tính là chặn) và **Tự do** (cứ 5 là thắng).
- Kín bàn mà chưa ai thắng thì hoà.
- Ván đầu chọn ngẫu nhiên ai cầm X; ván sau đổi lượt.
- Luật là một module thuần `caro/engine.js`, dùng chung cho trình duyệt và Node như `tien-len/engine.js`: không DOM, không `Math.random` trực tiếp. Trạng thái dựng lại được từ danh sách nước đi.

## 14. Chơi với máy

- Chọn mức Dễ / Vừa / Khó, kiểu luật, và ai đi trước (Bạn / Máy / Ngẫu nhiên; ván sau tự đổi).
- **Mọi mức**: thắng được trong một nước thì phải thắng, trừ mức Dễ được phép thỉnh thoảng bỏ sót.
- **Vừa và Khó**: đối phương sắp đủ 5 thì phải chặn nếu chưa thắng ngay được.
- **Khó**: biết chặn ba thoáng, biết tạo nước đôi (hai bốn, bốn ba, hai ba), biết tìm chuỗi bốn liên tiếp dẫn tới thắng.
- Máy chỉ tính theo luật của ván đang chơi: với luật chặn hai đầu thì không phí nước vào hàng đã bị bịt.
- Giới hạn tính toán theo **số thế cờ**, không theo đồng hồ, để cùng thế cờ luôn ra cùng nước với cùng hạt giống. Mỗi nước tối đa 250 ms trên máy tính; không làm đứng giao diện trên điện thoại (chia nhỏ hoặc chạy trong Worker, nếu Worker lỗi thì vẫn chơi được).
- Không có đồng hồ khi chơi với máy.
- **Đi lại**: lùi về trước nước gần nhất của mình. Ván có đi lại thì không tính vào thành tích và kinh nghiệm, ghi rõ ngay khi bấm.
- **Xin thua**: hỏi lại trước khi nhận.

## 15. Chơi online

- Phòng 2 người, không có máy lấp chỗ. Chủ phòng bắt đầu khi người kia đã sẵn sàng. Người thứ ba không vào được.
- Tạo phòng: Công khai / Riêng tư, kiểu luật, thời gian mỗi nước 30 / 45 / 60 giây (mặc định 45).
- Ghép nhanh vào phòng công khai đang chờ; không có thì tạo mới với luật mặc định.
- **Hết giờ là thua ván**, kể cả khi đang mất mạng. Rời bàn giữa ván là thua. Mất mạng nhưng quay lại kịp giờ thì chơi tiếp đúng bàn cờ. Có nút Xin thua. Không có Đi lại.
- Bảng kết quả ghi lý do: đủ 5 quân, hết giờ, xin thua, rời bàn, hoà. Phòng giữ tỉ số (ví dụ 2 – 1). Bấm Ván nữa là sẵn sàng.
- Các quy định chung ở mục 8 giữ nguyên: mã 6 số, link mời, giữ phòng 10 phút, 90 giây ở phòng chờ, hai tab, giới hạn chống phá.

## 16. Bàn cờ trên màn hình

- Cả bàn 15 × 15 luôn nằm trọn màn hình ở 320×568, 375×667, 390×844, 568×320, 844×390, 1280×800; không cuộn, không phải phóng to. Ô vuông đều, càng to càng tốt.
- X màu đỏ hồng đậm, O màu tím than hoặc hồng nhạt viền đậm, phân biệt được cả khi không nhìn ra màu. Nền bàn hồng nhạt, kẻ ô mảnh. Nước vừa đi được đánh dấu. Khi thắng thì gạch qua các quân thắng.
- Ô trên điện thoại chỉ rộng khoảng 21–25px nên dễ chạm nhầm: chạm lần đầu hiện quân mờ và hai đường gióng, chạm lại đúng ô đó hoặc bấm **Đánh** mới đi. Trong Cài đặt có "Chạm một lần là đánh"; mặc định tắt trên màn cảm ứng, bật khi dùng chuột.
- Bàn phím: mũi tên di chuyển, Enter đánh. Mỗi ô có nhãn đọc được ("Hàng 8, cột 8, trống").
- Hai khung người chơi: ảnh, tên, quân X/O, lượt của ai, đồng hồ (online), nhãn "Máy". Khung bên đang tới lượt phải nổi bật.
- Hết ván: bàn cờ phải nhìn thấy được trước khi bảng kết quả che, khoảng 1,2 giây, và có nút "Xem bàn cờ" trong bảng kết quả.

## 17. Điểm và lưu trữ

- Khoá lưu riêng `sc-co-caro-v1-<uid|guest>`. Kinh nghiệm: thắng 30, hoà 20, thua 10. Điểm: thắng +3, hoà +1, thua 0. Cứ 100 kinh nghiệm lên một cấp.
- Thành tích tách Với máy / Online: số ván, thắng, hoà, tỉ lệ thắng, chuỗi thắng, chuỗi dài nhất.
- Ván với máy lưu từng nước, tải lại trang thì chơi tiếp đúng bàn cờ, đúng lượt. Dữ liệu hỏng thì về mặc định, không đứng trang.

## 18. Nghiệm thu giai đoạn 3

- `tests/game_caro.js`: thắng 4 hướng, ở mép và góc; chặn hai đầu; 6 quân; mép không tính là chặn; hoà; nước sai, ô đã có quân, sai lượt, sau khi hết ván; dựng lại từ danh sách nước. Khó thắng Vừa từ 70%, Vừa thắng Dễ từ 80% (mỗi bên đi trước nửa số ván, ít nhất 100 ván mỗi cặp, hạt giống cố định). Nước chậm nhất.
- `tests/game_rooms.js` và `tests/game_online.js` giữ đủ các kiểm tra của Tiến lên và thêm caro: 2 người chơi trọn ván qua mạng, người thứ ba bị từ chối, hết giờ, xin thua, rời bàn, đổi lượt đi trước, tỉ số, mã phòng của game khác, slug lạ.
- Mọi test cũ của game vẫn đạt. Mỗi file dưới 45 giây.
