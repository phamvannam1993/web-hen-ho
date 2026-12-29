<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var bool $allowed @var array|null $permission @var array $requirements @var array|null $open @var array $history */
$status = $permission['status'] ?? '';
$met = !array_filter($requirements, function ($r) { return !$r[1]; });
?>
<div class="tk-ph"><div class="tk-ph__b"><h1>Livestream của tôi</h1><p>Phát trực tiếp, trò chuyện và nhận quà từ người xem.</p></div></div>

<?php if ($open): ?>
<section class="tk-card"><div class="tk-card__h"><div><h2 class="tk-card__t">Bạn đang phát: <?= e($open['title']) ?></h2></div>
    <a class="tk-btn tk-btn--brand tk-btn--sm tk-card__act" href="<?= site_url('live/' . $open['id']) ?>">Vào phòng</a></div></section>
<?php elseif ($allowed): ?>
<section class="tk-card">
    <div class="tk-card__h"><div><h2 class="tk-card__t">Tạo phòng</h2><p class="tk-card__d">Bạn xem trước hình và tiếng rồi mới bắt đầu phát.</p></div></div>
    <form class="tk-lv-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="live_token" value="<?= e($live_token) ?>">
        <label for="lv-title">Tiêu đề</label>
        <input class="tk-input" id="lv-title" name="title" maxlength="80" required placeholder="Ví dụ: Tâm sự tối muộn">
        <label for="lv-cover">Ảnh bìa (không bắt buộc)</label>
        <input class="tk-input" id="lv-cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp">
        <p class="tk-hint">Không để trẻ em xuất hiện, không khoả thân, bạo lực hay kêu gọi chuyển tiền. Người xem có thể quay lại màn hình của bạn.</p>
        <button class="tk-btn tk-btn--brand" type="submit"><?= tk_icon('video') ?> Tạo phòng</button>
    </form>
</section>
<?php else: ?>
<section class="tk-card">
    <div class="tk-card__h"><div><h2 class="tk-card__t">Quyền livestream</h2>
        <p class="tk-card__d"><?php if ($status === 'pending'): ?>Yêu cầu của bạn đang chờ ban quản trị duyệt.
            <?php elseif ($status === 'revoked'): ?>Quyền phát đã bị thu hồi. Hãy liên hệ ban quản trị.
            <?php elseif ($status === 'rejected'): ?>Yêu cầu trước chưa được duyệt. Bạn có thể gửi lại.
            <?php else: ?>Đạt đủ điều kiện dưới đây, bạn gửi yêu cầu để ban quản trị duyệt.<?php endif; ?></p></div></div>
    <?php if (in_array($status, array('rejected', 'revoked'), true) && $permission['reason'] !== ''): ?><p class="tk-hint">Lý do: <?= e($permission['reason']) ?></p><?php endif; ?>
    <?php if ($status !== 'pending' && $status !== 'revoked'): ?>
    <ul class="tk-list">
        <?php foreach ($requirements as $r): ?>
        <li><span class="tk-lv-rule"><?= e($r[0]) ?></span><?php if ($r[1]): ?><span class="tk-pill tk-pill--success">Đạt</span><?php elseif ($r[2]): ?><a class="tk-btn tk-btn--outline tk-btn--sm" href="<?= site_url($r[2]) ?>">Hoàn thành</a><?php else: ?><span class="tk-pill tk-pill--warning">Chưa đạt</span><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
    <form class="tk-lv-form" method="post"><input type="hidden" name="live_token" value="<?= e($live_token) ?>"><input type="hidden" name="do" value="request">
        <button class="tk-btn tk-btn--brand" type="submit"<?= $met ? '' : ' disabled' ?>>Gửi yêu cầu</button></form>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($history): ?>
<section class="tk-card">
    <div class="tk-card__h"><div><h2 class="tk-card__t">Các buổi đã phát</h2><p class="tk-card__d">Quà nhận được nằm trong <a href="<?= site_url('tai-khoan/qua-tang') ?>">kho quà</a>, bán lấy xu bất cứ lúc nào.</p></div></div>
    <ul class="tk-list">
        <?php foreach ($history as $h): $minutes = max(1, (int) round(((($h['ended_at'] ? strtotime($h['ended_at']) : time())) - strtotime($h['started_at'])) / 60)); ?>
        <li><div class="tk-lv-rule"><b><?= e($h['title']) ?></b><small><?= date('d/m/Y H:i', strtotime($h['started_at'])) ?> · <?= $minutes ?> phút · cao nhất <?= (int) $h['peak_viewers'] ?> người xem · <?= number_format($h['like_count'], 0, ',', '.') ?> tim</small></div>
            <span class="tk-pill tk-pill--gold">Quà <?= number_format($h['gift_coins'], 0, ',', '.') ?> xu</span></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
