<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $inventory @var array $catalog @var array|null $receiver @var array $people @var array $received @var array $received_totals @var array $sent @var string $gift_token */
$to_field = $receiver ? '<input type="hidden" name="to" value="' . (int) $receiver['id'] . '">' : '';
$history = function ($rows, $empty) { ?>
    <?php if (!$rows): ?><p class="tk-hint"><?= $empty ?></p><?php else: ?>
    <ul class="tk-list">
        <?php foreach ($rows as $r): $open = $r['status'] === 'active' && !$r['deleted_at']; ?>
        <li>
            <span class="tk-gf-icon" aria-hidden="true"><?= $r['icon'] ?></span>
            <div class="tk-gf-b">
                <b><?= e($r['name']) ?><?= $r['quantity'] > 1 ? ' × ' . (int) $r['quantity'] : '' ?></b>
                <small><?= $r['live_id'] ? 'Livestream · ' : '' ?><?php if ($open): ?><a href="<?= e(site_url('profile/' . $r['slug'])) ?>"><?= e(display_name($r)) ?></a><?php else: ?><?= e(display_name($r)) ?><?php endif; ?> · <?= e(time_ago($r['created_at'])) ?></small>
                <?php if ($r['note'] !== ''): ?><p>“<?= e($r['note']) ?>”</p><?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
<?php }; ?>
<div class="tk-ph">
    <div class="tk-ph__b">
        <h1>Quà tặng</h1>
        <p>Mua quà bằng xu để tặng, hoặc bán quà trong kho để lấy lại xu.</p>
    </div>
</div>

