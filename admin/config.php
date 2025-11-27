<?php
// admin/config.php - FINAL VERSION
define('DB_HOST', 'localhost');
define('DB_NAME', 'media_streaming');  // Your confirmed database name
define('DB_USER', 'root');
define('DB_PASS', '');

define('ADMIN_SESSION_TIMEOUT', 3600);

ini_set('display_errors', 0);
error_reporting(0);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}
?>