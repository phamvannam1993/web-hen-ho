<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="game-hub container" aria-labelledby="game-title">
    <header><h1 id="game-title">Game</h1><p>Chơi ngay, không cần đăng nhập.</p></header>
    <div class="gh-grid">
        <?php foreach ($games as $slug => $item): ?>
        <article class="gh-card">
            <div class="gh-art" aria-hidden="true">
                <img src="<?= base_url($item['art']) ?>" alt="">
                <span><?= e($item['label']) ?></span>
            </div>
            <div class="gh-copy"><small>CHƠI NHANH · <?= (int) $item['players'] ?> NGƯỜI</small><h2><?= e($item['name']) ?></h2><p><?= e($item['description']) ?></p>
            <?php if ($item['status'] === 'ready'): ?><a class="gh-play" href="<?= site_url('game/' . $slug) ?>">Chơi ngay <span aria-hidden="true">↗</span></a><?php else: ?><span>Sắp ra mắt</span><?php endif; ?></div>
        </article>
        <?php endforeach; ?>
        <article class="gh-soon"><span aria-hidden="true"><?= tk_icon('game') ?></span><h2>Sắp có game mới</h2><p>Đang chuẩn bị.</p></article>
    </div>
    <p class="gh-note">Điểm và cấp chỉ để vui, được lưu trên thiết bị của bạn.</p>
</section>
