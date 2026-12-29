<?php defined('BASEPATH') OR exit('No direct script access allowed');
$reward_items = require APPPATH . 'config/rewards.php';
$reward_sections = array('profile'=>'Hoàn thiện hồ sơ', 'club'=>'Tham gia cộng đồng', 'connect'=>'Kết nối và tặng quà');
?>
<p><img src="<?= base_url('assets/site/img/home-mobile/banner-chats-20261121.jpg') ?>" width="1152" height="576" alt="Trò chuyện và nhận phần thưởng" style="display:block;width:100%;height:auto;border-radius:14px"></p>
<p>Trên Saigon Cupid, bạn nhận xu khi làm hồ sơ chỉn chu hơn, trò chuyện cùng mọi người và quay lại mỗi ngày. Xong nhiệm vụ, bạn mở <a href="<?= site_url('tai-khoan/nhiem-vu') ?>">Nhiệm vụ nhận xu</a> và bấm <strong>Nhận</strong> để xu vào ví. Chấm đỏ trên biểu tượng quà báo có xu đang chờ.</p>

<h2>Phần thưởng theo mốc</h2>
<p>Mỗi mốc nhận một lần cho mỗi tài khoản. Xem mốc nào đã xong tại <a href="<?= site_url('tai-khoan/nhiem-vu') ?>">Nhiệm vụ nhận xu</a>.</p>
<?php foreach ($reward_sections as $group => $heading): ?>
<h3><?= $heading ?></h3>
<table><thead><tr><th>Mốc</th><th>Cách hoàn thành</th><th>Xu</th></tr></thead><tbody>
<?php foreach ($reward_items as $item): if ($item['group'] !== $group) continue; ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['hint']) ?></td><td style="white-space:nowrap"><?= (int) $item['coins'] ?> xu</td></tr>
<?php endforeach; ?></tbody></table>
<?php endforeach; ?>

<h2>Phần thưởng chuỗi hoạt động</h2>
<ol><li>Đăng nhập và sử dụng website để hệ thống ghi nhận ngày hoạt động. Mỗi ngày chỉ tính một lần, theo giờ Việt Nam.</li><li>Hoạt động liên tiếp tăng chuỗi. Khi đủ mốc, hệ thống tự cộng phần thưởng.</li><li>Lỡ một ngày thì chuỗi có thể tính lại từ đầu, trừ khi bạn có lượt giữ chuỗi.</li></ol>
<p>Xem chuỗi hiện tại, phần thưởng của từng mốc và huy hiệu ở <a href="<?= site_url('tai-khoan/chuoi') ?>">Chuỗi hoạt động</a>. Mỗi mốc chuỗi chỉ trao một lần cho mỗi tài khoản.</p>

<h2>Dùng xu để làm gì?</h2>
<ul>
<li><a href="<?= site_url('huong-dan/tang-qua') ?>">Mua quà và tặng</a> người bạn quý mến.</li>
<li><a href="<?= site_url('huong-dan/mo-ho-so') ?>">Mở hồ sơ chi tiết</a> của người bạn muốn tìm hiểu.</li>
<li>Mua lượt giữ chuỗi để không mất chuỗi hoạt động.</li>
</ul>
<p>Mọi khoản cộng trừ đều có trong lịch sử tại <a href="<?= site_url('tai-khoan/nap-xu') ?>">Nạp xu / VIP</a>. Xu dùng trong Saigon Cupid và hiện chưa rút được thành tiền mặt.</p>

<h2>Vì sao tôi chưa nhận được xu?</h2>
<ul>
<li><strong>Tin nhắn nhóm:</strong> mỗi tin cần từ 10 ký tự và không trùng nhau.</li>
<li><strong>Làm quen người mới:</strong> người ấy cần trả lời bạn.</li>
<li><strong>Mời bạn bè:</strong> bạn của bạn cần xác thực email, thêm ảnh và chọn khu vực.</li>
<li>Vẫn chưa thấy? Mở trang <a href="<?= site_url('tai-khoan/nhiem-vu') ?>">Nhiệm vụ nhận xu</a> để hệ thống kiểm tra lại, hoặc <a href="<?= site_url('contact-us') ?>">liên hệ hỗ trợ</a>.</li>
</ul>
