<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Trang chủ.
 *
 * Bố cục theo bản thiết kế: mở đầu bằng khối giới thiệu lớn, rồi tới lý do
 * chọn, ba bước bắt đầu, hai khối dữ liệu thật (ai đã thích bạn / gợi ý ghép
 * đôi), các khối thành viên sẵn có, cảm nhận và dải thống kê chốt trang.
 */

$ic = function ($path, $extra = '') {
    return '<svg viewBox="0 0 24 24" class="hm-ic ' . $extra . '">' . $path . '</svg>';
};
$ic_heart  = '<path d="M12 20.8s-7.2-4.5-7.2-9.6a4.5 4.5 0 0 1 7.2-3.6 4.5 4.5 0 0 1 7.2 3.6c0 5.1-7.2 9.6-7.2 9.6z"/>';
$ic_shield = '<path d="M12 3l7.5 3.2v5.4c0 4.7-3.2 8.6-7.5 9.6-4.3-1-7.5-4.9-7.5-9.6V6.2z"/>';
$ic_users  = '<circle cx="9" cy="8.5" r="3.4"/><path d="M2.8 19.5a6.2 6.2 0 0 1 12.4 0"/><path d="M16.4 5.6a3.4 3.4 0 0 1 0 5.8M17.6 19.5a6.2 6.2 0 0 0-1.9-4.5"/>';
$ic_chat   = '<path d="M4 5.5h16v11H9.5L5.5 20v-3.5H4z"/>';
$ic_pen    = '<path d="M4 20h4l10-10-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>';
$ic_search = '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>';
$ic_star   = '<path d="M12 3.8l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z"/>';
$ic_pin    = '<path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>';
$ic_userpl = '<circle cx="10" cy="8" r="3.6"/><path d="M3.5 19.5a6.5 6.5 0 0 1 13 0"/><path d="M18 8.5v5M20.5 11h-5"/>';
$ic_close  = '<path d="M6 6l12 12M18 6L6 18"/>';
?>

