<?php defined('BASEPATH') OR exit('No direct script access allowed'); $gift_items = require APPPATH . 'config/gifts.php'; ?>
<p>Một món quà nhỏ kèm lời nhắn là cách nhẹ nhàng để nói “mình để ý đến bạn”. Đây là quà trên website, không phải quà giao tận nơi.</p>
<h2>Cách mua và tặng</h2>
<ol>
<li>Mở <a href="<?= site_url('tai-khoan/qua-tang') ?>">Quà tặng</a> và mua món bạn thích bằng xu. Quà vào ngay <strong>Kho quà của tôi</strong>.</li>
<li>Chọn món trong kho, chọn người nhận và viết lời nhắn nếu muốn. Bạn cũng có thể bấm biểu tượng hộp quà ở hồ sơ hoặc trong khung trò chuyện của người ấy.</li>
<li>Bấm <strong>Tặng quà</strong>. Người nhận được báo ngay và thấy món quà cùng lời nhắn của bạn.</li>
</ol>
<h2>Bảng giá</h2>
<table><thead><tr><th>Món quà</th><th>Giá</th></tr></thead><tbody>
<?php foreach ($gift_items as $gift): if (isset($gift['selling']) && !$gift['selling']) continue; ?><tr><td><?= $gift['icon'] ?> <?= e($gift['name']) ?></td><td><?= (int) $gift['price'] ?> xu</td></tr>
<?php endforeach; ?></tbody></table>
<h2>Điều cần biết</h2>
<ul>
<li>Quà trong kho không hết hạn. Quà đã tặng không lấy lại được.</li>
<li>Quà nhận được cũng vào kho của bạn: giữ lại, tặng tiếp hoặc bán lấy xu ở mục <strong>Đổi quà lấy xu</strong>. Số xu nhận về hiện trước khi bạn bán.</li>
<li>Xu dùng trong Saigon Cupid và hiện chưa rút được thành tiền mặt.</li>
<li>Bạn không tặng được cho người đã chặn bạn, tài khoản đã khoá hoặc người chỉ nhận tin từ VIP khi bạn chưa có VIP.</li>
<li>Tặng quà không mua được sự đồng ý. Nhận quà rồi, người ấy vẫn có quyền không trả lời.</li>
</ul>
