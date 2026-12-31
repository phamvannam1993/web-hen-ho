<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** Trang /leaderboard. @var array $leaderboard kết quả Rewards::leaderboard() */
?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/rewards.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/rewards.css') ?>">
<div class="container rw-page">
    <header class="rw-head">
        <a href="<?= site_url('nhiem-vu') ?>" aria-label="Về trang Nhiệm vụ"><?= tk_icon('arrow-left') ?></a>
        <h1>Bảng xếp hạng tuần</h1>
        <a href="<?= site_url('cong-hien') ?>" aria-label="Cách lên bảng xếp hạng"><?= tk_icon('info') ?></a>
    </header>
    <p class="rw-note">Tính từ thứ Hai trong các nhóm Clubs. Nhóm ẩn danh chỉ hiện tên giả.</p>
    <?php if (!$leaderboard): ?>
    <p class="rw-card rw-note rw-note--empty">Bảng xếp hạng đang tạm nghỉ. Bạn quay lại sau nhé.</p>
    <?php else: ?>
    <div class="rw-boards">
        <?php foreach ($leaderboard as $board): ?>
        <section class="rw-card rw-board">
            <h2><?= tk_icon($board['icon']) ?><?= e($board['name']) ?></h2>
            <?php if (!$board['rows']): ?><p>Chưa có ai. Vị trí này đang chờ bạn!</p><?php else: ?>
            <ol>
                <?php foreach ($board['rows'] as $i => $row): ?>
                <li><b><?= $i + 1 ?></b><img src="<?= e($row['avatar']) ?>" alt="" width="40" height="40" loading="lazy">
                    <span><strong><?= e($row['name']) ?></strong><small><?= $row['detail'] !== '' ? e($row['detail']) . ' · ' : '' ?><?= number_format($row['count'], 0, ',', '.') ?> <?= e($board['unit']) ?></small></span></li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
