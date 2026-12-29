<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $live @var array $boot @var bool $is_host @var string $denied */
$name = display_name($live);
$sdk = 'assets/site/js/livekit/livekit-client-2.26.3.umd.js';
?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/live.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/live.css') ?>">
<div class="lr<?= $is_host ? ' lr--host' : '' ?>" id="live-room">
    <?php if ($denied !== '' || $live['status'] === 'ended'): ?>
    <div class="lr-over"><h1><?= e($denied !== '' ? $denied : 'Buổi live đã kết thúc') ?></h1><?php if ($denied === '' && $live['end_reason'] !== ''): ?><p><?= e($live['end_reason']) ?></p><?php endif; ?>
        <a class="lr-btn" href="<?= site_url($is_host ? 'tai-khoan/livestream' : 'live') ?>"><?= $is_host ? 'Xem kết quả buổi live' : 'Xem phòng khác' ?></a></div>
    <?php else: ?>
    <div class="lr-stage">
        <video id="lr-video" playsinline autoplay<?= $is_host ? ' muted' : '' ?>></video>
        <div class="lr-msg" id="lr-msg" role="status" hidden></div>
        <button type="button" class="lr-btn lr-sound" id="lr-sound" hidden>Bấm để bật tiếng</button>
        <div class="lr-fx" id="lr-fx" aria-hidden="true"></div>
        <header class="lr-top">
            <a class="lr-who" href="<?= site_url('profile/' . $live['slug']) ?>" target="_blank" rel="noopener"><img src="<?= avatar_url($live['avatar'], $live['gender']) ?>" alt=""><span><b><?= e($name) ?></b><small><?= e($live['title']) ?></small></span></a>
            <span class="lv-badge" id="lr-badge" hidden>LIVE</span>
            <span class="lr-num" aria-label="Người đang xem"><?= tk_icon('eye') ?> <b id="lr-viewers">0</b></span>
            <span class="lr-num" aria-label="Lượt tim"><?= tk_icon('heart') ?> <b id="lr-likes"><?= (int) $live['like_count'] ?></b></span>
            <?php if (!$is_host): ?><button type="button" class="lr-ic" id="lr-flag" aria-label="Báo cáo buổi live"<?= $user ? '' : ' hidden' ?>><?= tk_icon('flag') ?></button><?php endif; ?>
            <?php if ($boot['staff']): ?><button type="button" class="lr-btn lr-btn--sm" id="lr-end"><?= $is_host ? 'Kết thúc' : 'Tắt phòng' ?></button><?php endif; ?>
            <?php if (!$is_host): ?><a class="lr-ic" href="<?= site_url('live') ?>" aria-label="Rời phòng"><?= tk_icon('x') ?></a><?php endif; ?>
        </header>
        <?php if ($is_host): ?>
        <div class="lr-host" role="group" aria-label="Điều khiển phát">
            <button type="button" class="lr-ic" id="lr-mic" aria-pressed="true" aria-label="Micro" disabled><?= tk_icon('mic') ?></button>
            <button type="button" class="lr-ic" id="lr-cam" aria-pressed="true" aria-label="Camera" disabled><?= tk_icon('video') ?></button>
            <button type="button" class="lr-ic" id="lr-flip" aria-label="Đổi camera" hidden><?= tk_icon('refresh') ?></button>
            <button type="button" class="lr-btn" id="lr-start" disabled>Bắt đầu phát</button>
        </div>
        <?php endif; ?>
    </div>
    <section class="lr-side" aria-label="Trò chuyện">
        <ol class="lr-toplist" id="lr-toplist" aria-label="Tặng quà nhiều nhất" hidden></ol>
        <div class="lr-feed" id="lr-feed" role="log" aria-live="polite" tabindex="0"></div>
        <?php if ($user): ?>
        <form class="lr-form" id="lr-form">
            <input id="lr-text" maxlength="200" autocomplete="off" placeholder="Viết bình luận…" aria-label="Bình luận">
            <button class="lr-ic" aria-label="Gửi bình luận"><?= tk_icon('send') ?></button>
            <?php if (!$is_host): ?>
            <button type="button" class="lr-ic" id="lr-gift" aria-label="Tặng quà" aria-expanded="false" aria-controls="lr-gifts"><?= tk_icon('gift') ?></button>
            <button type="button" class="lr-ic lr-heart" id="lr-heart" aria-label="Thả tim"><?= tk_icon('heart') ?></button>
            <?php endif; ?>
        </form>
        <?php else: ?>
        <p class="lr-login"><a href="<?= e($boot['login']) ?>">Đăng nhập</a> để bình luận và tặng quà</p>
        <?php endif; ?>
        <?php if ($user && !$is_host): ?>
        <div class="lr-gifts" id="lr-gifts" hidden>
            <div class="lr-gifts-h"><b>Tặng quà</b><span id="lr-coins"></span><a href="<?= e($boot['topup']) ?>" target="_blank" rel="noopener">Nạp xu</a><button type="button" class="lr-ic" id="lr-gifts-x" aria-label="Đóng"><?= tk_icon('x') ?></button></div>
            <div class="lr-gifts-l" id="lr-gifts-l" role="radiogroup" aria-label="Chọn quà"></div>
            <div class="lr-gifts-f"><div id="lr-qty" role="radiogroup" aria-label="Số lượng"></div><button type="button" class="lr-btn" id="lr-give"></button></div>
        </div>
        <?php endif; ?>
        <p class="lr-err" id="lr-err" role="alert" hidden></p>
    </section>
    <?php if ($user && !$is_host): ?>
    <dialog class="lr-dlg" id="lr-report"><form method="dialog"><h2>Báo cáo buổi live</h2>
        <?php foreach (array('noi_dung_xau' => 'Nội dung không phù hợp', 'lua_dao' => 'Lừa đảo', 'mao_danh' => 'Mạo danh', 'spam' => 'Spam', 'khac' => 'Lý do khác') as $k => $t): ?><button value="<?= $k ?>"><?= $t ?></button><?php endforeach; ?>
        <button value="">Huỷ</button></form></dialog>
    <?php endif; ?>
    <?php if ($boot['staff']): ?>
    <dialog class="lr-dlg" id="lr-mod"><form method="dialog"><h2 id="lr-mod-t"></h2><button value="delete">Xoá bình luận</button><button value="mute">Tắt bình luận người này</button><button value="kick">Mời ra khỏi phòng</button><button value="">Huỷ</button></form></dialog>
    <?php endif; ?>
    <script type="application/json" id="lr-boot"><?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script defer src="<?= base_url($sdk) ?>"></script>
    <script defer src="<?= base_url('assets/site/js/live-room.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/live-room.js') ?>"></script>
    <?php endif; ?>
</div>
