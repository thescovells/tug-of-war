<?php
$app_slug = 'tug-of-war';
$page_title = 'API Documentation - Tug of War';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">JSON API &amp; Agent Reference</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                API Documentation
            </h2>
            <p class="text-lg text-gray-700 font-medium max-w-3xl">
                Tug of War exposes JSON endpoints under <code class="bg-gray-200 px-2 py-0.5 text-sm">/tug-of-war/api/*.php</code> for passwordless auth, project/CSV setup, anonymous survey submission, and aggregated alignment results.
            </p>
        </div>

        <div class="bg-brand-dark text-brand-light p-6 md:p-8 messy-border space-y-3">
            <h3 class="font-display font-black text-xl uppercase text-brand-orange">Session, CSRF &amp; Privacy Guarantees</h3>
            <ul class="space-y-2 text-sm text-gray-300 list-disc list-inside">
                <li><strong>Session Cookie:</strong> Scoped strictly to <code class="text-white">/tug-of-war/</code> under <code class="text-white">tug_of_war_session</code> (HttpOnly, SameSite=Lax).</li>
                <li><strong>CSRF Protection:</strong> All state-changing <code class="text-white">POST</code> requests require a valid <code class="text-white">X-CSRF-Token</code> header or <code class="text-white">csrf_token</code> field matching the active session.</li>
                <li><strong>Tenant Isolation:</strong> All project, wave, and results queries verify <code class="text-white">user_id</code> ownership server-side.</li>
                <li><strong>K-Anonymity Guard:</strong> <code class="text-white">api/get_results.php</code> masks filtered subsets with fewer than 3 respondents.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Authentication</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/request_magic_link.php</code>
                <p class="text-xs text-gray-600">Generates a 15-minute SHA-256 hashed magic link and emails it to the user (auto-provisioning new tenant accounts).</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Project &amp; Schema Management</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/create_project_manual.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/edit_project_manual.php &amp; import_csv.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/delete_project.php</code>
                <p class="text-xs text-gray-600">Create, edit, CSV-import, or delete alignment projects and their questions/matrices.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Waves &amp; Survey Submission</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/submit_survey.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /tug-of-war/api/clear_wave_data.php &amp; delete_wave.php</code>
                <p class="text-xs text-gray-600">Accept anonymous respondent answers (dropping a scoped completion cookie) or reset/remove waves.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Results &amp; Delphi Analytics</h4>
                <code class="block text-xs bg-gray-100 p-2">GET /tug-of-war/api/get_results.php?wave_id=...</code>
                <p class="text-xs text-gray-600">Returns 1D means, epistemic weighted means, SDs, Consensus Scores, 2D matrix coordinates, and comparative previous-wave centroids.</p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
