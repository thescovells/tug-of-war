<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$waveId = filter_input(INPUT_POST, 'wave_id', FILTER_SANITIZE_STRING);

if (!$waveId) {
    echo json_encode(['success' => false, 'error' => 'Wave ID is required.']);
    exit;
}

try {
    // Verify ownership via project join
    $stmt = $pdo->prepare("
        SELECT w.id 
        FROM direction_waves w
        JOIN direction_projects p ON w.project_id = p.id
        WHERE w.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$waveId, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Wave not found or access denied.']);
        exit;
    }

    // Delete all respondents for this wave (cascades to answers)
    $stmt = $pdo->prepare("DELETE FROM direction_respondents WHERE wave_id = ?");
    $stmt->execute([$waveId]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
