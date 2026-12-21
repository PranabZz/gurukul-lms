<?php
/**
 * Coursera-style course card backed by course thumbnail_url from DB.
 * Props: course (enriched card array from CatalogController), user (?array), compact (bool)
 */
$c = $course ?? [];
$user = $user ?? null;
$compact = !empty($compact);
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$cid = (int) ($c['id'] ?? 0);
$slug = (string) ($c['slug'] ?? '');
$detailUrl = '/catalog/' . rawurlencode($slug);
$thumbnailUrl = \App\Models\LmsCourse::sanitizeThumbnail($c['thumbnail_url'] ?? null);
$isEnrolled = !empty($c['is_enrolled']);
$isManager = !empty($c['is_manager']);
$isPrivate = ($c['visibility'] ?? 'public') === 'private';
$isDraft = empty($c['is_published']);
$lessonCount = (int) ($c['lesson_count'] ?? 0);
$moduleCount = (int) ($c['module_count'] ?? 0);
$enrolledCount = (int) ($c['enrolled_count'] ?? 0);
$quizCount = (int) ($c['quiz_count'] ?? 0);
$assignmentCount = (int) ($c['assignment_count'] ?? 0);
$progressPct = (int) ($c['progress_pct'] ?? 0);
$completedCount = (int) ($c['completed_count'] ?? 0);
$moduleLabels = $c['module_labels'] ?? [];

$searchText = strtolower(
    ($c['title'] ?? '') . ' ' .
    ($c['description'] ?? '') . ' ' .
    ($c['teacher_name'] ?? '') . ' ' .
    implode(' ', $moduleLabels)
);
?>
<article
    data-catalog-card
    data-search="<?= $e($searchText) ?>"
    data-length="<?= $e($c['length_bucket'] ?? 'short') ?>"
    data-instructor="<?= $e(strtolower((string) ($c['teacher_name'] ?? ''))) ?>"
    data-enrolled="<?= $isEnrolled ? '1' : '0' ?>"
    data-quizzes="<?= $quizCount ?>"
    data-assignments="<?= $assignmentCount ?>"
    data-final-quiz="<?= !empty($c['has_final_quiz']) ? '1' : '0' ?>"
    data-popularity="<?= $enrolledCount ?>"
    data-lessons="<?= $lessonCount ?>"
    data-created="<?= $e($c['created_at'] ?? '') ?>"
    data-title="<?= $e(strtolower((string) ($c['title'] ?? ''))) ?>"
    class="group card overflow-hidden flex flex-col transition-all duration-200 hover:-translate-y-0.5 hover:border-brand/60 hover:shadow-lg hover:shadow-brand/5"
