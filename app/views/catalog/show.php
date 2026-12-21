@layout('app', ['title' => ($course['title'] ?? 'Course') . ' · Courses · Gurukul'])

<?php
$user = $user ?? null;
$course = $course ?? [];
$modules = $modules ?? [];
$outcomes = $outcomes ?? [];
$completedIds = $completedIds ?? [];
$completedCount = (int) ($completedCount ?? 0);
$totalLessons = (int) ($totalLessons ?? 0);
$progressPct = (int) ($progressPct ?? 0);
$resumeUrl = (string) ($resumeUrl ?? '/learn/' . rawurlencode((string) ($course['slug'] ?? '')));
$hasLessons = !empty($hasLessons);
$isManager = !empty($isManager);
$isEnrolled = !empty($isEnrolled);
$enrolledCount = (int) ($enrolledCount ?? 0);
$quizzes = $quizzes ?? [];
$assignmentCount = (int) ($assignmentCount ?? 0);
$completionQuiz = $completionQuiz ?? null;
$teacherName = (string) ($teacherName ?? 'Gurukul Faculty');
$teacherCourseCount = (int) ($teacherCourseCount ?? 1);
$teacherLearnerCount = (int) ($teacherLearnerCount ?? 0);
$otherCourses = $otherCourses ?? [];
$paletteIndex = (int) ($paletteIndex ?? 0);

