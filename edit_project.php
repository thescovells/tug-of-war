<?php
require_once 'config.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$projectId = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
if (!$projectId) {
    die("Project ID not provided.");
}

// Fetch project
$stmtProj = $pdo->prepare("SELECT * FROM direction_projects WHERE id = ? AND user_id = ?");
$stmtProj->execute([$projectId, $_SESSION['user_id']]);
$project = $stmtProj->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Project not found or access denied.");
}

// Check waves status - lock out if any wave is active or closed
$stmtWaves = $pdo->prepare("SELECT COUNT(*) FROM direction_waves WHERE project_id = ? AND status IN ('active', 'closed')");
$stmtWaves->execute([$projectId]);
$liveWaves = $stmtWaves->fetchColumn();
$isLocked = ($liveWaves > 0);

// Fetch profiles
$stmtProf = $pdo->prepare("SELECT * FROM direction_questions_profile WHERE project_id = ?");
$stmtProf->execute([$projectId]);
$profiles = $stmtProf->fetchAll(PDO::FETCH_ASSOC);
foreach($profiles as &$p) {
    $p['options_arr'] = json_decode($p['options_json'], true);
}

// Fetch ratings
$stmtRate = $pdo->prepare("SELECT * FROM direction_questions_rating WHERE project_id = ?");
$stmtRate->execute([$projectId]);
$ratings = $stmtRate->fetchAll(PDO::FETCH_ASSOC);

// Fetch matrices
$stmtMat = $pdo->prepare("SELECT * FROM direction_matrices WHERE project_id = ?");
$stmtMat->execute([$projectId]);
$matrices = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

