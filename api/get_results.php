<?php
require_once '../config.php';

header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$projectId = filter_input(INPUT_GET, 'project_id', FILTER_SANITIZE_STRING);
$waveId = filter_input(INPUT_GET, 'wave_id', FILTER_SANITIZE_STRING);
$compareWaveId = filter_input(INPUT_GET, 'compare_wave_id', FILTER_SANITIZE_STRING);

if (!$projectId || !$waveId) {
    echo json_encode(['error' => 'Missing project or wave parameters.']); exit;
}

try {
    // Basic permissions check
    $stmt = $pdo->prepare("SELECT id FROM direction_projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$projectId, $_SESSION['user_id']]);
    if (!$stmt->fetchColumn()) {
         echo json_encode(['error' => 'Forbidden']); exit;
    }

    // Profile Filters Processing
    $filtersBase = isset($_GET['filters_base']) ? json_decode($_GET['filters_base'], true) : [];
    $filtersCompare = isset($_GET['filters_compare']) ? json_decode($_GET['filters_compare'], true) : [];
    
    // Core function to pull and calculate data for a specific wave
    function getWaveData($wId, $filters, $pdo) {
        // Find respondents
        $respondentQuery = "SELECT id FROM direction_respondents WHERE wave_id = ?";
        $params = [$wId];
        
        // If there are filters, we intersect them
        if (!empty($filters)) {
            foreach ($filters as $qId => $vals) {
                if(empty($vals) || !is_array($vals)) continue;
                
                $placeholders = rtrim(str_repeat('?,', count($vals)), ',');
                $respondentQuery .= " AND id IN (SELECT respondent_id FROM direction_answers_profile WHERE question_profile_id = ? AND selected_option IN ($placeholders))";
                $params[] = $qId;
                foreach($vals as $v) {
                    $params[] = $v;
                }
            }
        }
        
        $stmtResp = $pdo->prepare($respondentQuery);
        $stmtResp->execute($params);
        $respondents = $stmtResp->fetchAll(PDO::FETCH_COLUMN);
        
        $count = count($respondents);
        if ($count < 3) {
            return ['insufficient_data' => true, 'count' => $count];
        }

        $rIn = implode(',', array_fill(0, count($respondents), '?'));

        // Fetch Rating Answers for this cohort
        $stmtRatings = $pdo->prepare("
            SELECT question_rating_id as q_id, score_value, certainty_weight 
            FROM direction_answers_rating 
            WHERE respondent_id IN ($rIn)
        ");
        $stmtRatings->execute($respondents);
        $rawScores = $stmtRatings->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach($rawScores as $r) {
            $grouped[$r['q_id']][] = $r;
        }

        $calc = [];
        foreach ($grouped as $qId => $scores) {
            $n = count($scores);
            $sum = 0;
            $sumW = 0;
            $sumScoreTimesW = 0;
            
            foreach($scores as $s) {
                $sum += $s['score_value'];
                $cw = $s['certainty_weight'] ?: 1; // Default to 1 if no epistemic weighting applied
                $sumW += $cw;
                $sumScoreTimesW += ($s['score_value'] * $cw);
            }
            
            $mean = $sum / $n;
            $weighted_mean = $sumW > 0 ? ($sumScoreTimesW / $sumW) : $mean;
            
            // Standard Deviation
            $sumSqDiff = 0;
            foreach($scores as $s) {
                $sumSqDiff += pow($s['score_value'] - $mean, 2);
            }
            $variance = $n > 1 ? ($sumSqDiff / ($n - 1)) : 0;
            $sd = sqrt($variance);
            
            // Consensus Score
            $consensus = max(0, (1 - ($sd / 2.0)) * 100);

            $calc[$qId] = [
                'n' => $n,
                'mean' => round($mean, 2),
                'weighted_mean' => round($weighted_mean, 2),
                'standard_deviation' => round($sd, 2),
                'consensus_score' => round($consensus, 1),
                'raw' => $scores // For scatter plotting on the Matrix
            ];
        }

        // Return Matrix Scatter Plot Pairings
        $scatterPairings = [];
        // Group raw scores securely by respondent id
        $stmtRespScores = $pdo->prepare("
            SELECT respondent_id, question_rating_id, score_value 
            FROM direction_answers_rating 
            WHERE respondent_id IN ($rIn)
        ");
        $stmtRespScores->execute($respondents);
        $sc = $stmtRespScores->fetchAll(PDO::FETCH_ASSOC);
        $respMap = [];
        foreach($sc as $row) {
            $respMap[$row['respondent_id']][$row['question_rating_id']] = $row['score_value'];
        }

        return [
            'insufficient_data' => false,
            'count' => $count,
            'stats' => $calc,
            'respondent_map' => $respMap
        ];
    }

    $currentData = getWaveData($waveId, $filtersBase, $pdo);
    
    $response = ['current' => $currentData];
    
    // If longitudinal or segment comparing
    if ($compareWaveId) {
        $prevData = getWaveData($compareWaveId, $filtersCompare, $pdo);
        if (!$prevData['insufficient_data'] && !$currentData['insufficient_data']) {
            // Calculate Delphi Shift
            foreach($currentData['stats'] as $qId => $cd) {
                if (isset($prevData['stats'][$qId])) {
                    $shift = $cd['standard_deviation'] - $prevData['stats'][$qId]['standard_deviation'];
                    $currentData['stats'][$qId]['delphi_shift'] = round($shift, 2);
                }
            }
            $response['current'] = $currentData; // Updated with shift
        }
        $response['previous'] = $prevData;
    }

    // Return the structural definitions required to render
    $stmtQ = $pdo->query("SELECT id, short_id, question_text, left_label, right_label FROM direction_questions_rating WHERE project_id = '$projectId'");
    $response['question_dictionary'] = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

    $stmtM = $pdo->query("SELECT id, name, description, x_question_id, y_question_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name FROM direction_matrices WHERE project_id = '$projectId'");
    $response['matrices_dictionary'] = $stmtM->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($response);

} catch (PDOException $e) {
    error_log("Results aggregation error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error generating results.']);
}
?>
