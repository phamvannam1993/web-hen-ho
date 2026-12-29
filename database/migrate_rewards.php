<?php
/** Bảng nhiệm vụ và mời bạn. Gọi từ update.php ($pdo có sẵn), chạy lại được. */
$pdo->exec(file_get_contents(__DIR__ . '/migrate_rewards.sql'));
$column = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='reward_claims' AND column_name='claimed_at'")->fetchColumn();
if (!$column) {
    // Bản cũ cộng xu tự động, nên mọi dòng đang có đều đã nhận: giá trị mặc định điền luôn cho chúng.
    $pdo->exec('ALTER TABLE reward_claims ADD COLUMN claimed_at DATETIME DEFAULT CURRENT_TIMESTAMP');
    $pdo->exec('ALTER TABLE reward_claims MODIFY COLUMN claimed_at DATETIME DEFAULT NULL');
}
