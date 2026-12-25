<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$projectId = filter_input(INPUT_POST, 'project_id', FILTER_SANITIZE_STRING);

if (!$projectId) {
    echo json_encode(['success' => false, 'error' => 'Project ID is required.']);
    exit;
}

try {
    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM direction_projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$projectId, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Project not found or access denied.']);
        exit;
    }

    // Delete project (cascades to waves, questions, respondents, etc.)
    $stmt = $pdo->prepare("DELETE FROM direction_projects WHERE id = ?");
    $stmt->execute([$projectId]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
