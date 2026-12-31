<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $m một thành viên trong danh sách "Người quanh bạn" */
$me     = $user ?? null;
$self   = $me && (int) $me['id'] === (int) $m['id'];
$name   = display_name($m);
$url    = site_url('profile/' . $m['slug']);
$age    = age_from($m['birthday']);
$access = profile_access_card($m, $me['id'] ?? 0);
$gender = array(
    'male'   => array('Nam', '<circle cx="10" cy="14" r="5.2"/><path d="M14.2 9.8 20 4m-4.8 0H20v4.8"/>'),
    'female' => array('Nữ', '<circle cx="12" cy="9" r="5.2"/><path d="M12 14.2V21m-3-3.2h6"/>'),
)[$m['gender']] ?? null;

// Chỉ ghi "~3 km" khi cả hai người đều chia sẻ vị trí; còn lại nói rõ là ước tính.
$km = isset($m['distance_km']) ? (float) $m['distance_km'] : null;
if ($km === null) {
    $distance = '';
} elseif (!empty($m['distance_real'])) {
    $distance = $km < 1 ? '< 1 km' : '~' . number_format(round($km), 0, ',', '.') . ' km';
} else {
    $distance = !empty($m['distance_same_province']) || $km < 1 ? 'Cùng khu vực' : 'Ước tính ' . number_format(round($km), 0, ',', '.') . ' km';
}
?>
<article class="near-person<?= $access['charge'] ? ' is-profile-paid' : '' ?>" data-user="<?= (int) $m['id'] ?>" data-profile-preview-card="<?= e($m['slug']) ?>">
    <?php if ($me && !$self): ?>
    <button type="button" class="near-person__pass" data-card-action="pass" aria-label="Bỏ qua hồ sơ <?= e($name) ?>" title="Bỏ qua"><?= tk_icon('x') ?></button>
    <?php endif; ?>
    <a class="near-person__photo<?= is_online($m['last_active_at']) ? ' is-online' : '' ?>" href="<?= $url ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(avatar_url($m['avatar'], $m['gender'])) ?>" alt="" width="60" height="60" loading="lazy">
    </a>
    <div class="near-person__body">
        <div class="near-person__top">
            <h3><a href="<?= $url ?>"><?= e($name) ?></a></h3>
            <?php if ($gender): ?><span class="near-person__gender"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $gender[1] ?></svg><?= $gender[0] ?></span><?php endif; ?>
        </div>
        <p class="near-chips">
            <?php if ($distance !== ''): ?><span class="near-chip near-chip--km"><?= tk_icon('pin') ?><?= $distance ?></span><?php endif; ?>
            <?php if ($age): ?><span class="near-chip"><?= (int) $age ?> tuổi</span><?php endif; ?>
            <?php if (!empty($m['province_name'])): ?><span class="near-chip"><?= e($m['province_name']) ?></span><?php endif; ?>
            <?php if (member_has_vip($m)): ?><span class="near-chip near-chip--vip">VIP</span><?php endif; ?>
            <?php if ($access['label']): ?><span class="near-chip near-chip--price"><?= e($access['label']) ?></span><?php endif; ?>
        </p>
    </div>
    <?php if ($me && !$self): ?>
    <button type="button" class="near-person__chat" data-chat-with="<?= (int) $m['id'] ?>" aria-label="Nhắn tin cho <?= e($name) ?>" title="Nhắn tin"><?= tk_icon('message') ?></button>
    <?php elseif (!$me): ?>
    <a class="near-person__chat" href="<?= site_url('dang-nhap?next=hen-ho') ?>" aria-label="Đăng nhập để nhắn tin cho <?= e($name) ?>" title="Đăng nhập để nhắn tin"><?= tk_icon('message') ?></a>
    <?php endif; ?>
</article>