>
    <!-- Course Thumbnail (16:9 from DB thumbnail_url) -->
    <a href="<?= $detailUrl ?>" class="relative block aspect-video overflow-hidden bg-subtle border-b border-line focus-visible:outline-none">
        <?php if ($thumbnailUrl): ?>
            <img
                src="<?= $e($thumbnailUrl) ?>"
                alt="<?= $e($c['title'] ?? 'Course thumbnail') ?>"
                loading="lazy"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
            >
        <?php else: ?>
            <div class="w-full h-full flex flex-col items-center justify-center gap-2 text-muted p-6 text-center">
                <?= component('ui/icon', ['name' => 'book', 'class' => 'w-8 h-8 text-brand']) ?>
                <span class="text-xs font-medium line-clamp-1"><?= $e($c['title'] ?? 'Course') ?></span>
            </div>
        <?php endif; ?>

        <!-- Status badge overlay (only factual state) -->
        <div class="absolute top-3 right-3 z-10 flex items-center gap-1.5">
            <?php if ($isDraft): ?>
                <span class="inline-flex items-center h-6 px-2.5 rounded-full text-[11px] font-semibold bg-black/75 text-white backdrop-blur-sm">Draft</span>
            <?php elseif ($isEnrolled): ?>
                <span class="inline-flex items-center gap-1 h-6 px-2.5 rounded-full text-[11px] font-semibold bg-white/95 text-[#171521] shadow-sm border border-black/10">
                    <?= component('ui/icon', ['name' => 'check', 'class' => 'w-3.5 h-3.5 text-success']) ?>
                    Enrolled
                </span>
            <?php elseif ($isPrivate): ?>
                <span class="inline-flex items-center h-6 px-2.5 rounded-full text-[11px] font-semibold bg-warning text-[#1f1400] shadow-sm">Private</span>
            <?php else: ?>
                <span class="inline-flex items-center h-6 px-2.5 rounded-full text-[11px] font-semibold bg-white/95 text-[#171521] shadow-sm border border-black/10">Free</span>
            <?php endif; ?>
        </div>
    </a>

    <!-- Card Body -->
    <div class="p-4 sm:p-5 flex-1 flex flex-col gap-3">
        <!-- Instructor & format row (Coursera style) -->
        <div class="flex items-center justify-between gap-2 text-xs text-muted">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-5 h-5 rounded-full bg-brand/15 text-brand font-bold text-[10px] inline-flex items-center justify-center shrink-0" aria-hidden="true">
                    <?= $e(strtoupper(mb_substr(trim((string) ($c['teacher_name'] ?? 'G')) ?: 'G', 0, 1))) ?>
                </span>
                <span class="truncate font-medium"><?= $e($c['teacher_name'] ?? 'Gurukul Faculty') ?></span>
            </div>
            <span class="shrink-0 tabular-nums text-[11px]">
                <?= $moduleCount > 0 ? $moduleCount . ' ' . ($moduleCount === 1 ? 'module' : 'modules') . ' · ' : '' ?><?= $lessonCount ?> <?= $lessonCount === 1 ? 'lesson' : 'lessons' ?>
            </span>
        </div>

        <!-- Title & Description -->
        <div class="space-y-1.5">
            <h3 class="text-[15px] sm:text-base font-semibold leading-snug tracking-tight">
                <a href="<?= $detailUrl ?>" class="hover:text-brand transition-colors">
                    <?= $e($c['title'] ?? '') ?>
                </a>
            </h3>
            <?php if (!empty($c['description'])): ?>
                <p class="text-[13px] text-muted leading-relaxed line-clamp-2"><?= $e($c['description']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Skills / Topics covered (real module names) -->
        <?php if (!$compact && !empty($moduleLabels)): ?>
            <p class="text-xs text-muted line-clamp-2">
                <span class="font-semibold text-ink">Topics:</span>
                <?= $e(implode(' · ', array_slice($moduleLabels, 0, 3))) ?>
            </p>
        <?php endif; ?>

        <!-- Progress bar if learner already has progress -->
        <?php if ($completedCount > 0 || ($isEnrolled && $lessonCount > 0)): ?>
            <div class="space-y-1.5 pt-1">
                <div class="flex items-center justify-between text-[11px] font-medium">
                    <span class="text-muted"><?= $completedCount ?> / <?= $lessonCount ?> completed</span>
                    <span class="tabular-nums <?= $progressPct === 100 ? 'text-success font-semibold' : 'text-ink' ?>"><?= $progressPct ?>%</span>
                </div>
                <?= component('ui/progress', ['value' => $progressPct, 'label' => ($c['title'] ?? 'Course') . ' progress']) ?>
            </div>
        <?php endif; ?>

        <!-- Metadata & CTA Footer -->
        <div class="mt-auto pt-3 border-t border-line space-y-3">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                <?php if ($enrolledCount > 0): ?>
                    <span class="inline-flex items-center gap-1 tabular-nums">
                        <?= component('ui/icon', ['name' => 'users', 'class' => 'w-3.5 h-3.5']) ?>
                        <?= number_format($enrolledCount) ?> <?= $enrolledCount === 1 ? 'learner' : 'learners' ?>
                    </span>
                <?php endif; ?>
                <?php if ($quizCount > 0): ?>
                    <span class="inline-flex items-center gap-1 tabular-nums">
                        <?= component('ui/icon', ['name' => 'help', 'class' => 'w-3.5 h-3.5']) ?>
                        <?= $quizCount ?> <?= $quizCount === 1 ? 'quiz' : 'quizzes' ?>
                    </span>
                <?php endif; ?>
                <?php if ($assignmentCount > 0): ?>
                    <span class="inline-flex items-center gap-1 tabular-nums">
                        <?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-3.5 h-3.5']) ?>
                        <?= $assignmentCount ?> <?= $assignmentCount === 1 ? 'project' : 'projects' ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($c['has_final_quiz'])): ?>
                    <span class="inline-flex items-center gap-1">
                        <?= component('ui/icon', ['name' => 'award', 'class' => 'w-3.5 h-3.5']) ?>
                        Final quiz
                    </span>
                <?php endif; ?>
                <?php if ($enrolledCount === 0 && $quizCount === 0 && $assignmentCount === 0 && empty($c['has_final_quiz'])): ?>
                    <span>Course · Self-paced</span>
                <?php endif; ?>
            </div>

            <?php if (!$compact): ?>
                <div class="flex items-center gap-2">
                    <a href="<?= $detailUrl ?>" class="btn btn-ghost flex-1 text-center">View syllabus</a>
                    <?php if ($isManager): ?>
                        <a href="/courses/<?= $cid ?>" class="btn btn-primary flex-1 text-center">Manage</a>
                    <?php elseif ($isEnrolled): ?>
                        <a href="<?= $e($c['resume_url'] ?? $detailUrl) ?>" class="btn btn-primary flex-1 text-center">
                            <?= component('ui/icon', ['name' => 'play', 'class' => 'w-3.5 h-3.5']) ?>
                            <?= $completedCount > 0 ? 'Continue' : 'Start' ?>
                        </a>
                    <?php elseif ($user && !$isPrivate && !$isDraft): ?>
                        <form action="/courses/enroll" method="POST" class="m-0 flex-1">
                            <?php csrf(); ?>
                            <input type="hidden" name="course_id" value="<?= $cid ?>">
                            <button type="submit" class="btn btn-primary w-full">Enroll free</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= $e($c['resume_url'] ?? $detailUrl) ?>" class="btn btn-primary flex-1 text-center">
                            <?= $completedCount > 0 ? 'Continue' : 'Start free' ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <a href="<?= $detailUrl ?>" class="inline-flex items-center gap-1 text-[13px] font-semibold text-brand hover:underline">
                    View course &rarr;
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
