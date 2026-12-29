<?php defined('BASEPATH') OR exit('No direct script access allowed');
$reward_items = require APPPATH . 'config/rewards.php';
$reward_total = array_sum(array_column($reward_items, 'coins'));
$reward_banner = base_url('assets/site/img/home-mobile/banner-income-20261227');
?>
<p><img src="<?= $reward_banner ?>-1200.webp" width="2157" height="729" alt="Vừa tìm người thương, vừa tăng thu nhập" style="display:block;width:100%;height:auto;border-radius:14px"></p>
<p>Một hồ sơ chỉn chu giúp bạn dễ gặp người hợp ý. Trên Saigon Cupid, hồ sơ ấy còn mang về xu: khi bạn hoàn thành từng mốc, khi bạn góp chuyện cùng cộng đồng, và khi có người muốn tìm hiểu bạn kỹ hơn.</p>

<h2>1. Nhận xu khi hoàn thiện hồ sơ</h2>
<p>Xong mốc nào, bạn nhận được thông báo ngay và bấm <strong>Nhận</strong> trong trang Nhiệm vụ để xu vào ví.</p>
<table><thead><tr><th>Mốc hồ sơ</th><th>Xu nhận được</th></tr></thead><tbody>
<?php foreach ($reward_items as $item): if ($item['group'] !== 'profile') continue; ?><tr><td><?= e($item['name']) ?></td><td style="white-space:nowrap"><?= (int) $item['coins'] ?> xu</td></tr>
<?php endforeach; ?></tbody></table>

<h2>2. Nhận xu khi tham gia cộng đồng và kết nối</h2>
<table><thead><tr><th>Nhiệm vụ</th><th>Cách hoàn thành</th><th>Xu</th></tr></thead><tbody>
<?php foreach ($reward_items as $item): if ($item['group'] === 'profile') continue; ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['hint']) ?></td><td style="white-space:nowrap"><?= (int) $item['coins'] ?> xu</td></tr>
<?php endforeach; ?></tbody></table>
<p>Hoàn thành tất cả các mốc, bạn có <strong><?= (int) $reward_total ?> xu</strong>. Mỗi mốc tính một lần cho mỗi tài khoản. Xem tiến độ tại <a href="<?= site_url('tai-khoan/nhiem-vu') ?>">Nhiệm vụ nhận xu</a>.</p>

<h2>3. Nhận xu khi có người mở hồ sơ của bạn</h2>
<ol>
<li>Vào <a href="<?= site_url('tai-khoan') ?>">Tài khoản</a> và bật <strong>Bật kiếm tiền</strong>.</li>
<li>Người muốn xem hồ sơ chi tiết của bạn trả <strong>{{profile_unlock_cost}} xu</strong> cho lần mở đầu tiên. Họ xem lại thì không mất thêm xu.</li>
<li>Toàn bộ số xu đó được chuyển vào ví của bạn.</li>
</ol>
<p>Ví dụ, 5 người khác nhau trả xu để mở hồ sơ thì bạn nhận 5 × {{profile_unlock_cost}} xu. Bạn có thể tắt kiếm tiền bất cứ lúc nào, khi đó mọi người xem hồ sơ chi tiết miễn phí.</p>

<h2>Dùng xu vào việc gì?</h2>
<p>Bạn dùng xu để <a href="<?= site_url('huong-dan/tang-qua') ?>">mua quà tặng người mình thích</a>, mở hồ sơ của người mình quan tâm hoặc mua lượt giữ chuỗi hoạt động. Mọi khoản cộng trừ đều có trong lịch sử ở <a href="<?= site_url('tai-khoan/nap-xu') ?>">Nạp xu / VIP</a>.</p>
<p><strong>Lưu ý:</strong> xu hiện dùng trong Saigon Cupid và chưa rút được thành tiền mặt. Số xu nhận từ lượt mở hồ sơ tuỳ vào số người quan tâm, Saigon Cupid không cam kết một mức cố định.</p>

<h2>Làm sao để nhiều người ghé hồ sơ hơn?</h2>
<ul>
<li>Chọn ảnh rõ mặt, đủ sáng và là ảnh của chính bạn.</li>
<li>Kể một điều cụ thể, ví dụ: “Mình thích đạp xe sáng Chủ nhật và đang tìm quán cà phê yên tĩnh”.</li>
<li>Góp chuyện trong <a href="<?= site_url('clubs') ?>">Clubs</a> để mọi người biết đến bạn.</li>
</ul>
<p>Hãy là chính mình và tôn trọng người đối diện. Đừng đưa số điện thoại, địa chỉ hay thông tin ngân hàng lên phần giới thiệu, và đừng chuyển tiền cho người mới quen. Xem thêm <a href="<?= site_url('an-toan') ?>">Hẹn hò an toàn</a>.</p>

<h2>Bắt đầu ngay</h2>
<p><a href="<?= site_url('tai-khoan/ho-so') ?>">Hoàn thiện hồ sơ và nhận xu</a> hoặc <a href="<?= site_url('hen-ho') ?>">tìm người phù hợp với bạn</a>.</p>