<section class="tk-card" id="tang">
    <div class="tk-card__h"><div>
        <h2 class="tk-card__t">Kho quà của tôi</h2>
        <p class="tk-card__d"><?= $receiver ? 'Chọn một món để tặng ' . e(display_name($receiver)) . '.' : 'Chọn một món và người nhận.' ?></p>
    </div></div>
    <?php if (!$inventory): ?>
        <p class="tk-hint">Kho đang trống. Mua một món trong cửa hàng bên dưới<?= $receiver ? ', rồi tặng ' . e(display_name($receiver)) : '' ?>.</p>
    <?php else: ?>
    <form method="post" action="<?= site_url('tai-khoan/qua-tang/tang') ?>" data-gift-form>
        <input type="hidden" name="gift_token" value="<?= e($gift_token) ?>">
        <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
        <fieldset class="tk-gf-grid">
            <legend class="sr-only">Món quà</legend>
            <?php foreach ($inventory as $i => $g): ?>
            <label class="tk-gf-item tk-gf-pick">
                <input type="radio" name="code" value="<?= e($g['code']) ?>" required <?= $i === 0 ? 'checked' : '' ?>>
                <span class="tk-gf-icon" aria-hidden="true"><?= $g['icon'] ?></span>
                <b><?= e($g['name']) ?></b><small>Còn <?= (int) $g['quantity'] ?></small>
            </label>
            <?php endforeach; ?>
        </fieldset>
        <div class="tk-gf-send">
            <?php if ($receiver): ?>
                <?= $to_field ?>
                <p class="tk-gf-to"><img src="<?= e(avatar_url($receiver['avatar'], $receiver['gender'])) ?>" alt="" width="40" height="40"><span>Tặng <b><?= e(display_name($receiver)) ?></b></span><a href="<?= site_url('tai-khoan/qua-tang') ?>">Đổi người nhận</a></p>
            <?php elseif ($people): ?>
                <label for="gift-to">Người nhận</label>
                <select class="tk-input" id="gift-to" name="to" required>
                    <option value="">Chọn từ người bạn đã trò chuyện</option>
                    <?php foreach ($people as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                </select>
            <?php endif; ?>
            <?php if ($receiver || $people): ?>
                <label for="gift-note">Lời nhắn (không bắt buộc)</label>
                <input class="tk-input" id="gift-note" name="note" maxlength="200" autocomplete="off" placeholder="Chúc bạn một ngày vui">
                <button class="tk-btn tk-btn--brand" type="submit"><?= tk_icon('gift') ?>Tặng quà</button>
            <?php else: ?>
                <p class="tk-hint">Mở hồ sơ một người và bấm Tặng quà để gửi món đầu tiên.</p>
                <a class="tk-btn tk-btn--brand" href="<?= site_url('hen-ho') ?>">Tìm người để tặng</a>
            <?php endif; ?>
        </div>
    </form>
    <?php endif; ?>
</section>

<?php $sellable = array_filter($inventory, function ($g) { return $g['sell'] > 0; }); ?>
<?php if ($sellable): ?>
<section class="tk-card" id="ban">
    <div class="tk-card__h"><div>
        <h2 class="tk-card__t">Đổi quà lấy xu</h2>
        <p class="tk-card__d">Xu vào ví ngay sau khi bán.</p>
    </div></div>
    <ul class="tk-list">
        <?php foreach ($sellable as $g): ?>
        <li>
            <span class="tk-gf-icon" aria-hidden="true"><?= $g['icon'] ?></span>
            <div class="tk-gf-b"><b><?= e($g['name']) ?></b><small><?= number_format($g['sell'], 0, ',', '.') ?> xu mỗi món · còn <?= (int) $g['quantity'] ?></small></div>
            <?php foreach (array_unique(array(1, (int) $g['quantity'])) as $n): $total = $this->m_gift->sell_value($g, $n); ?>
            <form class="tk-gf-sell" method="post" action="<?= site_url('tai-khoan/qua-tang/ban') ?>" data-gift-form>
                <input type="hidden" name="gift_token" value="<?= e($gift_token) ?>">
                <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="code" value="<?= e($g['code']) ?>"><input type="hidden" name="quantity" value="<?= $n ?>"><input type="hidden" name="coins" value="<?= $total ?>">
                <button class="tk-btn <?= $n > 1 ? 'tk-btn--soft' : 'tk-btn--outline' ?> tk-btn--sm" type="submit"><?= $n > 1 ? 'Bán hết' : 'Bán 1' ?> · +<?= number_format($total, 0, ',', '.') ?> xu</button>
            </form>
            <?php endforeach; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="tk-card" id="cua-hang">
    <div class="tk-card__h"><div>
        <h2 class="tk-card__t">Cửa hàng</h2>
        <p class="tk-card__d">Mua xong, quà vào kho. Tặng lúc nào cũng được.</p>
    </div></div>
    <div class="tk-gf-grid">
        <?php foreach ($catalog as $code => $g): if (isset($g['selling']) && !$g['selling']) continue; ?>
        <form class="tk-gf-item" method="post" action="<?= site_url('tai-khoan/qua-tang/mua') ?>" data-gift-form>
            <input type="hidden" name="gift_token" value="<?= e($gift_token) ?>">
            <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
            <input type="hidden" name="code" value="<?= e($code) ?>"><input type="hidden" name="price" value="<?= (int) $g['price'] ?>">
            <input type="hidden" name="quantity" value="1"><?= $to_field ?>
            <span class="tk-gf-icon" aria-hidden="true"><?= $g['icon'] ?></span>
            <b><?= e($g['name']) ?></b>
            <button class="tk-btn tk-btn--outline tk-btn--sm" type="submit" aria-label="<?= e('Mua ' . $g['name'] . ' giá ' . $g['price'] . ' xu') ?>">Mua · <?= number_format($g['price'], 0, ',', '.') ?> xu</button>
        </form>
        <?php endforeach; ?>
    </div>
    <p class="tk-gf-more">Thiếu xu? <a href="<?= site_url('tai-khoan/nhiem-vu') ?>">Làm nhiệm vụ nhận xu</a> hoặc <a href="<?= site_url('tai-khoan/nap-xu') ?>">nạp xu</a>.</p>
</section>

<section class="tk-card" id="da-nhan">
    <div class="tk-card__h"><h2 class="tk-card__t">Quà đã nhận</h2></div>
    <?php if ($received_totals): ?><p class="tk-gf-totals"><?php foreach ($received_totals as $g): ?><span class="tk-pill"><?= $g['icon'] ?> <?= e($g['name']) ?> × <?= (int) $g['quantity'] ?></span><?php endforeach; ?></p><?php endif; ?>
    <?php $history($received, 'Quà bạn nhận được sẽ hiện ở đây.'); ?>
</section>

<section class="tk-card">
    <div class="tk-card__h"><h2 class="tk-card__t">Quà đã tặng</h2></div>
    <?php $history($sent, 'Bạn chưa tặng món nào.'); ?>
</section>
<script>
document.querySelectorAll('[data-gift-form]').forEach(function (form) {
    form.addEventListener('submit', function () { form.querySelector('[type=submit]').disabled = true; });
});
window.addEventListener('pageshow', function (event) { if (event.persisted) location.reload(); });
</script>
