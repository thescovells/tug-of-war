<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tug of War</title>
    <?php echo csrf_head_snippet(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">
    <?php $app_slug = 'tug-of-war'; require_once __DIR__ . '/../components/brand-bar.php'; ?>
    <div class="flex-grow flex flex-col items-center justify-center px-4 py-12">
    <div class="bg-white p-8 rounded-xl shadow-lg max-w-md w-full border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-800 text-center mb-2">Tug of War Dashboard</h1>
        <p class="text-xs text-gray-500 text-center mb-6">Strategic Alignment &amp; Longitudinal Delphi Survey Studio</p>
        
        <form id="loginForm" class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                <input type="email" id="email" name="email" required 
                    class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <button type="submit" 
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                Send Magic Link
            </button>
        </form>

        <div id="statusMessage" class="mt-4 text-center text-sm hidden"></div>
    </div>

    <div class="text-center mt-6 text-xs text-gray-500 space-y-2">
        <div>
            <a href="/tug-of-war/about.php" class="text-blue-600 hover:underline font-medium">About</a> &bull;
            <a href="/tug-of-war/manual.php" class="text-blue-600 hover:underline font-medium">Manual</a> &bull;
            <a href="/tug-of-war/api.php" class="text-blue-600 hover:underline font-medium">API Docs</a> &bull;
            <a href="/tools-database/" class="hover:underline">All Tools</a> &bull;
            <a href="/help.php?app=tug-of-war" class="hover:underline">Get Help</a>
        </div>
        <div class="text-[11px] text-gray-400">
            Built with joyful friction by <a href="/" class="text-gray-700 font-semibold hover:underline">TheScovells</a> &bull;
            <a href="https://github.com/thescovells/tug-of-war" target="_blank" rel="noopener noreferrer" class="hover:underline">GitHub (GPL 3.0)</a> &bull;
            <a href="/privacy.php" class="hover:underline">Privacy</a>
        </div>
    </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const btn = this.querySelector('button[type="submit"]');
            const statusDiv = document.getElementById('statusMessage');
            
            btn.disabled = true;
            btn.innerHTML = 'Sending...';
            statusDiv.className = 'mt-4 text-center text-sm';
            statusDiv.innerHTML = '';
            
            try {
                const response = await fetch('api/request_magic_link.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    statusDiv.innerHTML = '<span class="text-green-600">Magic link sent! Please check your email.</span>';
                    this.reset();
                } else {
                    statusDiv.innerHTML = `<span class="text-red-600">${data.error || 'Failed to send link.'}</span>`;
                    btn.disabled = false;
                }
            } catch (err) {
                statusDiv.innerHTML = '<span class="text-red-600">An error occurred. Please try again.</span>';
                btn.disabled = false;
            } finally {
                btn.innerHTML = 'Send Magic Link';
            }
        });
    </script>
</body>
</html>
