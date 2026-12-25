<?php
require_once 'config.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$userId = $_SESSION['user_id'];

// Get user's projects
try {
    $stmt = $pdo->prepare("SELECT * FROM direction_projects WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error loading dashboard.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tug of War - Dashboard</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <?php $app_slug = 'tug-of-war'; require_once __DIR__ . '/../components/brand-bar.php'; ?>
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-6">
                    <h1 class="text-xl font-bold text-gray-800">Tug of War</h1>
                    <div class="hidden md:flex items-center space-x-4 text-xs font-semibold text-gray-500">
                        <a href="/tug-of-war/manual.php" class="hover:text-gray-900">Manual</a>
                        <a href="/tug-of-war/about.php" class="hover:text-gray-900">About</a>
                        <a href="/tug-of-war/api.php" class="hover:text-gray-900">API</a>
                    </div>
                </div>
                <div class="flex items-center">
                    <span class="text-sm text-gray-500 mr-4"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                    <a href="logout.php" class="text-sm text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Your Projects</h2>
            <div class="space-x-2">
                <a href="create_project.php" class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700 transition inline-block">
                    + Build Project
                </a>
                <button onclick="document.getElementById('newProjectModal').classList.remove('hidden')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded shadow-sm hover:bg-gray-50 transition">
                    Upload CSV
                </button>
            </div>
        </div>

        <?php if (empty($projects)): ?>
            <div class="bg-white p-8 rounded-lg shadow text-center">
                <p class="text-gray-500 mb-4">You haven't created any alignment projects yet.</p>
                <div class="space-x-4">
                    <a href="create_project.php" class="text-blue-600 hover:text-blue-800 font-medium">Build Manually</a>
                    <span class="text-gray-300">|</span>
                    <button onclick="document.getElementById('newProjectModal').classList.remove('hidden')" class="text-blue-600 hover:text-blue-800 font-medium">Upload CSV</button>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($projects as $project): ?>
                    <div class="group relative bg-white p-6 rounded-lg shadow border border-gray-100 hover:shadow-md transition cursor-pointer" onclick="window.location.href='project.php?id=<?php echo $project['id']; ?>'">
                        <!-- Tucked Away Delete Button -->
                        <button 
                            onclick="event.stopPropagation(); deleteProject(<?php echo htmlspecialchars(json_encode($project['id']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode($project['name']), ENT_QUOTES, 'UTF-8'); ?>)" 
                            class="absolute top-3 right-3 p-2 text-gray-300 hover:text-red-600 opacity-0 group-hover:opacity-100 transition-opacity duration-200"
                            title="Delete Project"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                        <h3 class="text-lg font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($project['name']); ?></h3>
                        <p class="text-sm text-gray-500 line-clamp-2"><?php echo htmlspecialchars($project['description']); ?></p>
                        <div class="mt-4 flex justify-between items-center text-xs font-semibold text-gray-400 uppercase tracking-wide">
                            <span>Created <?php echo date('M j, Y', strtotime($project['created_at'])); ?></span>
                            <a href="edit_project.php?id=<?php echo $project['id']; ?>" onclick="event.stopPropagation();" class="text-blue-600 hover:text-blue-800 bg-blue-50 px-2 py-1 rounded border border-blue-100">Edit Schema</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- New Project Modal (CSV Import) -->
    <div id="newProjectModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Create New Project via CSV</h3>
                <button onclick="document.getElementById('newProjectModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-800 font-bold text-xl">&times;</button>
            </div>
            
            <form id="createProjectForm" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Project Name</label>
                    <input type="text" name="name" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Project Description</label>
                    <textarea name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Initial Wave Name</label>
                    <input type="text" name="wave_name" value="Wave 1" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm border p-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="bg-blue-50 p-4 rounded border border-blue-100">
                    <div class="flex justify-between items-center mb-2">
                        <h4 class="text-sm font-bold text-blue-800">CSV Uploads</h4>
                        <a href="schema_guide.php" class="text-xs text-blue-800 underline hover:text-blue-900" target="_blank">View Schema Guide</a>
                    </div>
                    <p class="text-xs text-blue-600 mb-4">Please upload the required schema definitions for your survey.</p>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">1. Profiling Questions CSV</label>
                            <input type="file" name="csv_profile" accept=".csv" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">2. Rating Questions CSV</label>
                            <input type="file" name="csv_rating" accept=".csv" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">3. Matrices CSV</label>
                            <input type="file" name="csv_matrix" accept=".csv" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="randomize_rating" id="randomize_rating" value="1" checked class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="randomize_rating" class="ml-2 block text-sm text-gray-900">Randomize Rating Questions</label>
                </div>

                <div class="flex justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="document.getElementById('newProjectModal').classList.add('hidden')" class="px-4 py-2 border rounded text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition flex items-center">
                        <span id="submitText">Create Project</span>
                        <svg id="submitSpinner" class="animate-spin ml-2 h-4 w-4 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                </div>
                <div id="createError" class="text-sm text-red-600 text-center hidden"></div>
            </form>
        </div>
    </div>

    <script>
    document.getElementById('createProjectForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = this;
        const btn = form.querySelector('button[type="submit"]');
        const spinner = document.getElementById('submitSpinner');
        const text = document.getElementById('submitText');
        const errorDiv = document.getElementById('createError');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');
        text.innerText = 'Uploading...';
        errorDiv.classList.add('hidden');
        
        const formData = new FormData(form);
        
        try {
            const response = await fetch('api/import_csv.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                window.location.reload(); // Reload to show new project
            } else {
                errorDiv.innerText = data.error || 'Failed to create project.';
                errorDiv.classList.remove('hidden');
            }
        } catch (err) {
            errorDiv.innerText = 'A network error occurred.';
            errorDiv.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
            text.innerText = 'Create Project';
        }
    });

    async function deleteProject(id, name) {
        if (!confirm('Are you absolutely sure you want to delete "' + name + '"?\n\nThis will permanently remove the project, all waves, and all respondent data. This action cannot be undone.')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('project_id', id);
            
            const response = await fetch('api/delete_project.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.error || 'Failed to delete project.');
            }
        } catch (err) {
            alert('A network error occurred.');
        }
    }
    </script>
</body>
</html>
