<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Khối phần thưởng: tóm tắt, chuỗi 7 ngày và danh sách nhiệm vụ.
 * Dùng chung cho /phan-thuong và /nhiem-vu.
 *
 * @var array $hub kết quả MY_Controller::reward_hub()
 */
$member = $hub['member'];
$tasks = $hub['tasks'];
$group_names = array('profile' => 'Hồ sơ', 'club' => 'Cộng đồng', 'connect' => 'Kết nối');

// Việc chờ bấm Nhận lên đầu, việc đã nhận xuống cuối; trong mỗi nhóm giữ thứ tự cấu hình.
$waiting = array_filter($tasks, function ($t) { return $t['done'] && !$t['claimed']; });
$claimed = array_filter($tasks, function ($t) { return $t['claimed']; });
$tasks = $waiting + array_diff_key($tasks, $waiting, $claimed) + $claimed;
$open_count = count($tasks) - count($claimed);

// Khung 7 ngày chứa ngày hiện tại của chuỗi: 1–7, 8–14, 15–21…
$streak = $hub['streak'];
$first_day = $streak > 0 ? intdiv($streak - 1, 7) * 7 + 1 : 1;
$next = null;
foreach ($hub['milestones'] as $day => $m) {
    if ($day > $streak && !in_array($m[0], $hub['badges'], true)) { $next = array('day' => $day, 'name' => $m[1], 'coins' => $m[2]); break; }
}
$streak_url = site_url($member ? 'tai-khoan/chuoi' : 'dang-nhap?next=phan-thuong');
?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/rewards.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/rewards.css') ?>">
<div class="rw" data-rewards>
    <div class="rw-card rw-strip">
        <?php if ($member): ?>
        <a href="<?= site_url('tai-khoan/nap-xu') ?>"><?= tk_icon('coins') ?><strong data-coin-balance><?= $hub['balance'] ?> xu</strong><span>trong ví</span></a>
        <a href="#rw-tasks"><?= tk_icon('gift') ?><strong><b data-reward-waiting><?= array_sum(array_column($waiting, 'coins')) ?></b> xu</strong><span>chờ nhận</span></a>
        <a href="<?= $streak_url ?>"><?= tk_icon('flame') ?><strong><?= $streak ?> ngày</strong><span>liên tiếp</span></a>
        <?php else: ?>
        <a href="#rw-tasks"><?= tk_icon('gift') ?><strong><?= array_sum(array_column($tasks, 'coins')) ?> xu</strong><span>từ nhiệm vụ</span></a>
        <a href="#rw-streak"><?= tk_icon('flame') ?><strong><?= array_sum(array_column($hub['milestones'], 2)) ?> xu</strong><span>từ chuỗi ngày</span></a>
        <a href="<?= site_url('huong-dan/tang-qua') ?>"><?= tk_icon('heart') ?><strong>Đổi quà</strong><span>tặng bạn bè</span></a>
        <?php endif; ?>
    </div>

    <section class="rw-card" id="rw-streak" aria-labelledby="rw-streak-title">
        <a class="rw-title" href="<?= $streak_url ?>"><h2 id="rw-streak-title">Chuỗi hằng ngày</h2><?= tk_icon('chevron-right') ?></a>
        <ol class="rw-days">
            <?php for ($day = $first_day; $day < $first_day + 7; $day++):
                $milestone = $hub['milestones'][$day] ?? null;
                $bonus = $milestone && $day > $streak && !in_array($milestone[0], $hub['badges'], true) ? (int) $milestone[2] : 0;
                $state = $day < $streak ? 'is-done' : ($day === $streak ? 'is-today' : ''); ?>
            <li class="<?= $state ?>">
                <span aria-hidden="true"><?= $state ? tk_icon('check') : ($bonus ? tk_icon('gift') : $day) ?></span>
                <?php if ($bonus): ?><em>+<?= $bonus ?><span class="sr-only"> xu</span></em><?php endif; ?>
                <span class="sr-only">Ngày <?= $day ?><?= $state === 'is-done' ? ', đã xong' : ($state === 'is-today' ? ', hôm nay' : '') ?></span>
            </li>
            <?php endfor; ?>
        </ol>
        <div class="rw-next">
            <?php if (!$member): ?>
            <p><strong>Ghé Saigon Cupid mỗi ngày</strong><small>Đủ 7 ngày liên tiếp nhận <?= (int) $hub['milestones'][7][2] ?> xu</small></p>
            <a class="rw-btn" href="<?= $streak_url ?>">Đăng nhập</a>
            <?php elseif ($next): ?>
            <p><strong>Còn <?= $next['day'] - $streak ?> ngày đến huy hiệu <?= e($next['name']) ?></strong><small><?= $next['coins'] ? '+' . (int) $next['coins'] . ' xu' : 'Huy hiệu trên hồ sơ' ?></small></p>
            <a class="rw-btn" href="<?= $streak_url ?>">Xem</a>
            <?php else: ?>
            <p><strong>Bạn đã nhận đủ huy hiệu chuỗi ngày</strong><small>Tiếp tục giữ chuỗi nhé!</small></p>
            <a class="rw-btn" href="<?= $streak_url ?>">Xem</a>
            <?php endif; ?>
        </div>
    </section>

    <section id="rw-tasks" aria-labelledby="rw-tasks-title">
        <div class="rw-bar">
            <h2 id="rw-tasks-title">Tất cả nhiệm vụ</h2>
            <?php if ($member): ?>
            <div class="rw-tabs" role="group" aria-label="Lọc nhiệm vụ">
                <button type="button" data-reward-tab="open" aria-pressed="true">Đang làm (<span><?= $open_count ?></span>)</button>
                <button type="button" data-reward-tab="claimed" aria-pressed="false">Đã nhận (<span><?= count($claimed) ?></span>)</button>
            </div>
            <?php endif; ?>
        </div>
        <ul class="rw-tasks">
            <?php foreach ($tasks as $t): ?>
            <li class="rw-card rw-task" data-reward-state="<?= $t['claimed'] ? 'claimed' : 'open' ?>"<?= $t['claimed'] ? ' hidden' : '' ?>>
                <div class="rw-ticket"><strong><?= (int) $t['coins'] ?></strong><span>xu</span><small><?= $group_names[$t['group']] ?></small></div>
                <div class="rw-task-body">
                    <h3><?= e($t['name']) ?></h3>
                    <p><?= e($t['hint']) ?></p>
                    <?php if ($member && $t['goal'] > 1 && !$t['done']): ?>
                    <div class="rw-progress">
                        <progress value="<?= (int) $t['progress'] ?>" max="<?= (int) $t['goal'] ?>" aria-label="<?= e($t['name']) ?>"></progress>
                        <span><b><?= (int) $t['progress'] ?></b>/<?= (int) $t['goal'] ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($t['claimed']): ?><span class="rw-got"><?= tk_icon('check') ?>Đã nhận</span>
                <?php elseif ($t['done']): ?><button type="button" class="rw-btn rw-btn--claim" data-claim="<?= e($t['code']) ?>" aria-label="<?= e('Nhận ' . $t['coins'] . ' xu: ' . $t['name']) ?>">Nhận</button>
                <?php else: ?><a class="rw-btn" href="<?= site_url($t['url']) ?>" aria-label="<?= e('Làm ngay: ' . $t['name']) ?>">Đi</a><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if (!$tasks): ?><p class="rw-card rw-empty">Danh sách nhiệm vụ đang được cập nhật. Bạn quay lại sau nhé.</p><?php endif; ?>
        <?php if ($member && $tasks): ?><p class="rw-card rw-empty" data-reward-empty hidden></p><?php endif; ?>
    </section>
