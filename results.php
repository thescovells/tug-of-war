<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$projectId = filter_input(INPUT_GET, 'project_id', FILTER_SANITIZE_STRING);
$presetWaveId = filter_input(INPUT_GET, 'wave_id', FILTER_SANITIZE_STRING);
if (!$projectId) die("Project ID is required.");

// Fetch Profile questions for Filters
$stmtProf = $pdo->prepare("SELECT id, short_id, question_text, options_json FROM direction_questions_profile WHERE project_id = ?");
$stmtProf->execute([$projectId]);
$profiles = $stmtProf->fetchAll(PDO::FETCH_ASSOC);

// Fetch Waves for Selection
$stmtWaves = $pdo->prepare("SELECT id, name FROM direction_waves WHERE project_id = ? ORDER BY created_at DESC");
$stmtWaves->execute([$projectId]);
$waves = $stmtWaves->fetchAll(PDO::FETCH_ASSOC);
if(empty($waves)) die("No waves found for this project.");

$latestWaveId = $waves[0]['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/hull.js/dist/hull.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between h-16 items-center">
            <div class="flex items-center">
                <a href="project.php?id=<?php echo urlencode($projectId); ?>" class="text-blue-600 hover:text-blue-800 font-medium mr-4">&larr; Back to Project</a>
                <h1 class="text-xl font-bold text-gray-800">Results Dashboard</h1>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Population Cohort Controls -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            
            <!-- Target Population (Base) -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-blue-100 relative">
                <div class="absolute top-0 left-0 w-full h-1 bg-blue-600 rounded-t-xl"></div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center">
                        <span class="w-2 h-2 rounded-full bg-blue-600 mr-2"></span> Target Population
                    </h3>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Select Wave</label>
                        <select id="waveSelector" class="w-full border-gray-300 rounded-md text-sm border p-2 focus:ring-blue-500" onchange="loadData()">
                            <?php foreach($waves as $w): ?>
                                <option value="<?php echo htmlspecialchars($w['id']); ?>" <?php echo ($presetWaveId === $w['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($w['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if(!empty($profiles)): ?>
                    <div class="pt-2 border-t border-gray-100">
                        <label class="block text-xs font-semibold text-gray-500 mb-2">Demographic Filters (Segment)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach($profiles as $p): $opts = json_decode($p['options_json'], true); ?>
                            <div class="bg-gray-50 p-3 rounded border border-gray-100">
                                <label class="block text-[11px] font-bold text-gray-700 mb-2 truncate" title="<?php echo htmlspecialchars($p['question_text']); ?>"><?php echo htmlspecialchars($p['question_text']); ?></label>
                                <div class="space-y-1 max-h-32 overflow-y-auto">
                                    <label class="flex items-center text-xs text-gray-600 cursor-pointer">
                                        <input type="checkbox" value="_ALL_" class="base-filter-all mr-2 rounded text-blue-600 h-3 w-3 focus:ring-blue-500" data-question-id="<?php echo htmlspecialchars($p['id']); ?>" checked onchange="toggleAllFilters(this, 'base'); syncAllFilters(this); loadData()">
                                        <span class="font-semibold italic">Any / All</span>
                                    </label>
                                    <?php foreach($opts as $opt): ?>
                                    <label class="flex items-center text-xs text-gray-600 cursor-pointer">
                                        <input type="checkbox" value="<?php echo htmlspecialchars($opt); ?>" 
                                            class="base-filter-cb mr-2 rounded text-blue-600 h-3 w-3 focus:ring-blue-500"
                                            data-question-id="<?php echo htmlspecialchars($p['id']); ?>"
                                            onchange="uncheckAll(this, 'base'); syncFilters(this); loadData()">
                                        <span class="truncate" title="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Comparison Population -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-red-100 relative">
                <div class="absolute top-0 left-0 w-full h-1 bg-red-400 rounded-t-xl"></div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center">
                        <span class="w-2 h-2 rounded-full bg-red-400 opacity-80 mr-2"></span> Comparison Population
                    </h3>
                </div>
                
                <div class="space-y-4" id="compareSection" data-dirty="false">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Compare Against Wave</label>
                        <select id="compareWaveSelector" class="w-full border-gray-300 rounded-md text-sm border p-2 focus:ring-red-500" onchange="markCompareDirty(); loadData()">
                            <option value="">-- No Comparison --</option>
                            <?php foreach($waves as $w): ?>
                                <option value="<?php echo htmlspecialchars($w['id']); ?>"><?php echo htmlspecialchars($w['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if(!empty($profiles)): ?>
                    <div class="pt-2 border-t border-gray-100 opacity-50 transition-opacity duration-300 pointer-events-none" id="compareFiltersWrap">
                        <label class="block text-xs font-semibold text-gray-500 mb-2">Demographic Filters (Segment)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach($profiles as $p): $opts = json_decode($p['options_json'], true); ?>
                            <div class="bg-gray-50 p-3 rounded border border-gray-100">
                                <label class="block text-[11px] font-bold text-gray-700 mb-2 truncate" title="<?php echo htmlspecialchars($p['question_text']); ?>"><?php echo htmlspecialchars($p['question_text']); ?></label>
                                <div class="space-y-1 max-h-32 overflow-y-auto">
                                    <label class="flex items-center text-xs text-gray-600 cursor-pointer">
                                        <input type="checkbox" value="_ALL_" class="compare-filter-all mr-2 rounded text-red-600 h-3 w-3 focus:ring-red-500" data-question-id="<?php echo htmlspecialchars($p['id']); ?>" checked onchange="markCompareDirty(); toggleAllFilters(this, 'compare'); loadData()">
                                        <span class="font-semibold italic">Any / All</span>
                                    </label>
                                    <?php foreach($opts as $opt): ?>
                                    <label class="flex items-center text-xs text-gray-600 cursor-pointer">
                                        <input type="checkbox" value="<?php echo htmlspecialchars($opt); ?>" 
                                            class="compare-filter-cb mr-2 rounded text-red-600 h-3 w-3 focus:ring-red-500"
                                            data-question-id="<?php echo htmlspecialchars($p['id']); ?>"
                                            onchange="markCompareDirty(); uncheckAll(this, 'compare'); loadData()">
                                        <span class="truncate" title="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="loading" class="text-center py-12"><div class="animate-spin inline-block w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full"></div><p class="mt-2 text-gray-500">Processing complex matrix algebra...</p></div>
        <div id="errorMsg" class="hidden bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-center mb-8"></div>
        <div id="anonymityMsg" class="hidden bg-yellow-50 border border-yellow-400 text-yellow-800 px-4 py-3 rounded text-center mb-4 font-medium">Insufficient Data for Anonymity (Target population is < 3 respondents).</div>
        <div id="compareAnonymityMsg" class="hidden bg-orange-50 border border-orange-400 text-orange-800 px-4 py-3 rounded text-center mb-8 font-medium text-sm">Comparison Segment has insufficient data to maintain anonymity (< 3 respondents). Comparative tracks hidden.</div>

        <div id="dashboardContent" class="hidden space-y-12">
            
            <!-- DNA Profile View -->
            <div id="dnaProfileContainer" class="hidden">
                <div class="flex flex-col md:flex-row md:justify-between md:items-end mb-6 border-b pb-2 gap-2">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Organizational DNA Profile</h2>
                        <p class="text-xs text-gray-500 mt-1">Holistic view of all linear consensus shifts.</p>
                    </div>
                    <div id="dnaComparisonLegend" style="display: none;" class="items-center space-x-4 text-xs font-semibold text-gray-500 bg-gray-50 px-3 py-1.5 rounded border border-gray-200">
                        <span class="uppercase tracking-wider text-[10px] text-gray-400 mr-1">Marker Key:</span>
                        <div class="flex items-center" title="Target Population Consensus"><span class="w-3 h-3 bg-blue-600 rounded-sm mr-1.5"></span>Target Segment</div>
                        <div class="flex items-center" title="Comparison Population Consensus"><span class="w-2 h-2 rounded-full bg-red-400 mr-1.5 opacity-80"></span>Comparison Segment</div>
                        <div class="flex items-center border-l pl-3 ml-1"><span class="w-4 h-1 bg-gray-400 opacity-50 rounded-full mr-1.5"></span>Shift Tracker</div>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                    <div style="min-width: 600px;">
                        <canvas id="dnaChartCanvas" style="width: 100%;"></canvas>
                    </div>
                </div>
            </div>

            <!-- 1D List View -->
            <div>
                <div class="flex flex-col md:flex-row md:justify-between md:items-end mb-6 border-b pb-2 gap-2">
                    <h2 class="text-2xl font-bold text-gray-800">1D Linear Consensus</h2>
                    <div class="flex items-center space-x-4 text-xs font-semibold text-gray-500 bg-gray-50 px-3 py-1.5 rounded border border-gray-200">
                        <span class="uppercase tracking-wider text-[10px] text-gray-400 mr-1">Marker Key:</span>
                        <div class="flex items-center" title="Unweighted Mathematical Average"><span class="w-1 h-3 bg-red-400 opacity-80 mr-1.5 rounded-sm"></span>Base Mean</div>
                        <div class="flex items-center" title="Certainty-Weighted Group Consensus"><span class="w-2 h-4 bg-blue-600 rounded-sm mr-1.5"></span>Weighted Mean</div>
                        <div id="linearComparisonLegend" style="display: none;" class="items-center border-l border-gray-300 pl-3 ml-2"><span class="w-2 h-4 bg-gray-400 opacity-60 rounded-sm mr-1.5"></span>Comparison Mean</div>
                    </div>
                </div>
                <div id="listViews" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
            </div>

            <!-- 2D Matrices -->
            <div>
                <div class="flex flex-col md:flex-row md:justify-between md:items-end mb-6 border-b pb-2 gap-2">
                    <h2 class="text-2xl font-bold text-gray-800">2D Alignment Matrices</h2>
                    <div id="comparisonLegend" style="display: none;" class="items-center space-x-4 text-xs font-semibold text-gray-500 bg-red-50 px-3 py-1.5 rounded border border-red-100">
                        <span class="uppercase tracking-wider text-[10px] text-red-800 mr-2">Shift Vector Key:</span>
                        <div class="flex items-center"><span class="w-2 h-2 rounded-full bg-red-400 opacity-80 mr-1.5"></span>Comparison Wave</div>
                        <div class="text-red-400 font-bold">&rarr;</div>
                        <div class="flex items-center">
                            <svg class="w-3 h-3 text-blue-900 fill-current mr-1.5" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            Current Wave
                        </div>
                    </div>
                </div>
                <div id="matrixViews" class="grid grid-cols-1 lg:grid-cols-2 gap-8"></div>
            </div>
        </div>
    </div>

    <script>
        const projectId = '<?php echo $projectId; ?>';
        let charts = [];

        function updateCompareFiltersState() {
            const wrap = document.getElementById('compareFiltersWrap');
            if (wrap) {
                if (document.getElementById('compareWaveSelector').value !== "") {
                    wrap.classList.remove('opacity-50', 'pointer-events-none');
                } else {
                    wrap.classList.add('opacity-50', 'pointer-events-none');
                }
            }
        }

        function toggleAllFilters(chk, group) {
            if (chk.checked) {
                document.querySelectorAll('.' + group + '-filter-cb[data-question-id="' + chk.dataset.questionId + '"]').forEach(cb => cb.checked = false);
            } else {
                setTimeout(() => {
                    const anyChecked = Array.from(document.querySelectorAll('.' + group + '-filter-cb[data-question-id="' + chk.dataset.questionId + '"]')).some(cb => cb.checked);
                    if (!anyChecked) chk.checked = true;
                }, 50);
            }
        }

        function uncheckAll(chk, group) {
            if (chk.checked) {
                document.querySelector('.' + group + '-filter-all[data-question-id="' + chk.dataset.questionId + '"]').checked = false;
            } else {
                const anyChecked = Array.from(document.querySelectorAll('.' + group + '-filter-cb[data-question-id="' + chk.dataset.questionId + '"]')).some(cb => cb.checked);
                if (!anyChecked) document.querySelector('.' + group + '-filter-all[data-question-id="' + chk.dataset.questionId + '"]').checked = true;
            }
        }

        function syncFilters(el) {
            const isDirty = document.getElementById('compareSection').dataset.dirty === 'true';
            if (!isDirty) {
                const qId = el.dataset.questionId;
                const val = el.value;
                const cmpCb = document.querySelector(`.compare-filter-cb[data-question-id="${qId}"][value="${val}"]`);
                if (cmpCb) cmpCb.checked = el.checked;
                uncheckAll(cmpCb, 'compare');
            }
        }

        function syncAllFilters(el) {
            const isDirty = document.getElementById('compareSection').dataset.dirty === 'true';
            if (!isDirty) {
                const qId = el.dataset.questionId;
                const cmpAllCb = document.querySelector(`.compare-filter-all[data-question-id="${qId}"]`);
                if (cmpAllCb) cmpAllCb.checked = el.checked;
                toggleAllFilters(cmpAllCb, 'compare');
            }
        }

        function markCompareDirty() {
            document.getElementById('compareSection').dataset.dirty = 'true';
            updateCompareFiltersState();
        }

        async function loadData() {
            document.getElementById('loading').classList.remove('hidden');
            document.getElementById('dashboardContent').classList.add('hidden');
            document.getElementById('errorMsg').classList.add('hidden');
            document.getElementById('anonymityMsg').classList.add('hidden');
            document.getElementById('compareAnonymityMsg').classList.add('hidden');
            
            // Clean up old charts
            charts.forEach(c => c.destroy());
            charts = [];

            updateCompareFiltersState();

            const waveId = document.getElementById('waveSelector').value;
            const compareWaveId = document.getElementById('compareWaveSelector').value;
            
            // Build Base Filters
            let filtersBase = {};
            document.querySelectorAll('.base-filter-cb:checked').forEach(cb => {
                const qId = cb.dataset.questionId;
                if (!filtersBase[qId]) filtersBase[qId] = [];
                filtersBase[qId].push(cb.value);
            });

            // Build Compare Filters
            let filtersCompare = {};
            document.querySelectorAll('.compare-filter-cb:checked').forEach(cb => {
                const qId = cb.dataset.questionId;
                if (!filtersCompare[qId]) filtersCompare[qId] = [];
                filtersCompare[qId].push(cb.value);
            });

            try {
                const res = await fetch(`api/get_results.php?project_id=${projectId}&wave_id=${waveId}&compare_wave_id=${compareWaveId}&filters_base=${encodeURIComponent(JSON.stringify(filtersBase))}&filters_compare=${encodeURIComponent(JSON.stringify(filtersCompare))}`);
                const data = await res.json();

                if (data.error) throw new Error(data.error);

                if (data.current.insufficient_data) {
                    document.getElementById('anonymityMsg').classList.remove('hidden');
                    document.getElementById('loading').classList.add('hidden');
                    return;
                }

                renderDNAChart(data);
                render1DList(data);
                render2DMatrices(data);

                if (compareWaveId && data.previous) {
                    if (data.previous.insufficient_data) {
                        document.getElementById('compareAnonymityMsg').classList.remove('hidden');
                        document.getElementById('comparisonLegend').style.display = 'none';
                        document.getElementById('linearComparisonLegend').style.display = 'none';
                    } else {
                        document.getElementById('comparisonLegend').style.display = 'flex';
                        document.getElementById('linearComparisonLegend').style.display = 'flex';
                    }
                } else {
                    document.getElementById('comparisonLegend').style.display = 'none';
                    document.getElementById('linearComparisonLegend').style.display = 'none';
                }

                document.getElementById('dashboardContent').classList.remove('hidden');
            } catch (err) {
                const eb = document.getElementById('errorMsg');
                eb.innerText = err.message || "Failed to load dashboard data.";
                eb.classList.remove('hidden');
            } finally {
                document.getElementById('loading').classList.add('hidden');
            }
        }

        function renderDNAChart(data) {
            const canvas = document.getElementById('dnaChartCanvas');
            const container = document.getElementById('dnaProfileContainer');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            
            let questions = [];
            data.question_dictionary.forEach(q => {
                if (data.current.stats[q.id]) {
                    questions.push(q);
                }
            });

            const compareActive = data.previous && !data.previous.insufficient_data;

            if (!compareActive || questions.length === 0) {
                if (container) container.classList.add('hidden');
                return;
            } else {
                if (container) container.classList.remove('hidden');
            }

            // Set canvas dynamic height
            canvas.height = questions.length * 40 + 60; // 40px per row + padding

            const labels = questions.map(q => q.short_id || (q.left_label && q.left_label.substring(0, 15) + '...') || 'Q' + q.id);
            if (compareActive) {
                document.getElementById('dnaComparisonLegend').style.display = 'flex';
            } else {
                document.getElementById('dnaComparisonLegend').style.display = 'none';
            }

            let currentData = [];
            let previousData = [];
            let floatingBars = []; 

            questions.forEach(q => {
                const cW = parseFloat(data.current.stats[q.id].weighted_mean);
                currentData.push(cW);
                
                if (compareActive && data.previous.stats[q.id]) {
                    const pW = parseFloat(data.previous.stats[q.id].weighted_mean);
                    previousData.push(pW);
                    floatingBars.push([cW, pW]);
                } else {
                    previousData.push(null);
                    floatingBars.push([cW, cW]); // No rod
                }
            });
            
            const config = {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Shift',
                            data: floatingBars,
                            backgroundColor: 'rgba(156, 163, 175, 0.4)',
                            barThickness: 4,
                            borderRadius: 2
                        },
                        {
                            type: 'line',
                            label: 'Comparison Segment',
                            data: previousData,
                            borderColor: 'rgba(248, 113, 113, 0.8)',
                            backgroundColor: 'rgba(248, 113, 113, 1)',
                            pointStyle: 'circle',
                            pointRadius: 5,
                            showLine: false,
                            hidden: !compareActive
                        },
                        {
                            type: 'line',
                            label: 'Target Segment',
                            data: currentData,
                            borderColor: 'rgba(37, 99, 235, 1)',
                            backgroundColor: 'rgba(37, 99, 235, 1)',
                            pointStyle: 'rectRounded',
                            pointRadius: 6,
                            showLine: false
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    const idx = context[0].dataIndex;
                                    const q = questions[idx];
                                    return q.left_label + '  ⟷  ' + q.right_label;
                                },
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.x.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            min: -2,
                            max: 2,
                            ticks: {
                                stepSize: 1,
                                callback: function(value) {
                                    if(value === -2) return '-2 (Min)';
                                    if(value === 0) return '0 (Neutral)';
                                    if(value === 2) return '+2 (Max)';
                                    return value;
                                }
                            },
                            grid: {
                                color: (ctx) => ctx.tick.value === 0 ? 'rgba(0,0,0,0.3)' : 'rgba(0,0,0,0.05)',
                                lineWidth: (ctx) => ctx.tick.value === 0 ? 2 : 1
                            }
                        },
                        y: {
                            grid: { display: false }
                        }
                    }
                }
            };

            const chart = new Chart(ctx, config);
            charts.push(chart);
        }

        function render1DList(data) {
            const container = document.getElementById('listViews');
            container.innerHTML = '';
            
            data.question_dictionary.forEach(q => {
                const stats = data.current.stats[q.id];
                if(!stats) return; // No responses for this metric
                
                let shiftHtml = '';
                if (stats.hasOwnProperty('delphi_shift')) {
                    const shift = stats.delphi_shift;
                    const shiftColor = shift < 0 ? 'text-green-600' : 'text-red-500';
                    const shiftDir = shift < 0 ? '▼ Improved' : (shift > 0 ? '▲ Diverged' : 'No Change');
                    shiftHtml = `<div class="text-xs ${shiftColor} font-bold mt-1">Shift: ${shift} SD (${shiftDir})</div>`;
                }

                // Calculate visual marker position: ((value + 2) / 4) * 100
                const wMean = parseFloat(stats.weighted_mean);
                const bMean = parseFloat(stats.mean);
                const markerPos = ((wMean + 2) / 4) * 100;
                const basePos = ((bMean + 2) / 4) * 100;

                let prevMarkerHtml = '';
                let prevTextHtml = '';
                let shiftArrowHtml = '';

                if (data.previous && !data.previous.insufficient_data && data.previous.stats[q.id]) {
                    const prevWMean = parseFloat(data.previous.stats[q.id].weighted_mean);
                    const prevMarkerPos = ((prevWMean + 2) / 4) * 100;
                    
                    prevMarkerHtml = `
                        <!-- Previous Wave Weighted Mean Marker -->
                        <div class="absolute top-2.5 h-5 w-1.5 bg-gray-400 opacity-60 shadow-sm transition-all duration-500 hover:scale-150 cursor-default z-10" 
                             style="left: calc(${prevMarkerPos}% - 3px)" 
                             title="Comparison Wave Weighted Mean: ${prevWMean}">
                        </div>
                    `;

                    // If they are far enough apart, draw a connecting background track
                    if (Math.abs(markerPos - prevMarkerPos) > 1) {
                        const leftPos = Math.min(markerPos, prevMarkerPos);
                        const rightPos = Math.max(markerPos, prevMarkerPos);
                        shiftArrowHtml = `
                            <div class="absolute top-4 h-1.5 bg-gray-300 opacity-50 border-y border-dashed border-gray-400 z-0"
                                 style="left: ${leftPos}%; width: calc(${rightPos - leftPos}%)">
                            </div>
                        `;
                    }

                    prevTextHtml = `Prev Mean: ${prevWMean} | `;
                }

                container.innerHTML += `
                <div class="bg-white p-5 rounded-lg shadow border border-gray-100 flex flex-col justify-between">
                    <div>
                        <p class="text-[13px] font-bold text-gray-800 text-center mb-5 border-b pb-3 leading-snug">${q.question_text}</p>
                        <div class="flex justify-between items-end mb-5 relative z-10">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-widest leading-tight w-[45%] text-left" title="${q.left_label}">${q.left_label}</span>
                            <span class="mx-2 font-normal text-xs text-gray-400 opacity-50 mb-1">&harr;</span>
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-widest leading-tight w-[45%] text-right" title="${q.right_label}">${q.right_label}</span>
                        </div>
                        
                        <!-- Visual Scale -->
                        <div class="relative w-full h-8 mb-6 mt-2">
                            <!-- Background Ticks -->
                            <div class="absolute inset-0 flex justify-between px-1">
                                <span class="text-[9px] text-gray-400 font-bold">-2</span>
                                <span class="text-[9px] text-gray-400 font-bold">-1</span>
                                <span class="text-[9px] text-gray-400 font-bold">0</span>
                                <span class="text-[9px] text-gray-400 font-bold">1</span>
                                <span class="text-[9px] text-gray-400 font-bold">2</span>
                            </div>
                            
                            <!-- Scale Line -->
                            <div class="absolute top-4 left-0 right-0 h-1.5 bg-gray-100 rounded-full border border-gray-200"></div>
                            
                            ${shiftArrowHtml}
                            
                            <!-- Baseline Mean Marker (Thin red line) -->
                            <div class="absolute top-3.5 h-3 w-1 bg-red-400 opacity-80 transition-all duration-500 z-10" 
                                 style="left: calc(${basePos}% - 2px)" 
                                 title="Current Unweighted Mean: ${bMean}">
                            </div>
                            
                            ${prevMarkerHtml}
                            
                            <!-- Weighted Mean Marker (Blue rounded bar) -->
                            <div class="absolute top-2.5 h-5 w-1.5 bg-blue-600 rounded-full shadow-sm transition-all duration-500 hover:scale-150 cursor-default z-20 outline outline-2 outline-white" 
                                 style="left: calc(${markerPos}% - 3px)" 
                                 title="Current Weighted Mean: ${wMean}">
                            </div>
                        </div>

                        <div class="flex justify-between items-end">
                            <div>
                                <div class="text-3xl font-black text-gray-800">${stats.consensus_score}%</div>
                                <div class="text-xs text-gray-500 uppercase font-semibold">Consensus</div>
                                ${shiftHtml}
                            </div>
                            <div class="text-right">
                                <div class="text-xl font-bold text-blue-600">${stats.weighted_mean}</div>
                                <div class="text-xs text-gray-500">Current Mean</div>
                                <div class="text-[10px] text-gray-400 mt-1">${prevTextHtml}SD: ${stats.standard_deviation}</div>
                            </div>
                        </div>
                    </div>
                </div>
                `;
            });
        }

        function render2DMatrices(data) {
            const container = document.getElementById('matrixViews');
            container.innerHTML = '';

            data.matrices_dictionary.forEach(m => {
                const xParams = data.question_dictionary.find(q => q.id === m.x_question_id);
                const yParams = data.question_dictionary.find(q => q.id === m.y_question_id);
                if(!xParams || !yParams) return;

                const wrapperId = 'canvas_wrap_' + m.id;
                container.innerHTML += `
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col relative overflow-hidden h-full">
                    <!-- Top Labels Row -->
                    <div class="flex justify-between w-full mb-4 items-start">
                        <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-tight max-w-[48%]">${m.quad_tl_name}</div>
                        <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest text-right leading-tight max-w-[48%]">${m.quad_tr_name}</div>
                    </div>

                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-gray-900 text-center leading-tight">${m.name}</h3>
                        <p class="text-sm text-gray-500 text-center mt-1">${m.description}</p>
                    </div>
                    
                    <div class="flex-grow flex items-center justify-center">
                        <div class="w-full aspect-square relative" id="${wrapperId}">
                            <canvas id="chart_${m.id}"></canvas>
                        </div>
                    </div>

                    <!-- Bottom Labels Row -->
                    <div class="flex justify-between w-full mt-4 items-end">
                        <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-tight max-w-[48%]">${m.quad_bl_name}</div>
                        <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest text-right leading-tight max-w-[48%]">${m.quad_br_name}</div>
                    </div>
                </div>
                `;
            });

            // Need to process after DOM update
            setTimeout(() => {
                data.matrices_dictionary.forEach(m => buildChart(m, data));
            }, 50);
        }

        function buildChart(m, data) {
            const currentPts = [];
            
            // Build coordinate array
            for (let respId in data.current.respondent_map) {
                const xVal = data.current.respondent_map[respId][m.x_question_id];
                const yVal = data.current.respondent_map[respId][m.y_question_id];
                if (xVal !== undefined && yVal !== undefined) {
                    currentPts.push({ x: parseInt(xVal), y: parseInt(yVal) });
                }
            }

            const datasets = [];

            // Add Scatter Dots (Individual Respondents) - Smaller and more transparent
            datasets.push({
                label: 'Respondents',
                data: currentPts,
                backgroundColor: 'rgba(59, 130, 246, 0.4)', // More transparent
                borderColor: 'rgba(59, 130, 246, 0.6)',
                borderWidth: 1,
                pointRadius: 4, // Smaller
                pointHoverRadius: 6
            });

            // Add Consensus Centroid (The focal point)
            const statsX = data.current.stats[m.x_question_id];
            const statsY = data.current.stats[m.y_question_id];
            
            if (statsX && statsY) {
                datasets.push({
                    label: 'Group Consensus (Weighted Mean)',
                    data: [{ x: statsX.weighted_mean, y: statsY.weighted_mean }],
                    backgroundColor: 'rgba(30, 58, 138, 1)', // Deep blue
                    borderColor: 'rgba(30, 58, 138, 1)', // Deep blue (changed from white)
                    borderWidth: 3,
                    pointRadius: 12,
                    pointStyle: 'star',
                    pointHoverRadius: 15,
                    zIndex: 100
                });
            }

            // Convert to Hull.js array format for polygon mapping
            if (currentPts.length >= 3) {
                const hullPts = currentPts.map(p => [p.x, p.y]);
                const hullResult = hull(hullPts, Infinity); // Draw tightest polygon boundary
                const polygonData = hullResult.map(p => ({ x: p[0], y: p[1] }));
                
                datasets.push({
                    type: 'line',
                    label: 'Consensus Boundary',
                    data: polygonData,
                    borderColor: 'rgba(59, 130, 246, 0.15)', // Very soft
                    backgroundColor: 'rgba(59, 130, 246, 0.05)', // Very faint cloud
                    fill: true,
                    tension: 0,
                    pointRadius: 0,
                    borderDash: [5, 5] // Dashed boundary looks less like a "data link"
                });
            }

            // Include Previous Wave Centroid if it exists to draw an arrow
            if (data.previous && !data.previous.insufficient_data) {
                const prevStatsX = data.previous.stats[m.x_question_id];
                const prevStatsY = data.previous.stats[m.y_question_id];
                const currStatsX = data.current.stats[m.x_question_id];
                const currStatsY = data.current.stats[m.y_question_id];

                if(prevStatsX && prevStatsY && currStatsX && currStatsY) {
                    datasets.push({
                        type: 'line',
                        label: 'Delphi Vector (Centroid Shift)',
                        data: [
                            { x: prevStatsX.weighted_mean, y: prevStatsY.weighted_mean },
                            { x: currStatsX.weighted_mean, y: currStatsY.weighted_mean }
                        ],
                        borderColor: 'rgba(239, 68, 68, 0.8)', // Red dashed arrow line
                        borderWidth: 3,
                        borderDash: [5, 5],
                        pointBackgroundColor: ['rgba(239, 68, 68, 0.5)', 'rgba(239, 68, 68, 1)'],
                        pointRadius: [4, 0], // Hide the dot at the end so the blue star shines through
                        fill: false
                    });
                }
            }

            const ctx = document.getElementById('chart_' + m.id).getContext('2d');
            const xParams = data.question_dictionary.find(q => q.id === m.x_question_id);
            const yParams = data.question_dictionary.find(q => q.id === m.y_question_id);

            const chart = new Chart(ctx, {
                type: 'scatter',
                data: { datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: true }
                    },
                    scales: {
                        x: {
                            min: -2.5,
                            max: 2.5,
                            title: { display: true, text: `${xParams.left_label} <--> ${xParams.right_label}`, color: '#9ca3af', font: { size: 10, weight: '600' } },
                            grid: { color: (ctx) => ctx.tick.value === 0 ? '#374151' : '#f3f4f6', lineWidth: (ctx) => ctx.tick.value === 0 ? 2 : 1 }
                        },
                        y: {
                            min: -2.5,
                            max: 2.5,
                            title: { display: true, text: `${yParams.left_label} <--> ${yParams.right_label}`, color: '#9ca3af', font: { size: 10, weight: '600' } },
                            grid: { color: (ctx) => ctx.tick.value === 0 ? '#374151' : '#f3f4f6', lineWidth: (ctx) => ctx.tick.value === 0 ? 2 : 1 }
                        }
                    }
                }
            });
            charts.push(chart);
        }

        // Init
        loadData();
    </script>
</body>
</html>
