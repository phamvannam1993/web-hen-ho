<?php defined('BASEPATH') OR exit('No direct script access allowed');
$flash = $this->session->flashdata('flash');
?><!DOCTYPE html>
<html lang="vi">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-NXYG6XSVEK"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-NXYG6XSVEK');
</script>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta charset="utf-8">
<style>@media (display-mode: standalone) { html { background-color: #ffeaed; } }</style>
<?php
/*
 * Tiêu đề trang: nếu controller đặt sẵn $meta_title thì dùng nguyên văn,
 * ngược lại ghép "Tên trang - Tên website".
 */
$site_name = $settings['site_name'] ?? 'Saigon Cupid';
$page_title = !empty($meta_title)
    ? $meta_title
    : (($title ?? 'Hẹn hò kết bạn') . ' - ' . $site_name);
?>
<meta name="description" content="<?= e($meta_desc ?? '') ?>">
<?php
$seo_path = trim(uri_string(), '/');
$can_index = seo_indexable($seo_path);
if (!empty($seo_noindex)) $can_index = false;
$canonical_url = site_url($seo_path);
if (preg_match('~/trang/([0-9]+)$~', $seo_path, $match)) {
    $page_title .= ' - Trang ' . (int) $match[1];
}
$this->load->view('layouts/seo', array('seo_path' => $seo_path, 'can_index' => $can_index,
    'canonical_url' => $canonical_url, 'page_title' => $page_title, 'site_name' => $site_name,
    'meta_desc' => $meta_desc ?? '', 'title' => $title ?? $site_name,
    'settings' => $settings, 'article' => $article ?? null));
?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/style.css') ?>?v=<?= @md5_file(FCPATH.'assets/site/css/style.css') ?>">
<link rel="icon" type="image/x-icon" href="<?= base_url('assets/site/img/favicon.ico') . '?v=' . md5_file(FCPATH . 'assets/site/img/favicon.ico') ?>">
<link rel="manifest" href="<?= base_url('manifest.webmanifest') . '?v=' . md5_file(FCPATH . 'manifest.webmanifest') ?>">
<meta name="theme-color" content="<?= $content_view === 'account/messages' && empty($partner) && empty($private_group_id) ? '#ffeaed' : '#d1273f' ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Saigon Cupid">
<meta name="mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/site/img/apple-touch-icon-opaque.png') . '?v=' . md5_file(FCPATH . 'assets/site/img/apple-touch-icon-opaque.png') ?>">
<?php $this->load->view('layouts/_app_startup'); ?>

<?php
/* Khu Tài khoản bọc nội dung trong khung riêng (cột trái + thanh dưới trên điện
   thoại) theo bản thiết kế SaigonCupid, nằm giữa đầu trang và chân trang của site. */
$tk_app = !empty($tk) && !empty($content_view) && strpos($content_view, 'account/') === 0;
$tk_inbox_open = $tk_app && $content_view === 'account/messages' && (!empty($partner) || !empty($private_group_id));
$guest_banner = !$user && empty($bare) && strpos($content_view, 'auth/') !== 0 && $content_view !== 'groups/detail';
?>
<?php if ($tk_app || $content_view === 'members/profile'): ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
<?php endif; ?>
<?php if ($tk_app): ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/account.css') ?>?v=<?= @filemtime(FCPATH.'assets/site/css/account.css') ?>">
<?php /* Phần riêng của từng trang (nếu có): assets/site/css/account/<tên view>.css */ ?>
<?php $tk_css = 'assets/site/css/account/' . basename($content_view) . '.css'; ?>
<?php if (is_file(FCPATH . $tk_css)): ?>
<link rel="stylesheet" href="<?= base_url($tk_css) ?>?v=<?= @filemtime(FCPATH . $tk_css) ?>">
<?php endif; ?>
<?php endif; ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/mobile-nav.css') ?>?v=<?= @filemtime(FCPATH.'assets/site/css/mobile-nav.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/site/css/mobile-drawer.css') ?>?v=<?= filemtime(FCPATH.'assets/site/css/mobile-drawer.css') ?>">
<?php foreach (($game_css ?? array()) as $asset): ?>
<link rel="stylesheet" href="<?= base_url($asset) ?>?v=<?= filemtime(FCPATH . $asset) ?>">
<?php endforeach; ?>
</head>
<body class="<?= $content_view === 'home/index' ? 'is-home-page ' : '' ?><?= !empty($bare) ? 'is-bare' : '' ?><?= $content_view === 'home/explore' ? ' is-explore-page' : '' ?><?= $tk_app ? 'tk-app' : '' ?><?= $content_view === 'account/messages' ? ' is-messages-page' : '' ?><?= $content_view === 'groups/detail' ? ' is-group-chat-page' : '' ?><?= $content_view === 'live/room' ? ' is-live-room' : '' ?><?= $tk_inbox_open ? ' is-inbox-open' : '' ?><?= $guest_banner ? ' has-guest-banner' : '' ?><?= !empty($game_fullscreen) ? ' is-game-table' : '' ?>">

<!-- Dải mạng xã hội trên cùng -->
<?php /* Chế độ toàn màn hình (trang Khám phá): bỏ thanh trên, menu và chân trang */ ?>
<?php if (empty($bare)): ?>
<?php
/* Thanh trên cùng chỉ hiển thị mạng xã hội.
   Mục nào chưa khai trong Quản trị -> Cấu hình thì tự ẩn đi. */
$mxh = seo_social_urls($settings);
$site_contact = editorial_contact($settings);
?>
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-right">
            <?php foreach ($mxh as $ten => $url): ?>
                <a class="topbar-social" href="<?= e($url) ?>" target="_blank" rel="noopener"
                   aria-label="<?= e(ucfirst($ten)) ?>">
                    <img src="<?= base_url('assets/images/' . ($ten === 'instagram' ? 'insta' : $ten) . '.png') ?>"
                         alt="<?= e(ucfirst($ten)) ?>" loading="lazy">
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Thanh chính: logo - menu - nút hành động, dính khi cuộn -->
<header class="site-header">
    <?php if (app_install_enabled()): ?>
    <aside class="install-banner" data-install-banner hidden aria-label="Thêm Saigon Cupid vào màn hình chính">
        <button type="button" class="install-banner-close" data-install-banner-close aria-label="Ẩn lời mời tải app">×</button>
        <button type="button" class="install-banner-main" data-install-app data-install-guide>
            <img src="<?= base_url('assets/site/img/android-chrome-192x192.png') . '?v=' . md5_file(FCPATH . 'assets/site/img/android-chrome-192x192.png') ?>" width="42" height="42" alt="">
            <span class="install-banner-copy"><strong>Saigon Cupid</strong><small>Thêm vào màn hình chính, kết nối mỗi ngày</small></span>
            <span class="install-banner-cta">Download apps</span>
        </button>
    </aside>
    <?php endif; ?>
    <div class="container header-inner">
        <a class="brand" href="<?= site_url() ?>">
    <img src="<?= base_url('assets/images/logo.png') ?>?v=<?= md5_file(FCPATH . 'assets/images/logo.png') ?>" alt="<?= e($settings['site_name'] ?? 'Saigon Cupid') ?>" class="brand-logo">
    <span class="brand-text"><?= e($settings['site_name'] ?? 'Saigon Cupid') ?></span>
</a>

        <?php /* Ô tìm kiếm mở từ nút tìm kiếm trên mobile. */ ?>
        <form id="header-search" class="header-search" method="get" action="<?= site_url('tim-kiem') ?>" role="search">
            <button class="header-search-close" type="button" aria-label="Đóng tìm kiếm">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <div class="header-search-field">
            <svg viewBox="0 0 24 24" class="ic" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/>
            </svg>
            <input type="search" name="q" value="<?= e($this->input->get('q')) ?>"
                   placeholder="Tìm theo ID" aria-label="Tìm thành viên theo ID">
            </div>
            <button class="header-search-submit" type="submit">Tìm kiếm</button>
        </form>

        <?php /* Nhóm nút cạnh nút mở menu: tìm kiếm (chỉ mobile) + chuông thông báo.
                 Chuông ĐƯỢC CHUYỂN RA ĐÂY khỏi .nav-drawer. Trước nó nằm trong ngăn
                 kéo, mà trên điện thoại ngăn kéo là panel trượt ra — nên người dùng
                 không thấy chuông cho tới khi mở menu.
                 Chuyển hẳn chứ không nhân bản: hai khối cùng id (#noti-toggle,
                 #noti-panel) thì JS bắt nhầm phần tử, khay không xổ được. */ ?>
        <?php $on_missions = trim(uri_string(), '/') === 'nhiem-vu'; ?>
        <a class="hd-gift" href="<?= site_url('nhiem-vu') ?>" title="Nhiệm vụ nhận xu" aria-label="Nhiệm vụ nhận xu"<?= $on_missions ? ' aria-current="page"' : '' ?>><?= tk_icon('gift') ?><span class="mission-dot" data-mission-dot role="status" aria-label="Có nhiệm vụ đang chờ nhận xu"<?= empty($account_menu_counts['mission']) ? ' hidden' : '' ?>></span></a>
        <div class="hd-mini">
            <button type="button" id="header-search-toggle" class="hd-mini-btn" aria-label="Tìm kiếm" aria-controls="header-search" aria-expanded="false">
                <svg viewBox="0 0 24 24" class="ic" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/>
                </svg>
            </button>
            <?php /* Chuỗi ngày hoạt động: chỉ hiện khi đã có chuỗi, để không
                     làm rối thanh đầu trang với con số 0.
                     Trên điện thoại ô này ẩn đi và hiện lại TRONG ngăn kéo menu
                     (xem `.hd-streak--head` / `--drawer` ở style.css): thanh đầu
                     trang ở khổ hẹp đã chật vì logo, tìm kiếm, chuông và nút menu. */ ?>
            <?php $this->load->view('layouts/_streak_pill', array('tk_lop' => 'hd-streak--head')); ?>

            <?php /* Chuông thông báo + khay xổ xuống; chỉ có nghĩa khi đã đăng nhập */ ?>
            <?php if ($user): ?>
                <div class="hd-noti" id="hd-noti" data-base="<?= site_url() ?>">
                    <button type="button" class="hd-bell" id="noti-toggle"
                            aria-label="Thông báo" aria-expanded="false" aria-haspopup="dialog">
                        <svg viewBox="0 0 24 24" class="ic" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21a2 2 0 0 0 4 0"/>
                        </svg>
                        <span class="hd-bell-badge" id="noti-badge"
                              <?= empty($unread_noti) ? 'hidden' : '' ?>><?= $unread_noti > 99 ? '99+' : (int) $unread_noti ?></span>
                    </button>

                    <div class="noti-panel" id="noti-panel" role="dialog" aria-label="Thông báo" hidden>
                        <header class="noti-head">
                            <h3>Thông báo</h3>
                            <button type="button" class="noti-readall" id="noti-readall">Đánh dấu đã đọc</button>
                            <button type="button" class="noti-close" id="noti-close" aria-label="Đóng">&times;</button>
                        </header>
                        <div class="noti-list" id="noti-list">
                            <p class="noti-empty">Đang tải…</p>
                        </div>
                        <footer class="noti-foot">
                            <a href="<?= site_url('tai-khoan/thong-bao') ?>">Xem tất cả thông báo</a>
                        </footer>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <button class="nav-toggle" type="button" id="nav-toggle"
                aria-label="Mở menu" aria-expanded="false" aria-controls="nav-drawer">
            <span class="nav-toggle-bar"></span>
            <span class="nav-toggle-bar"></span>
            <span class="nav-toggle-bar"></span>
        </button>

        <div class="nav-drawer" id="nav-drawer">
        <div class="drawer-head">
            <div class="drawer-heading"><span class="drawer-eyebrow">SAIGON CUPID</span><span class="drawer-title">Cùng khám phá</span><span class="drawer-subtitle">Kết nối và tìm người hợp gu</span></div>
            <button type="button" class="drawer-close" id="drawer-close" aria-label="Đóng menu">&times;</button>
        </div>

        <?php /* Bản dành cho điện thoại của ô chuỗi — chỉ hiện khi ngăn kéo là
                 panel trượt (≤900px). Cùng partial với bản ở thanh đầu trang. */ ?>
        <?php $this->load->view('layouts/_streak_pill', array('tk_lop' => 'hd-streak--drawer', 'tk_nhan' => true)); ?>

        <?php
        // Đánh dấu mục đang xem theo đường dẫn hiện tại.
        // 'match' liệt kê các nhánh URL cùng thuộc một mục, ví dụ trang cá nhân
        // Các trang trong /clubs cùng dùng mục Nhóm chat.
        $nav_items = array(
            array('url' => '',              'label' => 'Trang chủ',  'match' => array('')),
            array('url' => 'hen-ho',        'label' => 'Hẹn hò',     'match' => array('hen-ho')),
            array('url' => 'tam-su',        'label' => 'Tâm sự',     'match' => array('tam-su')),
            array('url' => 'clubs',         'label' => 'Clubs',      'match' => array('clubs')),
            array('url' => 'messenger',     'label' => 'Messenger',  'match' => array('messenger')),
            array('url' => 'swipe-match',      'label' => 'Ghép đôi ẩn',   'match' => array('swipe-match')),
            array('url' => 'nhiem-vu',      'label' => 'Nhiệm vụ',   'match' => array('nhiem-vu', 'leaderboard')),
            array('url' => 'game', 'label' => 'Game', 'match' => array('game')),
            array('url' => 'khu-vuc',       'label' => 'Khu vực',    'match' => array('khu-vuc')),
            array('url' => 'tin-tuc',       'label' => 'Sforum',   'match' => array('tin-tuc')),
            array('url' => 'policies-center', 'label' => 'Thông báo',    'match' => array('policies-center')),
        );
        if (live_enabled()) array_splice($nav_items, 4, 0, array(array('url' => 'live', 'label' => 'Livestream', 'match' => array('live'))));
        $seg1 = (string) $this->uri->segment(1);
        $nav_icons = array('' => 'home', 'hen-ho' => 'match', 'tam-su' => 'heart',
            'clubs' => 'users', 'live' => 'video', 'messenger' => 'message', 'swipe-match' => 'sparkles', 'nhiem-vu' => 'gift', 'game' => 'game', 'khu-vuc' => 'pin',
            'tin-tuc' => 'dashboard', 'policies-center' => 'bell');
        // Trang tỉnh nay nằm ở gốc (/ha-noi) nên phải đối chiếu với danh mục tỉnh
        // để mục "Khu vực" vẫn sáng khi đang xem một tỉnh.
        if ($seg1 !== '' && in_array($seg1, array_column($provinces, 'slug'), true)) {
            $seg1 = 'khu-vuc';
        }
        ?>
        <ul class="nav-list">
            <?php foreach ($nav_items as $item): ?>
                <?php $is_active = in_array($seg1, $item['match'], true) || ($item['url'] !== '' && trim(uri_string(), '/') === $item['url']); ?>
                <li<?= in_array($item['url'], array('hen-ho', 'clubs', 'live', 'nhiem-vu', 'game', 'messenger'), true) ? ' class="nav-priority' . ($item['url'] === 'messenger' ? ' nav-messenger' : '') . '"' : '' ?>>
                    <?php if ($item['url'] === 'tin-tuc'): ?><span class="drawer-group-title">Thông tin &amp; tiện ích</span><?php endif; ?>
                    <a<?= $is_active ? ' class="active" aria-current="page"' : '' ?>
                       href="<?= site_url($item['url']) ?>"><span class="drawer-nav-icon" aria-hidden="true"><?= tk_icon($nav_icons[$item['url']]) ?><?php if ($item['url'] === 'nhiem-vu'): ?><span class="mission-dot" data-mission-dot role="status" aria-label="Có nhiệm vụ đang chờ nhận xu"<?= empty($account_menu_counts['mission']) ? ' hidden' : '' ?>></span><?php endif; ?></span><span><?= $item['label'] ?></span><span class="drawer-nav-arrow" aria-hidden="true">›</span></a></li>
            <?php endforeach; ?>
            <?php if (app_install_enabled()): ?>
            <li><button type="button" class="install-menu-trigger" data-install-app><span class="drawer-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg></span><span>Download Apps</span><span class="drawer-nav-arrow" aria-hidden="true">›</span></button></li>
            <?php endif; ?>
        </ul>

        <div class="header-actions">
            <?php if ($user): ?>
                <?php /* Máy tính: nút tròn ảnh đại diện, bấm mới xổ menu.
                         Điện thoại: giữ hai nút `.only-drawer` trong ngăn kéo ba vạch. */ ?>
                <?php $this->load->view('layouts/_account_menu'); ?>
                <?php $header_vip = member_has_vip($user); ?>
                <div class="btn-account only-drawer<?= $header_vip ? ' btn-account--vip' : '' ?>">
                    <span class="account-avatar">
                        <a href="<?= site_url('tai-khoan') ?>" aria-label="Vào tài khoản của tôi"><img src="<?= avatar_url($user['avatar'], $user['gender']) ?>" alt=""></a>
                        <?php if ($header_vip): ?><span class="account-vip-badge" aria-label="Thành viên VIP">VIP</span><?php endif; ?>
                    </span>
                    <a class="account-main" href="<?= site_url('tai-khoan') ?>">
                    <span>Tài Khoản</span>
                    <span class="account-total-badge" data-account-total-count <?= empty($account_badge_total) ? 'hidden' : '' ?> aria-label="<?= (int) ($account_badge_total ?? 0) ?> thông báo trong tài khoản"><?= ($account_badge_total ?? 0) > 99 ? '99+' : (int) ($account_badge_total ?? 0) ?></span>
                    </a>
                </div>
                <a class="btn-nav-ghost only-drawer" href="<?= site_url('dang-xuat') ?>">Đăng xuất</a>
            <?php else: ?>
                <a class="btn-nav-ghost btn-nav-auth" href="<?= site_url('dang-nhap') ?>">Đăng nhập</a>
                <a class="btn-nav-solid btn-nav-auth" href="<?= site_url('dang-ky') ?>">Đăng ký</a>
            <?php endif; ?>

        </div>
        </div><!-- /.nav-drawer -->

        <div class="nav-overlay" id="nav-overlay" hidden></div>
    </div>
</header>
<?php if ($user): $this->load->view('layouts/_vip_benefits'); endif; ?>
<?php $this->load->view('layouts/_signup_vip_gift', array('user'=>$user)); ?>
<?php $this->load->view('layouts/_nudge'); ?>
<?php endif; ?>

<?php if ($tk_app): ?>
<?php /* Khung khu Tài khoản tự hiện thông báo flash bên trong cột nội dung */ ?>
<?php $this->load->view('account/_shell', array('flash' => $flash)); ?>
<?php else: ?>
<div class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
</div>

<main<?= empty($bare) && $content_view !== 'home/index' ? ' class="site-page-content' . ($content_view === 'groups/index' ? ' site-page-content--clubs' : '') . '"' : '' ?>>
    <?php $this->load->view($content_view, array('user' => $user)); ?>
</main>
<?php endif; ?>

<?php if (empty($bare) && !in_array($content_view, array('groups/index', 'groups/detail', 'members/profile', 'members/profile_locked'), true)
    && !($content_view === 'members/index' && ($base_url ?? '') === 'thanh-vien')): ?>
<footer class="site-footer">
    <div class="site-footer__container">
        <div class="site-footer__top">
            <div class="site-footer__brand"><?= e($settings['site_name'] ?? 'Saigon Cupid') ?></div>
            <div class="site-footer__top-right">
                <p class="site-footer__slogan"><?= e($settings['site_slogan'] ?? '') ?></p>
            </div>
        </div>

        <div class="site-footer__line"></div>
        <div class="site-footer__middle">
            <div class="site-footer__links">
                <?php
                $footer_sections = array(
                    'Về Saigon Cupid' => array('about-us' => 'Giới thiệu', 'hop-tac' => 'Hợp tác và quảng cáo', 'phan-thuong' => 'Phần thưởng'),
                    'Hướng dẫn và hỗ trợ' => array('tro-giup' => 'Trung tâm trợ giúp', 'huong-dan/dang-ky' => 'Cách tạo tài khoản',
                        'huong-dan/ghep-doi' => 'Hướng dẫn ghép đôi') + (app_install_enabled() ? array('cai-dat-ung-dung' => 'Cài đặt ứng dụng') : array()),
                    'Chính sách và an toàn' => array('policies-center' => 'Nội quy cộng đồng', 'dieu-khoan' => 'Điều khoản sử dụng',
                        'bao-mat' => 'Chính sách bảo mật', 'an-toan' => 'Hẹn hò an toàn'),
                    'Kết nối chính thức' => array('form-hen-ho' => 'Đăng ký hẹn hò', 'contact-us' => 'Liên hệ và hỗ trợ'),
                );
                foreach ($footer_sections as $heading => $links): ?>
                    <div class="footer-col">
                        <h3 class="footer-col__title"><?= e($heading) ?></h3>
                        <ul class="footer-col__list">
                            <?php foreach ($links as $path => $label): ?>
                                <li><a href="<?= site_url($path) ?>"><?= e($label) ?></a></li>
                            <?php endforeach; ?>
                            <?php if (isset($links['contact-us'])): ?>
                                <?php foreach ($mxh as $name => $url): ?>
                                    <li><a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e(ucfirst($name)) ?></a></li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="site-footer__line"></div>

    <div class="site-footer__company">
        <div class="company-info-block">
            <address class="site-footer__entity-address">
                <h3 class="site-footer__company-title"><?= e($settings['company_name'] ?? ($settings['site_name'] ?? 'Saigon Cupid')) ?></h3>
                <ul class="site-footer__company-list">
                    <?php if (!empty($settings['tax_code'])): ?>
                        <li>Mã số thuế: <?= e($settings['tax_code']) ?></li>
                    <?php endif; ?>
                    <li>Email: <a href="mailto:<?= e($site_contact['email']) ?>"><?= e($site_contact['email']) ?></a></li>
                    <li><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $site_contact['phone'])) ?>">Hotline: <?= e($site_contact['phone']) ?></a></li>
                    <?php if (!empty($settings['address'])): ?>
                        <li>Địa chỉ: <?= e($settings['address']) ?></li>
                    <?php endif; ?>
                </ul>
            </address>
        </div>

        
    </div>

    <div class="site-footer__line"></div>

    <div class="site-footer__bottom">
        <p>Copyright ©<?= date('Y') ?> <?= e(($settings['site_name'] ?? 'Saigon Cupid')) ?>. All Rights Reserved.</p>
    </div>

