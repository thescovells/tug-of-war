<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$projectId = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
if (!$projectId) {
    die("Project ID not provided.");
}

// Fetch project & ensure tenant isolation
$stmt = $pdo->prepare("SELECT * FROM direction_projects WHERE id = ? AND user_id = ?");
$stmt->execute([$projectId, $_SESSION['user_id']]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Project not found or you do not have permission to view it.");
}

// Fetch all waves with respondent counts
$stmtWaves = $pdo->prepare("
    SELECT w.*, 
           (SELECT COUNT(r.id) FROM direction_respondents r WHERE r.wave_id = w.id) as respondent_count 
    FROM direction_waves w 
    WHERE w.project_id = ? 
    ORDER BY w.created_at DESC
");
$stmtWaves->execute([$projectId]);
$waves = $stmtWaves->fetchAll(PDO::FETCH_ASSOC);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();
    if ($_POST['action'] === 'create_wave') {
        $name = filter_input(INPUT_POST, 'wave_name', FILTER_SANITIZE_STRING);
        // previous_wave_id is no longer set at creation
        
        if ($name) {
            $slug = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 8);
            $wId = get_uuid();
            $stmtCreate = $pdo->prepare("INSERT INTO direction_waves (id, project_id, previous_wave_id, name, reference_date, slug, status) VALUES (?, ?, NULL, ?, CURDATE(), ?, 'active')");
            $stmtCreate->execute([$wId, $projectId, $name, $slug]);
            header("Location: project.php?id=" . urlencode($projectId));
            exit;
        }
    } elseif ($_POST['action'] === 'publish_wave') {
        $waveIdToPublish = filter_input(INPUT_POST, 'wave_id', FILTER_SANITIZE_STRING);
        if ($waveIdToPublish) {
            $stmtPub = $pdo->prepare("UPDATE direction_waves SET status = 'active' WHERE id = ? AND project_id = ?");
            $stmtPub->execute([$waveIdToPublish, $projectId]);
            header("Location: project.php?id=" . urlencode($projectId));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - Tug of War</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => alert('Link copied to clipboard!'));
        }
    </script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-blue-600 hover:text-blue-800 font-medium mr-4">&larr; Back</a>
                    <h1 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($project['name']); ?></h1>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white p-6 rounded-lg shadow mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Project Details</h2>
            <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($project['description']); ?></p>
            <div class="mt-4 flex space-x-4">
                <a href="results.php?project_id=<?php echo urlencode($projectId); ?>" class="bg-indigo-600 text-white px-6 py-2 rounded shadow hover:bg-indigo-700 transition">View Dashboard (Latest Wave)</a>
            </div>
        </div>

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Survey Waves</h2>
            <button onclick="document.getElementById('newWaveModal').classList.remove('hidden')" class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700 transition">
                + New Wave
            </button>
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-md">
            <ul class="divide-y divide-gray-200">
                <?php foreach ($waves as $wave): 
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                    $shareLink = $protocol . $_SERVER['HTTP_HOST'] . "/tug-of-war/survey.php?slug=" . $wave['slug'];
                ?>
                <li class="px-6 py-6 hover:bg-gray-50">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($wave['name']); ?></h3>
                            <div class="mt-1 flex items-center space-x-4 text-sm text-gray-500">
                                <span>Status: <strong class="<?php echo $wave['status'] === 'active' ? 'text-green-600' : ''; ?>"><?php echo ucfirst($wave['status']); ?></strong></span>
                                <span>Respondents: <strong><?php echo $wave['respondent_count']; ?></strong></span>
                            </div>
                        </div>
                        <div class="flex space-x-3 items-center">
                            <?php if ($wave['status'] === 'draft'): ?>
                            <form method="POST" class="inline m-0">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="publish_wave">
                                <input type="hidden" name="wave_id" value="<?php echo htmlspecialchars($wave['id']); ?>">
                                <button type="submit" class="flex items-center text-sm bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 font-bold transition shadow-sm mr-2 select-none">
                                    &#9654; Launch Survey
                                </button>
                            </form>
                            <?php endif; ?>
                            <a href="generate_test_data.php?wave_id=<?php echo urlencode($wave['id']); ?>&count=15" target="_blank" class="flex items-center text-sm bg-indigo-50 text-indigo-700 px-3 py-2 border border-indigo-100 rounded-md hover:bg-indigo-100 transition h-full" title="Fill this wave with 15 synthetic responses for testing">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 1.1.9 2 2 2h12a2 2 0 002-2V7M4 7c0 1.1.9 2 2 2h12a2 2 0 002-2M4 7a2 2 0 012-2h12a2 2 0 012 2m-2 5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                Generate Test Data
                            </a>
                            <button onclick="copyToClipboard('<?php echo htmlspecialchars($shareLink); ?>')" class="flex items-center text-sm bg-gray-100 px-3 py-2 border rounded-md hover:bg-gray-200 text-gray-700 transition h-full">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                Copy Link
                            </button>
                            <a href="results.php?project_id=<?php echo urlencode($projectId); ?>&wave_id=<?php echo urlencode($wave['id']); ?>" class="flex items-center text-sm bg-blue-50 text-blue-700 px-3 py-2 border border-blue-100 rounded-md hover:bg-blue-100 transition h-full mr-2">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                View Results
                            </a>
                            <!-- Management Menu -->
                            <div class="flex items-center border-l pl-3 ml-1 space-x-1">
                                <button onclick="clearWaveData('<?php echo $wave['id']; ?>', '<?php echo addslashes($wave['name']); ?>')" title="Clear All Data from this Wave" class="p-2 text-gray-400 hover:text-orange-600 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                                <button onclick="deleteWave('<?php echo $wave['id']; ?>', '<?php echo addslashes($wave['name']); ?>')" title="Delete Wave" class="p-2 text-gray-400 hover:text-red-600 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- New Wave Modal -->
    <div id="newWaveModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Create New Survey Wave</h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="create_wave">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Wave Name</label>
                        <input type="text" name="wave_name" placeholder="e.g., Q3 Alignment Check" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="document.getElementById('newWaveModal').classList.add('hidden')" class="px-4 py-2 border rounded text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Create Wave</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    async function clearWaveData(id, name) {
        if (!confirm('Are you absolutely sure you want to CLEAR all response data from "' + name + '"?\n\nThis will permanently delete all respondent data for this specific wave. The wave itself will remain. This action cannot be undone.')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('wave_id', id);
            const response = await fetch('api/clear_wave_data.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) window.location.reload();
            else alert(data.error || 'Failed to clear wave data.');
        } catch (err) { alert('A network error occurred.'); }
    }

    async function deleteWave(id, name) {
        if (!confirm('Are you sure you want to DELETE the wave "' + name + '"?\n\neverything inside it (responses, logic, etc.) will be lost forever. This action cannot be undone.')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('wave_id', id);
            const response = await fetch('api/delete_wave.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) window.location.reload();
            else alert(data.error || 'Failed to delete wave.');
        } catch (err) { alert('A network error occurred.'); }
    }
    </script>
</body>
</html>
