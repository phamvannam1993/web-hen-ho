<?php
// Run: php tests/daily_match_reset.php
define('BASEPATH', __DIR__);
class CI_Model {}
require __DIR__ . '/../application/models/M_daily.php';
$model = new M_daily();
$day = new ReflectionMethod(M_daily::class, 'ngay_goi_y');
$slot = new ReflectionMethod(M_daily::class, 'khung_goi_y');
$expiry = new ReflectionMethod(M_daily::class, 'han_dung');
$cases = array(
    array('2026-10-03 00:00:00', '2026-10-02', 20, '2026-10-03 08:00:00'),
    array('2026-10-03 07:59:59', '2026-10-02', 20, '2026-10-03 08:00:00'),
    array('2026-10-03 08:00:00', '2026-10-03', 8, '2026-10-03 20:00:00'),
    array('2026-10-03 19:59:59', '2026-10-03', 8, '2026-10-03 20:00:00'),
    array('2026-10-03 20:00:00', '2026-10-03', 20, '2026-10-04 08:00:00'),
    array('2026-10-03 23:59:59', '2026-10-03', 20, '2026-10-04 08:00:00'),
    array('2027-01-01 00:00:00', '2026-12-31', 20, '2027-01-01 08:00:00'),
);
foreach (array('Asia/Ho_Chi_Minh','UTC','America/New_York') as $timezone) {
    date_default_timezone_set($timezone);
    foreach ($cases as [$now, $expectedDay, $expectedSlot, $expectedExpiry]) {
        $timestamp = (new DateTimeImmutable($now,new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();
        $actualExpiry = $expiry->invoke($model, $timestamp);
        $expires = (new DateTimeImmutable($actualExpiry,new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();
        if ($day->invoke($model,$timestamp) !== $expectedDay || $slot->invoke($model,$timestamp) !== $expectedSlot
            || $actualExpiry !== $expectedExpiry || $expires-$timestamp > 43200 || $expires <= $timestamp) {
            throw new Exception('Wrong recommendation slot at ' . $now . ' on server timezone ' . $timezone);
        }
    }
}
echo "PASS: 08:00/20:00 reset boundaries, midnight, year rollover and server-timezone independence.\n";
