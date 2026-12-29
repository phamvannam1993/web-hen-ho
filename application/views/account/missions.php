<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $rewards @var array $leaderboard @var string $invite_url @var string $mission_token */
$reward_groups = array(
    'profile' => array('Mốc hoàn thiện hồ sơ', 'Xong mốc nào nhận xu mốc đó'),
    'club'    => array('Nhiệm vụ cộng đồng', 'Mỗi nhiệm vụ nhận xu một lần'),
    'connect' => array('Kết nối và tặng quà', 'Mỗi nhiệm vụ nhận xu một lần'),
);
?>
<div class="tk-ph">
    <div class="tk-ph__b">
        <h1>Nhiệm vụ nhận xu</h1>
        <p>Hoàn thành nhiệm vụ rồi bấm Nhận để lấy xu.</p>
    </div>
</div>

<?php foreach ($reward_groups as $group_code => $heading):
    $items = array_filter($rewards, function ($r) use ($group_code) { return $r['group'] === $group_code; });
    if (!$items) continue;
    $done = count(array_filter($items, function ($r) { return $r['done']; }));
?>
<section class="tk-card">
    <div class="tk-card__h">
        <div><h2 class="tk-card__t"><?= $heading[0] ?></h2><p class="tk-card__d"><?= $heading[1] ?></p></div>
        <span class="tk-pill tk-pill--brand tk-card__act"><?= $done ?>/<?= count($items) ?></span>
    </div>
    <div class="tk-progress" role="progressbar" aria-label="<?= $heading[0] ?>" aria-valuemin="0" aria-valuemax="<?= count($items) ?>" aria-valuenow="<?= $done ?>"><i style="width:<?= round($done / count($items) * 100) ?>%"></i></div>
    <ul class="tk-list tk-rw-list">
        <?php foreach ($items as $r): ?>
        <li>
            <span class="tk-rw-ic<?= $r['done'] ? ' is-done' : '' ?>"><?= tk_icon($r['done'] ? 'check' : 'gift') ?></span>
            <div class="tk-rw-b">
                <b><?= e($r['name']) ?></b>
                <small><?= e($r['hint']) ?><?= !$r['done'] && $r['goal'] > 1 ? ' (' . (int) $r['progress'] . '/' . (int) $r['goal'] . ')' : '' ?></small>
            </div>
            <span class="tk-pill tk-pill--gold">+<?= (int) $r['coins'] ?> xu</span>
            <?php if ($r['claimed']): ?><span class="tk-pill tk-pill--success">Đã nhận</span>
            <?php elseif ($r['done']): ?><button type="button" class="tk-btn tk-btn--brand tk-btn--sm" data-claim="<?= e($r['code']) ?>" aria-label="<?= e('Nhận ' . $r['coins'] . ' xu: ' . $r['name']) ?>">Nhận</button>
            <?php else: ?><a class="tk-btn tk-btn--outline tk-btn--sm" href="<?= site_url($r['url']) ?>" aria-label="<?= e('Làm ngay: ' . $r['name']) ?>">Làm ngay</a><?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>

<section class="tk-card" id="moi-ban">
    <div class="tk-card__h"><div>
        <h2 class="tk-card__t">Mời bạn bè</h2>
        <p class="tk-card__d">Gửi liên kết này cho bạn của bạn để đăng ký.</p>
    </div></div>
    <div class="tk-rw-invite">
        <input class="tk-input" type="text" readonly value="<?= e($invite_url) ?>" aria-label="Liên kết mời bạn" data-invite-url>
        <button type="button" class="tk-btn tk-btn--brand" data-invite-copy>Sao chép</button>
    </div>
</section>

<dialog class="tk-rw-dlg" id="mission-dialog" aria-labelledby="mission-dialog-title">
    <span class="tk-rw-dlg__ic" aria-hidden="true"><?= tk_icon('coins') ?></span>
    <h2 id="mission-dialog-title"></h2>
    <p data-mission-text></p>
    <p class="tk-rw-dlg__bal" data-mission-balance></p>
    <form method="dialog"><button class="tk-btn tk-btn--brand">Đóng</button></form>
