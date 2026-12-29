# Nghiên cứu tính năng livestream

> **Cập nhật 29/12/2026:** trang đã có giấy phép và quà bán lại được thành xu. Bản thử livestream đã làm xong, xem [LIVESTREAM.md](LIVESTREAM.md). Phần dưới là nghiên cứu ban đầu, một số đề xuất không còn đúng với bản đã làm.

Ngày 29/12/2026. Đây là phương án để quyết định, chưa có dòng code nào.

## Kết luận

- **Làm được**, và dùng lại được phần lớn hệ thống đang có: tài khoản, WebSocket, bình luận, xu, quà tặng, chặn và báo cáo.
- **Phần mới duy nhất về kỹ thuật** là máy chủ phát video một người tới nhiều người. Gọi video hiện tại chỉ dành cho hai người nên không mở rộng lên được.
- **Vướng nhất là giấy phép.** Theo Nghị định 147/2024/NĐ-CP, chỉ mạng xã hội đã có *Giấy phép* mới được cung cấp livestream. Giấy xác nhận thông báo là chưa đủ. Cần hỏi luật sư trước khi mở công khai.
- **Đề xuất:** dùng LiveKit, thử nội bộ với vài người được admin duyệt, xong giấy phép mới mở cho mọi người.

## Người dùng sẽ thấy gì

**Người phát**

1. Mở Tài khoản → Livestream. Trang hiện điều kiện nào đã đạt, điều kiện nào còn thiếu.
2. Đủ điều kiện thì bấm Xin quyền livestream. Admin duyệt hoặc từ chối kèm lý do.
3. Có quyền thì đặt tiêu đề, chọn ảnh bìa, xem thử camera rồi bấm Bắt đầu.
4. Trong lúc phát: thấy số người xem, bình luận, quà; đổi hoặc tắt camera, tắt mic; cấm bình luận hoặc mời ra khỏi phòng.
5. Kết thúc: xem tổng thời lượng, lượt xem, số quà.

**Người xem**

1. Trang `/live` liệt kê các phòng đang phát. Người theo dõi được báo khi phòng mở.
2. Khách chưa đăng nhập được xem. Muốn bình luận, thả tim hoặc tặng quà thì đăng nhập.
3. Quà hiện hiệu ứng trên màn hình cho cả phòng thấy.

**Admin**

- Duyệt, từ chối, thu hồi quyền livestream.
- Xem danh sách phòng đang phát, vào xem ẩn, tắt phòng ngay lập tức.
- Xử lý báo cáo, xem lại bình luận và lịch sử quà của từng buổi.

## Ai được livestream

Bạn đưa ra hai cách: đủ điều kiện, hoặc được admin cấp. Đề xuất **kết hợp**: đủ điều kiện mới được *xin*, admin duyệt thì mới *được phát*. Admin cũng cấp thẳng được cho người mình chọn.

| Điều kiện để xin | Mức đề xuất | Đã có dữ liệu chưa |
|---|---|---|
| Đủ 18 tuổi | bắt buộc | Có, kiểm tra ngày sinh khi đăng ký |
| Xác thực email | bắt buộc | Có |
| Xác thực số điện thoại | bắt buộc theo luật | Có cột dữ liệu, **chưa có luồng gửi mã SMS** |
| Hồ sơ đã xác minh | bắt buộc | Có trạng thái xác minh, cần rà lại quy trình duyệt |
| Hồ sơ hoàn thiện | 100% | Có |
| Tài khoản đã dùng | từ 14 ngày | Có |
| Không có vi phạm gần đây | 90 ngày | Có báo cáo, cần thêm phần tổng hợp |

Quyền livestream nên là **một quyền riêng**, không thêm vào cột vai trò `role`. Mỗi người chỉ có một vai trò, nên nếu dùng `role` thì kiểm duyệt viên sẽ không thể đồng thời là người phát. Quyền riêng còn lưu được ai duyệt, lúc nào và lý do thu hồi.

## Chọn cách phát video

Hệ thống gọi video hiện tại nối hai người qua máy chủ TURN. Nếu dùng cách đó cho livestream, điện thoại người phát phải tải lên một bản video riêng cho từng người xem, chỉ vài người là nghẽn. Vì vậy cần máy chủ nhận một luồng rồi nhân ra cho người xem.

