@layout('app', ['title' => match ($section ?? 'dashboard') { 'settings' => 'Settings · Gurukul', 'courses' => 'Courses · Gurukul', default => 'Dashboard · Gurukul' }])

<?php
$section = $section ?? 'dashboard';
$isAdmin = !empty($isAdmin);
$isTeacher = !empty($isTeacher);
$manager = $isAdmin || $isTeacher; // sees the managed-courses table instead of the student catalog
$agenda = $agenda ?? [];
$currentUserId = (int) ($user['id'] ?? $_SESSION['user']['id'] ?? 0);
$userName = $user['name'] ?? $_SESSION['user']['name'] ?? 'User';
$userEmail = $user['email'] ?? $_SESSION['user']['email'] ?? '';
$firstName = explode(' ', trim($userName))[0] ?: 'there';
$courses = $courses ?? [];
$enrollCounts = $enrollCounts ?? [];
$studentEnrollCounts = $studentEnrollCounts ?? [];
$lessonCounts = $lessonCounts ?? [];
$publishedLessonCounts = $publishedLessonCounts ?? [];
$enrolledCourseIds = $enrolledCourseIds ?? [];
$completedByCourse = $completedByCourse ?? [];
$nextLessonSlugByCourse = $nextLessonSlugByCourse ?? [];
$students = $students ?? [];
$stats = $stats ?? [];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Student: split enrolled vs discoverable, and compute per-course progress once.
$myCourses = [];
$discoverCourses = [];
$progress = [];
foreach ($courses as $c) {
    $cid = (int) $c['id'];
    $total = (int) ($publishedLessonCounts[$cid] ?? $lessonCounts[$cid] ?? 0);
    $done = min($total, (int) ($completedByCourse[$cid] ?? 0));
    $progress[$cid] = ['total' => $total, 'done' => $done, 'pct' => $total > 0 ? (int) round($done / $total * 100) : 0];
    if (!$manager) {
        if (isset($enrolledCourseIds[$cid])) {
            $myCourses[] = $c;
        } else {
            $discoverCourses[] = $c;
        }
    }
}
$myTotal = array_sum(array_map(fn ($c) => $progress[(int) $c['id']]['total'], $myCourses));
$myDone = array_sum(array_map(fn ($c) => $progress[(int) $c['id']]['done'], $myCourses));
$overallPct = $myTotal > 0 ? (int) round($myDone / $myTotal * 100) : 0;


$heading = match (true) {
    $section === 'settings' => 'Profile settings',
    $section === 'courses' => $isTeacher ? 'My courses' : 'Course catalog',
    default => 'Welcome back, ' . $firstName,
};
$subheading = match (true) {
    $section === 'settings' => 'Manage your profile, password and account.',
    $section === 'courses' => $isTeacher ? 'Create and run your courses.' : 'Browse courses and pick up where you left off.',
    default => '',
};
?>

