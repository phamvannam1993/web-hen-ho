<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $hub @var bool $has_leaderboard @var string $invite_url */
?>
<div class="container rw-page">
    <header class="rw-head">
        <a href="<?= site_url() ?>" aria-label="Về trang chủ"><?= tk_icon('arrow-left') ?></a>
        <h1>Nhiệm vụ nhận Xu</h1>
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

    <?php if ($has_leaderboard): ?>
    <a class="rw-card rw-section rw-link" href="<?= site_url('leaderboard') ?>">
        <?= tk_icon('trophy') ?><span><strong>Bảng xếp hạng tuần</strong><small>Xem ai đang dẫn đầu trong Clubs</small></span><?= tk_icon('chevron-right') ?>
    </a>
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