<?php /* ===================== Khối mở đầu ===================== */ ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/home-intro.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/home-intro.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/site/css/home-mobile.css') ?>?v=<?= md5_file(FCPATH . 'assets/site/css/home-mobile.css') ?>">
<?php $this->load->view('home/_mobile'); ?>
<div class="home-desktop-content">
<div class="home-intro container">
    <section class="home-intro-hero" aria-labelledby="home-heading">
        <div class="home-intro-copy">
            <p class="home-intro-eyebrow">SAIGON CUPID – KẾT NỐI TRÁI TIM VIỆT</p>
            <h1 id="home-heading">Gặp đúng người cùng<br><span>nhịp tim của bạn.</span></h1>
            <p class="home-intro-description">Khám phá những người phù hợp, kết nối chân thành và bắt đầu câu chuyện của riêng bạn.</p>
            <form class="home-intro-search" method="get" action="<?= site_url('tim-kiem') ?>" role="search">
                <span aria-hidden="true"><?= $ic($ic_search) ?></span>
                <input type="search" name="q" value="<?= e($this->input->get('q')) ?>"
                       placeholder="Nhập tên hoặc số điện thoại..." aria-label="Tìm thành viên theo tên hoặc số điện thoại">
                <button type="submit">Tìm kiếm</button>
            </form>
            <div class="home-intro-actions">
                <a class="home-intro-button" href="<?= site_url('swipe-match') ?>">Ghép đôi online <span aria-hidden="true">→</span></a>
                <?php if (app_install_enabled()): ?>
                <button type="button" class="home-intro-button home-intro-install" data-install-app>Cài đặt ứng dụng <span aria-hidden="true">↓</span></button>
                <?php endif; ?>
                <span class="home-intro-trust"><?= $ic($ic_shield) ?> Chân thành &amp; riêng tư</span>
            </div>
        </div>
        <div class="home-intro-photo">
            <img src="<?= e(base_url(setting('home_banner_image') ?: 'assets/images/banner.webp')) ?>"
                 alt="Saigon Cupid – Kết nối trái tim Việt"
                 fetchpriority="high">
            <span class="home-intro-caption"><?= $ic($ic_heart) ?> Một kết nối. Một khởi đầu mới.</span>
            <div class="home-intro-banner-actions">
                <button type="button" data-home-open-chat aria-controls="cw-panel">
                    <span aria-hidden="true"><?= $ic($ic_chat) ?></span>
                    Nhắn tin
                </button>
                <button type="button" data-home-open-search aria-controls="header-search">
                    <span aria-hidden="true"><?= $ic($ic_search) ?></span>
                    Tìm kiếm
                </button>
            </div>
        </div>
    </section>
    <?php if (!empty($suggestions)): ?>
    <section class="hm-mobile-discovery" aria-labelledby="home-mobile-suggestions-heading">
        <div class="hm-mobile-discovery-head">
            <h2 id="home-mobile-suggestions-heading">Cùng phong cách của bạn</h2>
            <a href="<?= site_url('hen-ho') ?>">Tất cả →</a>
        </div>
        <div class="hm-sugs hm-home-carousel" data-account-suggestions="home">
            <?php foreach ($suggestions as $m): ?>
                <?php $this->load->view('home/_suggestion', array('m' => $m, 'matched_ids' => $matched_ids)); ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <nav class="home-intro-features" aria-label="Khám phá tính năng">
        <?php
        $features = array(
            array($ic_heart, 'Ghép đôi ẩn danh', 'Khám phá những người phù hợp với bạn.', 'swipe-match'),
            array($ic_chat, "Phòng Chat's ẩn danh", 'Bắt đầu trò chuyện, làm quen người bạn thích.', 'clubs/hen-ho'),
            array($ic_users, 'Cộng đồng tâm sự', 'Chia sẻ câu chuyện, kết nối bạn mới.', 'tam-su'),
            array($ic_star, 'Hẹn hò Online', 'Những kết nối mới dành riêng cho bạn.', 'hen-ho'),
            array('<path d="M12 3c1 4-3 5-3 8 0 1.5 1 2 2 2-1-3 3-4 3-6 3 3 6 6 6 10a8 8 0 0 1-16 0c0-4 3-7 4-9 0 3 1 4 2 4-1-4 2-5 2-9z"/>', 'Chuỗi hoạt động', 'Duy trì hoạt động, nhận những phần thưởng thú vị.', 'tai-khoan/chuoi'),
        );
        foreach ($features as $feature): ?>
            <?php if ($feature[3] !== null): ?>
            <a class="home-intro-feature" href="<?= site_url($feature[3]) ?>">
            <?php else: ?>
            <div class="home-intro-feature">
            <?php endif; ?>
                <span class="home-intro-feature-icon" aria-hidden="true"><?= $ic($feature[0]) ?></span>
                <h2><?= e($feature[1]) ?></h2>
                <p><?= e($feature[2]) ?></p>
            <?php if ($feature[3] !== null): ?></a><?php else: ?></div><?php endif; ?>
        <?php endforeach; ?>
    </nav>
</div>

<?php /* Thẻ gợi ý hôm nay đặt ngay dưới khối mở đầu cho dễ thấy */ ?>
<?php if ($user) { $this->load->view('_daily_card', array('daily' => $daily)); } ?>

<?php /* ===================== Vì sao chọn ===================== */ ?>
<section class="hm-sec">
    <div class="container">
        <h2 class="hm-title">Vì sao chọn <?= e($settings['site_name'] ?? 'Saigon Cupid') ?>?</h2>
        <div class="hm-why">
            <?php
            $whys = array(
                array($ic_heart,  'Kết nối chân thật',  'Thả tim để bày tỏ sự quan tâm hoặc nhắn tin ngay để làm quen.'),
                array($ic_shield, 'An toàn &amp; Bảo mật', 'Kết nối qua HTTPS. Chủ động bảo vệ thông tin cá nhân và báo cáo hồ sơ vi phạm.'),
                array($ic_users,  'Cộng đồng đông đảo', 'Kết nối với hàng nghìn thành viên từ khắp các tỉnh thành.'),
                array($ic_chat,   'Tìm kiếm thông minh', 'Gợi ý đối tượng phù hợp dựa trên sở thích và tính cách của bạn.'),
            );
            foreach ($whys as $w): ?>
                <article class="hm-why-card">
                    <span class="hm-why-ic"><?= $ic($w[0]) ?></span>
                    <h3><?= $w[1] ?></h3>
                    <p><?= $w[2] ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php /* ===================== Ba bước ===================== */ ?>
