<?php
// PHP Error Reporting (Log errors; do not display raw errors in production)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Application Timezone
date_default_timezone_set('Pacific/Auckland');

// Session Isolation for 'direction' application
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_name('direction_session');
    session_set_cookie_params([
        'path' => '/direction/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Load shared scovell.xyz DB credentials when available
$sharedDbConfig = dirname(__DIR__) . '/api/db-config.php';
if (is_file($sharedDbConfig)) {
    require_once $sharedDbConfig;
}

// Optional standalone/local override (gitignored)
$localDbConfig = __DIR__ . '/config.local.php';
if (is_file($localDbConfig)) {
    require_once $localDbConfig;
}

$servername = defined('DB_HOST') ? DB_HOST : 'localhost';
$username   = defined('DB_USER') ? DB_USER : '';
$password   = defined('DB_PASS') ? DB_PASS : '';
$dbname     = defined('DB_NAME') ? DB_NAME : 'scovell';

// Establish secure PDO connection
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database Connection Failed in Direction App: " . $e->getMessage());
    die("A database connection error occurred. Please try again later.");
}

// Global utility functions
function get_uuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