| | LiveKit Cloud | LiveKit tự cài | Cloudflare Stream |
|---|---|---|---|
| Cách dùng | Thuê dịch vụ | Mã nguồn mở, cài trên máy chủ của mình | Thuê dịch vụ |
| Giá công bố | Miễn phí 5.000 phút và 50 GB/tháng, tối đa 100 kết nối cùng lúc. Gói 50 USD: 150.000 phút, 250 GB, 1.000 kết nối; vượt thì 0,0005 USD/phút và 0,12 USD/GB. Gói 500 USD: 1,5 triệu phút, 3 TB, 5.000 kết nối | Tiền máy chủ và băng thông | 1 USD cho 1.000 phút xem |
| Mời người xem lên phát cùng | Có | Có | Không phù hợp |
| Vận hành | Gần như không | Phải tự theo dõi, cập nhật, chống quá tải | Gần như không |
| Hợp với | Thử nghiệm và giai đoạn đầu | Khi đã đông và chi phí thuê lớn | Chỉ xem một chiều |

**Đề xuất LiveKit Cloud cho giai đoạn đầu.** Phần mềm giống hệt bản tự cài nên sau này chuyển về máy chủ riêng gần như không phải viết lại.

### Ước tính chi phí

Giả định: video khoảng 1,5 Mbit/s, tức mỗi người xem dùng khoảng 0,7 GB mỗi giờ. Đây là phép tính, không phải số đo thực tế.

| Quy mô mỗi tháng | Phút xem | Dữ liệu | LiveKit Cloud | Cloudflare Stream |
|---|---|---|---|---|
| Thử: 20 buổi × 1 giờ × 10 người | 12.000 | 135 GB | 50 USD | 12 USD |
| Nhỏ: 60 buổi × 1 giờ × 50 người | 180.000 | 2.025 GB | khoảng 280 USD | 180 USD |
| Vừa: 150 buổi × 1 giờ × 100 người | 900.000 | 10.125 GB | khoảng 1.210 USD (gói 500 USD) | 900 USD |

- Với LiveKit, tiền dữ liệu chiếm phần lớn. Giảm chất lượng mặc định trên điện thoại là cách tiết kiệm hiệu quả nhất.
- Ở quy mô vừa, nên tính tới tự cài. LiveKit công bố một máy 16 nhân phục vụ được 1 người phát và 3.000 người xem ở 720p, nhưng máy đã dùng 92% CPU và xuất 531 MB mỗi giây. Giới hạn thực tế thường là đường truyền của máy chủ.
- Bảng chưa gồm thuế, SMS xác thực và công kiểm duyệt.

## Phần nào dùng lại, phần nào làm mới

| Phần | Hiện trạng | Việc cần làm |
|---|---|---|
| Video | Gọi 1–1 | Mới: nối LiveKit, PHP cấp vé vào phòng có thời hạn |
| Bình luận | WebSocket và nhóm chat đã chạy | Thêm kênh theo phòng live, giới hạn tốc độ, gộp tin khi đông |
| Quà | Vừa có kho quà và cửa hàng | Thêm quà gắn với buổi live, hiệu ứng, tổng quà |
| Xu | Có sổ ghi từng khoản | Quyết định người phát nhận gì (xem dưới) |
| Quyền | Vai trò admin, kiểm duyệt | Thêm bảng quyền livestream và trang duyệt |
| Kiểm duyệt | Chặn, báo cáo | Thêm tắt phòng ngay, cấm trong phòng, nhật ký |

Dữ liệu mới gồm bốn bảng: quyền livestream, buổi live, người bị cấm trong buổi và bình luận của buổi. Quà dùng chung bảng quà hiện tại, thêm cột chỉ buổi live.

Máy chủ WebSocket hiện chạy một tiến trình. Phòng vài trăm người thì ổn, nhưng cần đo tải trước khi mở rộng vì cuộc gọi và chat cũng chạy chung tiến trình đó.

## Quà và xu trong livestream

Hiện quà nhận được chỉ để kỷ niệm, không thành xu. Với livestream có ba lựa chọn:

1. **Giữ như hiện nay.** Người phát nhận quà và lên bảng xếp hạng. Đơn giản, ít rủi ro nhất.
2. **Người phát nhận lại một phần xu**, ví dụ 50% giá quà. Có động lực hơn, nhưng dễ bị lập nhiều tài khoản để chuyển xu.
3. **Rút thành tiền.** Phát sinh nghĩa vụ thuế, đối soát, chống gian lận và rửa tiền. Không nên làm khi chưa có chức năng rút xu và ý kiến pháp lý.