</footer>
<?php endif; ?>

<?php if (empty($game_fullscreen)): ?>
<?php $this->load->view('layouts/_profile_preview'); ?>
<?php $this->load->view('layouts/_install'); ?>
<script defer src="<?= base_url('assets/site/js/install-app.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/install-app.js') ?>" data-worker="<?= base_url('service-worker.js') ?>"></script>

<!-- Chat nổi: khách xem được phòng chung, muốn gửi thì phải đăng nhập.
     Thành viên chưa khai xong hồ sơ cũng chỉ được xem như khách. -->
<div id="chat-widget" class="chat-widget" data-base="<?= site_url() ?>"
     data-conversation-token="<?= e($message_action_token ?? '') ?>"
     data-private-groups-api="<?= e(site_url('ajax/nhom-inbox')) ?>"
     data-private-user="<?= (int) ($user['id'] ?? 0) ?>" data-inbox-url="<?= e(site_url('messenger')) ?>"
     data-private-group-avatar="<?= e(base_url('assets/images/group-default.jpg')) ?>"
     data-ws-url="<?= e($ws_url ?? '') ?>" data-ws-token="<?= e($ws_token ?? '') ?>"
     data-guest="<?= $user ? '0' : '1' ?>"
     data-need-verify="<?= !empty($chua_xac_thuc) ? '1' : '0' ?>">
    <button type="button" class="cw-tab" id="cw-bubble" aria-label="Mở Chat" aria-expanded="false" aria-controls="cw-panel">
        <span class="cw-tab-arrow" aria-hidden="true">&laquo;</span>
        <span class="cw-tab-label">Chat</span>
        <span class="cw-tab-online" id="cw-tab-online" hidden><i class="cw-tab-dot"></i><b id="cw-tab-count"></b></span>
        <span class="cw-tab-icons" aria-hidden="true">
            <svg viewBox="0 0 40 32" class="cw-tab-bubbles">
                <path class="cw-b-back" d="M23 8h11a5 5 0 0 1 5 5v6a5 5 0 0 1-5 5h-2v5l-5.5-5H23a5 5 0 0 1-5-5v-6a5 5 0 0 1 5-5z"/>
                <path class="cw-b-front" d="M7 2h14a6 6 0 0 1 6 6v7a6 6 0 0 1-6 6h-7l-7 6v-6a6 6 0 0 1-6-6V8a6 6 0 0 1 6-6z"/>
                <circle class="cw-b-eye" cx="11" cy="11.5" r="1.6"/>
                <circle class="cw-b-eye" cx="17.5" cy="11.5" r="1.6"/>
            </svg>
        </span>
        <span class="cw-badge" id="cw-badge" hidden>0</span>
    </button>

    <div class="cw-panel" id="cw-panel" hidden>
        <header class="cw-side-head">
            <button type="button" class="cw-back" id="cw-back" aria-label="Quay lại"><?= tk_icon('chevron-left') ?></button>
            <div class="cw-search">
                <?= tk_icon('search') ?>
                <input type="text" id="cw-search" placeholder="Tìm kiếm" autocomplete="off" aria-label="Tìm cuộc trò chuyện">
            </div>
            <?php if ($user): ?>
                <button type="button" class="cw-create-group" data-ig-create aria-label="Tạo nhóm mới" aria-haspopup="dialog" title="Tạo nhóm mới"><?= tk_icon('plus') ?></button>
            <?php endif; ?>
        </header>

        <?php /* Cột trái: danh sách hội thoại. Mở chat ra là thấy cái này trước,
                 phòng chat chung nằm trong danh sách như một mục bình thường. */ ?>
        <aside class="cw-side" id="cw-side">
            <div class="cw-side-list" id="cw-side-list">
                <div id="cw-list"<?= $user ? ' data-ig-list' : '' ?>
                    <?php if (chat_groups_enabled()): ?>
                        data-cg-saved="<?= site_url('ajax/nhom/0/sticky') ?>" data-panel-base="<?= site_url('ajax/nhom-panel') ?>"
                    <?php endif; ?>>
                <?php if (!chat_groups_enabled()): ?>
                <button type="button" class="cw-row is-room" id="cw-row-room" data-name="Nhóm Hẹn Hò 4 Phương" data-last-at="">
                    <span class="cw-row-avatar cw-row-room-ic" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="9" cy="8.5" r="3.2"/><path d="M3 19a6 6 0 0 1 12 0"/><path d="M16.2 5.8a3.2 3.2 0 0 1 0 5.4M17.5 19a6 6 0 0 0-1.6-4"/></svg>
                    </span>
                    <span class="cw-row-text">
                        <span class="cw-room-meta">
                            <i class="cw-tag">Cộng đồng</i>
                            <small id="cw-room-time"></small>
                        </span>
                        <span class="cw-row-top">
                            <b><span class="cw-row-name">Nhóm Hẹn Hò 4 Phương</span></b>
                        </span>
                        <span class="cw-row-last" id="cw-room-last">Đang tải…</span>
                    </span>
                </button>

                <?php endif; ?>

                </div>
                <p class="cw-empty" id="cw-list-status" role="status"<?= chat_groups_enabled() ? '' : ' hidden' ?>>Đang tải…</p>
                <?php if ($user): ?>
                    <p class="cw-empty" data-ig-list-status role="status" hidden></p>
                    <button type="button" class="ig-more-groups cw-more-groups" data-ig-list-more hidden>Xem thêm nhóm</button>
                <?php else: ?>
                    <p class="cw-empty">
                        <a href="<?= site_url('dang-nhap') ?>">Đăng nhập</a> để nhắn tin riêng với thành viên khác.
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($user): ?>
                <footer class="cw-foot">
                    <a href="<?= site_url('messenger') ?>">Xem tất cả tin nhắn</a>
                </footer>
            <?php endif; ?>
        </aside>

        <?php /* Cột phải: nội dung hội thoại đang mở (phòng chung hoặc chat riêng) */ ?>
        <section class="cw-main" id="cw-main">
            <?php if ($user): ?>
            <div class="cw-private-group-pane" hidden>
                <?php $this->load->view('account/_private_group', array('private_group_id' => 0, 'sticky_group' => true)); ?>
            </div>
            <?php endif; ?>
            <div class="cw-idle" id="cw-idle">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5h16v11H9.5L5.5 20v-3.5H4z"/></svg>
                <p>Chọn một hội thoại để bắt đầu</p>
            </div>

            <div class="cw-convo" id="cw-convo" hidden>
                <header class="cw-head">
                    <button type="button" class="cw-chat-back" data-cw-chat-back aria-label="Về danh sách tin nhắn"><?= tk_icon('chevron-left') ?></button>
                    <a id="cw-avatar-link" class="cw-profile-avatar" hidden aria-label="Xem trang cá nhân"><img class="cw-avatar" id="cw-avatar" alt="" hidden><span id="cw-peer-online" class="cw-peer-online" role="img" aria-label="Đang online" hidden></span></a>
                    <span class="cw-avatar cw-row-room-ic" id="cw-avatar-room" hidden aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="9" cy="8.5" r="3.2"/><path d="M3 19a6 6 0 0 1 12 0"/><path d="M16.2 5.8a3.2 3.2 0 0 1 0 5.4M17.5 19a6 6 0 0 0-1.6-4"/></svg>
                    </span>
                    <div class="cw-peer">
                        <a id="cw-profile-link"><b id="cw-name"></b></a>
                        <small id="cw-status"></small>
                        <button type="button" class="cw-online-toggle" id="cw-online-toggle" hidden
                                aria-expanded="false" aria-controls="cw-online-panel" aria-haspopup="dialog">
                            <span id="cw-online-toggle-count">Người đang online</span> <span aria-hidden="true">▾</span>
                        </button>
                    </div>
                        <?php if ($user && getenv('VOICE_ENABLED') === '1'): ?>
                        <button type="button" id="cw-voice" data-voice-call
                                aria-label="Gọi thoại" title="Gọi thoại"
                                hidden disabled><?= tk_icon('phone') ?></button>
                        <button type="button" id="cw-video" data-voice-call data-video="1"
                                aria-label="Gọi video" title="Gọi video"
                                hidden disabled><?= tk_icon('video') ?></button>
                        <?php endif; ?>
                    <?php if ($user): ?>
                    <button type="button" id="cw-conversation-more" class="cw-conversation-more" data-cw-conversation-more
                            aria-label="Tùy chọn cuộc trò chuyện" aria-haspopup="true" aria-expanded="false" hidden>⋯</button>
                    <?php endif; ?>
                </header>

                <div class="cw-body-wrap">
                    <div class="cw-body" id="cw-body"></div>
                    <aside class="cw-online-panel" id="cw-online-panel" hidden aria-labelledby="cw-online-title">
                        <div class="cw-online-head">
                            <b id="cw-online-title">Đang online</b>
                            <button type="button" id="cw-online-close" aria-label="Đóng danh sách online">×</button>
                        </div>
                        <p class="cw-online-hint">Hoạt động trong 5 phút gần đây</p>
                        <div class="cw-online-list" id="cw-online-list" aria-live="polite"></div>
                    </aside>
                    <button type="button" class="cw-jump" id="cw-jump" hidden>
                        <span class="cw-jump-arrow" aria-hidden="true">&raquo;</span>
                        <b class="cw-jump-text">Tin nhắn mới</b>
                    </button>
                </div>

                <form class="cw-form" id="cw-form">
                    <input type="hidden" name="receiver_id" id="cw-receiver">
                    <label class="cw-attach<?= $user ? '' : ' is-disabled' ?>" title="Gửi ảnh" aria-label="Gửi ảnh">
                        <input type="file" name="image" accept="image/*" hidden id="cw-file"
                               data-no-preview <?= $user ? '' : 'disabled' ?>>
                        <?= tk_icon('image') ?>
                    </label>
                    <div class="cw-input-wrap">
                        <input type="text" name="content" id="cw-input" autocomplete="off"
                               placeholder="<?= $user ? 'Nhập tin nhắn...' : 'Đăng nhập để trò chuyện…' ?>"
                               <?= $user ? '' : 'disabled' ?>>
                        <button type="button" class="cw-emoji-btn" id="cw-emoji-btn"
                                title="Biểu tượng cảm xúc" aria-label="Biểu tượng cảm xúc" <?= $user ? '' : 'disabled' ?>><?= tk_icon('smile') ?></button>
                        <div class="cw-emoji-panel" id="cw-emoji-panel" hidden>
                            <div class="cw-emoji-tabs"></div>
                            <div class="cw-emoji-list"></div>
                        </div>
                    </div>
                    <button class="cw-send" type="submit" aria-label="Gửi" <?= $user ? '' : 'disabled' ?>>
                        <?= tk_icon('send', 'cw-send-ic') ?>
                    </button>
                </form>

                <?php if (!$user): ?>
                    <p class="cw-guest-note">
                        <a href="<?= site_url('dang-nhap') ?>">Đăng nhập</a> để tham gia trò chuyện
                    </p>
                <?php endif; ?>

            </div>
        </section>
    </div>
