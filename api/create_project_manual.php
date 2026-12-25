<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!$payload) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$userId = $_SESSION['user_id'];
$name = filter_var($payload['name'] ?? '', FILTER_SANITIZE_STRING);
$desc = filter_var($payload['description'] ?? '', FILTER_SANITIZE_STRING) ?: null;
$randomize = isset($payload['randomize_rating']) && $payload['randomize_rating'] ? 1 : 0;

if (!$name) {
    echo json_encode(['success' => false, 'error' => 'Project name is required.']);
    exit;
}

$profiles = $payload['profiles'] ?? [];
$ratings = $payload['ratings'] ?? [];
$matrices = $payload['matrices'] ?? [];

if (empty($profiles) || empty($ratings) || empty($matrices)) {
    echo json_encode(['success' => false, 'error' => 'You must provide at least one Profile question, one Rating question, and one Matrix.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $projectId = get_uuid();
    $stmt = $pdo->prepare("INSERT INTO direction_projects (id, user_id, name, description, randomize_rating_questions) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$projectId, $userId, $name, $desc, $randomize]);

    $ratingIdMap = [];

    // 1. Profiles
    $stmtProf = $pdo->prepare("INSERT INTO direction_questions_profile (id, project_id, short_id, question_text, options_json) VALUES (?, ?, ?, ?, ?)");
    foreach ($profiles as $p) {
        if (empty($p['id']) || empty($p['question']) || empty($p['options'])) {
            throw new Exception("Profile Question missing ID, question, or options.");
        }
        $optionsArray = explode('|', $p['options']);
        $stmtProf->execute([
            get_uuid(), 
            $projectId, 
            trim($p['id']), 
            trim($p['question']), 
            json_encode(array_map('trim', $optionsArray))
        ]);
    }

    // 2. Ratings
    $stmtRating = $pdo->prepare("INSERT INTO direction_questions_rating (id, project_id, short_id, question_text, left_label, right_label, include_certainty) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($ratings as $r) {
        if (empty($r['id']) || empty($r['question']) || empty($r['left_label']) || empty($r['right_label'])) {
            throw new Exception("Rating Question missing ID, question text, left label, or right label.");
        }
        $rId = get_uuid();
        $shortId = trim($r['id']);
        $includeCert = (isset($r['include_certainty']) && $r['include_certainty']) ? 1 : 0;
        
        $stmtRating->execute([$rId, $projectId, $shortId, trim($r['question']), trim($r['left_label']), trim($r['right_label']), $includeCert]);
        
        $ratingIdMap[$shortId] = $rId;
    }

    // 3. Matrices
    $stmtMat = $pdo->prepare("INSERT INTO direction_matrices (id, project_id, name, description, x_question_id, y_question_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($matrices as $m) {
        if (empty($m['name']) || empty($m['x_id']) || empty($m['y_id'])) {
            throw new Exception("Matrix missing name or axis mappings.");
        }
        
        $x_short = trim($m['x_id']);
        $y_short = trim($m['y_id']);
        
        if (!isset($ratingIdMap[$x_short]) || !isset($ratingIdMap[$y_short])) {
            throw new Exception("Matrix references axis IDs not found in the defined rating questions.");
        }
        
        $stmtMat->execute([
            get_uuid(),
            $projectId,
            trim($m['name']),
            trim($m['desc'] ?? ''),
            $ratingIdMap[$x_short],
            $ratingIdMap[$y_short],
            trim($m['q_tl'] ?? 'Top Left'),
            trim($m['q_tr'] ?? 'Top Right'),
            trim($m['q_bl'] ?? 'Bottom Left'),
            trim($m['q_br'] ?? 'Bottom Right')
        ]);
    }

    // Attempt to automatically create "Wave 1"
    $waveId = get_uuid();
    $slug = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 8);
    $waveName = filter_var($payload['wave_name'] ?? 'Wave 1', FILTER_SANITIZE_STRING);
    $waveDesc = filter_var($payload['wave_desc'] ?? 'Initial baseline rollout', FILTER_SANITIZE_STRING) ?: null;
    
    $stmtWave = $pdo->prepare("INSERT INTO direction_waves (id, project_id, name, description, reference_date, slug, status) VALUES (?, ?, ?, ?, CURDATE(), ?, 'draft')");
    $stmtWave->execute([$waveId, $projectId, $waveName, $waveDesc, $slug]);

    $pdo->commit();
    echo json_encode(['success' => true, 'project_id' => $projectId]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Manual Create error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
