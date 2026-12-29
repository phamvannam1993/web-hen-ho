<?php
/** Bảng livestream và cột mới của lượt tặng quà. Gọi từ update.php ($pdo có sẵn), chạy lại được. */
$has = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
foreach (array(
    'quantity' => 'ADD COLUMN quantity INT UNSIGNED NOT NULL DEFAULT 1 AFTER code',
    'coins'    => 'ADD COLUMN coins INT NOT NULL DEFAULT 0 AFTER quantity',
    'live_id'  => 'ADD COLUMN live_id BIGINT UNSIGNED DEFAULT NULL AFTER coins, ADD KEY idx_gift_live (live_id, sender_id)',
) as $column => $sql) {
    $has->execute(array('gift_transfers', $column));
    if (!$has->fetchColumn()) $pdo->exec('ALTER TABLE gift_transfers ' . $sql);
}
$pdo->exec(file_get_contents(__DIR__ . '/migrate_live.sql'));
