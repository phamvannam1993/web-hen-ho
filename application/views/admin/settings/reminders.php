<?php defined('BASEPATH') OR exit('No direct script access allowed');
$conditions = array(
    'avatar'=>'Chưa có ảnh đại diện',
    'profile'=>'Thiếu khu vực, lời giới thiệu hoặc sở thích',
    'photos'=>'Chưa có ảnh trong album được duyệt hoặc đang chờ duyệt',
    'like'=>'Chưa thả tim hồ sơ nào',
    'chat'=>'Chưa gửi tin nhắn riêng hoặc ảnh',
    'mission'=>'Còn nhiệm vụ chưa đạt',
    'claim'=>'Có thưởng xu chưa nhận',
);
?>
<form method="post">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <section class="panel">
        <div class="panel-head"><h2>Lịch gửi của Saigon Cupid Sticker</h2></div>
        <div class="panel-body form-grid">
            <div class="full">
                <label><input style="width:auto" type="checkbox" name="enabled" value="1" <?= $guide['enabled'] ? 'checked' : '' ?>> Bật nhắc qua tin nhắn riêng</label>
                <p>Áp dụng cho thành viên hoạt động trong 30 ngày qua. Mỗi lượt chỉ gửi một bước còn thiếu, theo thứ tự từ nhỏ đến lớn. Khi đã nhắc hết một vòng, bot quay lại bước còn thiếu được nhắc lâu nhất.</p>
            </div>
            <div>
                <label for="hour">Giờ gửi tại Việt Nam</label>
                <select id="hour" name="hour">
                    <?php foreach (array(8,20) as $hour): ?>
                        <option value="<?= $hour ?>" <?= $guide['hour'] === $hour ? 'selected' : '' ?>><?= sprintf('%02d:00',$hour) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="days">Số ngày giữa hai tin hướng dẫn</label>
                <input id="days" type="number" min="1" max="30" required name="days" value="<?= $guide['days'] ?>">
            </div>
        </div>
    </section>
    <?php foreach ($guide['steps'] as $key=>$step):
        $name = 'steps['.$key.']'; ?>
        <section class="panel">
            <div class="panel-head"><h2><?= e($conditions[$key]) ?></h2></div>
            <div class="panel-body form-grid">
                <div>
                    <label><input style="width:auto" type="checkbox" name="<?= $name ?>[enabled]" value="1" <?= $step['enabled'] ? 'checked' : '' ?>> Bật bước này</label>
                    <label for="order-<?= $key ?>">Thứ tự</label>
                    <input type="number" id="order-<?= $key ?>" name="<?= $name ?>[order]" min="1" max="99" required value="<?= $step['order'] ?>">
                </div>
                <div>
                    <label for="text-<?= $key ?>">Nội dung tin nhắn</label>
                    <textarea rows="3" required maxlength="500" id="text-<?= $key ?>" name="<?= $name ?>[text]"><?= e($step['text']) ?></textarea>
                    <small>Bot tự thêm nút “<?= e(Inbox_guide::STEPS[$key][0]) ?>”.</small>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
    <div class="actions">
        <button class="btn btn-primary" type="submit">Lưu hướng dẫn</button>
        <a class="btn btn-light" href="<?= site_url('admin/settings') ?>">Quay lại cấu hình</a>
    </div>
</form>
