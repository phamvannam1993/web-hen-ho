<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<form class="filter-form" method="get" action="<?= site_url('admin/form-hen-ho') ?>">
    <div>
        <label for="filter-status">Trạng thái</label>
        <select name="status" id="filter-status">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $status ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary" type="submit">Lọc</button>
</form>
<div class="panel">
    <div class="panel-head"><h2><?= number_format($total) ?> đơn đăng ký</h2></div>
    <div class="table-scroll">
        <table class="table">
            <thead><tr><th>Người đăng ký</th><th>Mong muốn</th><th>Hỗ trợ</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="3">Chưa có đơn đăng ký.</td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td style="min-width:180px;white-space:normal;overflow-wrap:anywhere">
                        <small>#<?= $row['id'] ?> · <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></small><br>
                        <strong><?= e($row['name']) ?></strong><br>
                        <?= e($row['gender']) ?> · <?= $row['age'] ?> tuổi · <?= e($row['location']) ?><br>
                        <a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a><br>
                        <?php if ($row['user_id']): ?>
                            <a href="<?= site_url('admin/users/view/' . $row['user_id']) ?>">Xem tài khoản</a>
                        <?php endif; ?>
                    </td>
                    <td style="min-width:210px;white-space:pre-wrap;overflow-wrap:anywhere"><?= e($row['wishes']) ?></td>
                    <td>
                        <form method="post" style="display:grid;gap:8px;min-width:220px">
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <select name="status" aria-label="Trạng thái đơn">
                                <?php foreach ($statuses as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= $key === $row['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <textarea name="admin_note" aria-label="Ghi chú nội bộ" placeholder="Ghi chú nội bộ" maxlength="2000" rows="3"><?= e($row['admin_note']) ?></textarea>
                            <button class="btn btn-primary btn-sm" type="submit">Lưu thay đổi</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>
