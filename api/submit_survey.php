<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['wave_id']) || empty($input['slug']) || empty($input['answers'])) {
    echo json_encode(['success' => false, 'error' => 'Missing data.']);
    exit;
}

$waveId = $input['wave_id'];
$slug = $input['slug'];
$answers = $input['answers'];

try {
    // Basic wave validation
    $stmt = $pdo->prepare("SELECT status FROM direction_waves WHERE id = ?");
    $stmt->execute([$waveId]);
    $waveStatus = $stmt->fetchColumn();

    if ($waveStatus === 'closed') {
        echo json_encode(['success' => false, 'error' => 'Survey is completely closed.']);
        exit;
    }

    $pdo->beginTransaction();

    $respondentId = get_uuid();
    $stmtResp = $pdo->prepare("INSERT INTO direction_respondents (id, wave_id) VALUES (?, ?)");
    $stmtResp->execute([$respondentId, $waveId]);

    // Insert Ratings
    if (!empty($answers['ratings'])) {
        $stmtRate = $pdo->prepare("INSERT INTO direction_answers_rating (id, respondent_id, question_rating_id, score_value, certainty_weight) VALUES (?, ?, ?, ?, ?)");
        foreach ($answers['ratings'] as $qId => $data) {
            $score = isset($data['score']) ? (int)$data['score'] : 0;
            $certainty = isset($data['certainty']) ? (int)$data['certainty'] : null;
            
            // Bounds check
            if ($score < -2) $score = -2;
            if ($score > 2) $score = 2;
            if ($certainty !== null) {
                if ($certainty < 1) $certainty = 1;
                if ($certainty > 3) $certainty = 3;
            }

            $stmtRate->execute([get_uuid(), $respondentId, $qId, $score, $certainty]);
        }
    }

    // Insert Profiles
    if (!empty($answers['profiles'])) {
        $stmtProf = $pdo->prepare("INSERT INTO direction_answers_profile (id, respondent_id, question_profile_id, selected_option) VALUES (?, ?, ?, ?)");
        foreach ($answers['profiles'] as $qId => $val) {
            if ($val !== '') {
                $stmtProf->execute([get_uuid(), $respondentId, $qId, substr($val, 0, 255)]); // Ensure max length
            }
        }
    }

    $pdo->commit();

    // Drop the completion cookie (expires in 1 year)
    setcookie("wave_{$slug}_completed", "true", [
        'expires' => time() + (86400 * 365),
        'path' => '/tug-of-war/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Survey Submission Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error saving your response.']);
}
?>