**Đề xuất bắt đầu bằng cách 1**, chuyển sang cách 2 khi đã có số liệu.

## Pháp lý

Phần này lấy từ bài của công ty luật và trang tổng hợp văn bản. Mình **chưa mở được bản gốc chính thức**, nên cần luật sư xác nhận.

- **Giấy phép:** chỉ mạng xã hội đã được cấp Giấy phép mới được có livestream và hoạt động phát sinh doanh thu dưới mọi hình thức (điểm d khoản 6 Điều 24). Trang ít truy cập vẫn có thể xin giấy phép. Vế "phát sinh doanh thu" có thể liên quan tới cả việc bán xu và VIP hiện nay, nên hỏi luật sư cùng lúc.
- **Xác thực:** chỉ tài khoản đã xác thực bằng số điện thoại Việt Nam mới được đăng bài, bình luận, livestream. Người không có số thì dùng số định danh cá nhân (điểm e khoản 3 Điều 23 với nền tảng nước ngoài; quy định tương ứng cho mạng xã hội trong nước cần kiểm tra lại).
- **Bán hàng trên live:** yêu cầu xác thực bằng số định danh cá nhân. Nên cấm bán hàng ở giai đoạn đầu.

## Rủi ro chính

| Rủi ro | Cách giảm |
|---|---|
| Nội dung khiêu dâm hoặc bạo lực phát trực tiếp | Duyệt từng người phát, luôn có người trực khi có phòng mở, nút tắt ngay, tự ẩn phòng khi nhiều người báo cáo |
| Trẻ em xuất hiện trên live | Quy định cấm rõ ràng, tắt phòng ngay |
| Người xem quay lén màn hình | Không chặn được hoàn toàn. Cảnh báo người phát trước khi bắt đầu |
| Lừa đảo, gạ chuyển tiền | Chặn số tài khoản, số điện thoại, đường dẫn trong bình luận |
| Chi phí tăng đột biến | Giới hạn số phòng, số người xem, thời lượng mỗi buổi và đặt mức chi tối đa |

Giai đoạn đầu chỉ cho phát trong khung giờ có kiểm duyệt viên trực, ví dụ 19:00–23:00.

## Lộ trình đề xuất

1. **Pháp lý và xác thực.** Hỏi luật sư, xin giấy phép, làm xác thực số điện thoại qua SMS.
2. **Bản thử nội bộ.** Admin cấp quyền, tạo phòng, xem, bình luận, tắt phòng. Chỉ tài khoản được mời vào được. Đo chất lượng trên 4G và Safari iPhone.
3. **Quà trong live.** Tặng quà, hiệu ứng, bảng tặng quà của buổi.
4. **Mở có kiểm soát.** Trang xin quyền theo điều kiện, thông báo người theo dõi, giới hạn giờ phát.
5. **Mở rộng.** Mời người xem lên phát cùng, xem lại, tự cài máy chủ nếu chi phí lớn.

Bước 2 và 3 có thể làm song song với bước 1, miễn là chưa mở công khai.

## Bạn cần quyết định

1. Trang đã có Giấy phép mạng xã hội chưa, hay mới có giấy xác nhận thông báo?
2. Người phát nhận gì từ quà: chỉ kỷ niệm (đề xuất) hay một phần xu?
3. Có người trực kiểm duyệt trong giờ phát không?
4. Ngân sách tối đa mỗi tháng cho video là bao nhiêu?

## Nguồn

- [Bảng giá LiveKit Cloud](https://livekit.com/pricing.md)
- [Thử tải máy chủ LiveKit](https://docs.livekit.io/transport/self-hosting/benchmark/)
- [Bảng giá Cloudflare Stream](https://developers.cloudflare.com/stream/pricing/)
- [Nghị định 147/2024/NĐ-CP, bài của Công ty luật Việt An](https://luatvietan.vn/nghi-dinh-147-2024-nd-cp-quan-ly-cung-cap-su-dung-dich-vu-internet-va-thong-tin-tren-mang.html)
- [Nghị định 147/2024/NĐ-CP, Hệ thống pháp luật](https://hethongphapluat.com/nghi-dinh-147-2024-nd-cp-quan-ly-cung-cap-su-dung-dich-vu-internet-va-thong-tin-tren-mang.html)
- Hiện trạng gọi video của trang: `VOICE-CALLS-DEPLOYMENT.md`
