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

            <!-- Right TOC & Sticky Note -->
            <?php
            $currentUser = \Sphp\Auth\Auth::user();
            $isStudent = $currentUser && ($currentUser['role'] ?? 'student') === 'student';
            $stickyNotesByLine = ($currentUser && !empty($lesson['id']))
                ? \App\Services\LmsNotes::getStickyNotesForLesson((int) $lesson['id'], (int) $currentUser['id'])
                : [];
            $csrfToken = $_SESSION['csrf_token'] ?? '';
            ?>
            <?php if (!empty($toc) || !empty($stickyNotesByLine) || $isStudent): ?>
                <aside class="hidden xl:block w-56 shrink-0 sticky top-12 space-y-6">
                    <?php if (!empty($toc)): ?>
                        <div class="space-y-3">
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
                        </div>
                    <?php endif; ?>

                    <style>
                        @keyframes stickyNoteFall {
                            0% {
                                transform: translateY(0) rotate(0deg);
                                opacity: 1;
                            }
                            25% {
                                transform: translateY(6px) rotate(3deg);
                                opacity: 1;
                            }
                            100% {
                                transform: translateY(72px) rotate(12deg);
                                opacity: 0;
                            }
                        }
                        @keyframes stickyNoteEnter {
                            0% {
                                transform: translateY(-10px) scale(0.97);
                                opacity: 0;
                            }
                            100% {
                                transform: translateY(0) scale(1);
                                opacity: 1;
                            }
                        }
                        @keyframes pinPullOut {
                            0% {
                                transform: translate(0, 0) rotate(0deg);
                                opacity: 1;
                            }
                            100% {
                                transform: translate(8px, -16px) rotate(24deg);
                                opacity: 0;
                            }
                        }
                        .sticky-pin-pulling {
                            animation: pinPullOut 160ms ease-out forwards;
                        }
                        .sticky-note-falling {
                            animation: stickyNoteFall 320ms cubic-bezier(0.4, 0, 1, 1) forwards;
                        }
                        .sticky-note-entering {
                            animation: stickyNoteEnter 220ms ease-out forwards;
                        }
                    </style>
                    <div id="sticky-note-panel" class="hidden relative bg-[#fef9c3] dark:bg-amber-950/80 text-stone-800 dark:text-amber-100 p-4 pr-8 shadow-[2px_4px_12px_rgba(0,0,0,0.08)] border border-amber-200/80 dark:border-amber-800/60 rounded-sm space-y-2">
                        <!-- Top-right next arrow — click to cycle to next sticky note -->
                        <button type="button" id="sticky-note-fold" class="absolute top-2 right-2 p-1 rounded text-amber-800/70 hover:text-amber-950 hover:bg-amber-200/60 dark:text-amber-300/80 dark:hover:text-amber-100 dark:hover:bg-amber-900/50 transition-colors cursor-pointer" title="Next sticky note" aria-label="Next sticky note">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                        <div id="sticky-note-view" class="space-y-2 pb-4">
                            <h4 id="sticky-note-title" class="text-xs font-semibold text-stone-900 dark:text-amber-50"></h4>
                            <p id="sticky-note-content" class="text-xs text-stone-700 dark:text-amber-100/90 leading-relaxed whitespace-pre-wrap"></p>
                            <button type="button" id="sticky-note-edit-btn" class="absolute bottom-2.5 right-2.5 p-1 rounded text-amber-800/60 hover:text-amber-950 hover:bg-amber-200/60 dark:text-amber-300/70 dark:hover:text-amber-100 dark:hover:bg-amber-900/50 transition-colors cursor-pointer" title="Edit sticky note" aria-label="Edit sticky note">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            </button>
                        </div>
                        <form id="sticky-note-form" class="hidden space-y-2">
                            <input type="text" id="sticky-note-title-input" placeholder="Note title..." required maxlength="200" class="w-full bg-transparent border-b border-amber-400/50 dark:border-amber-700/60 pb-1 text-xs font-semibold text-stone-900 dark:text-amber-50 placeholder:text-stone-400 focus:outline-none focus:border-amber-600">
                            <textarea id="sticky-note-content-input" rows="6" placeholder="Write your note..." required class="w-full bg-transparent border-0 p-0 text-xs text-stone-700 dark:text-amber-100/90 leading-relaxed placeholder:text-stone-400 focus:outline-none resize-none"></textarea>
                            <div class="flex items-center justify-end gap-2.5 pt-1">
                                <button type="button" id="sticky-note-cancel-btn" class="text-[11px] text-stone-500 hover:text-stone-800 dark:text-amber-300/70 dark:hover:text-amber-100 cursor-pointer">Cancel</button>
                                <button type="submit" class="px-2.5 py-0.5 rounded bg-amber-600/90 hover:bg-amber-700 text-white text-[11px] font-medium cursor-pointer">Save</button>
                            </div>
                        </form>
                    </div>
                </aside>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ask Teacher Modal -->
    <div id="ask-teacher-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="w-full max-w-lg rounded-card bg-surface border border-line shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-line">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Ask Teacher</h3>
                    <p class="text-[11px] text-muted">Sends into your direct chat with the course teacher.</p>
                </div>
                <button type="button" id="ask-teacher-close" class="p-1 rounded text-muted hover:text-ink cursor-pointer bg-transparent border-0" aria-label="Close">✕</button>
            </div>
            <form id="ask-teacher-form" class="p-5 space-y-4">
                <div id="ask-teacher-quote-wrap" class="hidden rounded-control border-l-2 border-brand bg-subtle px-3 py-2">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-brand mb-1">Selected excerpt</p>
                    <p id="ask-teacher-quote" class="text-xs text-muted line-clamp-4 whitespace-pre-wrap"></p>
                </div>
                <div>
                    <label for="ask-teacher-body" class="block text-xs font-medium text-muted mb-1.5">Your question</label>
                    <textarea id="ask-teacher-body" rows="4" required maxlength="4000" placeholder="What part of this would you like explained?" class="w-full rounded-control bg-subtle border border-line px-3.5 py-2.5 text-sm text-ink placeholder:text-muted focus:outline-none focus:border-brand focus:bg-surface resize-y"></textarea>
                </div>
                <p id="ask-teacher-error" class="hidden text-xs text-danger"></p>
                <div class="flex items-center justify-between gap-3 pt-1">
                    <a id="ask-teacher-open-link" href="/chats" class="hidden text-xs font-medium text-brand hover:underline">Open chat →</a>
                    <div class="flex items-center gap-2 ml-auto">
                        <button type="button" id="ask-teacher-cancel" class="px-3.5 py-2 rounded-control border border-line text-xs font-medium text-muted hover:text-ink bg-transparent cursor-pointer">Cancel</button>
                        <button type="submit" id="ask-teacher-submit" class="px-4 py-2 rounded-control bg-brand hover:bg-brand-700 text-white text-xs font-semibold cursor-pointer">Send Question</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            if (typeof hljs !== 'undefined') {
                hljs.highlightAll();
            }
            const stickyNotes = <?= json_encode($stickyNotesByLine, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const notePanel = document.getElementById('sticky-note-panel');
            const noteViewEl = document.getElementById('sticky-note-view');
            const noteTitleEl = document.getElementById('sticky-note-title');
            const noteContentEl = document.getElementById('sticky-note-content');
            const noteFoldBtn = document.getElementById('sticky-note-fold');
            const noteEditBtn = document.getElementById('sticky-note-edit-btn');
            const noteForm = document.getElementById('sticky-note-form');
            const noteTitleInput = document.getElementById('sticky-note-title-input');
            const noteContentInput = document.getElementById('sticky-note-content-input');
            const noteCancelBtn = document.getElementById('sticky-note-cancel-btn');
            const csrfToken = <?= json_encode($csrfToken) ?>;
            const courseId = <?= (int) ($course['id'] ?? 0) ?>;
            const lessonId = <?= (int) ($lesson['id'] ?? 0) ?>;
            let currentNoteLine = null;
            let formMode = 'edit'; // 'edit' | 'add'

            const setPanelMode = (mode) => {
                if (mode === 'form') {
                    noteViewEl?.classList.add('hidden');
                    noteForm?.classList.remove('hidden');
                } else {
                    noteForm?.classList.add('hidden');
                    noteViewEl?.classList.remove('hidden');
                }
            };

            const showStickyNote = (line, animateTurn = false) => {
                const note = stickyNotes && stickyNotes[line];
                if (!note || !notePanel) return;
                currentNoteLine = String(line);
                setPanelMode('view');

                if (animateTurn) {
                    notePanel.classList.remove('sticky-note-falling', 'sticky-note-entering');
                    void notePanel.offsetWidth;
                    notePanel.classList.add('sticky-note-falling');
                    setTimeout(() => {
                        noteTitleEl.textContent = note.title || 'Sticky Note';
                        noteContentEl.textContent = note.content || '';
                        notePanel.classList.remove('sticky-note-falling');
                        notePanel.classList.add('sticky-note-entering');
                    }, 320);
                } else {
                    noteTitleEl.textContent = note.title || 'Sticky Note';
                    noteContentEl.textContent = note.content || '';
                    notePanel.classList.remove('hidden');
                }
            };

            const bindPin = (btn) => {
                btn.addEventListener('click', () => {
                    showStickyNote(btn.getAttribute('data-line'));
                });
            };

            document.querySelectorAll('.sticky-note-pin').forEach(bindPin);

            noteFoldBtn?.addEventListener('click', () => {
                const noteLines = Object.keys(stickyNotes || {});
                if (!noteLines.length) return;
                const idx = noteLines.indexOf(currentNoteLine);
                const nextLine = noteLines[(idx + 1) % noteLines.length];
                showStickyNote(nextLine, true);
            });

            noteEditBtn?.addEventListener('click', () => {
                const note = stickyNotes && stickyNotes[currentNoteLine];
                if (!note) return;
                formMode = 'edit';
                noteTitleInput.value = note.title || '';
                noteContentInput.value = note.content || '';
                setPanelMode('form');
                noteTitleInput.focus();
            });

            noteCancelBtn?.addEventListener('click', () => {
                if (formMode === 'add' && !(stickyNotes && stickyNotes[currentNoteLine])) {
                    notePanel?.classList.add('hidden');
                } else {
                    setPanelMode('view');
                }
            });

            noteForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const title = noteTitleInput.value.trim();
                const content = noteContentInput.value.trim();
                if (!title || !content) return;

                const isEdit = formMode === 'edit' && stickyNotes[currentNoteLine]?.id;
                const url = isEdit ? '/notes/edit' : '/notes/sticky';
                const payload = isEdit
                    ? { id: stickyNotes[currentNoteLine].id, title, content, csrf_token: csrfToken }
                    : { course_id: courseId, lesson_id: lessonId, line_number: Number(currentNoteLine), title, content, csrf_token: csrfToken };

                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!json.success || !json.note) return;

                stickyNotes[currentNoteLine] = json.note;
                if (!isEdit) {
                    const p = document.querySelector(`.lms-prose p[data-line="${currentNoteLine}"]`);
                    if (p && !p.querySelector('.sticky-note-pin')) {
                        p.className = 'text-[15px] leading-[1.8] mb-4 bg-amber-50/40 dark:bg-amber-950/15 border-l border-amber-400/70 pl-3 text-ink';
                        const pin = document.createElement('button');
                        pin.type = 'button';
                        pin.className = 'sticky-note-pin inline-flex items-center ml-1 px-1 py-0.5 text-[11px] opacity-70 hover:opacity-100 transition-opacity align-baseline cursor-pointer';
                        pin.setAttribute('data-line', currentNoteLine);
                        pin.title = 'View sticky note';
                        pin.textContent = '📌';
                        bindPin(pin);
                        p.appendChild(document.createTextNode(' '));
                        p.appendChild(pin);
                    }
                }
                showStickyNote(currentNoteLine);
            });

            document.addEventListener('lms:add-sticky-note', (e) => {
                const line = e.detail?.line;
                if (!line) return;
                currentNoteLine = String(line);
                const existing = stickyNotes && stickyNotes[currentNoteLine];
                if (existing) {
                    showStickyNote(currentNoteLine);
                    return;
                }
                formMode = 'add';
                noteTitleInput.value = '';
                noteContentInput.value = '';
                setPanelMode('form');
                notePanel?.classList.remove('hidden');
                noteTitleInput?.focus();
            });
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

            // Ask Teacher modal (posts to /chats/ask, reusing the single student<->teacher chat)
            const askModal = document.getElementById('ask-teacher-modal');
            const askForm = document.getElementById('ask-teacher-form');
            const askQuoteWrap = document.getElementById('ask-teacher-quote-wrap');
            const askQuoteEl = document.getElementById('ask-teacher-quote');
            const askBody = document.getElementById('ask-teacher-body');
            const askErr = document.getElementById('ask-teacher-error');
            const askSubmit = document.getElementById('ask-teacher-submit');
            const isSignedIn = <?= !empty($currentUser) ? 'true' : 'false' ?>;
            const currentUserId = <?= (int) ($currentUser['id'] ?? 0) ?>;
            const courseTeacherId = <?= (int) ($course['teacher_id'] ?? 0) ?>;
            let askQuotedText = '';

            const closeAskModal = () => {
                askModal?.classList.add('hidden');
                askErr?.classList.add('hidden');
            };

            document.getElementById('ask-teacher-close')?.addEventListener('click', closeAskModal);
            document.getElementById('ask-teacher-cancel')?.addEventListener('click', closeAskModal);
            askModal?.addEventListener('click', (e) => {
                if (e.target === askModal) closeAskModal();
            });

            document.addEventListener('lms:ask-teacher', (e) => {
                if (!isSignedIn) {
                    if (window.toast) window.toast.info('Sign in to ask your teacher a question.');
                    else window.location.href = '/login';
                    return;
                }
                if (!courseTeacherId) {
                    if (window.toast) window.toast.warning('This course does not have a teacher assigned yet.');
                    return;
                }
                if (currentUserId === courseTeacherId) {
                    if (window.toast) window.toast.info('You are the teacher of this course. Open Chats to message students.');
                    return;
                }
                askQuotedText = (e.detail?.text || '').trim();
                if (askQuotedText) {
                    askQuoteEl.textContent = askQuotedText;
                    askQuoteWrap?.classList.remove('hidden');
                } else {
                    askQuoteWrap?.classList.add('hidden');
                }
                askBody.value = '';
                askErr?.classList.add('hidden');
                askModal?.classList.remove('hidden');
                askBody?.focus();
            });

            askForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const body = askBody.value.trim();
                if (!body) return;
                askSubmit.disabled = true;
                askSubmit.textContent = 'Sending...';
                askErr?.classList.add('hidden');
                try {
                    const res = await fetch('/chats/ask', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-Token': csrfToken,
                        },
                        body: JSON.stringify({
                            course_id: courseId,
                            lesson_id: lessonId,
                            quoted_text: askQuotedText,
                            body,
                            csrf_token: csrfToken,
                        }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        askErr.textContent = json.error || 'Could not send question.';
                        askErr.classList.remove('hidden');
                        return;
                    }
                    closeAskModal();
                    if (window.toast) {
                        window.toast.success('Question sent to your teacher! Opening Chats or continue reading.');
                    }
                } catch {
                    askErr.textContent = 'Network error. Please try again.';
                    askErr.classList.remove('hidden');
                } finally {
                    askSubmit.disabled = false;
                    askSubmit.textContent = 'Send Question';
                }
            });
        })();
    </script>
</body>
</html>
