<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Khung "Người quanh bạn" của trang Hẹn hò: chọn bán kính, giới tính, khung tìm
 * kiếm thu gọn (mở bằng nút "Tìm quanh đây" trên banner), vòng tròn quanh bạn
 * và hộp thoại xin quyền vị trí.
 */
$value  = function ($key, $fallback = '') use ($filters) { return $filters[$key] ?? $fallback; };
$chosen = function ($key, $option) use ($value) { return (string) $value($key) === (string) $option ? 'selected' : ''; };
$user   = $user ?? null;
$has_location = !empty($distance_origin['real']);

// Địa chỉ của từng lựa chọn, giữ nguyên các tiêu chí khác đang bật
$query = array_diff_key((array) $this->input->get(), array('member_feed' => 1));
$link  = function ($path, array $change) use ($query) {
    $next = array_filter(array_merge($query, $change), function ($v) { return is_scalar($v) && (string) $v !== '' && (string) $v !== '0'; });
    return site_url($path) . ($next ? '?' . http_build_query($next) : '');
};
$ranges = array(5, 10, 25, 50);
if ($distance_max && !in_array($distance_max, $ranges, true)) $ranges[] = $distance_max;
$ranges[] = 0;
$genders = array(
    ''       => array('Tất cả', 'hen-ho', ''),
    'male'   => array('Nam', 'hen-ho/nam', ''),
    'female' => array('Nữ', 'hen-ho/nu', ''),
    'other'  => array('Khác', 'hen-ho', 'other'),
);
$found = '<b>' . number_format($total, 0, ',', '.') . '</b> ';
?>
<h1 class="dating-sr-only"><?= e($heading) ?></h1>
<section class="near" id="near-finder" data-has-location="<?= $has_location ? 1 : 0 ?>" aria-labelledby="near-title">
    <header class="near-head">
        <div>
            <h2 id="near-title">Người quanh bạn</h2>
            <?php if ($has_location): ?><p>Vị trí cập nhật <?= e(mb_strtolower(time_ago($location_at))) ?></p><?php endif; ?>
        </div>
        <?php if ($has_location): ?>
        <button type="button" class="near-refresh" data-near-refresh aria-label="Cập nhật vị trí của tôi" title="Cập nhật vị trí"><?= tk_icon('refresh') ?></button>
        <?php endif; ?>
    </header>

    <p class="near-label" id="near-range-label">Bán kính tìm kiếm</p>
    <nav class="near-range" aria-labelledby="near-range-label">
        <?php foreach ($ranges as $km): ?>
        <a href="<?= e($link($base_url, array('distance_max' => $km))) ?>" rel="nofollow" data-near-range="<?= $km ?>"<?= $distance_max === $km ? ' aria-current="true"' : '' ?>><?= $km ? $km . ' km' : 'Tất cả' ?></a>
        <?php endforeach; ?>
    </nav>

    <p class="near-label" id="near-gender-label">Lọc theo giới tính</p>
    <nav class="near-gender" aria-labelledby="near-gender-label">
        <?php foreach ($genders as $key => $item): ?>
        <a href="<?= e($link($item[1], array('gender' => $item[2]))) ?>"<?= $value('gender') === $key ? ' aria-current="true"' : '' ?>><?= $item[0] ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="near-panel" id="near-panel" hidden>
        <form class="dating-discovery-form" id="dating-distance-fields" action="<?= site_url($base_url) ?>" method="get">
            <?php if ($distance_max): ?><input type="hidden" name="distance_max" value="<?= (int) $distance_max ?>"><?php endif; ?>
            <?php if ($value('gender') === 'other'): ?><input type="hidden" name="gender" value="other"><?php endif; ?>
            <?php if ($origin_province): ?><input type="hidden" name="origin_province" value="<?= (int) $origin_province ?>"><?php endif; ?>
            <label class="dating-query">
                <span class="dating-sr-only">Tìm theo tên hoặc số điện thoại</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
                <input type="search" name="q" value="<?= e($value('keyword')) ?>" placeholder="Nhập tên hoặc số điện thoại..." maxlength="100">
            </label>
            <label><span class="dating-sr-only">Tỉnh thành</span>
                <select name="province_id" data-searchable data-allow-empty data-search-placeholder="Tìm tỉnh thành..."><option value="">Tất cả tỉnh thành</option>
                    <?php foreach ($provinces as $province): ?><option value="<?= (int) $province['id'] ?>" <?= $chosen('province_id', $province['id']) ?>><?= e($province['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label><span class="dating-sr-only">Tình trạng hôn nhân</span>
                <select name="marital"><option value="">Tất cả tình trạng</option>
                    <?php foreach (array('doc_than' => 'Độc thân', 'ly_hon' => 'Ly hôn', 'goa' => 'Góa', 'phuc_tap' => 'Phức tạp') as $key => $label): ?><option value="<?= $key ?>" <?= $chosen('marital', $key) ?>><?= $label ?></option><?php endforeach; ?>
                </select>
            </label>
            <label><span class="dating-sr-only">Độ tuổi từ</span><input type="number" name="age_min" min="18" max="80" inputmode="numeric" value="<?= e($value('age_min')) ?>" placeholder="Tuổi từ 18"></label>
            <label><span class="dating-sr-only">Độ tuổi đến</span><input type="number" name="age_max" min="18" max="80" inputmode="numeric" value="<?= e($value('age_max')) ?>" placeholder="Đến 80"></label>
            <label><span class="dating-sr-only">Sắp xếp</span><select name="sort"><?php foreach ($sorts as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
            <a class="dating-reset" href="<?= site_url($base_url) ?>">Xóa bộ lọc</a>
            <button type="submit" class="dating-submit">Tìm quanh đây</button>
        </form>
    </div>

    <?php if ($has_location): ?>
    <div class="near-card">
        <?php $this->load->view('dating/_radar', array('members' => $members, 'distance_max' => $distance_max, 'user' => $user)); ?>
        <p class="near-found"><?= $found ?><?= $distance_max ? 'người trong bán kính ' . (int) $distance_max . ' km' : 'người, gần nhất xếp trước' ?></p>
        <p class="near-note"><?= tk_icon('shield') ?><span>Chỉ hiển thị khoảng cách gần đúng, không hiển thị vị trí chính xác. Người chưa bật vị trí được ước tính theo tỉnh thành.
            <button type="button" data-near-clear>Ngừng chia sẻ vị trí</button></span></p>
    </div>
    <?php else: ?>
    <div class="near-card near-card--ask">
        <span class="near-pin" aria-hidden="true"><?= tk_icon('pin') ?></span>
        <div>
            <h3>Bật vị trí để xem ai đang ở gần</h3>
            <p><?= $distance_origin ? 'Danh sách dưới đây mới chỉ ước tính theo tỉnh thành.' : 'Danh sách dưới đây chưa xếp theo khoảng cách.' ?></p>
        </div>
        <button type="button" class="near-btn" data-near-ask>Bật vị trí</button>
    </div>
    <p class="near-found"><?= $found ?>hồ sơ phù hợp</p>
    <?php endif; ?>
    <?php if ($filter_count): ?>
    <p class="near-active">Đang bật <?= (int) $filter_count ?> tiêu chí tìm kiếm · <a href="<?= site_url($base_url) . ($distance_max ? '?distance_max=' . (int) $distance_max : '') ?>">Xóa</a></p>
    <?php endif; ?>
</section>

<dialog class="near-dialog" id="near-dialog" aria-labelledby="near-dialog-title">
    <div class="near-dialog__scroll">
        <span class="near-pin near-pin--big" aria-hidden="true"><?= tk_icon('pin') ?></span>
        <h2 id="near-dialog-title" tabindex="-1">Để tìm người ở gần, Saigon Cupid cần biết bạn đang ở đâu</h2>
        <ul>
            <li><span><?= tk_icon('shield') ?></span><p>Người khác chỉ thấy khoảng cách gần đúng, ví dụ <b>~3 km</b>, không thấy vị trí của bạn.</p></li>
            <li><span><?= tk_icon('refresh') ?></span><p>Vị trí chỉ được cập nhật khi bạn bấm cho phép hoặc làm mới, không theo dõi ngầm, và hết hạn sau <?= $user ? '30 ngày' : '24 giờ' ?>.</p></li>
            <li><span><?= tk_icon('eye-off') ?></span><p>Bạn có thể ngừng chia sẻ và xoá vị trí đã lưu bất cứ lúc nào ngay trên trang này.</p></li>
        </ul>
        <a class="near-dialog__policy" href="<?= site_url('bao-mat') ?>">Xem Chính sách bảo mật</a>
    </div>
    <div class="near-dialog__actions">
        <p id="dating-location-status" role="status"></p>
        <button type="button" class="near-btn near-btn--wide" id="dating-location" data-url="<?= site_url('hen-ho/vi-tri') ?>" data-token="<?= e($location_token) ?>" data-csrf-name="<?= e($this->security->get_csrf_token_name()) ?>" data-csrf-value="<?= e($this->security->get_csrf_hash()) ?>"><?= tk_icon('pin') ?><span>Cho phép vị trí</span></button>
        <button type="button" class="near-dialog__later" data-near-later>Để sau</button>
    </div>
</dialog>
<script defer src="<?= base_url('assets/site/js/dating-location.js') ?>?v=<?= @filemtime(FCPATH.'assets/site/js/dating-location.js') ?>"></script>
