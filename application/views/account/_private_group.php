<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="ig-chat" data-private-group="<?= (int) $private_group_id ?>" aria-label="Nhóm riêng trong inbox">
    <header class="ig-head">
        <?php if (!empty($sticky_group)): ?>
            <button type="button" class="cw-chat-back" data-cw-chat-back aria-label="Về danh sách tin nhắn"><?= tk_icon('chevron-left') ?></button>
        <?php else: ?>
            <a href="<?= e(site_url('messenger')) ?>" class="ig-button ig-back" aria-label="Về danh sách tin nhắn"><?= tk_icon('chevron-left') ?></a>
        <?php endif; ?>
        <img class="ig-group-avatar" src="<?= e(base_url('assets/images/group-default.jpg')) ?>" alt="" width="40" height="40">
        <div class="ig-title"><h2 data-ig-name>Đang tải nhóm…</h2><span data-ig-count></span></div>
        <button type="button" class="ig-header-more" data-ig-header-more aria-label="Tùy chọn nhóm" aria-haspopup="true" aria-expanded="false" disabled>⋯</button>
    </header>
    <button type="button" class="ig-older" data-ig-older hidden>Tải tin nhắn cũ</button>
    <div class="ig-feed" data-ig-feed role="log" aria-label="Tin nhắn trong nhóm" tabindex="0"></div>
    <p class="ig-status" data-ig-status role="status" aria-live="polite"></p>
    <form class="ig-form" data-ig-send>
        <label class="sr-only" for="<?= !empty($sticky_group) ? 'cw-ig-content' : 'ig-content' ?>">Tin nhắn nhóm</label>
        <textarea id="<?= !empty($sticky_group) ? 'cw-ig-content' : 'ig-content' ?>" name="content" rows="1" maxlength="2000" required placeholder="Nhập tin nhắn…" disabled></textarea>
        <button type="submit" disabled>Gửi</button>
    </form>
</section>
