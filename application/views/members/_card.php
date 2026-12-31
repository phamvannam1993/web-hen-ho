<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $m một hồ sơ thành viên
 *  @var bool $hide_profile_price Ẩn nhãn xu/khóa, vẫn giữ viền hồ sơ có phí.
 */
$age     = age_from($m['birthday']);
$marital = array('doc_than' => 'Độc thân', 'ly_hon' => 'Ly hôn', 'goa' => 'Goá', 'phuc_tap' => 'Phức tạp');
$online  = is_online($m['last_active_at']);
$is_new  = !empty($m['created_at']) && strtotime($m['created_at']) > strtotime('-7 days');
$tags    = !empty($m['interest_names']) ? array_slice(explode('|', $m['interest_names']), 0, 3) : array();
$me      = isset($user) ? $user : null;
$access = function_exists('profile_access_card') ? profile_access_card($m,$me['id'] ?? 0) : array('charge'=>false,'detail'=>true,'label'=>'');

$ic_pin    = '<svg viewBox="0 0 24 24" class="ic"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>';
$ic_calendar = '<svg viewBox="0 0 24 24" class="ic" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>';
$ic_ruler  = '<svg viewBox="0 0 24 24" class="ic"><path d="M3.6 14.4 14.4 3.6l6 6L9.6 20.4z"/><path d="M7 11l2 2M10 8l2 2M13 5l2 2"/></svg>';
$ic_case   = '<svg viewBox="0 0 24 24" class="ic"><rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5"/></svg>';
$ic_heart  = '<svg viewBox="0 0 24 24" class="ic"><path d="M12 20.5s-7-4.3-7-9.1A4.4 4.4 0 0 1 12 8a4.4 4.4 0 0 1 7 3.4c0 4.8-7 9.1-7 9.1z"/></svg>';
$ic_close  = '<svg viewBox="0 0 24 24" class="ic"><path d="M6 6l12 12M18 6L6 18"/></svg>';
$ic_male   = '<svg viewBox="0 0 24 24" class="ic"><circle cx="10" cy="14" r="5.2"/><path d="M14.2 9.8 20 4m-4.8 0H20v4.8"/></svg>';
$ic_female = '<svg viewBox="0 0 24 24" class="ic"><circle cx="12" cy="9" r="5.2"/><path d="M12 14.2V21m-3 -3.2h6"/></svg>';
$ic_gender = $m['gender'] === 'female' ? $ic_female : $ic_male;
$gclass    = $m['gender'] === 'female' ? 'is-female' : 'is-male';
?>
<article class="pcard<?= $access['charge'] ? ' is-profile-paid' : '' ?><?= !empty($access['purchased']) ? ' is-profile-unlocked' : '' ?>" data-user="<?= (int) $m['id'] ?>"<?= ($interest_card_type ?? '') === 'request' ? ' data-like-request="' . (int) $m['id'] . '"' : '' ?> tabindex="0" aria-label="Xem hồ sơ" data-profile-preview-card="<?= e($m['slug']) ?>">
    <?php if (!empty($dismiss_card) && $me && (int) $me['id'] !== (int) $m['id']): ?>
        <button type="button" class="pcard-dismiss" data-card-action="pass" aria-label="Bỏ qua hồ sơ <?= e(display_name($m)) ?>" title="Bỏ qua"><?= $ic_close ?></button>
    <?php endif; ?>
    <?php if ($access['label'] && empty($hide_profile_price)): ?><a class="profile-price-label<?= !empty($access['purchased']) ? ' is-open' : '' ?>" href="<?= site_url('profile/'.$m['slug']) ?>"><?= e($access['label']) ?></a><?php endif; ?>
    <a class="pcard-photo" href="<?= site_url('profile/' . $m['slug']) ?>">
        <img src="<?= avatar_url($m['avatar'], $m['gender']) ?>" alt="<?= e(display_name($m)) ?>" loading="lazy">
        <span class="pcard-tags">
            <?php if ($online): ?><span class="tag tag-online">Online</span><?php endif; ?>
            <?php if ($is_new): ?><span class="tag tag-new">Mới tham gia</span><?php endif; ?>
            <?php if (!empty($m['is_vip'])): ?><span class="tag tag-vip">VIP</span><?php endif; ?>
            <?php if (($m['kyc_status'] ?? '') === 'verified'): ?>
                <span class="tag tag-verified" title="Hồ sơ đã xác thực">
                    <svg viewBox="0 0 24 24" class="ic"><path d="M12 3l7 3v6c0 4.4-3 8-7 9-4-1-7-4.6-7-9V6z"/><path d="M9.2 12.2l2 2 3.6-3.9"/></svg>
                    Xác thực
                </span>
            <?php endif; ?>
        </span>
        <?php if (empty($dating_card)): ?><span class="pcard-gender <?= $gclass ?>"><?= $ic_gender ?></span><?php endif; ?>
    </a>

    <div class="pcard-body">

        <h3 class="pcard-name">
            <a href="<?= site_url('profile/' . $m['slug']) ?>"><?= e(display_name($m)) ?><?= empty($dating_card) && $age ? ', ' . $age : '' ?></a>
        </h3>

        <p class="pcard-meta">
            <?php /* Mỗi cặp biểu tượng + chữ bọc chung một khối để khi xuống dòng
                     chúng không bị tách rời nhau */ ?>
            <span class="mi"><?= $ic_pin ?><?= !empty($m['province_name']) ? e($m['province_name']) : 'Chưa rõ khu vực' ?></span>
        </p>

        <?php if (!empty($dating_card) && $age): ?>
            <p class="pcard-meta">
                <span class="mi"><?= $ic_calendar ?><?= (int) $age ?> Tuổi</span>
            </p>
        <?php endif; ?>

        <?php if (array_key_exists('distance_km', $m)): ?>
            <p class="pcard-meta pcard-distance">
                <?php if (!empty($m['distance_same_province']) && empty($m['distance_real'])): ?>
                    Cùng khu vực<?= !empty($m['province_name']) ? ' · ' . e($m['province_name']) : '' ?>
                <?php elseif ($m['distance_km'] === null): ?>
                    Chưa rõ khoảng cách
                <?php else: ?>
                    <?= empty($m['distance_real']) ? 'Ước tính · ' : '' ?>Cách bạn <?= (float) $m['distance_km'] < 1 ? 'dưới 1' : number_format(round((float) $m['distance_km']), 0, ',', '.') ?> km
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ($access['detail']): ?>
        <?php if (!empty($dating_card)): ?>
            <p class="pcard-facts">
                <?php if (!empty($marital[$m['marital_status'] ?? ''])): ?><span><?= e($marital[$m['marital_status']]) ?></span><?php endif; ?>
                <?php if (!empty($m['height_cm'])): ?><span><?= (int) $m['height_cm'] ?> cm<?= !empty($m['weight_kg']) ? ' · ' . (int) $m['weight_kg'] . ' kg' : '' ?></span><?php endif; ?>
            </p>
        <?php elseif (!empty($m['height_cm']) || !empty($m['job']) || !empty($m['marital_status'])): ?>
            <p class="pcard-meta">
                <?php if (!empty($m['height_cm'])): ?>
                    <span class="mi"><?= $ic_ruler ?><?= (int) $m['height_cm'] ?> cm<?= !empty($m['weight_kg']) ? ' · ' . (int) $m['weight_kg'] . ' kg' : '' ?></span>
                <?php endif; ?>
                <?php if (!empty($m['job'])): ?><span class="mi"><?= $ic_case ?><?= e($m['job']) ?></span><?php endif; ?>
                <?php if (!empty($m['marital_status'])): ?><span class="mi"><?= $ic_heart ?><?= e($marital[$m['marital_status']] ?? '') ?></span><?php endif; ?>
            </p>
        <?php endif; ?>

        <?php endif; ?>
        <?php /* Luôn giữ khối này kể cả khi trống để các thẻ cùng hàng cao bằng nhau */ ?>
        <p class="pcard-bio"><?= $user && !empty($m['bio']) ? e(excerpt($m['bio'], 110)) : '' ?></p>

        <?php /* Luôn render để thẻ có sở thích và chưa có vẫn cao bằng nhau */ ?>
        <p class="pcard-chips">
            <?php foreach ($tags as $t): ?><span><?= e($t) ?></span><?php endforeach; ?>
        </p>

        <?php if (!empty($interest_card_type)): ?>
            <?php if ($interest_card_type === 'request' && !empty($m['liked_at'])): ?>
                <p class="pcard-meta">Thích bạn <?= e(time_ago($m['liked_at'])) ?></p>
            <?php elseif ($interest_card_type === 'viewed' && !empty($m['viewed_at'])): ?>
                <p class="pcard-meta">Đã xem <?= e(time_ago($m['viewed_at'])) ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (empty($interest_card_type)): ?>
        <div class="pcard-actions">
            <?php if (!empty($hide_actions)): ?>
                <a class="btn-swipe btn-swipe-pass" href="<?= site_url('profile/' . $m['slug']) ?>">Xem hồ sơ</a>
            <?php elseif ($me && (int) $me['id'] !== (int) $m['id']): ?>
                <button type="button" class="btn-swipe btn-swipe-pass" data-card-action="pass"><?= $ic_close ?>Bỏ qua</button>
                <button type="button" class="btn-swipe btn-swipe-like <?= !empty($m['liked']) ? 'is-liked' : '' ?>"
                        data-card-action="like"><?= $ic_heart ?><span class="js-like-text"><?= !empty($m['liked']) ? 'Đã thích' : 'Thích' ?></span></button>
            <?php else: ?>
                <a class="btn-swipe btn-swipe-pass" href="<?= site_url('profile/' . $m['slug']) ?>">Hồ sơ</a>
                <a class="btn-swipe btn-swipe-like" href="<?= site_url($me ? 'profile/' . $m['slug'] : 'dang-nhap') ?>"><?= $ic_heart ?>Thích</a>
            <?php endif; ?>
    </div>
        <?php endif; ?>
    </div>
</article>
