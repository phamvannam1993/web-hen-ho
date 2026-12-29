<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** Bảng vinh danh tuần trên trang chủ. @var array $leaderboard kết quả Rewards::leaderboard() */
$boards = array_filter($leaderboard, function ($b) { return !empty($b['rows']); });
?>
<section class="home-mobile-members home-honor" aria-label="Vinh danh tuần này">
    <div class="home-mobile-heading"><h2>Vinh danh tuần này</h2><a href="<?= site_url('cong-hien') ?>">Cách lên bảng <span aria-hidden="true">›</span></a></div>
    <p class="home-mobile-description">Những người nổi bật trong Clubs, tính từ thứ Hai</p>
    <?php if (!$boards): ?>
    <p class="home-mobile-empty">Tuần này chưa có ai lên bảng. <a href="<?= site_url('clubs') ?>">Vào Clubs trò chuyện</a> để giành vị trí đầu tiên.</p>
    <?php else: ?>
    <div class="home-honor-list" tabindex="0" role="group" aria-label="Các bảng vinh danh">
        <?php foreach ($boards as $board): ?>
        <div class="home-honor-board">
            <h3><?= tk_icon($board['icon']) ?><?= e($board['name']) ?></h3>
            <ol>
                <?php foreach ($board['rows'] as $i => $row): ?>
                <li><b class="is-top<?= $i + 1 ?>"><?= $i + 1 ?></b><img src="<?= e($row['avatar']) ?>" alt="" width="36" height="36" loading="lazy">
                    <span><strong><?= e($row['name']) ?></strong><small><?= number_format($row['count'], 0, ',', '.') ?> <?= e($board['unit']) ?></small></span></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
