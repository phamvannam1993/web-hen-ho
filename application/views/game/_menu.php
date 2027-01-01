<?php defined('BASEPATH') OR exit('No direct script access allowed');
$emotes = static function () {
    foreach (array('😊' => 'Mỉm cười', '😍' => 'Thả tim', '😎' => 'Tự tin', '👏' => 'Vỗ tay', '😮' => 'Bất ngờ', '🤭' => 'Cười vui') as $face => $label): ?>
        <button type="button" data-emote="<?= e($face) ?>" aria-label="<?= e($label) ?>"><?= $face ?></button>
    <?php endforeach;
};
$boot = array(
    'slug' => $slug,
    'title' => $game['name'],
    'players' => $game['players'],
    'name' => $user ? display_name($user) : 'Bạn',
    'avatar' => $user ? avatar_url($user['avatar'] ?? '', $user['gender'] ?? 'other') : '',
    'member' => (bool) $user,
    'ticket' => site_url('ajax/game/ve'),
    'login' => site_url('dang-nhap'),
    'storage' => 'sc-' . $storage . '-v1-' . ($user ? (int) $user['id'] : 'guest'),
    'share' => site_url('game/' . $slug),
);
if (isset($versions)) $boot['versions'] = $versions;
$icons = array(
    'bot' => 'M12 3v4M10 3h4M4 10q0-3 3-3h10q3 0 3 3v7q0 3-3 3H7q-3 0-3-3zM2 12v4m20-4v4M9 12v1m6-1v1m-5 3h4',
    'online' => 'M10 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2 21a8 7 0 0 1 16 0M17 5a4 4 0 0 1 0 8m2 2q3 2 3 6',
    'stats' => 'M6 3h12v5a6 6 0 0 1-12 0zM6 5H2q0 7 6 7m10-7h4q0 7-6 7m-4 2v6m-5 1h10',
    'rules' => 'M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5q-6-2-10 1v14',
    'settings' => 'M4 7h4m5 0h7M4 17h9m5 0h2M8 7a2.5 2.5 0 1 0 5 0 2.5 2.5 0 0 0-5 0Zm5 10a2.5 2.5 0 1 0 5 0 2.5 2.5 0 0 0-5 0Z',
    'invite' => 'M9 10l7-4m-7 8 7 4M3 12a3 3 0 1 0 6 0 3 3 0 0 0-6 0Zm13-7a3 3 0 1 0 6 0 3 3 0 0 0-6 0Zm0 14a3 3 0 1 0 6 0 3 3 0 0 0-6 0Z',
);
$icon = static function ($id) use ($icons) {
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $icons[$id] . '"/></svg>';
};
?>
<div id="g-root" class="g-root">
    <header class="g-top"><button id="g-menu" aria-label="Menu">☰ Menu</button><button id="g-return" hidden>Nhận lại bài</button><span class="g-brand">SAIGON CUPID <b><?= e($symbol ?? '♧') ?></b></span><div><button type="button" id="g-sound" aria-label="Bật âm thanh" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4 6 8H2v8h4l5 4z"/><path class="g-sound-waves" d="M15 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"/><path class="g-sound-off" d="m16 9 6 6m0-6-6 6"/></svg></button><button type="button" id="g-help" aria-label="Hướng dẫn luật">?</button></div></header>
    <?php $board($boot, $emotes); ?>
    <div id="g-welcome" class="g-overlay g-lobby" role="dialog" aria-modal="true" aria-labelledby="g-welcome-title" hidden>
        <section class="g-panel g-welcome">
            <div class="g-hero">
                <?php $hero(); ?>
                <div class="g-profile"><div class="g-portrait" id="g-avatar"></div>
                    <div><strong><?= e($boot['name']) ?></strong><progress id="g-progress" max="100" value="0" aria-label="Kinh nghiệm"></progress>
                    <div>Cấp <b id="g-level"></b> · <b id="g-points"></b> điểm</div></div>
                </div>
            </div>
            <div class="g-choices">
                <button id="g-resume" hidden>▶ Chơi tiếp</button>
                <button id="g-bot" class="g-primary"><?= $icon('bot') ?>Chơi với máy</button>
                <button id="g-online"><?= $icon('online') ?>Chơi online</button>
                <div class="g-shortcuts">
                    <?php foreach (array('stats'=>'Thành tích','rules'=>'Luật chơi','settings'=>'Cài đặt','invite'=>'Rủ bạn') as $id=>$text): ?>
                    <button id="g-open-<?= $id ?>"><?= $icon($id) ?><?= $text ?></button>
                    <?php endforeach; ?>
                </div>
                <a href="<?= site_url('game') ?>">‹ Về sảnh game</a>
            </div>
        </section>
    </div>
    <noscript>Hãy bật JavaScript để chơi.</noscript>
    <div id="g-page" class="g-overlay" role="dialog" aria-modal="true" aria-labelledby="g-heading" hidden>
        <section class="g-panel g-page"><button id="g-back" aria-label="Quay lại">‹</button>
            <h2 id="g-heading"></h2><div id="g-content"></div>
        </section>
    </div>
    <div id="g-notice" role="status" hidden></div>
    <div id="g-results" class="g-overlay" role="dialog" aria-modal="true" aria-labelledby="g-result-title" hidden><section class="g-panel"><h2 id="g-result-title">Kết quả</h2><p id="g-result-note"></p><div id="g-rankings"></div><div id="g-totals"></div><label class="g-xp">Kinh nghiệm <span id="g-xp-label"></span><progress id="g-xp" max="100" value="0"></progress></label><?php if (($note ?? null) !== ''): ?><p class="g-local-note"><?= e($note ?? 'Điểm hiển thị của bạn luôn từ 0. Mỗi ván đều nhận kinh nghiệm.') ?></p><?php endif; ?><button type="button" id="g-again" class="g-primary">Ván nữa</button><button type="button" id="g-share">Rủ bạn chơi</button><button id="g-home">Về sảnh</button></section></div>
    <div id="g-rules" class="g-overlay" role="dialog" aria-modal="true" aria-labelledby="g-rules-title" hidden><section class="g-panel g-rules"><button type="button" id="g-close-rules" class="g-close" aria-label="Đóng hướng dẫn">×</button><h2 id="g-rules-title">Luật chơi</h2><?php $rules(); ?></section></div>
    <div id="g-confetti" class="g-confetti" aria-hidden="true"></div>
</div>
<script type="application/json" id="g-boot"><?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