<section class="hm-sec hm-sec-pink">
    <div class="container">
        <h2 class="hm-title">Bắt đầu tình yêu chỉ với 3 bước</h2>
        <div class="hm-steps">
            <?php
            $steps = array(
                array($ic_pen,   'Tạo hồ sơ', 'Đăng ký nhanh chóng, thêm ảnh và thông tin về bản thân bạn.'),
                array($ic_heart, 'Kết nối',   'Thả tim những người bạn ấn tượng – Họ sẽ biết và có thể đáp lại.'),
                array($ic_chat,  'Trò chuyện','Nhắn tin ngay từ hồ sơ để làm quen và bắt đầu câu chuyện của hai bạn.'),
            );
            foreach ($steps as $i => $st): ?>
                <?php if ($i > 0): ?><span class="hm-step-sep" aria-hidden="true">›</span><?php endif; ?>
                <article class="hm-step">
                    <span class="hm-step-ic">
                        <?= $ic($st[0]) ?>
                        <i class="hm-step-num"><?= $i + 1 ?></i>
                    </span>
                    <div class="hm-step-text">
                        <h3><?= $st[1] ?></h3>
                        <p><?= $st[2] ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="hm-center">
            <a class="btn-hm btn-hm-soft btn-hm-lg" href="<?= site_url('hen-ho') ?>">Tìm ngay nửa kia</a>
        </div>
    </div>
</section>

<?php /* ===================== Ai đã thích bạn ===================== */ ?>
<?php if (!empty($liked_me)): ?>
<section class="hm-sec">
    <div class="container">
        <div class="hm-head">
            <div>
                <h2 class="hm-title is-left">Có <?= number_format($liked_me_total) ?> người đã thích bạn</h2>
                <p class="hm-sub">Hãy thả tim lại để kết nối!</p>
            </div>
            <a class="hm-link" href="<?= site_url('tai-khoan/quan-tam') ?>">Xem tất cả →</a>
        </div>

        <div class="hm-likers">
            <?php foreach ($liked_me as $m): $tuoi = age_from($m['birthday']); ?>
                <a class="hm-liker" href="<?= site_url('profile/' . $m['slug']) ?>">
                    <img src="<?= avatar_url($m['avatar'], $m['gender']) ?>" alt="<?= e(display_name($m)) ?>" loading="lazy">
                    <b><?= e(display_name($m)) ?><?= $tuoi ? ', ' . $tuoi : '' ?></b>
                    <small><?= !empty($m['province_name']) ? e($m['province_name']) : 'Chưa rõ khu vực' ?></small>
                </a>
            <?php endforeach; ?>

            <?php $con_lai = $liked_me_total - count($liked_me); ?>
            <?php if ($con_lai > 0): ?>
                <a class="hm-liker hm-liker-more" href="<?= site_url('tai-khoan/quan-tam') ?>">
                    <span class="hm-liker-plus">+<?= number_format($con_lai) ?> nữa</span>
                    <b>Thành viên khác</b>
                    <small>Đang chờ bạn</small>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php /* ===================== Gợi ý ghép đôi ===================== */ ?>
<?php if (!empty($suggestions)): ?>
<section class="hm-sec hm-sec-grey hm-home-suggestions">
    <div class="container">
        <h2 class="hm-title is-left">
            <span class="hm-home-desktop-title">Gợi ý ghép đôi cho bạn</span>
            <span class="hm-home-mobile-title">Thêm thành viên phù hợp</span>
        </h2>
        <p class="hm-sub">Sắp xếp theo mức độ tương hợp với tiêu chí của bạn</p>

        <div class="hm-sugs" data-account-suggestions="home">
            <?php foreach ($suggestions as $m): ?>
                <?php $this->load->view('home/_suggestion', array('m' => $m, 'matched_ids' => $matched_ids)); ?>
            <?php endforeach; ?>
        </div>

        <div class="hm-center">
            <a class="hm-link" href="<?= site_url('hen-ho') ?>">Xem thêm đề xuất khác →</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php /* ===================== Cảm nhận ===================== */ ?>