</div>

<script defer src="<?= base_url('assets/site/js/password-toggle.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/password-toggle.js') ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/message-recall.css') ?>?v=<?= filemtime(FCPATH.'assets/site/css/message-recall.css') ?>">
<script defer src="<?= base_url('assets/site/js/message-recall.js') ?>?v=<?= filemtime(FCPATH.'assets/site/js/message-recall.js') ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/message-reply.css') ?>?v=<?= filemtime(FCPATH.'assets/site/css/message-reply.css') ?>">
<script defer src="<?= base_url('assets/site/js/message-reply.js') ?>?v=<?= filemtime(FCPATH.'assets/site/js/message-reply.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/system-message-links.js') ?>?v=<?= filemtime(FCPATH.'assets/site/js/system-message-links.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/app.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/app.js') ?>" data-base="<?= e(rtrim(site_url(), '/') . '/') ?>"></script>
<script defer src="<?= base_url('assets/site/js/member-feed.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/member-feed.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/date-select.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/date-select.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/searchable-select.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/searchable-select.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/notifications.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/notifications.js') ?>"></script>
<!-- Chat nạp cho cả khách: xem được phòng chung, muốn gửi thì phải đăng nhập -->
<script defer src="<?= base_url('assets/site/js/realtime.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/realtime.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/chat-widget.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/chat-widget.js') ?>"></script>
<script defer src="<?= base_url('assets/site/js/chat-composer-focus.js') ?>?v=<?= filemtime(FCPATH.'assets/site/js/chat-composer-focus.js') ?>"></script>
<?php if ($user && getenv('VOICE_ENABLED') === '1'): ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/voice-calls.css') ?>?v=<?= filemtime(FCPATH.'assets/site/css/voice-calls.css') ?>">
<script defer src="<?= base_url('assets/site/js/voice-calls.js') ?>?v=<?= filemtime(FCPATH.'assets/site/js/voice-calls.js') ?>"></script>
<?php endif; ?>
<?php if (chat_groups_enabled()): ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/chat-groups.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/chat-groups.css') ?>">
<script defer src="<?= base_url('assets/site/js/chat-groups.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/chat-groups.js') ?>"></script>
<?php endif; ?>

