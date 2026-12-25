<?php
require_once 'config.php';

$slug = filter_input(INPUT_GET, 'slug', FILTER_SANITIZE_STRING);
if (!$slug) {
    die("Invalid survey link.");
}

// Check if already completed via cookie
if (isset($_COOKIE['wave_' . $slug . '_completed'])) {
    $completed = true;
} else {
    $completed = false;

    // Fetch wave and project
    $stmt = $pdo->prepare("
        SELECT w.id as wave_id, w.status, p.id as project_id, p.name, p.description, p.randomize_rating_questions 
        FROM direction_waves w 
        JOIN direction_projects p ON w.project_id = p.id 
        WHERE w.slug = ?
    ");
    $stmt->execute([$slug]);
    $waveData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$waveData) {
        die("Survey not found.");
    }
    if ($waveData['status'] === 'closed') {
        die("This survey is currently closed.");
    }

    // Fetch profile questions
    $stmtProf = $pdo->prepare("SELECT id, short_id, question_text, options_json, is_required FROM direction_questions_profile WHERE project_id = ?");
    $stmtProf->execute([$waveData['project_id']]);
    $profiles = $stmtProf->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($profiles as &$p) {
        $p['options'] = json_decode($p['options_json'], true);
        unset($p['options_json']);
    }

    // Fetch rating questions
    $stmtRate = $pdo->prepare("SELECT id, short_id, question_text, left_label, right_label, include_certainty FROM direction_questions_rating WHERE project_id = ?");
    $stmtRate->execute([$waveData['project_id']]);
    $ratings = $stmtRate->fetchAll(PDO::FETCH_ASSOC);

    if ($waveData['randomize_rating_questions']) {
        shuffle($ratings); // Fisher-Yates shuffle in PHP
    }

    $jsPayload = [
        'wave_id' => $waveData['wave_id'],
        'profiles' => $profiles,
        'ratings' => $ratings
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tug of War Survey</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .slider-neutral::-webkit-slider-thumb {
            background: #cbd5e1;
        }
        .slider-active::-webkit-slider-thumb {
            background: #3b82f6;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-3xl">
        <h2 class="text-center text-3xl font-extrabold text-gray-900">
            <?php echo $completed ? "Thank You!" : htmlspecialchars($waveData['name']); ?>
            <?php if (!$completed && isset($waveData['status']) && $waveData['status'] === 'draft'): ?>
                <span class="inline-block align-middle ml-2 px-2 py-1 text-xs font-bold text-yellow-800 bg-yellow-100 rounded uppercase tracking-wide">Preview Mode</span>
            <?php endif; ?>
        </h2>
        <?php if (!$completed): ?>
            <p class="mt-2 text-center text-sm text-gray-600"><?php echo htmlspecialchars($waveData['description']); ?></p>
        <?php endif; ?>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-3xl">
        <div class="bg-white py-8 px-4 shadow rounded-lg sm:px-10">
            <?php if ($completed): ?>
                <div class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="mt-2 text-xl font-medium text-gray-900">Your response has been recorded.</h3>
                    <p class="mt-1 text-gray-500">You may now close this window. Your answers remain completely anonymous.</p>
                </div>
            <?php else: ?>
                <div id="survey-app"></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$completed): ?>
    <!-- Initialize Survey Logic -->
    <script>
        const config = <?php echo json_encode($jsPayload); ?>;
        const app = document.getElementById('survey-app');
        
        let answers = {
            ratings: {}, // question_id -> { score: int, certainty: int }
            profiles: {} // question_id -> string
        };

        let currentStep = 1; // 1: Ratings, 2: Profiles

        function renderRatings() {
            let html = `
            <div class="bg-blue-50 p-6 rounded-lg border border-blue-100 mb-10">
                <h3 class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-3">How to use this survey</h3>
                <ul class="text-sm text-blue-900 space-y-2">
                    <li class="flex items-start">
                        <span class="mr-2 mt-1 flex-shrink-0 w-1.5 h-1.5 bg-blue-400 rounded-full"></span>
                        <span><strong>Slide or Click</strong>: Drag the slider towards the perspective you agree with most. If you feel the answer is a perfect <strong>Balance</strong> of the two poles, simply click or tap the center point to activate it.</span>
                    </li>
                    <li class="flex items-start">
                        <span class="mr-2 mt-1 flex-shrink-0 w-1.5 h-1.5 bg-blue-400 rounded-full"></span>
                        <span><strong>Rate Your Certainty</strong>: For some questions, a "Certainty" slider may appear after you select your rating. Use this to indicate how sure you are—from a "Gut Feel" to "Highly Confident."</span>
                    </li>
                    <li class="flex items-start">
                        <span class="mr-2 mt-1 flex-shrink-0 w-1.5 h-1.5 bg-blue-400 rounded-full"></span>
                        <span><strong>Privacy</strong>: Your answers are completely anonymous and aggregated to find organizational alignment.</span>
                    </li>
                </ul>
            </div>
            <div class="space-y-12">`;
            config.ratings.forEach((q, index) => {
                // Default to neutral 0. Score mapping: UI 1-5 maps to Data -2 to +2
                if (!answers.ratings[q.id]) {
                    answers.ratings[q.id] = { score: 0, certainty: q.include_certainty ? 2 : null, touched: false };
                }
                
                html += `
                <div class="border-b pb-8 last:border-0" id="q_wrapper_${q.id}">
                    <h3 class="text-lg font-medium text-gray-900 text-center mb-6">${q.question_text}</h3>
                    <div class="flex justify-between items-end mb-4">
                        <span class="text-sm font-semibold text-gray-600 flex-1 text-right pr-4">${q.left_label}</span>
                        <div class="flex-none w-1/2 px-2">
                             <!-- Mapping standard HTML Range (1 to 5) -> (-2 to 2) inside JS -->
                            <input type="range" min="-2" max="2" value="0" step="1" 
                                class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500 slider-neutral transition-all"
                                onpointerdown="updateRatingScore('${q.id}', this, ${q.include_certainty})"
                                oninput="updateRatingScore('${q.id}', this, ${q.include_certainty})">
                        </div>
                        <span class="text-sm font-semibold text-gray-600 flex-1 text-left pl-4">${q.right_label}</span>
                    </div>
                `;

                if (q.include_certainty) {
                    html += `
                    <div class="mt-6 max-w-md mx-auto bg-gray-50 p-4 rounded-lg border border-gray-100 opacity-50 transition-opacity" id="cert_wrapper_${q.id}">
                        <label class="block text-xs font-bold text-gray-500 uppercase text-center mb-3">How Certain Are You?</label>
                        <div class="flex justify-between items-center text-xs text-gray-500 mb-1 px-1">
                            <span>Gut Feel</span><span>Moderately Sure</span><span>Highly Confident</span>
                        </div>
                        <input type="range" min="1" max="3" value="2" step="1" disabled
                            class="w-full h-1 bg-blue-200 rounded-lg appearance-none cursor-pointer"
                            oninput="updateCertainty('${q.id}', this.value)">
                    </div>
                    `;
                }
                html += `</div>`;
            });
            html += `</div>
            <div class="mt-8 flex justify-end">
                <button onclick="nextStep()" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 font-medium shadow">Continue &rarr;</button>
            </div>
            `;
            app.innerHTML = html;
        }

        window.updateRatingScore = function(id, el, hasCertainty) {
            answers.ratings[id].score = parseInt(el.value);
            answers.ratings[id].touched = true;
            el.classList.remove('slider-neutral');
            el.classList.add('slider-active');

            if (hasCertainty) {
                const cw = document.getElementById('cert_wrapper_' + id);
                cw.classList.remove('opacity-50');
                const range = cw.querySelector('input');
                range.disabled = false;
                range.classList.replace('bg-blue-200', 'bg-blue-600');
            }
        };

        window.updateCertainty = function(id, val) {
            answers.ratings[id].certainty = parseInt(val);
        };

        function renderProfiles() {
            let html = '<div class="space-y-6">';
            html += '<h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-6">About You</h3>';
            config.profiles.forEach(q => {
                const req = q.is_required ? 'required' : '';
                html += `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">${q.question_text} ${q.is_required ? '<span class="text-red-500">*</span>' : ''}</label>
                    <select id="prof_${q.id}" class="mt-1 block w-full pl-3 pr-10 py-2 border-gray-300 border focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md" ${req} onchange="answers.profiles['${q.id}'] = this.value">
                        <option value="">-- Please select --</option>
                        ${q.options.map(opt => `<option value="${opt.replace(/"/g, '&quot;')}">${opt}</option>`).join('')}
                    </select>
                </div>
                `;
            });
            html += `</div>
            <div class="mt-8 flex justify-between">
                <button onclick="currentStep = 1; render()" class="text-gray-600 hover:text-gray-900 border px-4 py-2 rounded">&larr; Back</button>
                <button onclick="submitSurvey(this)" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700 font-medium shadow flex items-center">
                    <span id="submitText">Submit Response</span>
                    <svg id="submitSpinner" class="animate-spin ml-2 h-4 w-4 text-white hidden" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291l3-2.647A7.962 7.962 0 0012 4v8z"></path></svg>
                </button>
            </div>
            <div id="errorDiv" class="mt-4 text-center text-sm text-red-600 hidden"></div>
            `;
            app.innerHTML = html;

            // Retouch previously selected profiles if going back and forth
            config.profiles.forEach(q => {
                if (answers.profiles[q.id]) {
                    document.getElementById('prof_' + q.id).value = answers.profiles[q.id];
                }
            });
        }

        window.nextStep = function() {
            // Optional validation can be added here
            currentStep = 2;
            render();
        };

        window.submitSurvey = async function(btn) {
            const errorDiv = document.getElementById('errorDiv');
            errorDiv.classList.add('hidden');

            // Validate profiles
            for (let i = 0; i < config.profiles.length; i++) {
                let q = config.profiles[i];
                if (q.is_required && !answers.profiles[q.id]) {
                    errorDiv.innerText = `Please answer all required profiling questions.`;
                    errorDiv.classList.remove('hidden');
                    return;
                }
            }

            const spinner = document.getElementById('submitSpinner');
            const text = document.getElementById('submitText');
            btn.disabled = true;
            spinner.classList.remove('hidden');
            text.innerText = "Submitting...";

            try {
                const response = await fetch('api/submit_survey.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        wave_id: config.wave_id,
                        slug: '<?php echo $slug; ?>',
                        answers: answers
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    window.location.reload(); // Reload to show Thank You (cookie is set)
                } else {
                    errorDiv.innerText = data.error || "Submission failed.";
                    errorDiv.classList.remove('hidden');
                }
            } catch (err) {
                errorDiv.innerText = "Network error occurred.";
                errorDiv.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                spinner.classList.add('hidden');
                text.innerText = "Submit Response";
            }
        };

        function render() {
            if (currentStep === 1) renderRatings();
            else if (currentStep === 2) renderProfiles();
        }

        render(); // Init
    </script>
    <?php endif; ?>
</body>
</html>