</div>

<?php if ($member): ?>
<dialog class="rw-dialog" id="mission-dialog" aria-labelledby="mission-dialog-title">
    <span class="rw-dialog-icon" aria-hidden="true"><?= tk_icon('coins') ?></span>
    <h2 id="mission-dialog-title"></h2>
    <p data-mission-text></p>
    <p class="rw-dialog-balance" data-mission-balance></p>
    <form method="dialog"><button class="rw-btn rw-btn--claim">Đóng</button></form>
</dialog>
<script>
(function () {
    var root = document.querySelector('[data-rewards]'), tabs = root.querySelectorAll('[data-reward-tab]');
    var cards = root.querySelectorAll('[data-reward-state]'), empty = root.querySelector('[data-reward-empty]');
    function pick(name) {
        var shown = 0;
        cards.forEach(function (card) { card.hidden = card.dataset.rewardState !== name; if (!card.hidden) shown++; });
        tabs.forEach(function (tab) { tab.setAttribute('aria-pressed', String(tab.dataset.rewardTab === name)); });
        if (!empty) return;
        empty.hidden = shown > 0;
        empty.textContent = name === 'claimed' ? 'Bạn chưa nhận xu nào. Xong nhiệm vụ rồi bấm Nhận nhé.' : 'Bạn đã nhận hết xu nhiệm vụ. Giỏi quá!';
    }
    function count() {
        tabs.forEach(function (tab) { tab.querySelector('span').textContent = root.querySelectorAll('[data-reward-state="' + tab.dataset.rewardTab + '"]').length; });
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { pick(tab.dataset.rewardTab); }); });
    pick('open');

    var dialog = document.getElementById('mission-dialog'), title = document.getElementById('mission-dialog-title');
    var text = dialog.querySelector('[data-mission-text]'), balance = dialog.querySelector('[data-mission-balance]');
    function show(heading, body, coins) { title.textContent = heading; text.textContent = body; balance.textContent = coins; balance.hidden = !coins; dialog.showModal(); }
    root.querySelectorAll('[data-claim]').forEach(function (claim) {
        claim.addEventListener('click', function () {
            claim.disabled = true;
            fetch(<?= json_encode(site_url('nhiem-vu/nhan')) ?>, {method: 'POST', credentials: 'same-origin',
                body: new URLSearchParams({mission_token: <?= json_encode($hub['token']) ?>, code: claim.dataset.claim})
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res.ok) { claim.disabled = false; show('Chưa nhận được xu', res.message, ''); return; }
                var money = res.balance === null ? '∞' : Number(res.balance).toLocaleString('vi-VN');
                var waiting = root.querySelector('[data-reward-waiting]');
                var got = document.createElement('span');
                got.className = 'rw-got'; got.textContent = 'Đã nhận';
                claim.closest('[data-reward-state]').dataset.rewardState = 'claimed';
                claim.replaceWith(got);
                count();
                waiting.textContent = Math.max(0, Number(waiting.textContent) - res.coins);
                document.querySelectorAll('[data-coin-balance]').forEach(function (el) { el.textContent = (res.balance === null ? '∞' : Number(res.balance).toLocaleString('en-US')) + ' xu'; });
                document.querySelectorAll('[data-mission-dot]').forEach(function (el) { el.hidden = !res.waiting; });
                show('Bạn đã nhận ' + res.coins + ' xu', 'Nhiệm vụ “' + res.name + '”', 'Số dư hiện tại: ' + money + ' xu');
            }).catch(function () { claim.disabled = false; show('Chưa nhận được xu', 'Mất kết nối. Hãy tải lại trang để kiểm tra rồi thử lại.', ''); });
        });
    });
}());
</script>
<?php endif; ?>
