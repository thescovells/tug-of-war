<?php
require_once 'config.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tug of War - Manual Builder Guide</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="create_project.php" class="text-gray-500 hover:text-gray-700 mr-4">
                        &larr; Back to Builder
                    </a>
                    <h1 class="text-xl font-bold text-gray-800">Manual Builder Guide</h1>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">How to Build a Project Manually</h2>
            <p class="text-gray-600 mb-4">
                The Manual Project Builder allows you to define your survey schema directly in the browser. 
                A survey consists of <strong>Profiling Questions</strong> (demographics), <strong>Rating Questions</strong> (the core statements), 
                and <strong>Matrices</strong> (which map two rating questions onto a 2D visual quadrant).
            </p>
        </div>

        <!-- Project Details -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">Project Details</h3>
            <ul class="list-disc pl-5 mt-2 space-y-3 text-sm text-gray-600">
                <li><strong>Project Name & Description:</strong> The title and summary of your alignment survey.</li>
                <li><strong>Randomize Rating Questions:</strong> If checked, the order in which rating questions are presented to respondents will be shuffled to prevent survey fatigue bias.</li>
            </ul>
        </div>

        <!-- Profiling Questions -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">1. Profiling Questions</h3>
            <p class="text-gray-600 mb-4 text-sm">Use these to gather metadata about your respondents (e.g., Department, Tenure).</p>
            
            <ul class="list-disc pl-5 mt-2 space-y-3 text-sm text-gray-600">
                <li><strong>Short ID:</strong> A short identifier (no spaces) for internal use, e.g., <code class="bg-gray-100 px-1 rounded">Q_DEPT</code>.</li>
                <li><strong>Question Text:</strong> The actual wording of the question shown to the user.</li>
                <li><strong>Options:</strong> Formats the dropdown choices. These <strong>must be separated by a pipe character (|)</strong>. For example: <code class="bg-gray-100 px-1 rounded">Sales|Marketing|Engineering</code>.</li>
            </ul>
        </div>

        <!-- Rating Questions -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">2. Rating Questions</h3>
            <p class="text-gray-600 mb-4 text-sm">Statements respondents will rate on a continuum between two concepts.</p>
            
            <ul class="list-disc pl-5 mt-2 space-y-3 text-sm text-gray-600">
                <li><strong>Short ID:</strong> A critically important short code (e.g., <code class="bg-gray-100 px-1 rounded">R_AGILITY</code>). The Matrices you build later will map directly to these IDs.</li>
                <li><strong>Question Text:</strong> The overarching question providing context for the rating poles (e.g., "How would you describe our process?").</li>
                <li><strong>Left/Right Label:</strong> The opposing terms shown on either end of the rating slider (e.g., "Rigid Process" vs "Agile & Flexible").</li>
                <li>
                    <strong>Certainty Checkbox:</strong> If checked, the survey will ask the respondent a follow-up question: <em>"How certain are you of this rating?"</em> 
                    This helps identify if a consensus is genuinely held or just a guess, and visually scales data points in the results map.
                </li>
            </ul>
        </div>

        <!-- Matrices -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">3. Matrices</h3>
            <p class="text-gray-600 mb-4 text-sm">Define how two Rating Questions are plotted against each other on a 2D grid Dashboard.</p>
            
            <ul class="list-disc pl-5 mt-2 space-y-3 text-sm text-gray-600">
                <li><strong>Matrix Name & Description:</strong> A title and summary for the visualization.</li>
                <li><strong>X/Y Axis Mapping:</strong> You must select which Rating Questions represent the horizontal (X) and vertical (Y) axes. The dropdowns automatically populate based on the Short IDs you created in the Rating Questions section above.</li>
                <li><strong>Quadrants (Top-Left, Top-Right, etc.):</strong> The custom labels given to each of the 4 boxes on the grid (e.g., "Leaders", "Laggards") to help interpret data at a glance.</li>
            </ul>
        </div>
        
    </div>
</body>
</html>
