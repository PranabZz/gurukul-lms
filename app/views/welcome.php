@layout('app', ['title' => 'Gurukul · Courses, Markdown lessons and Rough.js diagrams'])

<?php
$user = $user ?? null;
$isAdmin = ($user['role'] ?? 'user') === 'admin';
$courses = $courses ?? [];
$lessonCounts = $lessonCounts ?? [];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<body class="relative bg-canvas text-ink font-sans antialiased min-h-screen overflow-x-hidden">
    @component('toaster')

    <!-- Stippled Himalayan particle terrain -->
    <div aria-hidden="true" class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <canvas id="himalaya-canvas" class="w-full h-full will-change-transform transition-transform duration-300 ease-out"></canvas>
    </div>

    <div class="relative z-10 min-h-screen flex flex-col">
        <!-- Nav -->
        <nav class="w-full max-w-6xl mx-auto px-6 sm:px-10 py-6 flex items-center justify-between" aria-label="Main">
            <a href="/" class="text-xl font-bold tracking-tight text-brand">Gurukul<span class="text-ink">.</span></a>
            <div class="flex items-center gap-2.5">
                <?php if ($user): ?>
                    <form action="/logout" method="POST" class="m-0">
                        <?php csrf(); ?>
                        <button type="submit" class="btn bg-transparent text-muted hover:text-ink">Log out</button>
                    </form>
                    <a href="/dashboard" class="btn btn-primary"><?= $isAdmin ? 'Admin studio' : 'My dashboard' ?></a>
                <?php else: ?>
                    <a href="/login" class="btn bg-transparent text-muted hover:text-ink">Sign in</a>
                    <a href="/register" class="btn btn-primary">Join as student</a>
                <?php endif; ?>
                <?= component('theme-toggle', ['class' => 'w-9 h-9 inline-flex items-center justify-center rounded-full !text-muted hover:!text-ink']) ?>
            </div>
        </nav>

        <main class="w-full max-w-6xl mx-auto px-6 sm:px-10 flex-1 pt-6 sm:pt-10 pb-12">
            <!-- Hero: sits in the clear sky above the ridges -->
            <section class="max-w-2xl">
                <h1 class="text-4xl sm:text-6xl font-semibold tracking-tight leading-[1.06]">
                    Learn by building.<br>
                    <span class="text-brand">One lesson at a time.</span>
                </h1>
                <p class="mt-5 text-base text-muted leading-relaxed max-w-sm">
                    Markdown courses with hand-drawn diagrams. Track your progress lesson by lesson.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <?php if ($user): ?>
                        <a href="/dashboard" class="btn btn-primary h-11 px-5 rounded-full">Go to dashboard &rarr;</a>
                        <a href="/courses" class="btn btn-ghost h-11 px-5 rounded-full">Browse courses</a>
                    <?php else: ?>
                        <a href="/register" class="btn btn-primary h-11 px-5 rounded-full">Start learning free &rarr;</a>
                        <a href="#courses" class="btn btn-ghost h-11 px-5 rounded-full">See courses</a>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Breathing room so the peaks stand clear -->
            <div class="h-40 sm:h-64"></div>

            <!-- Public catalog -->
            <section id="courses" class="space-y-5 scroll-mt-6" aria-labelledby="courses-title">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <h2 id="courses-title" class="text-xl font-semibold tracking-tight">Available courses</h2>
                        <p class="text-[13px] text-muted mt-0.5"><?= count($courses) ?> published and open to everyone</p>
                    </div>
                </div>

                <?php if (empty($courses)): ?>
                    <p class="card bg-surface/85 backdrop-blur p-8 text-center text-[13px] text-muted">No public courses yet. Sign in as an admin to create one.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($courses as $c): $cid = (int) $c['id']; ?>
                            <a href="/learn/<?= rawurlencode($c['slug']) ?>" class="group card bg-surface/85 backdrop-blur p-5 flex flex-col gap-4 hover:border-brand transition-colors">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="w-10 h-10 rounded-control bg-brand text-white inline-flex items-center justify-center"><?= component('ui/icon', ['name' => 'book', 'class' => 'w-5 h-5']) ?></span>
                                    <?= component('ui/chip', ['label' => (int) ($lessonCounts[$cid] ?? 0) . ' lessons']) ?>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-[15px] font-semibold group-hover:text-brand transition-colors"><?= $e($c['title']) ?></h3>
                                    <?php if (!empty($c['description'])): ?>
                                        <p class="text-[13px] text-muted mt-1 line-clamp-3"><?= $e($c['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[13px] font-semibold text-brand">Open course &rarr;</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <footer class="w-full max-w-6xl mx-auto px-6 sm:px-10 py-6 text-xs text-muted">
            Built with S-PHP
        </footer>
    </div>

    <script src="<?= asset('js/himalaya.js') ?>"></script>
</body>
</html>
