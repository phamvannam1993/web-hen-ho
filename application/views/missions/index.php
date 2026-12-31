<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $hub @var array $leaderboard @var string $invite_url */
?>
<div class="container rw-page">
    <header class="rw-head">
        <a href="<?= site_url() ?>" aria-label="Về trang chủ"><?= tk_icon('arrow-left') ?></a>
        <h1>Nhiệm vụ nhận xu</h1>
        <a href="<?= site_url('phan-thuong') ?>#the-le" aria-label="Xem thể lệ"><?= tk_icon('info') ?></a>
    </header>
    <?php $this->load->view('rewards/_hub', array('hub' => $hub)); ?>

    <section class="rw-card rw-section" id="moi-ban">
        <h2>Mời bạn bè</h2>
        <p>Gửi liên kết này cho bạn của bạn để đăng ký.</p>
        <div class="rw-invite">
            <input type="text" readonly value="<?= e($invite_url) ?>" aria-label="Liên kết mời bạn" data-invite-url>
            <button type="button" class="rw-btn rw-btn--claim" data-invite-copy>Sao chép</button>
        </div>
    </section>

    <?php if ($leaderboard): ?>
    <section class="rw-card rw-section">
        <h2>Vinh danh tuần này</h2>
        <p>Tính từ thứ Hai trong các nhóm Clubs. Nhóm ẩn danh chỉ hiện tên giả.</p>
        <div class="rw-boards">
            <?php foreach ($leaderboard as $board): ?>
            <div class="rw-board">
                <h3><?= tk_icon($board['icon']) ?><?= e($board['name']) ?></h3>
                <?php if (!$board['rows']): ?><p>Chưa có ai. Vị trí này đang chờ bạn!</p><?php else: ?>
                <ol>
                    <?php foreach ($board['rows'] as $i => $row): ?>
                    <li><b><?= $i + 1 ?></b><img src="<?= e($row['avatar']) ?>" alt="" width="32" height="32" loading="lazy">
                        <span><strong><?= e($row['name']) ?></strong><small><?= $row['detail'] !== '' ? e($row['detail']) . ' · ' : '' ?><?= number_format($row['count'], 0, ',', '.') ?> <?= e($board['unit']) ?></small></span></li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<script>
(function () {
    var input = document.querySelector('[data-invite-url]'), button = document.querySelector('[data-invite-copy]');
    button.addEventListener('click', function () {
        function done() { button.textContent = 'Đã sao chép'; setTimeout(function () { button.textContent = 'Sao chép'; }, 2000); }
        function manual() { input.focus(); input.select(); }
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(input.value).then(done, manual);
        else manual();
    });
}());
</script>
