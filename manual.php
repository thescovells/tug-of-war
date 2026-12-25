<?php
$app_slug = 'tug-of-war';
$page_title = 'Facilitator Manual - Tug of War';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-dark text-brand-orange text-xs font-black uppercase tracking-widest px-3 py-1">Facilitator Playbook</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Facilitator Manual
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                How to design bipole alignment surveys, launch multi-wave Delphi tracking, and interpret consensus and divergence dashboards.
            </p>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">01</span>
                <h3 class="font-display font-black text-2xl uppercase">Create Your Alignment Project</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Sign In via Magic Link:</strong> Visit <a href="/tug-of-war/login.php" class="text-brand-orange underline font-semibold">/tug-of-war/login.php</a> and enter your email for a passwordless 15-minute sign-in link.</li>
                <li><strong>Build Manually or Import CSVs:</strong> Use <em>+ Build Project</em> in the Dashboard or upload 3 CSVs (Profiling Questions, Bipole Rating Scales, and 2D Matrices). See the built-in <a href="/tug-of-war/schema_guide.php" class="text-brand-orange underline font-semibold">CSV Schema Guide</a> and <a href="/tug-of-war/builder_guide.php" class="text-brand-orange underline font-semibold">Builder Guide</a> for exact formatting.</li>
                <li><strong>Schema Lock Safety:</strong> Once a Wave receives its first respondent, question IDs and matrix bindings lock automatically to preserve longitudinal statistical integrity.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border-alt space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-dark text-brand-orange font-display font-black text-xl px-3 py-1">02</span>
                <h3 class="font-display font-black text-2xl uppercase">Launch Anonymous Survey Waves</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Create Wave 1:</strong> Inside your project, create an active Wave and share its unique survey URL (<code class="bg-gray-100 px-1.5 py-0.5 text-xs">/tug-of-war/survey.php?slug=...</code>). Respondents need no login; duplicate submissions are prevented by a scoped completion cookie.</li>
                <li><strong>De-Biased Respondent Flow:</strong> Bipole rating questions appear first in randomized order (defaulting to neutral 0), with demographic/profiling questions appended at the end to prevent priming bias.</li>
                <li><strong>Follow-Up Waves (Delphi):</strong> After a strategy workshop, create Wave 2 linked to Wave 1 as its <em>Previous Wave</em> to measure how consensus shifted.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">03</span>
                <h3 class="font-display font-black text-2xl uppercase">Read the Results &amp; Convergence Math</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Standard vs. Epistemic Weighted Mean:</strong> Compare the raw room mean against the confidence-weighted mean to see if high-certainty experts disagree with the room average.</li>
                <li><strong>Consensus Score (0&ndash;100%):</strong> Calculated from sample standard deviation (<code class="bg-gray-100 px-1.5 py-0.5 text-xs">MAX(0, (1 - SD / 2) * 100)</code>). Low scores highlight hidden fault lines.</li>
                <li><strong>Anonymity Threshold:</strong> Filtering by profiling groups with fewer than 3 respondents automatically masks results to protect respondent anonymity.</li>
                <li><strong>Comparative Wave Vectors:</strong> Toggle previous wave overlays to view directional arrows connecting past and current centroids.</li>
            </ul>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/tug-of-war/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Open Tug of War &rarr;
            </a>
            <a href="/tug-of-war/api.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                API &amp; Agent Docs
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
