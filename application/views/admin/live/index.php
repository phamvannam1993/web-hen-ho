<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $lives @var array $pending @var array $approved @var array $revoked @var string $csrf */
$decide = function ($user_id, $status, $label, $class, $ask = false) use ($csrf) { ?>
    <form method="post" action="<?= site_url('admin/live/decide') ?>" style="display:inline-flex;gap:6px;margin:0"<?= $ask ? ' onsubmit="return confirm(\'Thực hiện với thành viên này?\')"' : '' ?>>
        <input type="hidden" name="live_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="user" value="<?= (int) $user_id ?>"><input type="hidden" name="status" value="<?= $status ?>">
        <?php if ($ask): ?><input name="reason" maxlength="255" placeholder="Lý do" aria-label="Lý do" style="width:130px"><?php endif; ?>
        <button class="btn <?= $class ?> btn-sm" type="submit"><?= $label ?></button>
    </form>
<?php };
$member = function ($p) { ?><a href="<?= site_url('profile/' . $p['slug']) ?>"><b><?= e(display_name($p)) ?></b></a> <small>#<?= (int) $p['user_id'] ?></small><?php };
?>
<div class="panel">
    <div class="panel-head"><h2>Đang phát (<?= count($lives) ?>)</h2></div>
    <div class="table-scroll"><table class="table">
        <thead><tr><th>Phòng</th><th>Người phát</th><th>Bắt đầu</th><th>Đang xem</th><th>Thao tác</th></tr></thead><tbody>
        <?php if (!$lives): ?><tr><td colspan="5">Không có phòng nào đang phát.</td></tr><?php endif; ?>
        <?php foreach ($lives as $l): ?><tr>
            <td><?= e($l['title']) ?> <small>#<?= (int) $l['id'] ?></small></td><td><?php $member($l); ?></td><td><?= time_ago($l['started_at']) ?></td><td><?= (int) $l['viewers'] ?></td>
            <td class="actions"><a class="btn btn-light btn-sm" href="<?= site_url('live/' . $l['id']) ?>">Vào xem</a>
                <form method="post" action="<?= site_url('admin/live/stop/' . $l['id']) ?>" style="display:inline;margin:0" onsubmit="return confirm('Tắt phòng này ngay?')"><input type="hidden" name="live_csrf" value="<?= e($csrf) ?>"><button class="btn btn-danger btn-sm" type="submit">Tắt phòng</button></form></td>
        </tr><?php endforeach; ?></tbody></table></div>
</div>
<div class="panel">
    <div class="panel-head"><h2>Chờ duyệt (<?= count($pending) ?>)</h2></div>
    <div class="table-scroll"><table class="table">
        <thead><tr><th>Thành viên</th><th>Email</th><th>Tham gia</th><th>Gửi lúc</th><th>Thao tác</th></tr></thead><tbody>
        <?php if (!$pending): ?><tr><td colspan="5">Không có yêu cầu nào.</td></tr><?php endif; ?>
        <?php foreach ($pending as $p): ?><tr><td><?php $member($p); ?></td><td><?= e($p['email']) ?></td><td><?= date('d/m/Y', strtotime($p['joined_at'])) ?></td><td><?= time_ago($p['requested_at']) ?></td>
            <td class="actions"><?php $decide($p['user_id'], 'approved', 'Duyệt', 'btn-success'); $decide($p['user_id'], 'rejected', 'Từ chối', 'btn-danger', true); ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<div class="panel">
    <div class="panel-head"><h2>Đang có quyền (<?= count($approved) ?>)</h2></div>
    <form class="filter-form" method="post" action="<?= site_url('admin/live/decide') ?>">
        <input type="hidden" name="live_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="status" value="approved">
        <div><label for="live-user">Cấp quyền trực tiếp</label><input id="live-user" name="user" required placeholder="ID hoặc email thành viên"></div>
        <div><button class="btn btn-primary" type="submit">Cấp quyền</button></div>
    </form>
    <div class="table-scroll"><table class="table">
        <thead><tr><th>Thành viên</th><th>Email</th><th>Duyệt lúc</th><th>Thao tác</th></tr></thead><tbody>
        <?php if (!$approved): ?><tr><td colspan="4">Chưa có ai.</td></tr><?php endif; ?>
        <?php foreach ($approved as $p): ?><tr><td><?php $member($p); ?></td><td><?= e($p['email']) ?></td><td><?= $p['decided_at'] ? time_ago($p['decided_at']) : '' ?></td><td class="actions"><?php $decide($p['user_id'], 'revoked', 'Thu hồi', 'btn-danger', true); ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php if ($revoked): ?>
<div class="panel">
    <div class="panel-head"><h2>Đã thu hồi (<?= count($revoked) ?>)</h2></div>
    <div class="table-scroll"><table class="table"><thead><tr><th>Thành viên</th><th>Lý do</th><th>Thao tác</th></tr></thead><tbody>
        <?php foreach ($revoked as $p): ?><tr><td><?php $member($p); ?></td><td><?= e($p['reason']) ?></td><td class="actions"><?php $decide($p['user_id'], 'approved', 'Cấp lại', 'btn-success'); ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php endif; ?>
