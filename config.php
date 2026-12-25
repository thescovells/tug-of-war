<?php
// PHP Error Reporting (Log errors; do not display raw errors in production)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Application Timezone
date_default_timezone_set('Pacific/Auckland');

// Session Isolation for 'tug-of-war' application
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_name('tug_of_war_session');
    session_set_cookie_params([
        'path' => '/tug-of-war/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (PHP_SAPI !== 'cli' && empty($_SESSION['tug_of_war_csrf'])) {
    $_SESSION['tug_of_war_csrf'] = bin2hex(random_bytes(32));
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
    error_log("Database Connection Failed in Tug of War App: " . $e->getMessage());
    die("A database connection error occurred. Please try again later.");
}

// Global utility functions
function get_uuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// Helper: CSRF token management
function csrf_token() {
    if (empty($_SESSION['tug_of_war_csrf'])) {
        $_SESSION['tug_of_war_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['tug_of_war_csrf'];
}

function verify_csrf() {
    $expected = (string)($_SESSION['tug_of_war_csrf'] ?? '');
    $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token. Please refresh the page.']);
            exit;
        }
        http_response_code(403);
        die('Invalid or missing CSRF token. Please go back, refresh, and try again.');
    }
}

function csrf_head_snippet() {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<meta name="csrf-token" content="' . $token . '">' . "\n"
        . '<script>(function(){var t="' . $token . '",f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||"GET").toUpperCase();if(m!=="GET"&&m!=="HEAD"&&m!=="OPTIONS"){var h=new Headers(o.headers||{});if(!h.has("X-CSRF-Token"))h.set("X-CSRF-Token",t);o.headers=h;}return f.call(this,u,o);};})();</script>';
}

// Automatically enforce CSRF on state-changing API requests
if (PHP_SAPI !== 'cli'
    && in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['POST', 'PUT', 'DELETE', 'PATCH'], true)
    && strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false
) {
    verify_csrf();
}