<body class="bg-canvas text-ink font-sans antialiased min-h-screen">
    @component('toaster')

    <div class="flex min-h-screen">
        <?= component('ui/sidebar', ['section' => $section, 'isAdmin' => $isAdmin]) ?>

        <div class="flex-1 min-w-0">
            <!-- Top bar -->
            <header class="flex flex-wrap items-center justify-between gap-4 px-5 sm:px-8 pt-6">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight truncate"><?= $e($heading) ?></h1>
                    <?php if ($subheading !== ''): ?><p class="text-[13px] text-muted mt-0.5"><?= $e($subheading) ?></p><?php endif; ?>
                </div>
                <div class="flex items-center gap-3">
                    <?php if ($section === 'courses'): ?>
                        <label class="hidden sm:flex items-center gap-2 h-10 w-64 px-3.5 rounded-full bg-surface border border-line text-muted focus-within:border-brand transition-colors">
                            <?= component('ui/icon', ['name' => 'search']) ?>
                            <span class="sr-only">Filter courses</span>
                            <input id="filter-input" type="search" placeholder="Filter courses" class="w-full bg-transparent text-[13px] text-ink placeholder:text-muted focus:outline-none">
                        </label>
                    <?php endif; ?>
                    <?= component('theme-toggle', ['class' => 'w-10 h-10 inline-flex items-center justify-center rounded-full bg-surface border border-line !text-muted hover:!text-ink']) ?>
                </div>
            </header>

            <!-- Mobile nav -->
            <nav class="lg:hidden flex gap-2 px-5 sm:px-8 pt-4 overflow-x-auto" aria-label="Main">
                <?php foreach (['dashboard' => 'Dashboard', 'courses' => 'Courses', 'settings' => 'Settings'] as $key => $label): ?>
                    <a href="/<?= $key ?>" class="h-8 px-3.5 inline-flex items-center rounded-full text-xs font-medium <?= $section === $key ? 'bg-brand text-white' : 'bg-surface border border-line text-muted' ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </nav>

            <main class="px-5 sm:px-8 py-6 space-y-6">

            <?php if ($section === 'settings'): ?>
                    @component('settings-panel', ['user' => $user ?? null])

            <?php else: ?>

                <?php if ($isTeacher && $section === 'courses'): ?>
                    <!-- Create course: collapsible, closed by default -->
                    <details id="create-course-panel" class="group card">
                        <summary class="flex items-center justify-between gap-4 p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden rounded-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand/50">
                            <span class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-control bg-brand text-white inline-flex items-center justify-center"><?= component('ui/icon', ['name' => 'plus']) ?></span>
                                <span>
                                    <span class="block text-base font-semibold">Create a course</span>
                                    <span class="block text-[13px] text-muted mt-0.5">Add Markdown lessons with Rough.js diagrams right after creating it.</span>
                                </span>
                            </span>
                            <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-5 h-5 text-muted transition-transform group-open:rotate-180']) ?>
                        </summary>
                        <form action="/courses" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-6 pb-6 pt-5 border-t border-line">
                            <?php csrf(); ?>
                            <div class="sm:col-span-2">
                                <label for="course_title" class="label">Course title</label>
                                <input id="course_title" name="title" required placeholder="e.g. Laravel 12 Masterclass" class="field">
                                <p class="text-xs text-muted mt-1.5">The course URL is created from the title.</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="course_visibility" class="label">Visibility</label>
                                <select id="course_visibility" name="visibility" class="field">
                                    <option value="public">Public: open catalog and self-enrollment</option>
                                    <option value="private">Private: only students you enroll</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="course_description" class="label">Description</label>
                                <textarea id="course_description" name="description" rows="3" placeholder="What will students build and learn?" class="field h-auto py-2.5"></textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn btn-primary">Create and open studio</button>
                            </div>
                        </form>
                    </details>
                <?php endif; ?>

                <?php if ($section === 'dashboard' && $isTeacher): ?>
                    <?= component('ui/teacher-dashboard', ['agenda' => $agenda, 'courses' => $courses, 'enrollCounts' => $enrollCounts]) ?>
                <?php elseif ($section === 'dashboard'): ?>
                    <?php if ($isAdmin): $ac = ($agenda['charts'] ?? []) + ['roles' => [], 'work' => [], 'courses' => []]; ?>
                        <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
                            <?= component('ui/kpi', ['label' => 'Users', 'value' => (int) ($stats['total_students'] ?? 0), 'href' => '/admin/users']) ?>
                            <?= component('ui/kpi', ['label' => 'Courses', 'value' => (int) ($stats['total_courses'] ?? 0)]) ?>
                            <?= component('ui/kpi', ['label' => 'Enrollments', 'value' => (int) ($stats['total_enrollments'] ?? 0), 'spark' => $activity['enrollments'] ?? []]) ?>
                            <?= component('ui/kpi', ['label' => 'Lessons completed', 'value' => (int) ($stats['total_completions'] ?? 0), 'spark' => $activity['completions'] ?? []]) ?>
                        </div>
                        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
                            <section class="card p-5 space-y-4 xl:col-span-2">
                                <h2 class="text-[13px] font-semibold">Learning activity <span class="font-normal text-muted">· 14 days</span></h2>
                                <?= component('ui/line-chart', ['label' => 'Lesson completions and enrollments per day, last 14 days', 'labels' => $activity['labels'] ?? [], 'height' => 210, 'series' => [
                                    ['name' => 'Lesson completions', 'values' => $activity['completions'] ?? [], 'color' => '#7047eb'],
                                    ['name' => 'Enrollments', 'values' => $activity['enrollments'] ?? [], 'color' => 'rgb(var(--muted))', 'dashed' => true],
                                ]]) ?>
                            </section>
                            <section class="card p-5 space-y-4">
                                <div class="flex items-center justify-between"><h2 class="text-[13px] font-semibold">People</h2><a href="/admin/users" class="text-xs text-brand font-semibold">Manage</a></div>
                                <?php $all = max(1, array_sum($ac['roles'])); ?>
                                <?= component('ui/meter-list', ['rows' => [
                                    ['Students', $ac['roles']['user'] ?? 0, $all, (string) ($ac['roles']['user'] ?? 0)],
                                    ['Teachers', $ac['roles']['teacher'] ?? 0, $all, (string) ($ac['roles']['teacher'] ?? 0)],
                                    ['Admins', $ac['roles']['admin'] ?? 0, $all, (string) ($ac['roles']['admin'] ?? 0)],
                                ]]) ?>
                                <h2 class="text-[13px] font-semibold pt-2">Enrollments by course</h2>
                                <?php $top = max(1, ...array_map(fn ($r) => (int) $r['n'], $ac['courses'] ?: [['n' => 1]])); ?>
                                <?= component('ui/meter-list', ['rows' => array_map(fn ($r) => [$r['title'], (int) $r['n'], $top, (string) (int) $r['n']], $ac['courses'])]) ?>
                            </section>
                        </div>
                        <section class="card p-5 space-y-4">
                            <h2 class="text-[13px] font-semibold">Coursework submitted <span class="font-normal text-muted">· assignments and quizzes per day</span></h2>
                            <?= component('ui/columns', ['items' => array_map(fn ($d, $n) => [date('M j', strtotime($d)), $n, date('M j', strtotime($d)) . ": {$n} submitted"], array_keys($ac['work']), $ac['work']), 'label' => 'Assignments and quizzes submitted per day, last 14 days', 'height' => 200, 'width' => 1100]) ?>
                        </section>
                    <?php else: ?>
                        <?= component('ui/student-agenda', ['agenda' => $agenda]) ?>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="grid grid-cols-1 <?= $section === 'dashboard' && !$manager ? 'xl:grid-cols-[minmax(0,1fr)_340px]' : '' ?> <?= ($manager && $section === 'courses') || $section === 'dashboard' ? 'hidden' : '' ?> gap-6 items-start">
                    <div class="space-y-6 min-w-0">

                    <?php if ($isAdmin): ?>



                    <?php else: ?>
                        <!-- Student: my courses -->
                        <section class="card p-6 space-y-5" aria-labelledby="my-courses-title">
                            <div>
                                <h2 id="my-courses-title" class="text-base font-semibold">My courses</h2>
                            </div>
                            <?php if (empty($myCourses)): ?>
                                <p class="rounded-control bg-subtle p-8 text-center text-[13px] text-muted">You are not enrolled in any course yet. Pick one from the catalog to start.</p>
                            <?php else: ?>
                                <div class="overflow-x-auto rounded-control border border-line">
                                    <table class="w-full text-[13px]">
                                        <thead class="bg-subtle">
                                            <tr><th class="th">Course</th><th class="th">Lessons</th><th class="th w-[30%]">Progress</th><th class="th">Status</th><th class="th text-right"><span class="sr-only">Action</span></th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            <?php foreach ($myCourses as $c):
                                                $cid = (int) $c['id'];
                                                $p = $progress[$cid];
                                                $resumeUrl = '/learn/' . rawurlencode($c['slug']) . (!empty($nextLessonSlugByCourse[$cid]) ? '/' . rawurlencode($nextLessonSlugByCourse[$cid]) : '');
                                                [$statusLabel, $statusVariant] = match (true) {
                                                    $p['total'] > 0 && $p['pct'] === 100 => ['Completed', 'success'],
                                                    $p['done'] > 0 => ['In progress', 'brand'],
                                                    default => ['Not started', 'neutral'],
                                                };
                                            ?>
                                                <tr data-filter-item="<?= $e(strtolower(($c['title'] ?? '') . ' ' . ($c['slug'] ?? ''))) ?>" class="hover:bg-subtle/60 transition-colors">
                                                    <td class="td">
                                                        <div class="flex items-center gap-3 min-w-[200px]">
                                                            <span class="w-9 h-9 rounded-control border border-line inline-flex items-center justify-center text-muted"><?= component('ui/icon', ['name' => 'book']) ?></span>
                                                            <a href="/courses/<?= $cid ?>" class="font-semibold truncate hover:text-brand" title="Classes, assignments and quizzes"><?= $e($c['title']) ?></a>
                                                        </div>
                                                    </td>
                                                    <td class="td tabular-nums"><span class="font-semibold"><?= $p['done'] ?></span><span class="text-muted"> / <?= $p['total'] ?></span></td>
                                                    <td class="td">
                                                        <p class="text-xs font-semibold tabular-nums mb-1.5"><?= $p['pct'] ?>%</p>
                                                        <?= component('ui/progress', ['value' => $p['pct'], 'label' => $c['title'] . ' progress']) ?>
                                                    </td>
                                                    <td class="td"><?= component('ui/chip', ['label' => $statusLabel, 'variant' => $statusVariant]) ?></td>
                                                    <td class="td text-right">
                                                        <a href="<?= $e($resumeUrl) ?>" class="btn btn-primary"><?= component('ui/icon', ['name' => 'play']) ?><?= $p['done'] > 0 ? 'Continue' : 'Start' ?></a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                    </div>

                    <?php if ($section === 'dashboard' && !$isAdmin): ?>
                        <!-- Right rail: explore -->
                        <aside class="card p-5 space-y-4" aria-labelledby="explore-title">
                            <div>
                                <h2 id="explore-title" class="text-base font-semibold">Explore courses</h2>
                                <p class="text-[13px] text-muted mt-0.5">Open courses you can join now</p>
                            </div>
                            <?php if (empty($discoverCourses)): ?>
                                <p class="text-[13px] text-muted"><?= empty($courses) ? 'No courses are published yet.' : 'You are enrolled in every available course.' ?></p>
                            <?php else: ?>
                                <ul class="space-y-2.5">
                                    <?php foreach ($discoverCourses as $c): $cid = (int) $c['id']; ?>
                                        <li data-filter-item="<?= $e(strtolower(($c['title'] ?? '') . ' ' . ($c['slug'] ?? ''))) ?>" class="rounded-control border border-line p-3.5 space-y-3">
                                            <div class="flex gap-3">
                                                <span class="w-9 h-9 rounded-control bg-brand text-white inline-flex items-center justify-center"><?= component('ui/icon', ['name' => 'book']) ?></span>
                                                <div class="min-w-0">
                                                    <p class="text-[13px] font-semibold"><?= $e($c['title']) ?></p>
                                                    <p class="text-[11px] text-muted"><?= $progress[$cid]['total'] ?> lessons</p>
                                                </div>
                                            </div>
                                            <?php if (!empty($c['description'])): ?>
                                                <p class="text-xs text-muted line-clamp-2"><?= $e($c['description']) ?></p>
                                            <?php endif; ?>
                                            <div class="flex gap-2">
                                                <a href="/learn/<?= rawurlencode($c['slug']) ?>" class="btn btn-ghost flex-1">Preview</a>
                                                <form action="/courses/enroll" method="POST" class="m-0 flex-1">
                                                    <?php csrf(); ?>
                                                    <input type="hidden" name="course_id" value="<?= $cid ?>">
                                                    <button type="submit" class="btn btn-primary w-full">Enroll</button>
                                                </form>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </aside>
                    <?php endif; ?>
                </div>

                <?php if ($manager && $section === 'courses'): ?>
                        <!-- Courses table -->
                        <section class="card p-6 space-y-5" aria-labelledby="courses-title">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 id="courses-title" class="text-base font-semibold">Courses you teach</h2>
                                    <p class="text-[13px] text-muted mt-0.5"><?= count($courses) ?> courses, lessons and enrollment at a glance</p>
                                </div>
                                <?php if ($isTeacher): ?>
                                <button type="button" data-open-create-course class="btn btn-primary">
                                    <?= component('ui/icon', ['name' => 'plus']) ?> New course
                                </button>
                                <?php endif; ?>
                            </div>

                            <?php if (empty($courses)): ?>
                                <p class="rounded-control bg-subtle p-8 text-center text-[13px] text-muted">No courses yet. Create your first course to get started.</p>
                            <?php else: ?>
                                <div class="overflow-x-auto rounded-control border border-line">
                                    <table class="w-full text-[13px]">
                                        <thead class="bg-subtle">
                                            <tr><th class="th">Course</th><th class="th">Lessons</th><th class="th">Enrolled</th><th class="th">Visibility</th><th class="th">Status</th><th class="th text-right">Actions</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            <?php foreach ($courses as $c):
                                                $cid = (int) $c['id'];
                                                $isPrivate = ($c['visibility'] ?? 'public') === 'private';
                                                $isPublished = (int) ($c['is_published'] ?? 1) === 1;
                                            ?>
                                                <tr data-filter-item="<?= $e(strtolower(($c['title'] ?? '') . ' ' . ($c['slug'] ?? ''))) ?>" class="hover:bg-subtle/60 transition-colors">
                                                    <td class="td">
                                                        <div class="flex items-center gap-3 min-w-[220px]">
                                                            <span class="w-9 h-9 rounded-control border border-line inline-flex items-center justify-center text-muted"><?= component('ui/icon', ['name' => 'book']) ?></span>
                                                            <div class="min-w-0">
                                                                <p class="font-semibold truncate"><?= $e($c['title']) ?></p>
                                                                <p class="font-mono text-[11px] text-muted truncate">/learn/<?= $e($c['slug']) ?></p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="td tabular-nums"><span class="font-semibold"><?= (int) ($publishedLessonCounts[$cid] ?? 0) ?></span><span class="text-muted"> / <?= (int) ($lessonCounts[$cid] ?? 0) ?></span></td>
                                                    <td class="td tabular-nums font-semibold"><?= (int) ($enrollCounts[$cid] ?? 0) ?></td>
                                                    <td class="td"><?= component('ui/chip', ['label' => $isPrivate ? 'Private' : 'Public', 'variant' => $isPrivate ? 'warning' : 'neutral']) ?></td>
                                                    <td class="td"><?= component('ui/chip', ['label' => $isPublished ? 'Published' : 'Draft', 'variant' => $isPublished ? 'success' : 'neutral']) ?></td>
                                                    <td class="td">
                                                        <div class="flex justify-end gap-2">
                                                            <a href="/learn/<?= rawurlencode($c['slug']) ?>" class="btn btn-ghost !px-2.5" aria-label="Open player" title="Open player"><?= component('ui/icon', ['name' => 'play']) ?></a>
                                                            <a href="/courses/<?= $cid ?>" class="btn btn-primary">Manage</a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                <?php endif; ?>

                <?php if ($section === 'courses' && !$manager): ?>
                    <!-- Student catalog -->
                    <section class="space-y-4" aria-labelledby="catalog-title">
                        <h2 id="catalog-title" class="text-base font-semibold">Available courses</h2>
                        <?php if (empty($discoverCourses)): ?>
                            <p class="card p-8 text-center text-[13px] text-muted"><?= empty($courses) ? 'No courses are published yet.' : 'You are enrolled in every available course.' ?></p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                                <?php foreach ($discoverCourses as $c): $cid = (int) $c['id']; ?>
                                    <div data-filter-item="<?= $e(strtolower(($c['title'] ?? '') . ' ' . ($c['slug'] ?? ''))) ?>" class="card p-5 flex flex-col gap-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="w-10 h-10 rounded-control bg-brand text-white inline-flex items-center justify-center"><?= component('ui/icon', ['name' => 'book', 'class' => 'w-5 h-5']) ?></span>
                                            <?= component('ui/chip', ['label' => $progress[$cid]['total'] . ' lessons']) ?>
                                        </div>
                                        <div class="flex-1">
                                            <h3 class="text-[15px] font-semibold"><?= $e($c['title']) ?></h3>
                                            <?php if (!empty($c['description'])): ?>
                                                <p class="text-[13px] text-muted mt-1 line-clamp-3"><?= $e($c['description']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex gap-2 pt-4 border-t border-line">
                                            <a href="/learn/<?= rawurlencode($c['slug']) ?>" class="btn btn-ghost">Preview</a>
                                            <form action="/courses/enroll" method="POST" class="m-0">
                                                <?php csrf(); ?>
                                                <input type="hidden" name="course_id" value="<?= $cid ?>">
                                                <button type="submit" class="btn btn-primary">Enroll and start</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

            <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        (function () {
            const panel = document.getElementById('create-course-panel');
            const openPanel = () => {
                panel.open = true;
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                panel.querySelector('input[name="title"]')?.focus({ preventScroll: true });
            };
            document.querySelectorAll('[data-open-create-course]').forEach(btn => btn.addEventListener('click', (ev) => {
                ev.preventDefault();
                panel ? openPanel() : (window.location.href = '/courses#create');
            }));
            if (panel && location.hash === '#create') openPanel();

            const filter = document.getElementById('filter-input');
            filter?.addEventListener('input', () => {
                const q = filter.value.trim().toLowerCase();
                document.querySelectorAll('[data-filter-item]').forEach(el => {
                    el.classList.toggle('hidden', q !== '' && !(el.dataset.filterItem || '').includes(q));
                });
            });
        })();
    </script>
</body>
</html>
