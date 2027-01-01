<?php defined('BASEPATH') OR exit('No direct script access allowed');
$slug = 'tien-len-mien-nam';
$storage = 'tien-len';
$hero = static function () { ?>
                <div class="tl-welcome-art" aria-hidden="true"><i>3<small>♠</small></i><i>A<small>♥</small></i><i>2<small>♦</small></i></div>
                <h1 id="g-welcome-title">Tiến lên <span>miền Nam</span></h1>
<?php };
$board = static function ($boot, $emotes) { ?>
    <section class="tl-table g-surface" aria-label="Bàn Tiến lên miền Nam">
        <div class="tl-felt" aria-hidden="true"><span>TIẾN LÊN<br><b>MIỀN NAM</b><small>SAIGON CUPID</small></span></div>
        <?php foreach (array(1 => array('Mèo Mơ', '🐱', 'right'), 2 => array('Cáo Hồng', '🦊', 'top'), 3 => array('Gấu Bông', '🐼', 'left')) as $seat => $bot): ?>
        <section class="tl-seat tl-seat--<?= $bot[2] ?>" id="g-seat-<?= $seat ?>" aria-label="<?= e($bot[0]) ?>, Máy">
            <div class="g-portrait"><span class="g-character" aria-hidden="true"><?= $bot[1] ?></span><i class="tl-clock-hand" aria-hidden="true"></i><span class="g-bubble" hidden></span></div>
            <strong><?= e($bot[0]) ?></strong><small class="tl-machine">Máy</small><span class="tl-seat-status">13 lá</span><div class="tl-card-backs" aria-label="Số lá còn lại"><b class="tl-count">13</b></div>
        </section>
        <?php endforeach; ?>
        <div class="tl-center"><p id="g-announcement" role="status" aria-live="polite" aria-atomic="true">Sẵn sàng cho một ván vui?</p><div class="tl-stack"><div id="g-previous" class="tl-pile tl-previous" aria-label="Nước trước"></div><div id="g-pile" class="tl-pile" aria-label="Bài trên bàn"></div></div><span id="g-flash" class="tl-flash" hidden>Chặt!</span></div>
        <section class="tl-self" id="g-seat-0"><div class="g-portrait"><span class="g-character" aria-hidden="true">♡</span><i class="tl-clock-hand" aria-hidden="true"></i><span class="g-bubble" hidden></span></div><div><strong><?= e($boot['name']) ?></strong><span class="tl-seat-status">Sẵn sàng</span></div><span id="g-timer" aria-label="Giây còn lại">20</span></section>
        <div id="g-hand" class="tl-hand" role="group" aria-label="Bài của bạn"></div>
    </section>
    <footer class="tl-controls g-surface"><p id="g-feedback" role="status" aria-live="polite">Chạm lá để chọn · Kéo ngang để chọn nhiều lá</p><div class="tl-actions"><button type="button" id="g-sort">Xếp: số</button><button type="button" id="g-hint">Gợi ý</button><button type="button" id="g-pass" disabled>Bỏ lượt</button><button type="button" id="g-play" class="g-primary" disabled>Đánh</button></div><div class="g-emotes" aria-label="Biểu cảm nhanh"><?php $emotes(); ?><span>Enter: đánh · Space: bỏ · H: gợi ý</span></div></footer>
<?php };
$rules = static function () { ?>
<div class="tl-rule-cards" aria-label="3 bích, 3 chuồn, 3 rô"><i>3 ♠</i><i>3 ♣</i><i>3 ♦</i></div><p><b>4 người, mỗi người 13 lá.</b> Lượt đi ngược chiều kim đồng hồ: bạn → bên phải → trên → trái. Số tăng từ 3 đến A rồi 2; chất bích &lt; chuồn &lt; rô &lt; cơ.</p><p><b>Mở ván:</b> ván đầu có 3 bích đi trước, nước đầu phải chứa lá này. Ván sau người nhất đi trước, đánh gì cũng được.</p><p><b>Đánh:</b> lẻ, đôi, sám, sảnh từ 3 lá, tứ quý, 3 hoặc 4 đôi thông. Sảnh và đôi thông không có 2. Chặn cùng loại, cùng số lá, lá cao nhất lớn hơn.</p><p><b>Chặt:</b> 3 đôi thông chặt một lá 2; tứ quý chặt một/đôi 2 và 3 đôi thông; 4 đôi thông chặt các bộ đó và tứ quý, kể cả đã bỏ lượt. Hàng cùng loại lớn chặt hàng nhỏ. Sám 2 không bị chặt.</p><p><b>Bỏ lượt:</b> nghỉ đến vòng mới, trừ quyền chặt bằng 4 đôi thông. Người mở vòng không được bỏ. Tất cả bỏ thì người đánh cuối mở; đã hết bài thì người kế tiếp còn bài hưởng sái.</p><p><b>Tới trắng:</b> ngay khi chia có sảnh rồng 3–A, tứ quý 2, 5 đôi thông hoặc 6 đôi. Nếu nhiều người có thì người đứng trước theo lượt thắng.</p><p><b>Cóng:</b> khi có người nhất, ai chưa đánh lá nào thua ngay. Những người khác chơi tiếp đến khi còn một người. Hết giờ thì tự bỏ; đang mở vòng thì tự đánh nước nhỏ nhất hợp lệ. Chỉ ván với máy tạm dừng khi ẩn tab hoặc mở menu.</p><h3>Điểm vui</h3><p>Nhất +3, nhì +1, ba −1, bét −3. Mỗi người cóng −6 cho người nhất. Phần hạng chỉ dành cho người không cóng: lấy các mức đầu tương ứng rồi trừ trung bình (3 người: +2/0/−2; 2 người: +1/−1; 1 người: 0). Tới trắng: +18 và ba người kia −6.</p><p>Chặt: 2 đen 2 điểm/lá, 2 đỏ 4 điểm/lá; 3 đôi thông 4, tứ quý 6, 4 đôi thông 8. Chặt chồng: người bị chặt cuối trả toàn bộ khoản dồn cho người chặt cuối. Bét và cóng trả thối các bộ còn lại cho người nhất theo cùng bảng; hàng dài tính theo nhóm không trùng, ưu tiên 4 đôi.</p><p>Tổng bốn người luôn bằng 0. Điểm tích luỹ của bạn được chặn ở 0; nhận kinh nghiệm 40/28/20/14 theo hạng, cóng 14. Cứ 100 kinh nghiệm lên một cấp.</p>
<?php };
require __DIR__ . '/_menu.php';
