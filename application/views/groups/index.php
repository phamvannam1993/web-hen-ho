<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/chat-groups.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/chat-groups.css') ?>">
<main class="container cg-discovery">
<img class="community-page-banner"
     src="<?= base_url('assets/images/clubs-banner.webp') ?>?v=<?= md5_file(FCPATH . 'assets/images/clubs-banner.webp') ?>"
     srcset="<?= base_url('assets/images/clubs-banner-mobile.webp') ?>?v=<?= md5_file(FCPATH . 'assets/images/clubs-banner-mobile.webp') ?> 960w, <?= base_url('assets/images/clubs-banner.webp') ?>?v=<?= md5_file(FCPATH . 'assets/images/clubs-banner.webp') ?> 2157w"
     sizes="(min-width: 772px) 740px, calc(100vw - 32px)"
     width="2157" height="729" alt="Saigon Cupid Clubs. Tìm hội hợp gu. Chọn nhóm và bắt đầu trò chuyện." fetchpriority="high">
<a class="cg-missions-link" href="<?= site_url('tai-khoan/nhiem-vu') ?>"><?= tk_icon('gift', 'cg-icon') ?><span><strong>Làm nhiệm vụ, nhận xu</strong><small>Vào nhóm, trò chuyện, mời bạn bè và xem bảng vinh danh tuần.</small></span></a>
<?php /* Tạm ẩn thanh tìm kiếm và bộ lọc nhóm.
<form class="cg-filters" method="get" action="<?= site_url('clubs') ?>">
<input name="q" value="<?= e($q) ?>" placeholder="Tìm tên hoặc mô tả nhóm" aria-label="Tìm nhóm">
<select name="mode" aria-label="Chế độ"><option value="" <?= $mode === '' ? 'selected' : '' ?>>Mọi nhóm</option><option value="guest" <?= $mode === 'guest' ? 'selected' : '' ?>>Nhóm ẩn danh</option><?php if ($this->auth->check()): ?><option value="public" <?= $mode === 'public' ? 'selected' : '' ?>>Nhóm công khai</option><?php endif; ?></select>
<input name="category" value="<?= e($category) ?>" placeholder="Chủ đề" aria-label="Chủ đề">
<select name="province" aria-label="Khu vực"><option value="">Toàn quốc</option><?php foreach ($provinces as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $province === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select><button><?= tk_icon('search', 'cg-icon') ?> Tìm nhóm</button>
</form>
*/ ?>
<div class="cg-catalog"><?php foreach ($groups as $g):
    $avatar = $g['avatar'] ?: 'assets/images/' . ($g['identity_mode'] === 'guest' ? 'chat-guest.svg' : 'chat-community.svg');
    $avatar_styles = array(
        'assets/images/chat-guest.svg' => 'cg-avatar--guest',
        'assets/images/chat-community.svg' => 'cg-avatar--community',
    );
?>
<a class="cg-group-card" href="<?= e(site_url('clubs/' . $g['slug'])) ?>"><div class="cg-card-head"><img class="<?= $avatar_styles[ltrim($avatar, '/')] ?? '' ?>" src="<?= e(base_url($avatar)) ?>" alt=""></div>
<div class="cg-card-info"><div class="cg-card-title"><h2><?= e($g['name']) ?></h2>
</div>
<div class="cg-card-meta"><span><?= number_format((int) $g['member_count'], 0, ',', '.') ?> Thành viên<?= $g['status'] === 'readonly' ? ' · Chỉ đọc' : '' ?></span></div>
</div>
<span class="cg-card-join<?= $g['joined'] ? ' is-joined' : '' ?>"><?= $g['joined'] ? 'Vào nhóm' : 'Tham gia' ?></span>
</a>
<?php endforeach; ?></div>
<?php if (!$groups): ?><p class="cg-empty">Chưa tìm thấy nhóm phù hợp. Thử đổi bộ lọc hoặc <a href="<?= site_url('clubs') ?>">xem tất cả nhóm</a>.</p><?php endif; ?>
<div class="cg-pagination"><?php foreach (array($page - 1 => 'Trang trước', $page + 1 => 'Xem thêm') as $n => $label): if ($n < 1 || ($n > $page && !$more)) continue; ?><a href="<?= e(site_url('clubs') . '?' . http_build_query(array('q'=>$q,'mode'=>$mode,'category'=>$category,'province'=>$province,'page'=>$n))) ?>"><?= $label ?></a><?php endforeach; ?></div>
</main>