</dialog>

<?php if ($leaderboard): ?>
<section class="tk-card">
    <div class="tk-card__h"><div>
        <h2 class="tk-card__t">Vinh danh tuần này</h2>
        <p class="tk-card__d">Tính từ thứ Hai trong các nhóm Clubs. Nhóm ẩn danh chỉ hiện tên giả.</p>
    </div></div>
    <div class="tk-rw-boards">
        <?php foreach ($leaderboard as $board): ?>
        <div class="tk-rw-board">
            <h3><?= tk_icon($board['icon']) ?><?= e($board['name']) ?></h3>
            <?php if (!$board['rows']): ?><p class="tk-hint">Chưa có ai. Vị trí này đang chờ bạn!</p><?php else: ?>
            <ol>
                <?php foreach ($board['rows'] as $i => $row): ?>
                <li><b><?= $i + 1 ?></b><img src="<?= e($row['avatar']) ?>" alt="" width="32" height="32" loading="lazy">
                    <span><strong><?= e($row['name']) ?></strong><small><?= $row['detail'] !== '' ? e($row['detail']) . ' · ' : '' ?><?= number_format($row['count'], 0, ',', '.') ?> <?= e($board['unit']) ?></small></span></li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<script>
(function () {
    var input = document.querySelector('[data-invite-url]'), button = document.querySelector('[data-invite-copy]');
    button.addEventListener('click', function () {
        function done() { button.textContent = 'Đã sao chép'; setTimeout(function () { button.textContent = 'Sao chép'; }, 2000); }
        function manual() { input.focus(); input.select(); }
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(input.value).then(done, manual);
        else manual();
    });

    var dialog = document.getElementById('mission-dialog'), title = document.getElementById('mission-dialog-title');
    var text = dialog.querySelector('[data-mission-text]'), balance = dialog.querySelector('[data-mission-balance]');
    function show(heading, body, coins) { title.textContent = heading; text.textContent = body; balance.textContent = coins; balance.hidden = !coins; dialog.showModal(); }
    document.querySelectorAll('[data-claim]').forEach(function (claim) {
        claim.addEventListener('click', function () {
            claim.disabled = true;
            fetch(<?= json_encode(site_url('tai-khoan/nhiem-vu/nhan')) ?>, {method: 'POST', credentials: 'same-origin',
                body: new URLSearchParams({mission_token: <?= json_encode($mission_token) ?>, code: claim.dataset.claim})
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res.ok) { claim.disabled = false; show('Chưa nhận được xu', res.message, ''); return; }
                var money = res.balance === null ? '∞' : Number(res.balance).toLocaleString('vi-VN');
                var pill = document.createElement('span');
                pill.className = 'tk-pill tk-pill--success'; pill.textContent = 'Đã nhận'; claim.replaceWith(pill);
                document.querySelectorAll('[data-coin-balance]').forEach(function (el) { el.textContent = (res.balance === null ? '∞' : Number(res.balance).toLocaleString('en-US')) + ' xu'; });
                document.querySelectorAll('[data-mission-dot]').forEach(function (el) { el.hidden = !res.waiting; });
                document.querySelectorAll('[data-account-menu-count="mission"]').forEach(function (el) { el.hidden = !res.waiting; el.textContent = res.waiting; });
                show('Bạn đã nhận ' + res.coins + ' xu', 'Nhiệm vụ “' + res.name + '”', 'Số dư hiện tại: ' + money + ' xu');
            }).catch(function () { claim.disabled = false; show('Chưa nhận được xu', 'Mất kết nối. Hãy tải lại trang để kiểm tra rồi thử lại.', ''); });
        });
    });
}());
</script>