<section class="hm-sec">
    <div class="container">
        <h2 class="hm-title">Họ đã tìm thấy tình yêu</h2>
        <div class="hm-quotes">
            <?php
            $quotes = array(
                array('Nhờ ' . ($settings['site_name'] ?? 'Saigon Cupid') . ' mà mình đã gặp được người ấy sau 3 năm độc thân. '
                    . 'Quy trình kết nối thông minh giúp tụi mình tìm thấy nhiều tiếng nói chung trước khi trò chuyện trực tiếp.',
                    'Chị Minh Anh', 'Hà Nội', 'female'),
                array('Ứng dụng tuyệt vời, an toàn và cực kỳ bảo mật. Mình thích việc có thể chủ động nhắn tin làm quen, '
                    . 'giúp tránh được rất nhiều tin nhắn làm phiền.',
                    'Anh Quốc Bảo', 'TP. Hồ Chí Minh', 'male'),
                array('Ban đầu mình khá e dè khi hẹn hò online. Nhưng ' . ($settings['site_name'] ?? 'Saigon Cupid')
                    . ' đã cho mình một trải nghiệm cực kỳ yên tâm với tính năng xác thực tài khoản chặt chẽ.',
                    'Chị Thu Thảo', 'Đà Nẵng', 'female'),
            );
            foreach ($quotes as $q): ?>
                <figure class="hm-quote">
                    <p class="hm-quote-stars" aria-label="5 trên 5 sao">
                        <?= str_repeat($ic($ic_star, 'is-star'), 5) ?>
                    </p>
                    <blockquote>“<?= e($q[0]) ?>”</blockquote>
                    <figcaption>
                        <img src="<?= avatar_url(null, $q[3]) ?>" alt="" loading="lazy">
                        <span><b><?= e($q[1]) ?></b><small><?= e($q[2]) ?></small></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php /* ===================== Dải thống kê + kêu gọi ===================== */ ?>
<section class="hm-band">
    <div class="container">
        <ul class="hm-band-stats">
            <li><span class="hm-band-ic"><?= $ic('<circle cx="12" cy="8" r="3.6"/><path d="M5.5 19.5a6.5 6.5 0 0 1 13 0"/>') ?></span>
                <b><?= number_format($stats['total'], 0, ',', '.') ?>+</b><small>Thành viên đăng ký</small></li>
            <li><span class="hm-band-ic"><?= $ic($ic_heart) ?></span>
                <b><?= number_format($couple_count, 0, ',', '.') ?>+</b><small>Cặp đôi kết nối</small></li>
            <li><span class="hm-band-ic"><?= $ic($ic_pin) ?></span>
                <b><?= (int) $province_count ?></b><small>Tỉnh thành kết nối</small></li>
            <li><span class="hm-band-ic"><?= $ic($ic_star) ?></span>
                <b>18+</b><small>Độ tuổi tham gia</small></li>
        </ul>

        <?php if (!$user): ?>
            <div class="hm-band-cta">
                <h2>Sẵn sàng tìm nửa kia?</h2>
                <a class="btn-hm btn-hm-white btn-hm-lg" href="<?= site_url('dang-ky') ?>">Tham gia ngay – Miễn phí</a>
                <p>Đã có tài khoản? <a href="<?= site_url('dang-nhap') ?>">Đăng nhập</a></p>
            </div>
        <?php else: ?>
            <div class="hm-band-cta">
                <h2>Sẵn sàng tìm nửa kia?</h2>
                <a class="btn-hm btn-hm-white btn-hm-lg" href="<?= site_url('swipe-match') ?>">Khám phá ngay</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php /* ===== Thanh điều hướng đáy: chỉ hiện ở trang chủ ===== */ ?>
</div>
<!--<div class="bottom-nav" id="bottomNav">-->
<!--    <div class="bottom-nav-inner">-->
<!--        <a href="<?= site_url('') ?>" class="bottom-nav-item active">-->
<!--            <span class="bottom-nav-icon">🏠</span>-->
<!--            <span class="bottom-nav-label">Trang chủ</span>-->
<!--        </a>-->
<!--        <a href="<?= site_url('swipe-match') ?>" class="bottom-nav-item">-->
<!--            <span class="bottom-nav-icon">👩🏻‍❤️‍👨🏻</span>-->
<!--            <span class="bottom-nav-label">Ghép đôi</span>-->
<!--        </a>-->
<!--        <a href="<?= site_url('hen-ho') ?>" class="bottom-nav-item">-->
<!--            <span class="bottom-nav-icon">💕</span>-->
<!--            <span class="bottom-nav-label">Hẹn hò</span>-->
<!--        </a>-->
<!--        <a href="<?= site_url('tam-su') ?>" class="bottom-nav-item">-->
<!--            <span class="bottom-nav-icon">💬</span>-->
<!--            <span class="bottom-nav-label">Tâm sự</span>-->
<!--        </a>-->
<!--    </div>-->
<!--</div>-->
