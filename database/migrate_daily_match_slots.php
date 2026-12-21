<?php
// CLI: php database/migrate_daily_match_slots.php; also included by database/update.php.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!isset($pdo)) {
    $env = __DIR__ . '/../.env';
    if (is_readable($env)) {
        foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            list($key, $value) = explode('=', $line, 2);
            if (getenv(trim($key)) === false) putenv(trim($key) . '=' . trim($value, " \t\n\r\0\x0B\"'"));
        }
    }
    try {
        $pdo = new PDO(
            'mysql:host=' . (getenv('DB_HOST') ?: 'localhost') . ';dbname=' . (getenv('DB_NAME') ?: 'web_hen_ho') . ';charset=utf8mb4',
            getenv('DB_USER') ?: 'root', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
        );
    } catch (PDOException $e) {
        fwrite(STDERR, "Không kết nối được cơ sở dữ liệu. Kiểm tra DB_* trong .env\n");
        exit(1);
    }
}
$pdo->exec("SET time_zone='+07:00'");
// Keep existing recommendation history and delivered notifications.
$added = !$pdo->query("SHOW COLUMNS FROM daily_matches LIKE 'match_slot'")->fetch();
if ($added) $pdo->exec('ALTER TABLE daily_matches ADD COLUMN match_slot TINYINT UNSIGNED NOT NULL DEFAULT 8 AFTER match_date');
$changes = array();
if ($pdo->query("SHOW INDEX FROM daily_matches WHERE Key_name='uq_daily_user_date'")->fetch()) $changes[] = 'DROP INDEX uq_daily_user_date';
if (!$pdo->query("SHOW INDEX FROM daily_matches WHERE Key_name='uq_daily_user_slot'")->fetch()) $changes[] = 'ADD UNIQUE KEY uq_daily_user_slot(user_id,match_date,match_slot)';
if ($changes) $pdo->exec('ALTER TABLE daily_matches ' . implode(', ', $changes));
if ($added) {
    $pdo->exec("UPDATE daily_matches SET expires_at=TIMESTAMP(match_date,'20:00:00'),
        status=IF(TIMESTAMP(match_date,'20:00:00')<=NOW(),'expired',status)
        WHERE match_slot=8 AND status='pending' AND expires_at>TIMESTAMP(match_date,'20:00:00')");
}
if ($pdo->query("SHOW TABLES LIKE 'inbox_notice_deliveries'")->fetch()) {
    $pdo->exec("UPDATE IGNORE inbox_notice_deliveries SET kind='daily_match_8' WHERE kind='daily_match'");
}
echo "Đã sẵn sàng hai lượt gợi ý lúc 8h và 20h; giữ nguyên lịch sử.\n";