$exportData = [
    'project' => $project,
    'profiles' => $profiles,
    'ratings' => $ratings,
    'matrices' => $matrices
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tug of War - Edit Project</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen pb-20">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-gray-500 hover:text-gray-700 mr-4">
                        &larr; Back to Dashboard
                    </a>
                    <h1 class="text-xl font-bold text-gray-800">Edit Project Schema</h1>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($isLocked): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                <h3 class="text-lg font-bold text-red-800">Editing Locked</h3>
                <p class="text-sm text-red-700 mt-1">This project has surveys that are actively collecting responses (or are already closed). To prevent data corruption and broken matrix mappings, the underlying schema cannot be edited.</p>
            </div>
        <?php else: ?>
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 flex justify-between items-center rounded-r">
            <p class="text-sm text-blue-700">Need help understanding what to put in these fields?</p>
            <a href="builder_guide.php" target="_blank" class="text-sm font-bold text-blue-800 hover:text-blue-900 underline">Read the Builder Guide</a>
        </div>
        <?php endif; ?>

        <form id="projectBuilderForm" class="space-y-8 <?php echo $isLocked ? 'pointer-events-none opacity-60' : ''; ?>">
            
            <!-- Project Details -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h2 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Project Details</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Project Name <span class="text-red-500">*</span></label>
                        <input type="text" id="proj_name" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea id="proj_desc" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    <div class="flex items-center pt-2">
                        <input type="checkbox" id="proj_randomize" checked class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <label class="ml-2 block text-sm text-gray-900">Randomize Rating Questions</label>
                    </div>
                </div>
            </div>

            <!-- Profile Questions -->
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h2 class="text-lg font-bold text-gray-800">Profiling Questions</h2>
                    <button type="button" onclick="addProfileRow()" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1 rounded border shadow-sm">+ Add Profile Question</button>
                </div>
                <div id="profile_container" class="space-y-3">
                    <!-- Dynamic Rows Here -->
                </div>
            </div>

            <!-- Rating Questions -->
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h2 class="text-lg font-bold text-gray-800">Rating Questions</h2>
                    <button type="button" onclick="addRatingRow()" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1 rounded border shadow-sm">+ Add Rating Question</button>
                </div>
                <div id="rating_container" class="space-y-3">
                    <!-- Dynamic Rows Here -->
                </div>
            </div>

            <!-- Matrices -->
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h2 class="text-lg font-bold text-gray-800">Matrices</h2>
                    <button type="button" onclick="addMatrixRow()" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1 rounded border shadow-sm">+ Add Matrix</button>
                </div>
                <p class="text-sm text-gray-500 mb-4">You must map the X and Y axes to the Short IDs of the Rating Questions defined above.</p>
                <div id="matrix_container" class="space-y-4">
                    <!-- Dynamic Rows Here -->
                </div>
            </div>

            <!-- Submit -->
            <div class="flex justify-end pt-4 space-x-4">
                <div id="formError" class="text-red-600 self-center hidden"></div>
                <button type="submit" id="submitBtn" class="bg-indigo-600 text-white px-6 py-3 rounded shadow hover:bg-indigo-700 transition flex items-center font-bold">
                    <span id="submitText">Save Schema Changes</span>
                    <svg id="submitSpinner" class="animate-spin ml-2 h-5 w-5 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Templates -->
    <template id="tpl_profile">
        <div class="flex items-start space-x-2 bg-gray-50 p-3 rounded border border-gray-200 profile-row relative">
            <div class="w-1/4">
                <label class="block text-xs font-medium text-gray-500 mb-1">Short ID *</label>
                <input type="text" placeholder="e.g. Q_DEPT" required class="prof-id block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500" data-edited="false" oninput="this.dataset.edited='true'">
            </div>
            <div class="w-2/4">
                <label class="block text-xs font-medium text-gray-500 mb-1">Question Text *</label>
                <input type="text" placeholder="What is your department?" required class="prof-q block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500" oninput="autoGenProfileId(this)">
            </div>
            <div class="w-1/4 pr-8">
                <label class="block text-xs font-medium text-gray-500 mb-1">Options (Pipe | separated) *</label>
                <input type="text" placeholder="Sales|Marketing|IT" required class="prof-opt block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="button" onclick="this.closest('.profile-row').remove()" class="absolute top-4 right-2 text-red-500 hover:text-red-700">&times;</button>
        </div>
    </template>

    <template id="tpl_rating">
        <div class="bg-gray-50 p-3 rounded border border-gray-200 rating-row relative flex flex-col space-y-3">
            <div class="flex items-start space-x-2">
                <div class="w-1/5">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Short ID *</label>
                    <input type="text" placeholder="e.g. R_AGIL" required class="rate-id block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500" data-edited="false" oninput="this.dataset.edited='true'; updateMatrixOptions()">
                </div>
                <div class="w-4/5 pr-8">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Question Text *</label>
                    <input type="text" placeholder="How is our release cycle?" required class="rate-q block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500" oninput="autoGenRatingId(this)">
                </div>
            </div>
            <div class="flex items-start space-x-2 relative">
                <div class="w-1/2">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Left Label *</label>
                    <input type="text" placeholder="Rigid Process" required class="rate-left block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="w-1/2 pr-20">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Right Label *</label>
                    <input type="text" placeholder="Agile & Flexible" required class="rate-right block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="absolute bottom-2 right-8 flex items-center group relative cursor-help">
                    <input type="checkbox" class="rate-cert h-3 w-3 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer">
                    <label class="ml-1 text-[10px] text-gray-500 flex items-center cursor-pointer">
                        Certainty
                        <span class="ml-1 bg-gray-200 text-gray-500 rounded-full h-3 w-3 flex items-center justify-center text-[8px] font-bold">?</span>
                    </label>
                    <!-- Tooltip -->
                    <div class="absolute bottom-full right-0 mb-2 w-48 bg-gray-800 text-white text-xs rounded p-2 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-10 shadow-lg">
                        If checked, respondents will be asked how certain they are of this specific rating.
                        <svg class="absolute text-gray-800 h-2 w-2 left-auto right-4 top-full" x="0px" y="0px" viewBox="0 0 255 255" xml:space="preserve"><polygon class="fill-current" points="0,0 127.5,127.5 255,0"/></svg>
                    </div>
                </div>
            </div>
            <button type="button" onclick="this.closest('.rating-row').remove(); updateMatrixOptions();" class="absolute top-4 right-2 text-red-500 hover:text-red-700">&times;</button>
        </div>
    </template>

    <template id="tpl_matrix">
        <div class="bg-gray-50 p-4 rounded border border-gray-200 matrix-row relative">
            <button type="button" onclick="this.closest('.matrix-row').remove()" class="absolute top-2 right-2 text-red-500 hover:text-red-700 font-bold">&times;</button>
            <div class="grid grid-cols-3 gap-4 mb-3">
                <div class="col-span-1">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Matrix Name *</label>
                    <input type="text" placeholder="e.g. Agility Matrix" required class="mat-name block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <!-- Description -->
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Description (Optional)</label>
                    <input type="text" placeholder="Short explanation of this map" class="mat-desc block w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-3">
                <div>
                    <label class="block text-xs font-medium text-blue-700 mb-1">X-Axis Mapping *</label>
                    <select required class="mat-x w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Select Rating ID --</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-blue-700 mb-1">Y-Axis Mapping *</label>
                    <select required class="mat-y w-full border-gray-300 rounded shadow-sm border p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Select Rating ID --</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-4 gap-2 border-t pt-3 mt-3">
                <div>
                    <label class="block text-[10px] font-medium text-gray-500 uppercase">Top Left Quad</label>
                    <input type="text" value="Top Left" required class="mat-qtl block w-full border-gray-300 rounded border p-1 text-xs focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-gray-500 uppercase">Top Right Quad</label>
                    <input type="text" value="Top Right" required class="mat-qtr block w-full border-gray-300 rounded border p-1 text-xs focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-gray-500 uppercase">Bottom Left Quad</label>
                    <input type="text" value="Bottom Left" required class="mat-qbl block w-full border-gray-300 rounded border p-1 text-xs focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-gray-500 uppercase">Bottom Right Quad</label>
                    <input type="text" value="Bottom Right" required class="mat-qbr block w-full border-gray-300 rounded border p-1 text-xs focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>
    </template>

    <script>
        function makeShortId(prefix, text) {
            if (!text) return '';
            let cleaned = text.toLowerCase()
                .replace(/\b(what|is|your|are|you|the|a|an|and|in|to|of|for|with|on|at|by|from)\b/g, '')
                .replace(/[^a-zA-Z0-9]/g, '_')
                .replace(/_+/g, '_')
                .toUpperCase()
                .replace(/^_|_$/g, '');
            
            if (cleaned.length > 12) cleaned = cleaned.substring(0, 12);
            cleaned = cleaned.replace(/_$/, ''); // remove trailing underscore if cut
            
            return prefix + cleaned;
        }

        function autoGenProfileId(input) {
            const row = input.closest('.profile-row');
            const idInput = row.querySelector('.prof-id');
            if (idInput.dataset.edited === 'false') {
                idInput.value = makeShortId('Q_', input.value);
            }
        }

        function autoGenRatingId(input) {
            const row = input.closest('.rating-row');
            const idInput = row.querySelector('.rate-id');
            if (idInput.dataset.edited === 'false') {
                const text = row.querySelector('.rate-q').value;
                idInput.value = makeShortId('R_', text);
                updateMatrixOptions();
            }
        }

        function addProfileRow() {
            const tpl = document.getElementById('tpl_profile');
            const clone = tpl.content.cloneNode(true);
            document.getElementById('profile_container').appendChild(clone);
        }

        function addRatingRow() {
            const tpl = document.getElementById('tpl_rating');
            const clone = tpl.content.cloneNode(true);
            document.getElementById('rating_container').appendChild(clone);
        }

        function addMatrixRow() {
            const tpl = document.getElementById('tpl_matrix');
            const clone = tpl.content.cloneNode(true);
            document.getElementById('matrix_container').appendChild(clone);
            updateMatrixOptions();
        }

        function updateMatrixOptions() {
            // Get all current rating IDs
            const ratingIds = Array.from(document.querySelectorAll('.rate-id'))
                                .map(input => input.value.trim())
                                .filter(val => val !== '');
            
            // Update all matrix selects
            const selects = document.querySelectorAll('.mat-x, .mat-y');
            selects.forEach(select => {
                const currentVal = select.value;
                select.innerHTML = '<option value="">-- Select Rating ID --</option>';
                ratingIds.forEach(id => {
                    const opt = document.createElement('option');
                    opt.value = id;
                    opt.textContent = id;
                    if (id === currentVal) opt.selected = true;
                    select.appendChild(opt);
                });
            });
        }

        const existingData = <?php echo json_encode($exportData); ?>;
        
        document.getElementById('proj_name').value = existingData.project.name;
        document.getElementById('proj_desc').value = existingData.project.description || '';
        document.getElementById('proj_randomize').checked = existingData.project.randomize_rating_questions == '1';

        // Load profiles
        existingData.profiles.forEach(p => {
            addProfileRow();
            const row = document.querySelectorAll('.profile-row')[document.querySelectorAll('.profile-row').length - 1];
            row.querySelector('.prof-id').value = p.short_id;
            row.querySelector('.prof-q').value = p.question_text;
            row.querySelector('.prof-opt').value = p.options_arr.join('|');
            row.querySelector('.prof-id').dataset.edited = 'true';
        });

        // Load ratings
        existingData.ratings.forEach(r => {
            addRatingRow();
            const row = document.querySelectorAll('.rating-row')[document.querySelectorAll('.rating-row').length - 1];
            row.querySelector('.rate-id').value = r.short_id;
            row.querySelector('.rate-q').value = r.question_text;
            row.querySelector('.rate-left').value = r.left_label;
            row.querySelector('.rate-right').value = r.right_label;
            row.querySelector('.rate-cert').checked = r.include_certainty == '1';
            row.querySelector('.rate-id').dataset.edited = 'true';
        });

        // Load matrices
        existingData.matrices.forEach(m => {
            const tempValX = existingData.ratings.find(r => r.id === m.x_question_id)?.short_id || '';
            const tempValY = existingData.ratings.find(r => r.id === m.y_question_id)?.short_id || '';
            
            addMatrixRow();
            const row = document.querySelectorAll('.matrix-row')[document.querySelectorAll('.matrix-row').length - 1];
            row.querySelector('.mat-name').value = m.name;
            row.querySelector('.mat-desc').value = m.description || '';
            row.querySelector('.mat-qtl').value = m.quad_tl_name;
            row.querySelector('.mat-qtr').value = m.quad_tr_name;
            row.querySelector('.mat-qbl').value = m.quad_bl_name;
            row.querySelector('.mat-qbr').value = m.quad_br_name;
            
            // Setting select values after they are populated
            updateMatrixOptions();
            row.querySelector('.mat-x').value = tempValX;
            row.querySelector('.mat-y').value = tempValY;
        });

        if(existingData.profiles.length === 0) addProfileRow();
        if(existingData.ratings.length === 0) addRatingRow();
        if(existingData.matrices.length === 0) addMatrixRow();

        document.getElementById('projectBuilderForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const spinner = document.getElementById('submitSpinner');
            const text = document.getElementById('submitText');
            const errorDiv = document.getElementById('formError');

            btn.disabled = true;
            spinner.classList.remove('hidden');
            text.innerText = 'Building...';
            errorDiv.classList.add('hidden');

            const payload = {
                name: document.getElementById('proj_name').value.trim(),
                description: document.getElementById('proj_desc').value.trim(),
                randomize_rating: document.getElementById('proj_randomize').checked,
                profiles: [],
                ratings: [],
                matrices: []
            };

            document.querySelectorAll('.profile-row').forEach(row => {
                payload.profiles.push({
                    id: row.querySelector('.prof-id').value.trim(),
                    question: row.querySelector('.prof-q').value.trim(),
                    options: row.querySelector('.prof-opt').value.trim()
                });
            });

            document.querySelectorAll('.rating-row').forEach(row => {
                payload.ratings.push({
                    id: row.querySelector('.rate-id').value.trim(),
                    question: row.querySelector('.rate-q').value.trim(),
                    left_label: row.querySelector('.rate-left').value.trim(),
                    right_label: row.querySelector('.rate-right').value.trim(),
                    include_certainty: row.querySelector('.rate-cert').checked
                });
            });

            document.querySelectorAll('.matrix-row').forEach(row => {
                payload.matrices.push({
                    name: row.querySelector('.mat-name').value.trim(),
                    desc: row.querySelector('.mat-desc').value.trim(),
                    x_id: row.querySelector('.mat-x').value,
                    y_id: row.querySelector('.mat-y').value,
                    q_tl: row.querySelector('.mat-qtl').value.trim(),
                    q_tr: row.querySelector('.mat-qtr').value.trim(),
                    q_bl: row.querySelector('.mat-qbl').value.trim(),
                    q_br: row.querySelector('.mat-qbr').value.trim()
                });
            });

            try {
                const response = await fetch('api/edit_project_manual.php?id=<?php echo $projectId; ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                
                if (data.success) {
                    window.location.href = 'project.php?id=<?php echo $projectId; ?>';
                } else {
                    errorDiv.innerText = data.error || 'Failed to edit project.';
                    errorDiv.classList.remove('hidden');
                }
            } catch (err) {
                errorDiv.innerText = 'A network error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                spinner.classList.add('hidden');
                text.innerText = 'Save Schema Changes';
            }
        });
    </script>
</body>
</html>
