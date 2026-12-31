<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Hai banner chạy luân phiên, dùng chung cho trang chủ và trang Hẹn hò.
 *
 * $banner_tags: thẻ chứa slogan ẩn của từng banner. Trang chủ dùng h1/h2;
 * trang đã có tiêu đề h1 riêng thì truyền mảng rỗng để thành đoạn văn thường.
 */
// Slogan nằm sẵn trong ảnh; hai dòng chữ ở đây dành cho trình đọc màn hình và công cụ tìm kiếm.
$home_banner_slides = array(
    array('income', 'Vừa tìm người thương', 'Vừa tăng thu nhập', 'vua-tim-nguoi-thuong-vua-tang-thu-nhap'),
    array('strangers', 'Người lạ thành quen', 'Xa lạ thành thương', 'nguoi-la-thanh-quen-xa-la-thanh-thuong'),
);
?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/home-banner.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/home-banner.css') ?>">
<section class="home-mobile-banner" aria-roledescription="carousel" aria-label="Giới thiệu Saigon Cupid" data-home-banner>
    <div class="home-mobile-banner-images">
        <?php foreach ($home_banner_slides as $slide_index => $slide):
            $slide_image = base_url('assets/site/img/home-mobile/banner-' . $slide[0] . '-20261227'); ?>
        <a href="<?= site_url($slide[3]) ?>" draggable="false" data-home-banner-image class="<?= $slide_index === 0 ? 'is-active' : '' ?>" aria-hidden="<?= $slide_index === 0 ? 'false' : 'true' ?>">
            <img src="<?= $slide_image ?>.webp" srcset="<?= $slide_image ?>-1200.webp 1200w, <?= $slide_image ?>.webp 2157w" sizes="(min-width: 740px) 708px, calc(100vw - 32px)" width="2157" height="729" alt="<?= e($slide[1] . ', ' . mb_strtolower($slide[2])) ?>" draggable="false" <?= $slide_index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        </a>
        <?php endforeach; ?>
    </div>
    <?php foreach ($home_banner_slides as $slide_index => $slide): $slide_tag = $banner_tags[$slide_index] ?? 'p'; ?>
    <<?= $slide_tag ?> class="sr-only" data-home-slide <?= $slide_index ? 'hidden' : '' ?>><?= e($slide[1] . ', ' . mb_strtolower($slide[2])) ?></<?= $slide_tag ?>>
    <?php endforeach; ?>
    <div class="home-mobile-dots" aria-label="Chọn banner">
        <?php foreach ($home_banner_slides as $i => $slide): ?>
        <button type="button" data-home-slide-to="<?= $i ?>" aria-label="Xem banner <?= $i + 1 ?>: <?= e($slide[1]) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"></button>
        <?php endforeach; ?>
    </div>
</section>
<script src="<?= base_url('assets/site/js/home-banner.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/home-banner.js') ?>" defer></script>
