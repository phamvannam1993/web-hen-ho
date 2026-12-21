<?php defined('BASEPATH') OR exit('No direct script access allowed');
$profile_progress = tk_ho_so_day_du($me);
$progress = max(0, min(100, (int)$profile_progress['phan_tram']));
$is_vip = member_has_vip($me);
$vip_forever = $is_vip && (super_admin_unlimited($me, 'vip') || empty($me['vip_expired_at']));
$vip_until = $is_vip && !$vip_forever ? date('d/m/Y', strtotime($me['vip_expired_at'])) : null;
$streak_days = (int)($streak['streak'] ?? 0);
$coins = super_admin_unlimited($me, 'coins') ? '∞' : number_format((int)($me['coin_balance'] ?? 0));
$verified = !empty($me['email_verified_at']);
$account_rank = profile_rank($streak['longest'] ?? $me['longest_streak'] ?? 0);
$account_frame = $account_rank['frame'];
$stats = array(
    array('Thích', $liked_count, 'tai-khoan/quan-tam?tab=thich-ban'),
    array('Đã thích', $my_liked_count, 'tai-khoan/quan-tam?tab=ban-thich'),
    array('Ghép đôi', $match_count, 'tai-khoan/quan-tam?tab=ghep-doi'),
    array('Thân mật', $viewer_count, 'tai-khoan/ai-xem-ho-so'),
);
$features = array(
    array('user', 'Chỉnh sửa hồ sơ', 'tai-khoan/ho-so', null),
    array('images', 'Ảnh của tôi', 'tai-khoan/anh', null),
    array('eye', 'Xem trang cá nhân', 'profile/' . $me['slug'], null),
    array('trophy', 'Cấp bậc và khung hồ sơ', 'tai-khoan/chuoi#cap-bac', null),
);
if (!empty($settings['enable_posts'])) {
    $features[] = array('file', 'Tin đăng của tôi', 'tai-khoan/tin-dang', $post_count);
}
$features = array_merge($features, array(
    array('match', 'Quan tâm & ghép đôi', 'tai-khoan/quan-tam', $tk['interest'] ?? 0),
    array('message', 'Tin nhắn', 'messenger', $tk['msg'] ?? $unread_msg),
    array('eye', 'Ai đã xem hồ sơ', 'tai-khoan/ai-xem-ho-so', $tk['viewers'] ?? 0),
    array('sparkles', 'Lịch sử gợi ý', 'tai-khoan/goi-y', null),
    array('flame', 'Chuỗi hoạt động', 'tai-khoan/chuoi', null),
    array('wallet', 'Ví xu & VIP', 'tai-khoan/nap-xu', null),
    array('bell', 'Thông báo', 'tai-khoan/thong-bao', $unread_noti),
    array('mail', 'Cài đặt email', 'tai-khoan/email', null),
    array('key', 'Đổi mật khẩu', 'tai-khoan/doi-mat-khau', null),
));
?>
<div class="account-hub">
    <section class="account-hub-identity" aria-labelledby="account-hub-name">
        <div class="account-hub-person">
            <a class="account-hub-avatar<?= $account_frame !== 'none' ? ' has-frame profile-frame-preview profile-frame-preview--' . e($account_frame) : '' ?>" href="<?= site_url('tai-khoan/ho-so') ?>" aria-label="Chỉnh sửa ảnh đại diện">
                <img src="<?= e(avatar_url($me['avatar'] ?? null, $me['gender'] ?? 'other')) ?>" alt="<?= e(display_name($me)) ?>" width="88" height="88">
                <span class="account-hub-avatar-edit" aria-hidden="true"><?= tk_icon('edit') ?></span>
            </a>
            <div class="account-hub-person-info">
                <h1 id="account-hub-name"><?= e(display_name($me)) ?></h1>
                <a class="account-hub-rank" href="<?= site_url('tai-khoan/chuoi#cap-bac') ?>">Cấp <?= (int) $account_rank['level'] ?> · <?= e($account_rank['name']) ?></a>
                <?php if ($is_vip || !$verified): ?>
                <div class="account-hub-status">
                    <?php if ($is_vip): ?><button type="button" class="account-hub-vip-pill" data-vip-benefits aria-haspopup="dialog" aria-controls="vip-benefits-dialog"><?= tk_icon('crown') ?>Thành viên VIP</button><?php endif; ?>
                    <?php if (!$verified): ?><a href="<?= site_url('xac-thuc') ?>"><?= tk_icon('shield-check') ?>Xác thực email</a><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <nav class="account-hub-stats" aria-label="Thống kê kết nối">
            <?php foreach ($stats as $stat): ?>
            <a href="<?= e(site_url($stat[2])) ?>"><strong><?= number_format((int)$stat[1]) ?></strong><span><?= e($stat[0]) ?></span></a>
            <?php endforeach; ?>
        </nav>
    </section>

    <section class="account-hub-shortcuts" aria-label="Thông tin quan trọng">
        <a class="account-hub-shortcut account-hub-shortcut--vip" href="<?= site_url('tai-khoan/nap-xu') ?>">
            <span class="account-hub-shortcut-icon"><?= tk_icon('crown') ?></span>
            <span><strong><?= $is_vip ? 'VIP đang hiệu lực' : 'Nâng cấp VIP' ?></strong><small><?= $is_vip ? ($vip_forever ? 'VIP không thời hạn' : 'Đến ' . $vip_until) : 'Xem quyền lợi' ?></small></span>
            <?= tk_icon('chevron-right', 'tk-ic account-hub-arrow') ?>
        </a>
        <a class="account-hub-shortcut account-hub-shortcut--wallet" href="<?= site_url('tai-khoan/nap-xu') ?>">
            <span class="account-hub-shortcut-icon"><?= tk_icon('coins') ?></span>
            <span><strong><?= $coins ?> xu</strong><small>Số dư có thể thanh toán</small></span>
            <?= tk_icon('chevron-right', 'tk-ic account-hub-arrow') ?>
        </a>
        <a class="account-hub-shortcut account-hub-shortcut--streak" href="<?= site_url('tai-khoan/chuoi') ?>">
            <span class="account-hub-shortcut-icon"><?= tk_icon('flame') ?></span>
            <span><strong><?= number_format($streak_days) ?> ngày liên tiếp</strong><small>Chuỗi hoạt động của bạn</small></span>
            <?= tk_icon('chevron-right', 'tk-ic account-hub-arrow') ?>
        </a>
        <a class="account-hub-shortcut account-hub-shortcut--notifications" href="<?= site_url('tai-khoan/thong-bao') ?>">
            <span class="account-hub-shortcut-icon"><?= tk_icon('bell') ?></span>
            <span><strong><?= number_format((int)$unread_noti) ?> thông báo mới</strong><small>Xem thông báo</small></span>
            <?= tk_icon('chevron-right', 'tk-ic account-hub-arrow') ?>
        </a>
    </section>


    <nav class="account-hub-features" aria-label="Chức năng tài khoản">
        <ul>
            <li>
                <form class="account-hub-earnings" method="post" action="<?= site_url('tai-khoan/hien-thi-ho-so') ?>" data-profile-visibility-form>
                    <input type="hidden" name="earnings_token" value="<?= e($earnings_token ?? '') ?>">
                    <label class="account-hub-feature account-hub-earnings-toggle">
                        <span class="account-hub-feature-icon"><?= tk_icon('eye') ?></span>
                        <span class="account-hub-feature-text"><strong>Hiển thị hồ sơ</strong></span>
                        <span class="tk-switch">
                            <input type="checkbox" role="switch" name="profile_visible" value="1" <?= !isset($me['profile_visible']) || $me['profile_visible'] ? 'checked' : '' ?>>
                            <span class="tk-switch__track"></span><span class="tk-switch__knob"></span>
                        </span>
                    </label>
                    <p class="account-hub-earnings-status" role="status" aria-live="polite" data-earnings-status></p>
                    <noscript><button type="submit">Lưu hiển thị hồ sơ</button></noscript>
                </form>
            </li>
            <li>
                <form class="account-hub-earnings" method="post" action="<?= site_url('tai-khoan/kiem-tien') ?>" data-earnings-form>
                    <input type="hidden" name="earnings_token" value="<?= e($earnings_token ?? '') ?>">
                    <label class="account-hub-feature account-hub-earnings-toggle">
                        <span class="account-hub-feature-icon"><?= tk_icon('coins') ?></span>
                        <span class="account-hub-feature-text"><strong>Bật kiếm tiền</strong></span>
                        <span class="tk-switch">
                            <input type="checkbox" role="switch" name="charge_enabled" value="1" <?= !empty($me['charge_enabled']) ? 'checked' : '' ?>>
                            <span class="tk-switch__track"></span><span class="tk-switch__knob"></span>
                        </span>
                    </label>
                    <p class="account-hub-earnings-status" role="status" aria-live="polite" data-earnings-status></p>
                    <noscript><button type="submit">Lưu trạng thái kiếm tiền</button></noscript>
                </form>
            </li>
            <?php foreach ($features as $feature): ?>
            <li><a class="account-hub-feature" href="<?= e(site_url($feature[2])) ?>">
                <span class="account-hub-feature-icon"><?= tk_icon($feature[0]) ?></span>
                <span class="account-hub-feature-text"><strong><?= e($feature[1]) ?></strong></span>
                <?php if ((int)$feature[3] > 0): ?><span class="account-hub-count"><?= (int)$feature[3] > 99 ? '99+' : (int)$feature[3] ?></span><?php endif; ?>
                <?= tk_icon('chevron-right', 'tk-ic account-hub-arrow') ?>
            </a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <a class="account-hub-completeness" href="<?= site_url('tai-khoan/ho-so') ?>">
        <span><?= tk_icon('user') ?><strong>Hồ sơ hoàn thiện <?= $progress ?>%</strong></span>
        <span class="account-hub-progress" role="progressbar" aria-label="Mức độ hoàn thiện hồ sơ" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $progress ?>"><span style="width:<?= $progress ?>%"></span></span>
        <small><?= $progress < 100 ? 'Bổ sung thông tin để có thêm kết nối phù hợp' : 'Hồ sơ của bạn đã sẵn sàng kết nối' ?><?= tk_icon('chevron-right') ?></small>
    </a>

    <a class="account-hub-logout" href="<?= site_url('dang-xuat') ?>"><?= tk_icon('logout') ?>Đăng xuất</a>
</div>
<script defer src="<?= base_url('assets/site/js/account-earnings.js') ?>?v=<?= filemtime(FCPATH . 'assets/site/js/account-earnings.js') ?>"></script>
