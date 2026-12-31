<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Nút tròn ảnh đại diện ở góc phải đầu trang, bấm vào mới xổ menu tài khoản.
 *
 * CHỈ dành cho máy tính (≥901px, xem `.hd-acc` ở style.css). Trên điện thoại
 * vẫn là ngăn kéo của nút ba vạch, với nút "Tài Khoản" và "Đăng xuất" cũ.
 *
 * Danh sách mục lấy từ account_menu_groups(), dùng chung với cột trái của khu
 * Tài khoản nên thêm bớt mục chỉ sửa một chỗ.
 */
$acc_vip    = member_has_vip($user);
$acc_name   = display_name($user);
$acc_avatar = avatar_url($user['avatar'], $user['gender']);
$acc_total  = (int) ($account_badge_total ?? 0);
$acc_counts = $account_menu_counts ?? array();
$acc_coins  = super_admin_unlimited($user, 'coins') ? '∞' : number_format((int) ($user['coin_balance'] ?? 0));
$acc_dem    = function ($n) { return $n > 99 ? '99+' : (int) $n; };

// Mục đang xem; null khi đứng ngoài khu Tài khoản (chuỗi rỗng là trang Tổng quan)
$acc_seg     = (string) $this->uri->segment(1);
$acc_current = $acc_seg === 'messenger' ? 'tin-nhan'
    : ($acc_seg === 'tai-khoan' ? (string) $this->uri->segment(2) : null);
if ($acc_current === 'sua-tin') { $acc_current = 'tin-dang'; }
?>
<div class="hd-acc<?= $acc_vip ? ' hd-acc--vip' : '' ?>" id="hd-acc">
    <button type="button" class="hd-acc__btn" id="acc-toggle"
            aria-label="Menu tài khoản" aria-expanded="false" aria-controls="acc-panel">
        <img src="<?= e($acc_avatar) ?>" alt="" width="38" height="38">
        <?php if ($acc_vip): ?><span class="hd-acc__vip" aria-hidden="true">VIP</span><?php endif; ?>
        <span class="hd-bell-badge" data-account-total-count <?= $acc_total ? '' : 'hidden' ?>
              aria-label="<?= $acc_total ?> thông báo trong tài khoản"><?= $acc_dem($acc_total) ?></span>
    </button>

    <div class="acc-panel" id="acc-panel" hidden>
        <a class="acc-me" href="<?= site_url('tai-khoan') ?>">
            <img src="<?= e($acc_avatar) ?>" alt="" width="44" height="44">
            <span class="acc-me__b">
                <strong><?= e($acc_name) ?></strong>
                <small><?= $acc_vip ? 'Thành viên VIP' : 'Thành viên thường' ?></small>
            </span>
        </a>
        <a class="acc-coin" href="<?= site_url('tai-khoan/nap-xu') ?>">
            <?= tk_icon('coins') ?><span>Số dư</span><strong data-coin-balance><?= $acc_coins ?> xu</strong>
        </a>

        <nav class="acc-list" aria-label="Menu tài khoản">
            <?php foreach (account_menu_groups($settings ?? array()) as $acc_label => $acc_items): ?>
                <p class="acc-label"><?= e($acc_label) ?></p>
                <ul>
                    <?php foreach ($acc_items as $acc_slug => $acc_it): ?>
                        <?php $acc_on = $acc_current === (string) $acc_slug; ?>
                        <li>
                            <a class="acc-item<?= $acc_on ? ' is-active' : '' ?>"<?= $acc_on ? ' aria-current="page"' : '' ?>
                               href="<?= account_menu_url($acc_slug) ?>">
                                <?= tk_icon($acc_it[1]) ?>
                                <span><?= e($acc_it[0]) ?></span>
                                <?php if (isset($acc_it[2])): ?>
                                    <?php $acc_so = (int) ($acc_counts[$acc_it[2]] ?? 0); ?>
                                    <b data-account-menu-count="<?= e($acc_it[2]) ?>" <?= $acc_so ? '' : 'hidden' ?>><?= $acc_dem($acc_so) ?></b>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>

        <a class="acc-item acc-logout" href="<?= site_url('dang-xuat') ?>"><?= tk_icon('logout') ?><span>Đăng xuất</span></a>
    </div>
</div>
