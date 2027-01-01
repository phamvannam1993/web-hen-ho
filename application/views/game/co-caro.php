<?php defined('BASEPATH') OR exit('No direct script access allowed');
$slug = $storage = 'co-caro';
$symbol = '×○';
$note = '';
$versions = array();
foreach (array('worker', 'engine', 'bot') as $script) {
    $versions[$script] = filemtime(dirname(__DIR__, 3) . '/assets/site/js/game/caro/' . $script . '.js');
}
$hero = static function () { ?>
    <div class="cr-art" aria-hidden="true"><b>×</b><b>○</b></div>
    <h1 id="g-welcome-title">Cờ caro</h1>
<?php };
$board = static function ($boot, $emotes) { ?>
    <div class="cr-players">
        <?php for ($i = 0; $i < 2; $i++): ?>
        <section class="cr-player" id="g-seat-<?= $i ?>">
            <div class="g-portrait"><span></span><span class="g-bubble" hidden></span></div>
            <div><strong></strong><span class="cr-status"></span></div>
            <b></b>
        </section>
        <?php endfor; ?>
    </div>
    <div class="cr-space g-surface">
        <div class="cr-board" id="g-board" role="group" aria-label="Bàn cờ 15 hàng, 15 cột">
            <i id="g-strike" hidden></i>
        </div>
    </div>
    <footer class="cr-tools g-surface">
        <p id="g-feedback" role="status"></p>
        <div class="cr-actions">
            <button id="g-undo">Đi lại</button>
            <button id="g-resign">Xin thua</button>
            <button id="g-play" class="g-primary" disabled>Đánh</button>
            <button id="g-review" hidden>Kết quả</button>
        </div>
        <div class="g-emotes" aria-label="Biểu cảm nhanh"><?php $emotes(); ?></div>
    </footer>
<?php };
$rules = static function () { ?>
    <p>X đi trước. Mỗi lượt đặt một quân vào ô trống. Nối 5 quân theo hàng ngang, dọc hoặc chéo để thắng. Kín bàn chưa ai thắng thì hoà.</p>
    <p><b>Chặn hai đầu</b> · Đúng 5 quân bị đối phương chặn cả hai đầu chưa thắng. Mép bàn không tính là chặn. Từ 6 quân luôn thắng.</p>
    <p><b>Tự do</b> · Từ 5 quân là thắng. Ván sau hai bên đổi quân.</p>
    <p>Chạm ô để chọn, chạm lại hoặc bấm Đánh để xác nhận. Dùng phím mũi tên và Enter nếu có bàn phím.</p>
    <p>Online, hết giờ hoặc rời bàn là thua. Chơi với máy có thể đi lại nhưng ván đó không tính thành tích, điểm và kinh nghiệm.</p>
    <p>Thắng +3 điểm và 30 kinh nghiệm, hoà +1 và 20, thua nhận 10 kinh nghiệm. Mỗi 100 kinh nghiệm lên một cấp.</p>
<?php };
require __DIR__ . '/_menu.php';
