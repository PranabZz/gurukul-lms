@layout('docs', ['title' => ($lesson['title'] ?? 'Lesson') . ' · ' . ($course['title'] ?? 'Course') . ' · Gurukul'])

<?php
$courseSlug = $course['slug'];
$lessonSlug = $lesson['slug'];
$lessonId = (int) $lesson['id'];
$isCompleted = isset($completedIds[$lessonId]);
$totalLessons = max(1, (int) ($totalLessons ?? 1));
$completedCount = (int) ($completedCount ?? 0);
$pct = min(100, (int) round(($completedCount / $totalLessons) * 100));
$isAdmin = !empty($isAdmin);
$isEnrolled = !empty($isEnrolled);
$isCourseComplete = !empty($isCourseComplete);
$completionQuiz = $completionQuiz ?? null;
$quizUrl = $completionQuiz ? '/quizzes/' . (int) $completionQuiz['id'] : null;
?>

<body class="bg-canvas text-ink antialiased selection:bg-brand/30 selection:text-ink">
    @component('toaster')

    <!-- Mobile Sticky Top Bar -->
    <div class="lg:hidden sticky top-0 z-30 flex items-center justify-between px-4 py-3 bg-surface/95 backdrop-blur border-b border-line">
        <button type="button" id="mobile-menu-open" class="inline-flex items-center gap-2 text-xs font-medium text-ink bg-transparent border-0 cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span class="truncate max-w-[200px]"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </button>
        <a href="<?= !empty($user) ? '/dashboard' : '/catalog' ?>" class="text-xs text-muted hover:text-ink">
            <?= !empty($user) ? 'Dashboard' : 'Courses' ?>
        </a>
    </div>

    <!-- Mobile Backdrop -->
    <div id="mobile-sidebar-backdrop" class="hidden fixed inset-0 z-30 bg-black/70 lg:hidden"></div>

    <!-- Left Course Sidebar (Desktop fixed + Mobile slide-out drawer) -->
    <aside id="course-sidebar" class="-translate-x-full lg:translate-x-0 transition-transform duration-200 fixed inset-y-0 left-0 w-[280px] flex flex-col border-r border-line bg-surface z-40">
        <div class="p-5 border-b border-line space-y-3">
            <div class="flex items-center justify-between">
                <a href="<?= !empty($user) ? '/dashboard' : '/catalog' ?>" class="inline-flex items-center gap-1.5 text-xs text-muted hover:text-ink transition-colors">
                    ← <?= !empty($user) ? 'Back to LMS' : 'All Courses' ?>
                </a>
                <div class="flex items-center gap-2">
                <?= component('theme-toggle', ['class' => 'w-8 h-8 inline-flex items-center justify-center rounded-full border border-line !text-muted hover:!text-ink']) ?>
                <button type="button" id="mobile-menu-close" class="lg:hidden text-muted hover:text-ink text-sm bg-transparent border-0 cursor-pointer">✕</button>
                </div>
            </div>
            <h2 class="text-sm font-semibold text-ink leading-snug">
                <a href="/catalog/<?= rawurlencode($courseSlug) ?>" class="hover:text-brand transition-colors">
                    <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </h2>
            <div class="space-y-1.5">
                <div class="flex justify-between text-[11px] text-muted">
                    <span>Course Progress</span>
                    <span><?= $completedCount ?>/<?= $totalLessons ?> (<?= $pct ?>%)</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-subtle overflow-hidden">
                    <div class="h-full bg-success rounded-full transition-all" style="width: <?= $pct ?>%"></div>
                </div>
                <?php if (empty($user)): ?>
                    <p class="text-[10px] text-muted">Guest progress is saved in this browser session.</p>
                <?php endif; ?>
            </div>
            <?php if ($completionQuiz): ?>
                <?php if ($isCourseComplete): ?>
                    <?php if (!empty($user)): ?>
                        <a href="<?= $quizUrl ?>" class="block text-center px-3 py-2 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors">
                            Take Final Quiz →
                        </a>
                    <?php else: ?>
                        <a href="/register?next=<?= rawurlencode($quizUrl) ?>" class="block text-center px-3 py-2 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors">
                            Sign Up to Take Final Quiz →
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="rounded-lg border border-line bg-subtle/60 px-3 py-2 text-[11px] text-muted">
                        <p class="font-medium text-ink truncate">Final Quiz: <?= htmlspecialchars($completionQuiz['title'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mt-0.5">Complete 100% of lessons to unlock.</p>
                    </div>
                <?php endif; ?>
            <?php elseif (empty($user)): ?>
                <a href="/login" class="block text-center px-3 py-1.5 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors">
                    Sign in to save progress
                </a>
            <?php endif; ?>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 space-y-5">
            <?php foreach ($modules ?? [] as $mod): ?>
                <div>
                    <p class="px-2.5 text-[11px] font-semibold text-muted mb-2">
                        <?= htmlspecialchars($mod['label'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <ul class="space-y-0.5">
                        <?php foreach ($mod['lessons'] as $item): ?>
                            <?php
                            $active = $item['slug'] === $lessonSlug;
                            $done = isset($completedIds[(int) $item['id']]);
                            $isDraft = (int) ($item['is_published'] ?? 1) === 0;
                            ?>
                            <li>
                                <a href="/learn/<?= rawurlencode($courseSlug) ?>/<?= rawurlencode($item['slug']) ?>" class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-xs transition-colors <?= $active ? 'bg-brand/15 text-ink font-medium border border-brand/30' : 'text-muted hover:text-ink hover:bg-subtle' ?>">
                                    <span class="truncate">
                                        <?= htmlspecialchars($item['nav_label'] ?: $item['title'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($isDraft): ?>
                                            <span class="text-[10px] text-warning ml-1">[Draft]</span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($done): ?>
                                        <span class="text-success shrink-0 font-bold" title="Completed">✓</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>

        <?php if ($isAdmin): ?>
            <div class="p-4 border-t border-line flex items-center gap-2">
                <a href="/courses/<?= (int) $course['id'] ?>/lessons/<?= $lessonId ?>/edit" class="flex-1 text-center px-3 py-2 rounded-lg bg-subtle border border-line text-xs text-ink hover:text-ink transition-colors">
                    Edit Lesson
                </a>
                <a href="/courses/<?= (int) $course['id'] ?>" class="px-3 py-2 rounded-lg border border-line text-xs text-muted hover:text-ink transition-colors">
                    Studio
                </a>
            </div>
        <?php endif; ?>
    </aside>

    <!-- Main Lesson Area -->
    <div class="lg:pl-[280px] min-h-screen">
        <div class="max-w-[1120px] mx-auto px-6 sm:px-10 lg:px-14 py-10 lg:py-14 flex items-start gap-12">
            <main class="min-w-0 flex-1 max-w-[740px]">
                <!-- Header -->
                <div class="pb-7 mb-8 border-b border-line">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                        <p class="text-xs font-semibold text-brand">
                            <?= htmlspecialchars($lesson['week_label'] ?? 'Lesson', ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <?php if ($isAdmin): ?>
                            <a href="/courses/<?= (int) $course['id'] ?>/lessons/<?= $lessonId ?>/edit" class="text-xs text-muted hover:text-ink transition-colors">
                                Edit in Markdown Studio →
                            </a>
                        <?php elseif (!empty($user) && !$isEnrolled && ($course['visibility'] ?? 'public') === 'public'): ?>
                            <form action="/courses/enroll" method="POST" class="m-0">
                                <?php csrf(); ?>
                                <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                                <button type="submit" class="px-3 py-1 rounded-md bg-subtle hover:bg-line text-xs text-ink cursor-pointer border border-line">
                                    + Enroll in Course
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-bold text-ink tracking-tight">
                        <?= htmlspecialchars($lesson['title'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <?php if (!empty($lesson['summary'])): ?>
                        <p class="text-base text-muted mt-3 leading-relaxed">
                            <?= htmlspecialchars($lesson['summary'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Rendered Markdown + Rough.js Content -->
                <article class="lms-prose" data-ask-ai="<?= htmlspecialchars($lesson['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?= $renderedHtml ?? '' ?>
                </article>

                <!-- Mark Complete Bar (available for both signed-in students and guests on public courses) -->
                <div class="mt-10 pt-6 border-t border-line flex flex-wrap items-center justify-between gap-4">
                    <p class="text-xs text-muted">
                        <?= $isCompleted
                            ? 'You have completed this lesson.'
                            : ($completionQuiz ? 'Mark complete to track your progress and unlock the final quiz at 100%.' : 'Finished this lesson? Mark it complete to update your progress.') ?>
                    </p>
                    <div class="flex items-center gap-2.5">
                        <form action="/learn/<?= rawurlencode($courseSlug) ?>/<?= rawurlencode($lessonSlug) ?>/complete" method="POST" class="m-0">
                            <?php csrf(); ?>
                            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-medium transition-colors cursor-pointer <?= $isCompleted
                                ? 'bg-success/15 text-success border border-success/30 hover:bg-success/25'
                                : 'border border-line text-ink hover:bg-subtle bg-transparent' ?>">
                                <?= $isCompleted ? '✓ Completed' : 'Mark Complete' ?>
                            </button>
                        </form>
                        <?php if (!$isCompleted && !empty($nextLesson)): ?>
                            <form action="/learn/<?= rawurlencode($courseSlug) ?>/<?= rawurlencode($lessonSlug) ?>/complete" method="POST" class="m-0">
                                <?php csrf(); ?>
                                <input type="hidden" name="next_slug" value="<?= htmlspecialchars($nextLesson['slug'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors cursor-pointer">
                                    Complete &amp; Next →
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 100% Completion Quiz Unlock Banner -->
                <?php if ($completionQuiz && $isCourseComplete): ?>
                    <div class="mt-6 rounded-xl border border-brand/40 bg-brand/10 p-5 flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1 max-w-md">
                            <p class="text-xs font-semibold text-brand">Course 100% Complete</p>
                            <h3 class="text-base font-semibold text-ink">
                                <?= htmlspecialchars($completionQuiz['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="text-xs text-muted">
                                <?php if (!empty($user)): ?>
                                    You finished every lesson in this course. Take the final assessment now.
                                <?php else: ?>
                                    An account is required to take the final quiz. Sign in or create a free account—your 100% progress will transfer automatically.
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <?php if (!empty($user)): ?>
                                <a href="<?= $quizUrl ?>" class="px-4 py-2.5 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors">
                                    Take Final Quiz →
                                </a>
                            <?php else: ?>
                                <a href="/register?next=<?= rawurlencode($quizUrl) ?>" class="px-4 py-2.5 rounded-lg bg-brand hover:bg-brand-700 text-white text-xs font-medium transition-colors">
                                    Create Account &amp; Take Quiz →
                                </a>
                                <a href="/login?next=<?= rawurlencode($quizUrl) ?>" class="px-4 py-2.5 rounded-lg border border-line bg-surface hover:bg-subtle text-ink text-xs font-medium transition-colors">
                                    Sign In
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Prev / Next Navigation -->
                <div class="mt-8 pt-6 border-t border-line grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <?php if (!empty($prevLesson)): ?>
                        <a href="/learn/<?= rawurlencode($courseSlug) ?>/<?= rawurlencode($prevLesson['slug']) ?>" class="rounded-xl border border-line bg-surface p-4 hover:border-muted/50 transition-colors">
                            <p class="text-[11px] text-muted">← Previous</p>
                            <p class="text-sm font-medium text-ink mt-1"><?= htmlspecialchars($prevLesson['title'], ENT_QUOTES, 'UTF-8') ?></p>
                        </a>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <?php if (!empty($nextLesson)): ?>
                        <a href="/learn/<?= rawurlencode($courseSlug) ?>/<?= rawurlencode($nextLesson['slug']) ?>" class="rounded-xl border border-line bg-surface p-4 text-right hover:border-muted/50 transition-colors">
                            <p class="text-[11px] text-muted">Next →</p>
                            <p class="text-sm font-medium text-ink mt-1"><?= htmlspecialchars($nextLesson['title'], ENT_QUOTES, 'UTF-8') ?></p>
                        </a>
                    <?php endif; ?>
                </div>
            </main>

            <!-- Right TOC -->
            <?php if (!empty($toc)): ?>
                <aside class="hidden xl:block w-56 shrink-0 sticky top-12 space-y-3">
                    <p class="text-[11px] font-semibold text-muted">On This Page</p>
                    <ul class="space-y-2 text-xs border-l border-line pl-3">
                        <?php foreach ($toc as $item): ?>
                            <li class="<?= ($item['level'] ?? 2) === 3 ? 'pl-3' : '' ?>">
                                <a href="#<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>" class="text-muted hover:text-ink transition-colors">
                                    <?= htmlspecialchars($item['heading'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </aside>
            <?php endif; ?>
        </div>
    </div>

    <script>
        (function () {
            if (typeof hljs !== 'undefined') {
                hljs.highlightAll();
            }
            const sidebar = document.getElementById('course-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            const openDrawer = () => {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
            };
            const closeDrawer = () => {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            };
            document.getElementById('mobile-menu-open')?.addEventListener('click', openDrawer);
            document.getElementById('mobile-menu-close')?.addEventListener('click', closeDrawer);
            backdrop?.addEventListener('click', closeDrawer);
        })();
    </script>
</body>
</html>
