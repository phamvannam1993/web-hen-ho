<?php defined('BASEPATH') OR exit('No direct script access allowed');
$home_groups = array(
    array('Cùng phong cách của bạn', $user ? 'Những người có cùng sở thích, phong cách với bạn' : 'Khám phá những kết nối mới trong cộng đồng', 'Cùng gu', array_slice($mobile_members, 0, 5)),
    array($user ? 'Phù hợp với bạn' : 'Có thể bạn muốn gặp', $user ? 'Những người phù hợp nhất với hồ sơ của bạn' : 'Làm quen và bắt đầu câu chuyện của riêng bạn', $user ? 'Hợp nhau' : 'Khám phá', array_slice($mobile_members, 5)),
);
// Slogan nằm sẵn trong ảnh; hai dòng chữ ở đây dành cho trình đọc màn hình và công cụ tìm kiếm.
$home_banner_slides = array(
    array('income', 'Vừa tìm người thương', 'Vừa tăng thu nhập', 'vua-tim-nguoi-thuong-vua-tang-thu-nhap'),
    array('strangers', 'Người lạ thành quen', 'Xa lạ thành thương', 'nguoi-la-thanh-quen-xa-la-thanh-thuong'),
);
?>
<div class="home-mobile">
    <section class="home-mobile-banner" aria-roledescription="carousel" aria-label="Giới thiệu Saigon Cupid" data-home-banner>
        <div class="home-mobile-banner-images">
            <?php foreach ($home_banner_slides as $slide_index => $slide):
                $slide_image = base_url('assets/site/img/home-mobile/banner-' . $slide[0] . '-20261227'); ?>
            <a href="<?= site_url($slide[3]) ?>" draggable="false" data-home-banner-image class="<?= $slide_index === 0 ? 'is-active' : '' ?>" aria-hidden="<?= $slide_index === 0 ? 'false' : 'true' ?>">
                <img src="<?= $slide_image ?>.webp" srcset="<?= $slide_image ?>-1200.webp 1200w, <?= $slide_image ?>.webp 2157w" sizes="(min-width: 740px) 708px, calc(100vw - 32px)" width="2157" height="729" alt="<?= e($slide[1] . ', ' . mb_strtolower($slide[2])) ?>" draggable="false" <?= $slide_index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            </a>
            <?php endforeach; ?>
        </div>
        <?php foreach ($home_banner_slides as $slide_index => $slide): $slide_tag = $slide_index === 0 ? 'h1' : 'h2'; ?>
        <<?= $slide_tag ?> class="sr-only" data-home-slide <?= $slide_index ? 'hidden' : '' ?>><?= e($slide[1] . ', ' . mb_strtolower($slide[2])) ?></<?= $slide_tag ?>>
        <?php endforeach; ?>
        <div class="home-mobile-dots" aria-label="Chọn banner">
            <?php foreach ($home_banner_slides as $i => $slide): ?>
            <button type="button" data-home-slide-to="<?= $i ?>" aria-label="Xem banner <?= $i + 1 ?>: <?= e($slide[1]) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="home-mobile-tasks" aria-label="Hoạt động mỗi ngày">
        <a class="home-mobile-task" href="<?= site_url('phan-thuong') ?>">
            <img src="<?= base_url('assets/site/img/home-mobile/banner-chats-20261121.jpg') ?>" width="1152" height="576" alt="" loading="lazy">
            <div><h2>Phần thưởng</h2><p aria-label="Thời gian: từ 1.1 đến 31.1"><?= tk_icon('clock') ?><span>1.1 – 31.1</span></p><p aria-label="128 người tham gia"><?= tk_icon('users') ?><span>128</span></p></div>
        </a>
        <a class="home-mobile-task" href="<?= site_url('cong-hien') ?>">
            <img src="<?= base_url('assets/site/img/home-mobile/banner-rank-20261121.jpg') ?>" width="992" height="672" alt="" loading="lazy">
            <div><h2>Cống hiến</h2><p aria-label="Thời gian: từ 1.1 đến 31.1"><?= tk_icon('clock') ?><span>1.1 – 31.1</span></p><p aria-label="256 người tham gia"><?= tk_icon('users') ?><span>256</span></p></div>
        </a>
    </section>

    <?php if (live_enabled()): ?>
    <a class="home-mobile-live" href="<?= site_url('live') ?>"><?= tk_icon('video') ?><span><strong>Livestream</strong><small>Xem ai đang phát trực tiếp</small></span><?= tk_icon('chevron-right') ?></a>
    <?php endif; ?>

    <?php if (!empty($leaderboard)) $this->load->view('home/_leaderboard', array('leaderboard' => $leaderboard)); ?>

    <nav class="home-mobile-shortcuts" aria-label="Khám phá tính năng">
        <?php foreach (array(array('hen-ho', 'Hẹn hò', 'heart'), array('swipe-match', 'Ghép đôi', 'sparkles'), array('clubs/hen-ho', 'Chat ẩn danh', 'message')) as $shortcut): ?>
        <a href="<?= site_url($shortcut[0]) ?>"><span class="home-mobile-shortcut-ring"><span><?= tk_icon($shortcut[2]) ?></span></span><strong><?= e($shortcut[1]) ?></strong></a>
        <?php endforeach; ?>
    </nav>

    <?php foreach ($home_groups as $group_index => $group): ?>
    <section class="home-mobile-members" aria-label="<?= e($group[0]) ?>">
        <div class="home-mobile-heading"><h2><?= e($group[0]) ?></h2><a href="<?= site_url('hen-ho') ?>">Tất cả <span aria-hidden="true">›</span></a></div>
        <p class="home-mobile-description"><?= e($group[1]) ?></p>
        <div class="home-mobile-list<?= $group_index === 0 ? ' home-mobile-list--carousel' : ' home-mobile-list--suggestions hm-sugs' ?>"<?= $group_index === 1 && $user ? ' data-account-suggestions="home"' : '' ?>>
            <?php foreach ($group[3] as $member): ?>
                <?php if ($group_index === 1): ?>
                <?php $this->load->view('home/_suggestion', array('m' => $member, 'matched_ids' => $matched_ids ?? array())); ?>
                <?php else: ?>
                <?php $this->load->view('home/_mobile_member', array('m' => $member, 'home_label' => $group[2], 'home_carousel' => $group_index === 0)); ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$group[3]): ?><p class="home-mobile-empty">Chưa có hồ sơ phù hợp. Bạn hãy quay lại sau nhé.</p><?php endif; ?>
        </div>
        <?php if ($group_index === 1 && !empty($mobile_members_has_more)): ?>
        <button type="button" class="home-mobile-load-more" data-home-load-more data-url="<?= e(site_url('ajax/goi-y-trang-chu')) ?>" data-offset="<?= count($mobile_members) ?>" aria-live="polite">Xem thêm hồ sơ</button>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</div>
<script src="<?= base_url('assets/site/js/home-mobile.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/home-mobile.js') ?>" defer></script>
