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

$userId = $_SESSION['user_id'];
$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
$desc = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING) ?: null;
$waveName = filter_input(INPUT_POST, 'wave_name', FILTER_SANITIZE_STRING) ?: 'Wave 1';
$randomize = isset($_POST['randomize_rating']) ? 1 : 0;

if (!$name) {
    echo json_encode(['success' => false, 'error' => 'Project name is required.']);
    exit;
}

// Ensure all 3 CSVs exist
if (!isset($_FILES['csv_profile']) || !isset($_FILES['csv_rating']) || !isset($_FILES['csv_matrix'])) {
    echo json_encode(['success' => false, 'error' => 'All 3 CSV files are required.']);
    exit;
}

// Function to parse CSV safely with diagnostics
function parseCSV($fileParam, $friendlyName) {
    if ($_FILES[$fileParam]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload error on $friendlyName");
    }
    
    $tmpName = $_FILES[$fileParam]['tmp_name'];
    $data = [];
    
    // Read file content to handle BOM
    $content = file_get_contents($tmpName);
    if ($content === false) {
        throw new Exception("Could not read $friendlyName");
    }
    
    // Strip UTF-8 BOM if present
    $bom = pack('H*','EFBBBF');
    $content = preg_replace("/^$bom/", '', $content);
    
    // Use a temporary stream to parse the string
    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $content);
    rewind($handle);
    
    if ($handle !== FALSE) {
        $header = fgetcsv($handle, 4000, ',');
        if (!$header) {
            fclose($handle);
            throw new Exception("Empty or invalid CSV headers in $friendlyName");
        }
        
        // Normalize headers: trim and lowercase
        $header = array_map('trim', array_map('strtolower', $header));
        $expectedCount = count($header);
        $rowCount = 1; // Header is row 1
        
        while (($row = fgetcsv($handle, 4000, ',')) !== FALSE) {
            $rowCount++;
            
            // Skip empty rows (fgetcsv returns [null] for empty lines)
            if (count($row) === 1 && $row[0] === null) continue;
            
            if (count($row) === $expectedCount) {
                // Trim all values and combine
                $row = array_map('trim', $row);
                $data[] = array_combine($header, $row);
            } else {
                $actualCount = count($row);
                fclose($handle);
                throw new Exception("Column mismatch in $friendlyName (Row $rowCount): Expected $expectedCount columns, found $actualCount. Pro tip: ensure fields containing commas are enclosed in \"double quotes\".");
            }
        }
        fclose($handle);
    }
    
    if (empty($data)) {
        throw new Exception("$friendlyName contains no valid data rows.");
    }
    
    return $data;
}

try {
    $profiles = parseCSV('csv_profile', 'Profiles CSV');
    $ratings = parseCSV('csv_rating', 'Ratings CSV');
    $matrices = parseCSV('csv_matrix', 'Matrices CSV');

    $pdo->beginTransaction();

    $projectId = get_uuid();
    $stmt = $pdo->prepare("INSERT INTO direction_projects (id, user_id, name, description, randomize_rating_questions) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$projectId, $userId, $name, $desc, $randomize]);

    // Store mapped internal UUIDs to check for foreign keys inside matrices
    $ratingIdMap = [];

    // 1. Insert Profile Questions
    $stmtProf = $pdo->prepare("INSERT INTO direction_questions_profile (id, project_id, short_id, question_text, options_json) VALUES (?, ?, ?, ?, ?)");
    foreach ($profiles as $p) {
        if (empty($p['id']) || empty($p['question']) || empty($p['options'])) {
            throw new Exception("Profile Question missing 'id', 'question', or 'options'.");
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

    // 2. Insert Rating Questions
    $stmtRating = $pdo->prepare("INSERT INTO direction_questions_rating (id, project_id, short_id, question_text, left_label, right_label, include_certainty) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($ratings as $r) {
        if (empty($r['id']) || empty($r['question']) || empty($r['left_label']) || empty($r['right_label'])) {
            throw new Exception("Rating Question missing 'id', 'question', 'left_label', or 'right_label'.");
        }
        $rId = get_uuid();
        $shortId = trim($r['id']);
        $includeCert = (isset($r['include_certainty']) && strtolower(trim($r['include_certainty'])) === 'true') ? 1 : 0;
        
        $stmtRating->execute([$rId, $projectId, $shortId, trim($r['question']), trim($r['left_label']), trim($r['right_label']), $includeCert]);
        
        $ratingIdMap[$shortId] = $rId;
    }

    // 3. Insert Matrices
    $stmtMat = $pdo->prepare("INSERT INTO direction_matrices (id, project_id, name, description, x_question_id, y_question_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($matrices as $m) {
        if (empty($m['matrix_name']) || empty($m['x_axis_id']) || empty($m['y_axis_id'])) {
            throw new Exception("Matrix missing 'matrix_name', 'x_axis_id', or 'y_axis_id'.");
        }
        
        $x_short = trim($m['x_axis_id']);
        $y_short = trim($m['y_axis_id']);
        
        if (!isset($ratingIdMap[$x_short]) || !isset($ratingIdMap[$y_short])) {
            throw new Exception("Matrix references axis IDs ($x_short, $y_short) not found in the uploaded rating questions.");
        }
        
        $stmtMat->execute([
            get_uuid(),
            $projectId,
            trim($m['matrix_name']),
            trim($m['matrix_desc'] ?? ''),
            $ratingIdMap[$x_short],
            $ratingIdMap[$y_short],
            trim($m['quad_tl'] ?? 'Top Left'),
            trim($m['quad_tr'] ?? 'Top Right'),
            trim($m['quad_bl'] ?? 'Bottom Left'),
            trim($m['quad_br'] ?? 'Bottom Right')
        ]);
    }

    // Automatically create the initial wave
    $waveId = get_uuid();
    $slug = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 8);
    $stmtWave = $pdo->prepare("INSERT INTO direction_waves (id, project_id, name, description, reference_date, slug, status) VALUES (?, ?, ?, 'Initial baseline rollout', CURDATE(), ?, 'draft')");
    $stmtWave->execute([$waveId, $projectId, $waveName, $slug]);

    $pdo->commit();
    echo json_encode(['success' => true, 'project_id' => $projectId]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("CSV Import error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