$cid = (int) ($course['id'] ?? 0);
$slug = (string) ($course['slug'] ?? '');
$thumbnailUrl = \App\Models\LmsCourse::sanitizeThumbnail($course['thumbnail_url'] ?? null);
$introVideoId = \App\Models\LmsCourse::youtubeId($course['intro_video_url'] ?? null);
$isPrivate = ($course['visibility'] ?? 'public') === 'private';
$isPublished = (int) ($course['is_published'] ?? 1) === 1;
$moduleCount = count($modules);
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<body class="bg-canvas text-ink font-sans antialiased min-h-screen flex flex-col">
    @component('toaster')

    <?= component('catalog/navbar', ['user' => $user]) ?>

    <!-- Coursera-style Course Hero Banner -->
    <section class="relative overflow-hidden border-b border-line bg-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs text-muted mb-5" aria-label="Breadcrumb">
                <a href="/" class="hover:text-ink transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <a href="/catalog" class="hover:text-ink transition-colors">Courses</a>
                <span aria-hidden="true">/</span>
                <span class="text-ink font-medium truncate" aria-current="page"><?= $e($course['title'] ?? '') ?></span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                <!-- Left 8 cols: Title, Instructor, CTA -->
                <div class="lg:col-span-8 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <?= component('ui/chip', ['label' => $isPrivate ? 'Private course' : 'Free open course', 'variant' => $isPrivate ? 'warning' : 'brand']) ?>
                        <?php if (!$isPublished): ?>
                            <?= component('ui/chip', ['label' => 'Draft', 'variant' => 'neutral']) ?>
                        <?php endif; ?>
                        <?php if ($isEnrolled): ?>
                            <?= component('ui/chip', ['label' => 'Enrolled', 'variant' => 'success']) ?>
                        <?php endif; ?>
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight">
                        <?= $e($course['title'] ?? '') ?>
                    </h1>

                    <?php if (!empty($course['description'])): ?>
                        <p class="text-sm sm:text-base text-muted leading-relaxed max-w-2xl">
                            <?= $e($course['description']) ?>
                        </p>
                    <?php endif; ?>

                    <!-- Instructor line -->
                    <div class="flex items-center gap-2.5 pt-1">
                        <?= component('ui/avatar', ['name' => $teacherName, 'size' => 'sm']) ?>
                        <p class="text-sm">
                            <span class="text-muted">Instructor:</span>
                            <a href="#instructor" class="font-semibold text-ink hover:text-brand transition-colors ml-1"><?= $e($teacherName) ?></a>
                        </p>
                    </div>

                    <!-- Learner progress bar (if started or enrolled) -->
                    <?php if (($completedCount > 0 || $isEnrolled) && $totalLessons > 0): ?>
                        <div class="max-w-md rounded-control bg-subtle border border-line p-4 space-y-2">
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <span>Your progress</span>
                                <span class="tabular-nums <?= $progressPct === 100 ? 'text-success' : 'text-brand' ?>"><?= $completedCount ?> / <?= $totalLessons ?> lessons (<?= $progressPct ?>%)</span>
                            </div>
                            <?= component('ui/progress', ['value' => $progressPct, 'label' => 'Course progress']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Primary Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <?php if ($isManager): ?>
                            <a href="/courses/<?= $cid ?>" class="btn btn-primary h-11 px-6 text-sm">
                                Open Course Studio
                            </a>
                            <?php if ($hasLessons): ?>
                                <a href="<?= $e($resumeUrl) ?>" class="btn btn-ghost h-11 px-5 text-sm">
                                    <?= component('ui/icon', ['name' => 'play']) ?>
                                    Preview player
                                </a>
                            <?php endif; ?>
                        <?php elseif ($isEnrolled): ?>
                            <?php if ($hasLessons): ?>
                                <a href="<?= $e($resumeUrl) ?>" class="btn btn-primary h-11 px-6 text-sm">
                                    <?= component('ui/icon', ['name' => 'play']) ?>
                                    <?= $completedCount > 0 ? 'Continue learning' : 'Start learning' ?>
                                </a>
                            <?php endif; ?>
                            <a href="/courses/<?= $cid ?>" class="btn btn-ghost h-11 px-5 text-sm">
                                Course hub
                            </a>
                        <?php elseif ($user && !$isPrivate && $isPublished): ?>
                            <form action="/courses/enroll" method="POST" class="m-0">
                                <?php csrf(); ?>
                                <input type="hidden" name="course_id" value="<?= $cid ?>">
                                <button type="submit" class="btn btn-primary h-11 px-6 text-sm">
                                    Enroll for Free
                                </button>
                            </form>
                            <?php if ($hasLessons): ?>
                                <a href="<?= $e($resumeUrl) ?>" class="btn btn-ghost h-11 px-5 text-sm">
                                    <?= component('ui/icon', ['name' => 'play']) ?>
                                    Preview lesson 1
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($hasLessons): ?>
                                <a href="<?= $e($resumeUrl) ?>" class="btn btn-primary h-11 px-6 text-sm">
                                    <?= component('ui/icon', ['name' => 'play']) ?>
                                    <?= $completedCount > 0 ? 'Continue learning' : 'Start learning free' ?>
                                </a>
                            <?php endif; ?>
                            <a href="/register?next=<?= rawurlencode('/catalog/' . $slug) ?>" class="btn btn-ghost h-11 px-5 text-sm">
                                Join free to track progress
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($enrolledCount > 0): ?>
                        <p class="text-xs text-muted">
                            <span class="font-semibold text-ink tabular-nums"><?= number_format($enrolledCount) ?></span>
                            <?= $enrolledCount === 1 ? 'learner already enrolled' : 'learners already enrolled' ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($introVideoId): ?>
                        <div class="pt-3 max-w-xl space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-muted">Course preview</p>
                                <a href="https://www.youtube.com/watch?v=<?= $e($introVideoId) ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand hover:underline">
                                    Open on YouTube &rarr;
                                </a>
                            </div>
                            <div class="aspect-video w-full overflow-hidden rounded-xl border border-line bg-black shadow-sm">
                                <iframe
                                    src="https://www.youtube-nocookie.com/embed/<?= $e($introVideoId) ?>"
                                    title="<?= $e(($course['title'] ?? 'Course') . ' preview video') ?>"
                                    class="w-full h-full"
                                    loading="lazy"
                                    allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    allowfullscreen
                                ></iframe>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right 4 cols: Coursera-style Course Thumbnail & Highlights Card -->
                <aside class="lg:col-span-4 card overflow-hidden bg-canvas/50">
                    <?php if ($thumbnailUrl): ?>
                        <div class="aspect-video w-full overflow-hidden bg-subtle border-b border-line">
                            <img
                                src="<?= $e($thumbnailUrl) ?>"
                                alt="<?= $e($course['title'] ?? 'Course thumbnail') ?>"
                                class="w-full h-full object-cover"
                            >
                        </div>
                    <?php endif; ?>
                    <div class="p-6 space-y-4">
                    <h2 class="text-sm font-semibold">Course at a glance</h2>
                    <dl class="divide-y divide-line text-[13px]">
                        <div class="py-3 first:pt-0 flex items-start gap-3">
                            <span class="text-brand mt-0.5"><?= component('ui/icon', ['name' => 'layers', 'class' => 'w-4 h-4']) ?></span>
                            <div>
                                <dt class="font-semibold text-ink"><?= $moduleCount ?> <?= $moduleCount === 1 ? 'Module' : 'Modules' ?></dt>
                                <dd class="text-xs text-muted mt-0.5">Structured curriculum from fundamentals to deployment</dd>
                            </div>
                        </div>
                        <div class="py-3 flex items-start gap-3">
                            <span class="text-brand mt-0.5"><?= component('ui/icon', ['name' => 'book', 'class' => 'w-4 h-4']) ?></span>
                            <div>
                                <dt class="font-semibold text-ink"><?= $totalLessons ?> <?= $totalLessons === 1 ? 'Lesson' : 'Lessons' ?></dt>
                                <dd class="text-xs text-muted mt-0.5">Interactive Markdown readings &amp; Rough.js diagrams</dd>
                            </div>
                        </div>
                        <?php if (!empty($quizzes) || $assignmentCount > 0): ?>
                            <div class="py-3 flex items-start gap-3">
                                <span class="text-brand mt-0.5"><?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-4 h-4']) ?></span>
                                <div>
                                    <dt class="font-semibold text-ink">
                                        <?php
                                        $parts = [];
                                        if (!empty($quizzes)) {
                                            $parts[] = count($quizzes) . ' ' . (count($quizzes) === 1 ? 'quiz' : 'quizzes');
                                        }
                                        if ($assignmentCount > 0) {
                                            $parts[] = $assignmentCount . ' ' . ($assignmentCount === 1 ? 'assignment' : 'assignments');
                                        }
                                        echo $e(implode(' · ', $parts));
                                        ?>
                                    </dt>
                                    <dd class="text-xs text-muted mt-0.5">Test your knowledge and apply skills in practice</dd>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($completionQuiz): ?>
                            <div class="py-3 flex items-start gap-3">
                                <span class="text-brand mt-0.5"><?= component('ui/icon', ['name' => 'award', 'class' => 'w-4 h-4']) ?></span>
                                <div>
                                    <dt class="font-semibold text-ink">Final completion assessment</dt>
                                    <dd class="text-xs text-muted mt-0.5"><?= $e($completionQuiz['title']) ?></dd>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="py-3 last:pb-0 flex items-start gap-3">
                            <span class="text-brand mt-0.5"><?= component('ui/icon', ['name' => 'clock', 'class' => 'w-4 h-4']) ?></span>
                            <div>
                                <dt class="font-semibold text-ink">Flexible schedule</dt>
                                <dd class="text-xs text-muted mt-0.5">Learn at your own pace with saved lesson progress</dd>
                            </div>
                        </div>
                    </dl>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- Coursera-style Sticky Section Tabs -->
    <nav id="course-section-tabs" class="sticky top-16 z-20 bg-surface/95 backdrop-blur border-b border-line" aria-label="Course sections">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-6 overflow-x-auto text-[13px] font-semibold">
            <?php
            $firstTab = !empty($outcomes) ? 'about' : 'syllabus';
            $tabClass = fn (string $id) => $id === $firstTab
                ? 'border-brand text-brand'
                : 'border-transparent text-muted hover:text-ink hover:border-line';
            ?>
            <?php if (!empty($outcomes)): ?>
                <a href="#about" data-section-tab="about" <?= $firstTab === 'about' ? 'aria-current="location"' : '' ?> class="py-3.5 border-b-2 whitespace-nowrap transition-colors <?= $tabClass('about') ?>">About</a>
            <?php endif; ?>
            <a href="#syllabus" data-section-tab="syllabus" <?= $firstTab === 'syllabus' ? 'aria-current="location"' : '' ?> class="py-3.5 border-b-2 whitespace-nowrap transition-colors <?= $tabClass('syllabus') ?>">
                Syllabus (<?= $moduleCount ?>)
            </a>
            <?php if (!empty($quizzes)): ?>
                <a href="#assessments" data-section-tab="assessments" class="py-3.5 border-b-2 whitespace-nowrap transition-colors <?= $tabClass('assessments') ?>">
                    Quizzes (<?= count($quizzes) ?>)
                </a>
            <?php endif; ?>
            <a href="#instructor" data-section-tab="instructor" class="py-3.5 border-b-2 whitespace-nowrap transition-colors <?= $tabClass('instructor') ?>">
                Instructor
            </a>
            <?php if (!empty($otherCourses)): ?>
                <a href="#more-courses" data-section-tab="more-courses" class="py-3.5 border-b-2 whitespace-nowrap transition-colors <?= $tabClass('more-courses') ?>">
                    More courses
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Course Detail Body -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">

        <!-- What you'll learn -->
        <?php if (!empty($outcomes)): ?>
            <section id="about" class="scroll-mt-32 card p-6 sm:p-8 space-y-5" aria-labelledby="about-heading">
                <h2 id="about-heading" class="text-xl font-bold tracking-tight">What you'll learn</h2>
                <ul class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($outcomes as $item): ?>
                        <li class="flex items-start gap-3 text-sm leading-relaxed">
                            <span class="mt-0.5 text-success shrink-0">
                                <?= component('ui/icon', ['name' => 'check', 'class' => 'w-4 h-4']) ?>
                            </span>
                            <span><?= $e($item) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <!-- Syllabus — Modules & Lessons Accordion -->
        <section id="syllabus" class="scroll-mt-32 space-y-5" aria-labelledby="syllabus-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="syllabus-heading" class="text-xl sm:text-2xl font-bold tracking-tight">
                        Syllabus — What you will learn from this course
                    </h2>
                    <p class="text-[13px] text-muted mt-1">
                        <?= $moduleCount ?> <?= $moduleCount === 1 ? 'module' : 'modules' ?> · <?= $totalLessons ?> <?= $totalLessons === 1 ? 'lesson' : 'lessons' ?>
                    </p>
                </div>
                <?php if ($moduleCount > 1): ?>
                    <button type="button" id="toggle-all-modules" class="btn btn-ghost text-xs">
                        Expand all modules
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($modules)): ?>
                <div class="card p-8 text-center text-[13px] text-muted">
                    No published lessons have been added to this course yet.
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($modules as $idx => $mod):
                        $modLessons = $mod['lessons'];
                        $modDone = 0;
                        foreach ($modLessons as $ml) {
                            if (isset($completedIds[(int) $ml['id']])) {
                                $modDone++;
                            }
                        }
                    ?>
                        <details data-syllabus-module class="group card overflow-hidden" <?= $idx === 0 ? 'open' : '' ?>>
                            <summary class="flex items-center justify-between gap-4 px-5 sm:px-6 py-4 sm:py-5 cursor-pointer list-none [&::-webkit-details-marker]:hidden hover:bg-subtle/50 transition-colors">
                                <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                                    <span class="w-8 h-8 rounded-control bg-brand/10 text-brand text-xs font-bold inline-flex items-center justify-center shrink-0 tabular-nums">
                                        <?= $idx + 1 ?>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-muted">Module <?= $idx + 1 ?></p>
                                        <h3 class="text-sm sm:text-base font-semibold text-ink truncate"><?= $e($mod['label']) ?></h3>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-muted tabular-nums">
                                        <?php if ($modDone > 0): ?>
                                            <span class="text-success font-semibold"><?= $modDone ?>/<?= count($modLessons) ?> done</span>
                                            <span>·</span>
                                        <?php endif; ?>
                                        <?= count($modLessons) ?> <?= count($modLessons) === 1 ? 'lesson' : 'lessons' ?>
                                    </span>
                                    <span class="text-muted transition-transform group-open:rotate-180">
                                        <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-5 h-5']) ?>
                                    </span>
                                </div>
                            </summary>

                            <ul class="divide-y divide-line border-t border-line bg-canvas/30">
                                <?php foreach ($modLessons as $lIdx => $lesson):
                                    $lid = (int) $lesson['id'];
                                    $done = isset($completedIds[$lid]);
                                    $isLessonDraft = (int) ($lesson['is_published'] ?? 1) === 0;
                                    $lessonUrl = '/learn/' . rawurlencode($slug) . '/' . rawurlencode((string) $lesson['slug']);
                                    $cleanSummary = trim((string) ($lesson['summary'] ?? ''), " \t\n\r\0\x0B'\"");
                                ?>
                                    <li>
                                        <a href="<?= $lessonUrl ?>" class="flex items-start justify-between gap-4 px-5 sm:px-6 py-4 hover:bg-subtle/70 transition-colors group/lesson">
                                            <div class="flex items-start gap-3.5 min-w-0">
                                                <?php if ($done): ?>
                                                    <span class="mt-0.5 text-success shrink-0" title="Completed">
                                                        <?= component('ui/icon', ['name' => 'check', 'class' => 'w-4 h-4']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="mt-0.5 text-muted group-hover/lesson:text-brand shrink-0">
                                                        <?= component('ui/icon', ['name' => 'book', 'class' => 'w-4 h-4']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-ink group-hover/lesson:text-brand transition-colors">
                                                        <?= $e($lesson['title']) ?>
                                                        <?php if ($isLessonDraft): ?>
                                                            <span class="text-[11px] font-medium text-warning ml-1.5">[Draft]</span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <?php if ($cleanSummary !== ''): ?>
                                                        <p class="text-xs text-muted mt-1 line-clamp-2"><?= $e($cleanSummary) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="text-xs font-semibold text-brand shrink-0 mt-0.5">
                                                <?= $done ? 'Review' : 'Read' ?> &rarr;
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endforeach; ?>

                    <?php if ($completionQuiz): ?>
                        <div class="card p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 border-brand/30 bg-brand/5">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-9 h-9 rounded-control bg-brand text-white inline-flex items-center justify-center shrink-0">
                                    <?= component('ui/icon', ['name' => 'award', 'class' => 'w-5 h-5']) ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-brand">Final Course Assessment</p>
                                    <p class="text-sm sm:text-base font-semibold truncate"><?= $e($completionQuiz['title']) ?></p>
                                    <p class="text-xs text-muted mt-0.5">Complete all lessons in this course to unlock the final quiz.</p>
                                </div>
                            </div>
                            <?php if ($progressPct >= 100 && $user): ?>
                                <a href="/quizzes/<?= (int) $completionQuiz['id'] ?>" class="btn btn-primary">Take final quiz &rarr;</a>
                            <?php elseif ($progressPct >= 100): ?>
                                <a href="/register?next=<?= rawurlencode('/quizzes/' . (int) $completionQuiz['id']) ?>" class="btn btn-primary">Sign up to take quiz &rarr;</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Quizzes & Assessments Preview -->
        <?php if (!empty($quizzes)): ?>
            <section id="assessments" class="scroll-mt-32 space-y-4" aria-labelledby="assessments-heading">
                <h2 id="assessments-heading" class="text-xl font-bold tracking-tight">Quizzes &amp; Exams Included</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($quizzes as $qz): ?>
                        <div class="card p-5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-9 h-9 rounded-control bg-subtle text-brand inline-flex items-center justify-center shrink-0">
                                    <?= component('ui/icon', ['name' => 'help', 'class' => 'w-4 h-4']) ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold truncate"><?= $e($qz['title']) ?></p>
                                    <p class="text-xs text-muted mt-0.5">
                                        <?= ucfirst((string) ($qz['kind'] ?? 'quiz')) ?>
                                        <?php if ((int) ($qz['time_limit'] ?? 0) > 0): ?>
                                            · <?= (int) $qz['time_limit'] ?> min
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <?php if ($isEnrolled || $isManager): ?>
                                <a href="/quizzes/<?= (int) $qz['id'] ?>" class="btn btn-ghost text-xs shrink-0">Open</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Instructor Card -->
        <section id="instructor" class="scroll-mt-32 card p-6 sm:p-8 space-y-4" aria-labelledby="instructor-heading">
            <h2 id="instructor-heading" class="text-xl font-bold tracking-tight">Instructor</h2>
            <div class="flex flex-wrap items-center gap-4">
                <?= component('ui/avatar', ['name' => $teacherName, 'size' => 'lg']) ?>
                <div class="space-y-1">
                    <h3 class="text-base font-semibold"><?= $e($teacherName) ?></h3>
                    <p class="text-xs text-muted">
                        <?= $teacherCourseCount ?> <?= $teacherCourseCount === 1 ? 'published course' : 'published courses' ?>
                        <?php if ($teacherLearnerCount > 0): ?>
                            · <?= number_format($teacherLearnerCount) ?> <?= $teacherLearnerCount === 1 ? 'learner' : 'learners' ?> taught
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </section>

        <!-- More Courses -->
        <?php if (!empty($otherCourses)): ?>
            <section id="more-courses" class="scroll-mt-32 space-y-5" aria-labelledby="more-courses-heading">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="more-courses-heading" class="text-xl font-bold tracking-tight">More courses to explore</h2>
                    <a href="/catalog" class="text-[13px] font-semibold text-brand hover:underline">Browse full catalog &rarr;</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <?php foreach ($otherCourses as $other): ?>
                        <?= component('catalog/course-card', ['course' => $other, 'user' => $user, 'compact' => true]) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="border-t border-line bg-surface mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-wrap items-center justify-between gap-4 text-xs text-muted">
            <a href="/" class="font-bold text-ink">Gurukul</a>
            <a href="/catalog" class="hover:text-ink transition-colors">&larr; Back to all courses</a>
        </div>
    </footer>

    <script>
        (function () {
            // Syllabus expand/collapse all
            const btn = document.getElementById('toggle-all-modules');
            if (btn) {
                const modules = Array.from(document.querySelectorAll('[data-syllabus-module]'));
                const syncLabel = () => {
                    const allOpen = modules.every((m) => m.open);
                    btn.textContent = allOpen ? 'Collapse all modules' : 'Expand all modules';
                };
                btn.addEventListener('click', () => {
                    const allOpen = modules.every((m) => m.open);
                    modules.forEach((m) => { m.open = !allOpen; });
                    syncLabel();
                });
                modules.forEach((m) => m.addEventListener('toggle', syncLabel));
                syncLabel();
            }

            // Interactive Coursera-style sticky section tabs (smooth scroll + active scroll-spy)
            const tabs = Array.from(document.querySelectorAll('[data-section-tab]'));
            if (!tabs.length) return;

            const sections = tabs
                .map((tab) => ({ tab, id: tab.dataset.sectionTab, el: document.getElementById(tab.dataset.sectionTab) }))
                .filter((item) => item.el !== null);

            const setActive = (activeId) => {
                tabs.forEach((tab) => {
                    const isActive = tab.dataset.sectionTab === activeId;
                    tab.classList.toggle('border-brand', isActive);
                    tab.classList.toggle('text-brand', isActive);
                    tab.classList.toggle('border-transparent', !isActive);
                    tab.classList.toggle('text-muted', !isActive);
                    if (isActive) {
                        tab.setAttribute('aria-current', 'location');
                    } else {
                        tab.removeAttribute('aria-current');
                    }
                });
            };

            const getOffset = () => {
                const tabBar = document.getElementById('course-section-tabs');
                return 64 + (tabBar ? tabBar.offsetHeight : 48) + 20;
            };

            let lockUntil = 0;
            const scrollToSection = (id) => {
                const target = document.getElementById(id);
                if (!target) return;
                setActive(id);
                lockUntil = Date.now() + 700;
                const top = Math.max(0, target.getBoundingClientRect().top + window.scrollY - getOffset());
                window.scrollTo({ top, behavior: 'smooth' });
                if (window.history?.replaceState) {
                    window.history.replaceState(null, '', '#' + id);
                }
            };

            tabs.forEach((tab) => {
                tab.addEventListener('click', (ev) => {
                    ev.preventDefault();
                    scrollToSection(tab.dataset.sectionTab);
                });
            });

            let ticking = false;
            const updateOnScroll = () => {
                ticking = false;
                if (Date.now() < lockUntil || !sections.length) return;

                // If scrolled to the very bottom, activate the last section
                if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 24) {
                    setActive(sections[sections.length - 1].id);
                    return;
                }

                const probe = getOffset() + 24;
                let current = sections[0].id;
                for (const s of sections) {
                    if (s.el.getBoundingClientRect().top <= probe) {
                        current = s.id;
                    }
                }
                setActive(current);
            };

            window.addEventListener('scroll', () => {
                if (!ticking) {
                    ticking = true;
                    window.requestAnimationFrame(updateOnScroll);
                }
            }, { passive: true });

            // Honor initial URL hash (e.g. /catalog/laravel-workshop#syllabus)
            const initialHash = location.hash.replace(/^#/, '');
            if (initialHash && sections.some((s) => s.id === initialHash)) {
                setActive(initialHash);
            }
        })();
    </script>
</body>
</html>
