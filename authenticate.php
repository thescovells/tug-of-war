<?php
require_once 'config.php';

$email = filter_input(INPUT_GET, 'email', FILTER_VALIDATE_EMAIL);
$token = trim((string)($_GET['token'] ?? ''));

if (!$email || !$token) {
    die("Invalid link parameters.");
}

try {
    // Look up the user
    $stmt = $pdo->prepare("SELECT id, magic_link_hash, token_expires_at FROM direction_users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || empty($user['magic_link_hash']) || empty($user['token_expires_at'])) {
        die("Invalid link or token already used.");
    }

    // Verify token expiration
    $expiresAt = strtotime($user['token_expires_at']);
    if (time() > $expiresAt) {
        die("This login link has expired. Please request a new one.");
    }

    // Verify hash
    $expectedHash = hash('sha256', $token);
    if (!hash_equals($user['magic_link_hash'], $expectedHash)) {
        die("Invalid secure token.");
    }

    // Success - log the user in
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $email;

    // Clear the token to prevent reuse
    $stmt = $pdo->prepare("UPDATE direction_users SET magic_link_hash = NULL, token_expires_at = NULL WHERE id = ?");
    $stmt->execute([$user['id']]);

    // Redirect to dashboard
    header("Location: dashboard.php");
    exit;

} catch (PDOException $e) {
    error_log("Authentication Error: " . $e->getMessage());
    die("Could not authenticate due to a system error.");
}
?>
