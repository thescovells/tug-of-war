<?php
/**
 * Synthetic Data Generator for Direction
 * Populate a wave with random respondent data for testing.
 */
require_once 'config.php';

// Security: Require active session
if (!isset($_SESSION['user_id'])) {
    die("Unauthorized: Please log in to your dashboard first.");
}

$userId = $_SESSION['user_id'];
$waveId = trim((string)($_GET['wave_id'] ?? ''));
$count = filter_input(INPUT_GET, 'count', FILTER_VALIDATE_INT) ?: 15;

if (!$waveId) {
    die("Error: Missing wave_id parameter.");
}

try {
    // 1. Validate Wave & Ownership
    $stmt = $pdo->prepare("
        SELECT w.id, w.name, w.project_id, p.name as project_name 
        FROM direction_waves w
        JOIN direction_projects p ON w.project_id = p.id
        WHERE w.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$waveId, $userId]);
    $wave = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$wave) {
        die("Error: Wave not found or you don't have permission to edit this project.");
    }

    // 2. Fetch Questions
    // Profiles
    $stmtProf = $pdo->prepare("SELECT id, options_json, is_required FROM direction_questions_profile WHERE project_id = ?");
    $stmtProf->execute([$wave['project_id']]);
    $profiles = $stmtProf->fetchAll(PDO::FETCH_ASSOC);
    foreach ($profiles as &$p) {
        $p['options'] = json_decode($p['options_json'], true);
    }

    // Ratings
    $stmtRate = $pdo->prepare("SELECT id, include_certainty FROM direction_questions_rating WHERE project_id = ?");
    $stmtRate->execute([$wave['project_id']]);
    $ratings = $stmtRate->fetchAll(PDO::FETCH_ASSOC);

    if (empty($profiles) && empty($ratings)) {
        die("Error: No questions found for this project. Build the survey first.");
    }

    echo "<h1>Generating Synthetic Data</h1>";
    echo "<p>Project: <strong>" . htmlspecialchars($wave['project_name']) . "</strong></p>";
    echo "<p>Wave: <strong>" . htmlspecialchars($wave['name']) . "</strong></p>";
    echo "<hr>";

    $pdo->beginTransaction();

    for ($i = 1; $i <= $count; $i++) {
        $respondentId = get_uuid();
        
        // Insert Respondent
        $stmtResp = $pdo->prepare("INSERT INTO direction_respondents (id, wave_id) VALUES (?, ?)");
        $stmtResp->execute([$respondentId, $waveId]);

        // Random Profiles
        foreach ($profiles as $p) {
            if (!empty($p['options'])) {
                $randomOption = $p['options'][array_rand($p['options'])];
                $stmtAnsProf = $pdo->prepare("INSERT INTO direction_answers_profile (id, respondent_id, question_profile_id, selected_option) VALUES (?, ?, ?, ?)");
                $stmtAnsProf->execute([get_uuid(), $respondentId, $p['id'], $randomOption]);
            }
        }

        // Random Ratings
        foreach ($ratings as $r) {
            $score = rand(-2, 2);
            $certainty = $r['include_certainty'] ? rand(1, 3) : null;
            
            $stmtAnsRate = $pdo->prepare("INSERT INTO direction_answers_rating (id, respondent_id, question_rating_id, score_value, certainty_weight) VALUES (?, ?, ?, ?, ?)");
            $stmtAnsRate->execute([get_uuid(), $respondentId, $r['id'], $score, $certainty]);
        }

        if ($i % 5 == 0) echo "Created $i respondents...<br>";
    }

    $pdo->commit();

    echo "<hr>";
    echo "<h3>Success!</h3>";
    echo "<p>Successfully generated <strong>" . $count . "</strong> synthetic responses.</p>";
    echo "<p><a href='results.php?project_id=" . urlencode($wave['project_id']) . "'>&larr; View Results Dashboard</a></p>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Database Error: " . $e->getMessage());
}