<link rel="stylesheet" href="<?= base_url('assets/site/css/message-history.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/message-history.css') ?>">
<script defer src="<?= base_url('assets/site/js/message-history.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/message-history.js') ?>"></script>
<?php if ($user): ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/inbox-mute-dialog.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/inbox-mute-dialog.css') ?>">
<script defer src="<?= base_url('assets/site/js/inbox-mute-dialog.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/inbox-mute-dialog.js') ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/conversation-delete.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/conversation-delete.css') ?>">
<script defer src="<?= base_url('assets/site/js/conversation-delete.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/conversation-delete.js') ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/private-message-menu.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/private-message-menu.css') ?>">
<script defer src="<?= base_url('assets/site/js/private-message-menu.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/private-message-menu.js') ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/call-messages.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/call-messages.css') ?>">
<script defer src="<?= base_url('assets/site/js/call-messages.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/call-messages.js') ?>" data-calls-enabled="<?= getenv('VOICE_ENABLED') === '1' ? '1' : '0' ?>"></script>
<link rel="stylesheet" href="<?= base_url('assets/site/css/inbox-private-groups.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/inbox-private-groups.css') ?>">
<script defer src="<?= base_url('assets/site/js/inbox-private-groups.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/inbox-private-groups.js') ?>"></script>
<?php endif; ?>
<?php endif; ?>
<?php foreach (($game_js ?? array()) as $asset): ?>
<script defer src="<?= base_url($asset) ?>?v=<?= filemtime(FCPATH . $asset) ?>"></script>
<?php endforeach; ?>
<?php if (empty($game_fullscreen) && $content_view !== 'live/room') $this->load->view('layouts/_mobile_nav'); ?>
<?php if ($guest_banner): ?>
<aside class="guest-banner" aria-label="Tham gia Saigon Cupid">
    <p><strong>Gặp người phù hợp, bắt đầu kết nối</strong><span>Đăng nhập hoặc tạo tài khoản để thích và nhắn tin.</span></p>
    <div class="guest-banner-actions">
        <a class="guest-banner-login" href="<?= site_url('dang-nhap') ?>">Đăng nhập</a>
        <a class="guest-banner-register" href="<?= site_url('dang-ky') ?>">Đăng ký</a>
    </div>
</aside>
<?php endif; ?>
</body>
</html>
