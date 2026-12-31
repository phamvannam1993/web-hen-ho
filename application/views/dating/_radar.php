<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Vòng tròn "quanh bạn": bạn ở giữa, vài người gần nhất xếp xung quanh.
 * Càng xa tâm là càng xa bạn; hướng chỉ để trang trí, không phải hướng thật.
 */
$radar = array_slice(array_values(array_filter($members, function ($m) { return isset($m['distance_km']); })), 0, 7);
$radar_max = $distance_max ?: max(array_merge(array(1), array_map('floatval', array_column($radar, 'distance_km'))));
?>
<div class="near-radar" aria-hidden="true">
    <span class="near-radar__ring near-radar__ring--mid"></span>
    <span class="near-radar__ring near-radar__ring--in"></span>
    <span class="near-radar__wave"></span>
    <span class="near-radar__me">
        <?php if (!empty($user)): ?><img src="<?= e(avatar_url($user['avatar'], $user['gender'])) ?>" alt=""><?php else: ?><?= tk_icon('pin') ?><?php endif; ?>
    </span>
    <?php foreach ($radar as $i => $m): ?>
        <?php
        $angle = deg2rad(-90 + 25 + $i * 360 / count($radar) + ((int) $m['id'] * 37) % 9 - 4);
        $far   = 26 + 13 * sqrt(min(1, (float) $m['distance_km'] / $radar_max));
        ?>
        <a class="near-radar__person" href="<?= site_url('profile/' . $m['slug']) ?>" tabindex="-1"
           style="left:<?= round(50 + $far * cos($angle), 2) ?>%;top:<?= round(50 + $far * sin($angle), 2) ?>%;--i:<?= $i ?>">
            <img src="<?= e(avatar_url($m['avatar'], $m['gender'])) ?>" alt=""></a>
    <?php endforeach; ?>
    <span class="near-radar__label"><?= $distance_max ? (int) $distance_max . ' km' : 'Mọi khoảng cách' ?></span>
</div>
