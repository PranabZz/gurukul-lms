@layout('app', ['title' => ($course['title'] ?? 'Course') . ' · Studio · Gurukul'])

<?php
$cid = (int) $course['id'];
$isPrivate = ($course['visibility'] ?? 'public') === 'private';
$isPublished = (int) ($course['is_published'] ?? 1) === 1;
$pages = $pages ?? [];
$enrolledStudents = $enrolledStudents ?? [];
$availableUsers = $availableUsers ?? [];
$courseQuizzes = $courseQuizzes ?? [];
$completionQuizId = (int) ($course['completion_quiz_id'] ?? 0);
$publishedCount = (int) ($publishedCount ?? 0);
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen">
    @component('toaster')

    <div class="flex min-h-screen">
        <?= component('ui/sidebar', ['section' => 'courses']) ?>

        <div class="flex-1 min-w-0">
            <!-- Top bar -->
            <header class="flex flex-wrap items-start justify-between gap-4 px-5 sm:px-8 pt-6">
                <div class="min-w-0">
                    <nav class="flex items-center gap-1.5 text-xs text-muted mb-1.5" aria-label="Breadcrumb">
                        <a href="/dashboard" class="hover:text-ink transition-colors">Dashboard</a>
                        <span aria-hidden="true">/</span>
                        <a href="/courses" class="hover:text-ink transition-colors">Courses</a>
                        <span aria-hidden="true">/</span>
                        <span class="font-mono text-ink" aria-current="page"><?= $e($course['slug']) ?></span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-semibold tracking-tight"><?= $e($course['title']) ?></h1>
                        <?= component('ui/chip', ['label' => $isPrivate ? 'Private' : 'Public', 'variant' => $isPrivate ? 'warning' : 'neutral']) ?>
                        <?= component('ui/chip', ['label' => $isPublished ? 'Published' : 'Draft', 'variant' => $isPublished ? 'success' : 'neutral']) ?>
                    </div>
                    <?php if (!empty($course['description'])): ?>
                        <p class="text-[13px] text-muted mt-1 max-w-2xl"><?= $e($course['description']) ?></p>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-3">
                    <?= component('theme-toggle', ['class' => 'w-10 h-10 inline-flex items-center justify-center rounded-full bg-surface border border-line !text-muted hover:!text-ink']) ?>
                </div>
            </header>

            <main class="px-5 sm:px-8 py-6 space-y-6">
                <?= component('ui/course-tabs', ['course' => $course, 'active' => 'overview']) ?>
                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="/courses/<?= $cid ?>/lessons/create" class="btn btn-primary"><?= component('ui/icon', ['name' => 'plus']) ?> New lesson</a>
                    <a href="/learn/<?= rawurlencode($course['slug']) ?>" class="btn btn-ghost"><?= component('ui/icon', ['name' => 'play']) ?> Open player</a>
                    <form action="/courses/<?= $cid ?>/toggle" method="POST" class="m-0">
                        <?php csrf(); ?>
                        <button type="submit" class="btn btn-ghost"><?= $isPublished ? 'Set to draft' : 'Publish course' ?></button>
                    </form>
                </div>

                <!-- KPIs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <?= component('ui/stat-card', ['label' => 'Lessons', 'value' => count($pages), 'caption' => 'In this course']) ?>
                    <?= component('ui/stat-card', ['label' => 'Published', 'value' => $publishedCount, 'suffix' => '/' . count($pages), 'chip' => 'Live', 'chipVariant' => 'success', 'caption' => 'Visible to students']) ?>
                    <?= component('ui/stat-card', ['label' => 'Drafts', 'value' => (int) ($draftCount ?? 0), 'caption' => 'Hidden from students']) ?>
                    <?= component('ui/stat-card', ['label' => 'Enrolled students', 'value' => count($enrolledStudents), 'caption' => 'With access to this course']) ?>
                </div>

                <!-- Curriculum -->
                <section class="card p-6 space-y-5" aria-labelledby="curriculum-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="curriculum-title" class="text-base font-semibold">Curriculum</h2>
                            <p class="text-[13px] text-muted mt-0.5">Markdown lessons with Rough.js diagrams, in order</p>
                        </div>
                        <a href="/courses/<?= $cid ?>/lessons/create" class="btn btn-ghost"><?= component('ui/icon', ['name' => 'plus']) ?> Add lesson</a>
                    </div>

                    <div class="overflow-x-auto rounded-control border border-line">
                        <table class="w-full text-[13px]">
                            <thead class="bg-subtle">
                                <tr><th class="th w-12">#</th><th class="th">Module</th><th class="th">Lesson</th><th class="th">Status</th><th class="th text-right">Actions</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <?php if (empty($pages)): ?>
                                    <tr><td colspan="5" class="td py-10 text-center text-muted">No lessons yet. Add one to start writing in Markdown.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($pages as $p): $pid = (int) $p['id']; $live = (int) $p['is_published'] === 1; ?>
                                    <tr class="hover:bg-subtle/60 transition-colors">
                                        <td class="td font-mono text-xs text-muted tabular-nums"><?= (int) ($p['sort_order'] ?? 0) ?></td>
                                        <td class="td text-muted whitespace-nowrap"><?= $e($p['week_label'] ?? $p['week_id']) ?></td>
                                        <td class="td">
                                            <a href="/learn/<?= rawurlencode($course['slug']) ?>/<?= rawurlencode($p['slug']) ?>" class="font-semibold hover:text-brand transition-colors"><?= $e($p['title']) ?></a>
                                            <p class="font-mono text-[11px] text-muted mt-0.5">/learn/<?= $e($course['slug'] . '/' . $p['slug']) ?></p>
                                        </td>
                                        <td class="td"><?= component('ui/chip', ['label' => $live ? 'Published' : 'Draft', 'variant' => $live ? 'success' : 'neutral']) ?></td>
                                        <td class="td">
                                            <div class="flex justify-end gap-2">
                                                <a href="/courses/<?= $cid ?>/lessons/<?= $pid ?>/edit" class="btn btn-primary">Edit</a>
                                                <form action="/courses/<?= $cid ?>/pages/<?= $pid ?>/toggle" method="POST" class="m-0">
                                                    <?php csrf(); ?>
                                                    <button type="submit" class="btn btn-ghost"><?= $live ? 'Unpublish' : 'Publish' ?></button>
                                                </form>
                                                <form action="/courses/<?= $cid ?>/pages/<?= $pid ?>/delete" method="POST" class="m-0" onsubmit="return confirm('Delete this lesson?')">
                                                    <?php csrf(); ?>
                                                    <button type="submit" class="btn btn-danger">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                    <!-- Enrolled students -->
                    <section class="card p-6 space-y-5" aria-labelledby="students-title">
                        <div>
                            <h2 id="students-title" class="text-base font-semibold">Enrolled students</h2>
                            <p class="text-[13px] text-muted mt-0.5"><?= count($enrolledStudents) ?> students and their progress</p>
                        </div>

                        <?php if (!empty($availableUsers)): ?>
                            <form action="/courses/enroll" method="POST" class="flex gap-2">
                                <?php csrf(); ?>
                                <input type="hidden" name="course_id" value="<?= $cid ?>">
                                <label for="student_id" class="sr-only">User to enroll</label>
                                <select id="student_id" name="student_id" required class="field flex-1">
                                    <option value="">Select a user to enroll</option>
                                    <?php foreach ($availableUsers as $u): ?>
                                        <option value="<?= (int) $u['id'] ?>"><?= $e(($u['name'] ?? 'User') . ' (' . ($u['email'] ?? '') . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary h-10">Enroll</button>
                            </form>
                        <?php else: ?>
                            <p class="text-[13px] text-muted">Every registered user is already enrolled.</p>
                        <?php endif; ?>

                        <?php if (empty($enrolledStudents)): ?>
                            <p class="rounded-control bg-subtle p-6 text-center text-[13px] text-muted">No students enrolled yet.</p>
                        <?php else: ?>
                            <ul class="space-y-2.5">
                                <?php foreach ($enrolledStudents as $st): $pct = (int) $st['progress_pct']; ?>
                                    <li class="rounded-control border border-line p-3.5 flex items-center gap-3">
                                        <?= component('ui/avatar', ['name' => $st['name'], 'size' => 'sm']) ?>
                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div class="flex items-baseline justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="text-[13px] font-semibold truncate"><?= $e($st['name']) ?></p>
                                                    <p class="text-[11px] text-muted truncate"><?= $e($st['email']) ?></p>
                                                </div>
                                                <span class="text-xs font-semibold tabular-nums shrink-0"><?= (int) $st['completed'] ?>/<?= $publishedCount ?> · <?= $pct ?>%</span>
                                            </div>
                                            <?= component('ui/progress', ['value' => $pct, 'label' => $st['name'] . ' progress']) ?>
                                        </div>
                                        <form action="/courses/<?= $cid ?>/enrollments/<?= (int) $st['enrollment_id'] ?>/delete" method="POST" class="m-0 shrink-0">
                                            <?php csrf(); ?>
                                            <button type="submit" class="btn btn-ghost !px-2.5 hover:!text-danger" aria-label="Remove <?= $e($st['name']) ?>" title="Remove"><?= component('ui/icon', ['name' => 'x']) ?></button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>

                    <!-- Course settings -->
                    <section class="card p-6 space-y-5" aria-labelledby="settings-title">
                        <div>
                            <h2 id="settings-title" class="text-base font-semibold">Course settings</h2>
                            <p class="text-[13px] text-muted mt-0.5">Title, visibility and description</p>
                        </div>
                        <form action="/courses/<?= $cid ?>/update" method="POST" enctype="multipart/form-data" class="space-y-4">
                            <?php csrf(); ?>
                            <div>
                                <label for="title" class="label">Course title</label>
                                <input id="title" name="title" required value="<?= $e($course['title']) ?>" class="field">
                            </div>
                            <div>
                                <label for="visibility" class="label">Visibility</label>
                                <select id="visibility" name="visibility" class="field">
                                    <option value="public" <?= !$isPrivate ? 'selected' : '' ?>>Public: open to everyone</option>
                                    <option value="private" <?= $isPrivate ? 'selected' : '' ?>>Private: enrolled students only</option>
                                </select>
                            </div>
                            <div>
                                <label for="description" class="label">Description</label>
                                <textarea id="description" name="description" rows="3" class="field h-auto py-2.5"><?= $e($course['description'] ?? '') ?></textarea>
                            </div>
                            <?= component('ui/thumbnail-dropzone', ['currentUrl' => $course['thumbnail_url'] ?? '', 'idPrefix' => 'studio_thumb', 'alt' => $course['title'] ?? 'Course thumbnail']) ?>
                            <div>
                                <label for="intro_video_url" class="label">YouTube intro video URL (shown on course catalog page)</label>
                                <input id="intro_video_url" name="intro_video_url" type="url" value="<?= $e($course['intro_video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=..." class="field font-mono text-xs">
                                <p class="text-[11px] text-muted mt-1">Supports standard <code class="font-mono">youtube.com/watch?v=...</code>, <code class="font-mono">youtu.be/...</code>, or Shorts links.</p>
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <label for="completion_quiz_id" class="label !mb-0">Completion quiz (unlocked at 100%)</label>
                                    <a href="/quizzes/new?course=<?= $cid ?>" class="text-xs font-medium text-brand hover:underline">+ New quiz</a>
                                </div>
                                <select id="completion_quiz_id" name="completion_quiz_id" class="field">
                                    <option value="">None (no completion quiz)</option>
                                    <?php foreach ($courseQuizzes as $qz): $qid = (int) $qz['id']; ?>
                                        <option value="<?= $qid ?>" <?= $completionQuizId === $qid ? 'selected' : '' ?>>
                                            <?= $e($qz['title']) ?><?= ($qz['status'] ?? '') !== 'published' ? ' (draft)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="text-[11px] text-muted mt-1">Students (and guests after signing in) unlock this quiz once they complete 100% of published lessons.</p>
                            </div>
                            <button type="submit" class="btn btn-primary">Save settings</button>
                        </form>

                        <div class="pt-5 border-t border-line flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-[13px] font-semibold text-danger">Delete course</p>
                                <p class="text-xs text-muted">Removes its lessons, classes, coursework and all student records.</p>
                            </div>
                            <form action="/courses/<?= $cid ?>/delete" method="POST" class="m-0" onsubmit="return confirm('Permanently delete this course, its lessons, and student progress?')">
                                <?php csrf(); ?>
                                <button type="submit" class="btn btn-danger">Delete course</button>
                            </form>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
