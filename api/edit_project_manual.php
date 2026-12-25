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
$projectId = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);

if (!$projectId) {
    echo json_encode(['success' => false, 'error' => 'Project ID missing']);
    exit;
}

$name = filter_var($payload['name'] ?? '', FILTER_SANITIZE_STRING);
$desc = filter_var($payload['description'] ?? '', FILTER_SANITIZE_STRING) ?: null;
$randomize = isset($payload['randomize_rating']) && $payload['randomize_rating'] ? 1 : 0;

$stmtCheck = $pdo->prepare("SELECT id FROM direction_projects WHERE id = ? AND user_id = ?");
$stmtCheck->execute([$projectId, $userId]);
if (!$stmtCheck->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Project not found or unauthorized']);
    exit;
}

$stmtWaves = $pdo->prepare("SELECT COUNT(*) FROM direction_waves WHERE project_id = ? AND status IN ('active', 'closed')");
$stmtWaves->execute([$projectId]);
if ($stmtWaves->fetchColumn() > 0) {
    echo json_encode(['success' => false, 'error' => 'Editing locked: Active or closed waves exist']);
    exit;
}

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

    // Update project
    $stmt = $pdo->prepare("UPDATE direction_projects SET name = ?, description = ?, randomize_rating_questions = ? WHERE id = ?");
    $stmt->execute([$name, $desc, $randomize, $projectId]);

    // Nuclear wipe of draft schema 
    // (Safe because of the active/closed safeguard above. We delete manually or rely on cascading if we deleted the project, but we update the project here.)
    $pdo->prepare("DELETE FROM direction_matrices WHERE project_id = ?")->execute([$projectId]);
    $pdo->prepare("DELETE FROM direction_questions_profile WHERE project_id = ?")->execute([$projectId]);
    $pdo->prepare("DELETE FROM direction_questions_rating WHERE project_id = ?")->execute([$projectId]);

    // Wipe any test respondents from draft waves to prevent orphaned counts and legacy answer data from previewing
    $pdo->prepare("DELETE FROM direction_respondents WHERE wave_id IN (SELECT id FROM direction_waves WHERE project_id = ? AND status = 'draft')")->execute([$projectId]);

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
