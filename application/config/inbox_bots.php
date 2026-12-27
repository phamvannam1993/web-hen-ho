<?php
defined('BASEPATH') || PHP_SAPI === 'cli' || exit('No direct script access allowed');

$signup = require __DIR__ . '/signup_bots.php';
$notice = require __DIR__ . '/notification_bot.php';
return array_flip($signup) + array($notice['uuid'] => 'notice');
