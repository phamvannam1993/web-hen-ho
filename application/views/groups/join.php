<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** Màn hỏi đồng ý trước khi vào nhóm. Nội dung tin nhắn chưa được tải ở bước này. */
$join_avatar = $group['avatar'] ?: 'assets/images/' . ($group['identity_mode'] === 'guest' ? 'chat-guest.svg' : 'chat-community.svg');
?>
<section class="cg-chat cg-join" data-group-join data-group-id="<?= (int) $group['id'] ?>" data-api="<?= site_url('ajax/nhom/' . (int) $group['id']) ?>" data-panel="<?= site_url('ajax/nhom-panel/' . (int) $group['id']) ?>" data-csrf="<?= e($chat_csrf) ?>">
<header class="cg-header"><div class="cg-header-who"><a class="cg-groups-back" href="<?= site_url('clubs') ?>" aria-label="Về danh sách nhóm" title="Về danh sách nhóm"><?= tk_icon('chevron-left', 'cg-icon') ?></a><div><strong><?= e($group['name']) ?></strong></div></div></header>
<div class="cg-join-body">
    <img class="cg-join-avatar" src="<?= e(base_url($join_avatar)) ?>" alt="" width="72" height="72">
    <h2>Tham gia <?= e($group['name']) ?>?</h2>
    <?php if (trim($group['description']) !== ''): ?><p><?= e($group['description']) ?></p><?php endif; ?>
    <?php if (trim($group['rules']) !== ''): ?>
    <div class="cg-join-rules"><h3>Nội quy nhóm</h3><p class="cg-rules-text"><?= nl2br(e($group['rules'])) ?></p></div>
    <?php endif; ?>
    <p class="cg-join-note"><?= $group['identity_mode'] === 'guest' ? 'Trong nhóm này, mọi người chỉ thấy tên giả của bạn.' : 'Trong nhóm này, mọi người thấy tên và ảnh hồ sơ của bạn.' ?></p>
    <button type="button" class="cg-join-submit" data-cg-join>Đồng ý và tham gia</button>
    <p class="cg-status" data-cg-join-status role="alert"></p>
</div>
</section>
