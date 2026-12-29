<?php defined('BASEPATH') OR exit('No direct script access allowed'); /** @var array $lives */ ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/live.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/live.css') ?>">
<div class="container lv-page">
    <header class="lv-head">
        <div><h1>Livestream</h1><p>Vào xem, trò chuyện và tặng quà cho người đang phát.</p></div>
        <a class="lv-go" href="<?= site_url('tai-khoan/livestream') ?>"><?= tk_icon('video') ?> Phát trực tiếp</a>
    </header>
    <?php if (!$lives): ?>
    <div class="lv-none"><?= tk_icon('video') ?><p>Chưa có phòng nào đang phát.</p></div>
    <?php else: ?>
    <ul class="lv-grid">
        <?php foreach ($lives as $l): ?>
        <li><a class="lv-card" href="<?= site_url('live/' . $l['id']) ?>">
            <span class="lv-card-pic"><img src="<?= $l['cover'] ? base_url($l['cover']) : avatar_url($l['avatar'], $l['gender']) ?>" alt="" loading="lazy">
                <span class="lv-badge">LIVE</span><span class="lv-count"><?= tk_icon('eye') ?> <?= (int) $l['viewers'] ?></span></span>
            <b><?= e($l['title']) ?></b><small><?= e(display_name($l)) ?></small>
        </a></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
