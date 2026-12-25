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
    <title>Tug of War - CSV Schema Guide</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-gray-500 hover:text-gray-700 mr-4">
                        &larr; Back to Dashboard
                    </a>
                    <h1 class="text-xl font-bold text-gray-800">CSV Schema Guide</h1>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">How to Format Your CSV Files</h2>
            <p class="text-gray-600 mb-4">
                When creating a new project via CSV, you need to upload three separate files: 
                <strong>Profiles</strong>, <strong>Ratings</strong>, and <strong>Matrices</strong>. 
                Below are the required headers for each file, and an explanation of the expected content.
            </p>
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 flex justify-between items-center">
                <div>
                    <p class="text-sm text-blue-700"><strong>Important:</strong> Ensure the first row of your CSV contains exactly these header names (case-insensitive). Save your files with UTF-8 encoding as standard Comma Separated Values (.csv).</p>
                </div>
                <div class="ml-4 flex-shrink-0 text-right">
                    <a href="agent_prompt_guidance.md" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-blue-600 text-xs font-bold rounded-md text-blue-600 bg-white hover:bg-blue-50 transition">
                        🤖 AI Agent Prompt
                    </a>
                </div>
            </div>

            <!-- Pro-Tip: Quotes -->
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4">
                <h4 class="text-amber-800 font-bold text-sm mb-1 uppercase tracking-tight">Pro Tip: Handling Commas in Text</h4>
                <p class="text-sm text-amber-700">
                    If any of your fields (like question text) contain a comma, you <strong>must</strong> wrap that entire field in double quotes. 
                    Otherwise, the system will think the comma is a column separator and fail to import.
                </p>
                <div class="mt-2 font-mono text-xs bg-white/50 p-2 rounded border border-amber-200">
                    <span class="text-gray-400">CORRECT:</span> "How broad, or tailored, should we be?",Universal Approach, ...<br>
                    <span class="text-red-400 font-bold">WRONG:</span> How broad, or tailored, should we be?,Universal Approach, ...
                </div>
            </div>
        </div>

        <!-- Profiling Questions -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">1. Profiling Questions CSV</h3>
            <p class="text-gray-600 mb-4 text-sm">Defines demographic or categorizing questions shown before the main survey.</p>
            
            <table class="min-w-full divide-y divide-gray-200 border mb-4">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Header Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">id</td>
                        <td class="px-4 py-2 text-gray-600">A unique short identifier for the question (e.g., <code class="bg-gray-100 px-1 rounded">Q_DEPT</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">question</td>
                        <td class="px-4 py-2 text-gray-600">The actual text of the question presented to the user.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">options</td>
                        <td class="px-4 py-2 text-gray-600">The dropdown choices available. <strong>Must be separated by a pipe character (<code class="bg-gray-100 px-1 rounded">|</code>)</strong>. (e.g., <code class="bg-gray-100 px-1 rounded">Sales|Marketing|Engineering</code>).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Rating Questions -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">2. Rating Questions CSV</h3>
            <p class="text-gray-600 mb-4 text-sm">Defines the specific statements respondents will rate on a scale between two opposing concepts.</p>
            
            <table class="min-w-full divide-y divide-gray-200 border mb-4">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Header Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">id</td>
                        <td class="px-4 py-2 text-gray-600">A unique short identifier (e.g., <code class="bg-gray-100 px-1 rounded">R_AGILITY</code>). This is critical as the Matrices CSV references these IDs.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">question</td>
                        <td class="px-4 py-2 text-gray-600">The actual text of the rating question (e.g., <code class="bg-gray-100 px-1 rounded">How would you describe our process?</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">left_label</td>
                        <td class="px-4 py-2 text-gray-600">The text for the left side of the rating scale (e.g., <code class="bg-gray-100 px-1 rounded">Rigid Process</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">right_label</td>
                        <td class="px-4 py-2 text-gray-600">The text for the right side of the rating scale (e.g., <code class="bg-gray-100 px-1 rounded">Agile & Flexible</code>).</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">include_certainty <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">Set to <code class="bg-gray-200 px-1 rounded">true</code> to ask the respondent how certain they are of this rating. Defaults to false.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Matrices -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold text-gray-800 mb-2 border-b pb-2">3. Matrices CSV</h3>
            <p class="text-gray-600 mb-4 text-sm">Defines how two specific Rating Questions map against each other to form a 2D quadrant view on the dashboard.</p>
            
            <table class="min-w-full divide-y divide-gray-200 border mb-4">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Header Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">matrix_name</td>
                        <td class="px-4 py-2 text-gray-600">The title of this matrix (e.g., <code class="bg-gray-100 px-1 rounded">Agility vs Risk</code>).</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">x_axis_id</td>
                        <td class="px-4 py-2 text-gray-600">The <code class="bg-gray-100 px-1 rounded">id</code> of the specific Rating Question to use for the X-axis. <strong>Must exactly match an <code class="bg-gray-100 px-1 rounded">id</code> from your Ratings CSV.</strong></td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono text-blue-600 font-bold">y_axis_id</td>
                        <td class="px-4 py-2 text-gray-600">The <code class="bg-gray-100 px-1 rounded">id</code> of the specific Rating Question to use for the Y-axis. <strong>Must exactly match an <code class="bg-gray-100 px-1 rounded">id</code> from your Ratings CSV.</strong></td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">matrix_desc <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">A short description of what this matrix visualizes.</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">quad_tl <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">The custom name for the Top-Left quadrant. Defaults to "Top Left".</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">quad_tr <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">The custom name for the Top-Right quadrant. Defaults to "Top Right".</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">quad_bl <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">The custom name for the Bottom-Left quadrant. Defaults to "Bottom Left".</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-mono text-gray-500">quad_br <span class="text-xs italic">(Optional)</span></td>
                        <td class="px-4 py-2 text-gray-600">The custom name for the Bottom-Right quadrant. Defaults to "Bottom Right".</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
    </div>
</body>
</html>
