<?php
// Isolated MySQL database: verifies one-time reset and preserves later opt-ins.
foreach (is_readable(__DIR__.'/../.env') ? file(__DIR__.'/../.env', FILE_IGNORE_NEW_LINES) : array() as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', trim($line), $m) && getenv($m[1]) === false) putenv($m[1].'='.trim($m[2], " \t\"'"));
}
$pdo = new PDO('mysql:host='.(getenv('DB_HOST') ?: '127.0.0.1').';charset=utf8mb4', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$test_db = 'sc_earnings_test_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE `$test_db`");
function earnings_migration_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
try {
    $pdo->exec("USE `$test_db`");
    $pdo->exec('CREATE TABLE users (id BIGINT UNSIGNED PRIMARY KEY, coin_balance INT DEFAULT 0, charge_enabled TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB');
    $pdo->exec('CREATE TABLE coin_transactions (id BIGINT PRIMARY KEY, transferable_amount INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
    $pdo->exec('CREATE TABLE profile_access_migrations (version VARCHAR(80) PRIMARY KEY) ENGINE=InnoDB');
    $pdo->exec("INSERT INTO profile_access_migrations VALUES ('transferable-v1'), ('legacy-purchases-v1')");
    $pdo->exec('INSERT INTO users (id,coin_balance,charge_enabled) VALUES (1,120,1), (2,50,0)');
    require __DIR__ . '/../database/migrate_profile_access.php';
    earnings_migration_check((int)$pdo->query('SELECT SUM(charge_enabled) FROM users')->fetchColumn() === 0, 'Existing users must all start opted out');
    earnings_migration_check((int)$pdo->query('SELECT SUM(coin_balance) FROM users')->fetchColumn() === 170, 'Migration must preserve wallets');
    $pdo->exec('INSERT INTO users (id) VALUES (3)');
    earnings_migration_check((int)$pdo->query('SELECT charge_enabled FROM users WHERE id=3')->fetchColumn() === 0, 'New users must default off');
    $pdo->exec('UPDATE users SET charge_enabled=1 WHERE id=1');
    require __DIR__ . '/../database/migrate_profile_access.php';
    earnings_migration_check((int)$pdo->query('SELECT charge_enabled FROM users WHERE id=1')->fetchColumn() === 1, 'Rerunning must preserve explicit opt-in');
    echo "PASS: all existing users reset once, new users default off, balances and later opt-ins preserved.\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $pdo->exec("DROP DATABASE `$test_db`");
}
