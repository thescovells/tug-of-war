<?php
require_once '../config.php';

// Ensure JSON context
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$email) {
    echo json_encode(['success' => false, 'error' => 'Invalid email address']);
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM direction_users WHERE email = ?");
    $stmt->execute([$email]);
    $userId = $stmt->fetchColumn();

    if (!$userId) {
        // Auto-create user for frictionless onboarding (tenant admin)
        $userId = get_uuid();
        $stmt = $pdo->prepare("INSERT INTO direction_users (id, email) VALUES (?, ?)");
        $stmt->execute([$userId, $email]);
    }

    // Generate secure token
    $rawToken = bin2hex(random_bytes(32));
    $hashedToken = hash('sha256', $rawToken);
    
    // Set 15 minute expiration
    $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // Save hash to DB
    $stmt = $pdo->prepare("UPDATE direction_users SET magic_link_hash = ?, token_expires_at = ? WHERE id = ?");
    $stmt->execute([$hashedToken, $expires, $userId]);

    // Send email using native PHP mail
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $domainName = $_SERVER['HTTP_HOST'];
    // In some local/dev setups, we might be in a subfolder. Let's build the base URL intelligently:
    $baseURL = $protocol . $domainName . '/tug-of-war'; 
    $magicLinkUrl = $baseURL . "/authenticate.php?email=" . urlencode($email) . "&token=" . $rawToken;

    $subject = "Your Login Link for Tug of War";
    $message = "Hello,\n\nClick the link below to log in to your Tug of War dashboard:\n\n" . $magicLinkUrl . "\n\nThis link will expire in 15 minutes.\n\nThanks,\nThe Tug of War Team";
    $headers = "From: noreply@" . $domainName . "\r\n";
    $headers .= "Reply-To: noreply@" . $domainName . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    if (mail($email, $subject, $message, $headers)) {
        echo json_encode(['success' => true]);
    } else {
        // Fallback for local testing if mail fails
        error_log("Failed to send mail. Magic link is: " . $magicLinkUrl);
        echo json_encode(['success' => false, 'error' => 'Failed to send email.']);
    }

} catch (PDOException $e) {
    error_log("Magic link error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'A database error occurred.']);
}
?>
