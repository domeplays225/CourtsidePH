<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/slots.php';

date_default_timezone_set('Asia/Manila');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Path of the project folder, so links work from any subfolder
$root = str_replace('\\', '/', dirname(__DIR__));
$script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
$depth = substr_count(trim(substr($script, strlen($root)), '/'), '/');
$dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
for ($i = 0; $i < $depth; $i++) {
    $dir = str_replace('\\', '/', dirname($dir));
}
define('BASE_URL', rtrim($dir, '/') . '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
}
