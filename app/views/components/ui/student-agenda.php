<?php
/**
 * Student interactive dashboard.
 * Props: agenda (Dashboards::student + charts), myCourses, progress, nextLessonSlugByCourse, firstName.
 */
use App\Services\Dt;

$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$a = $agenda + ['upcoming' => [], 'pending' => [], 'quizzes' => [], 'grades' => [], 'announcements' => [], 'attendanceRate' => null, 'charts' => []];
$c = $a['charts'] + ['scores' => [], 'scoreDetails' => [], 'attendance' => [], 'lessons' => [0, 0], 'average' => null, 'classAverage' => null];
$myCourses = $myCourses ?? [];
$progress = $progress ?? [];
$nextLessonSlugByCourse = $nextLessonSlugByCourse ?? [];

[$done, $total] = $c['lessons'];
$overallPct = $total ? (int) round($done / $total * 100) : 0;
$todo = count($a['pending']) + count($a['quizzes']);
$rate = $a['attendanceRate'];
$scoreDetails = $c['scoreDetails'];

$attCounts = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
foreach ($c['attendance'] as $r) {
    $st = $r['status'] ?? 'excused';
    if (isset($attCounts[$st])) $attCounts[$st]++;
}

$scoreDelta = ($c['average'] !== null && $c['classAverage'] !== null) ? ($c['average'] - $c['classAverage']) : null;

// Pick active course to resume in Hero banner
$heroCourse = null;
$heroResumeUrl = '/courses';
foreach ($myCourses as $mc) {
    $cid = (int) $mc['id'];
    $p = $progress[$cid] ?? ['done' => 0, 'total' => 0, 'pct' => 0];
    if ($heroCourse === null || ($p['pct'] < 100 && ($progress[(int) $heroCourse['id']]['pct'] ?? 100) === 100)) {
        $heroCourse = $mc;
    }
}
if ($heroCourse) {
    $hcid = (int) $heroCourse['id'];
    $heroResumeUrl = '/learn/' . rawurlencode($heroCourse['slug']) . (!empty($nextLessonSlugByCourse[$hcid]) ? '/' . rawurlencode($nextLessonSlugByCourse[$hcid]) : '');
}

$tone = [
    'present' => ['bg' => '#15803d', 'letter' => 'P', 'word' => 'Present', 'text' => 'text-white'],
    'late' => ['bg' => '#f5a524', 'letter' => 'L', 'word' => 'Late', 'text' => 'text-[#1f1400]'],
    'absent' => ['bg' => '#dc2626', 'letter' => 'A', 'word' => 'Absent', 'text' => 'text-white'],
    'excused' => ['bg' => 'rgb(var(--muted) / .45)', 'letter' => 'E', 'word' => 'Excused', 'text' => 'text-white'],
];

$chartPayload = json_encode([
    'lessonsDone' => $done,
    'lessonsTotal' => $total,
    'scoreDetails' => $scoreDetails,
    'attendanceCounts' => $attCounts,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div id="student-dashboard-root" data-charts="<?= $e($chartPayload) ?>" class="space-y-6">
    <!-- Hero Progress Banner -->
    <section class="card p-5 sm:p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="flex items-center gap-5 min-w-0">
            <div data-donut-wrap class="relative w-28 h-28 shrink-0">
                <canvas id="student-hero-ring" aria-label="Overall course progress ring"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span data-donut-value class="text-lg font-bold tabular-nums leading-none"><?= $overallPct ?>%</span>
                    <span data-donut-label class="text-[11px] text-muted mt-0.5 tabular-nums"><?= $done ?> / <?= $total ?></span>
                </div>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand">Learning momentum</p>
                <h2 class="text-lg font-semibold tracking-tight mt-0.5 truncate">
                    <?= $heroCourse ? $e($heroCourse['title']) : 'Ready to start learning' ?>
                </h2>
                <p class="text-[13px] text-muted mt-1">
                    <?php if ($total > 0): ?>
                        <?= $done ?> of <?= $total ?> lessons finished across <?= count($myCourses) ?> enrolled course<?= count($myCourses) === 1 ? '' : 's' ?>.
                    <?php else: ?>
                        Enroll in a course from the catalog to track lessons, scores, and attendance.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            <a href="<?= $e($heroResumeUrl) ?>" class="btn btn-primary">
                <?= component('ui/icon', ['name' => 'play']) ?> <?= $heroCourse ? ($done > 0 ? 'Continue learning' : 'Start course') : 'Browse courses' ?>
            </a>
            <?php if ($todo > 0): ?>
                <a href="/assignments" class="btn btn-ghost">
                    <?= component('ui/icon', ['name' => 'clipboard']) ?> <?= $todo ?> pending
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Interactive KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?= component('ui/kpi', [
            'label' => 'Course progress',
            'value' => $overallPct,
            'suffix' => '%',
            'href' => '/courses',
            'icon' => 'book',
            'note' => "{$done} of {$total} lessons done",
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Attendance',
            'value' => $rate ?? '—',
            'suffix' => $rate === null ? '' : '%',
            'href' => '/attendance',
            'icon' => 'calendar',
            'tone' => $rate !== null && $rate < 75 ? 'warning' : ($rate !== null && $rate >= 90 ? 'success' : null),
            'note' => count($c['attendance']) . ' recorded class' . (count($c['attendance']) === 1 ? '' : 'es'),
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Average score',
            'value' => $c['average'] ?? '—',
            'suffix' => $c['average'] === null ? '' : '%',
            'icon' => 'sparkle',
            'badge' => $scoreDelta !== null ? (($scoreDelta >= 0 ? '+' : '') . $scoreDelta . '% vs class') : null,
            'badgeTone' => $scoreDelta !== null && $scoreDelta >= 0 ? 'success' : 'warning',
            'spark' => array_column($scoreDetails, 'yourPct'),
            'sparkLabels' => array_column($scoreDetails, 'title'),
            'sparkColor' => '#7047eb',
            'note' => count($scoreDetails) . ' graded item' . (count($scoreDetails) === 1 ? '' : 's'),
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Pending tasks',
            'value' => $todo,
            'href' => '/assignments',
            'icon' => 'clipboard',
            'tone' => $todo > 0 ? 'warning' : 'success',
            'badge' => $todo === 0 ? 'All done' : null,
            'badgeTone' => 'success',
            'note' => count($a['pending']) . ' assignments · ' . count($a['quizzes']) . ' quizzes',
        ]) ?>
    </div>

    <!-- Primary Analytics Row: Interactive Scores Tracker + Live Attendance Doughnut & Session Inspector -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
        <section class="card p-5 xl:col-span-8 flex flex-col justify-between gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold">Performance vs. class average</h2>
                    <p class="text-xs text-muted mt-0.5">Filter by work type, compare against the class, and click any point to inspect</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <div data-student-score-filter class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-filter="all" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm">All</button>
                        <button type="button" data-filter="assignment" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">Assignments</button>
                        <button type="button" data-filter="quiz" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">Quizzes</button>
                    </div>
                    <div data-student-score-mode class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-mode="line" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm">Line</button>
                        <button type="button" data-mode="bar" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">Bars</button>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5 font-medium text-ink"><span class="w-2.5 h-2.5 rounded-full bg-brand"></span>Your score</span>
                <button type="button" data-toggle-class-avg aria-pressed="true" class="inline-flex items-center gap-1.5 font-medium text-muted hover:text-ink transition-opacity">
                    <span class="w-3.5 border-t-2 border-dashed border-muted"></span>Class average
                </button>
            </div>

            <div class="relative h-[245px] w-full">
                <canvas id="student-scores-chart" aria-label="Student score comparison chart"></canvas>
            </div>
            <p id="student-scores-empty" class="hidden text-[13px] text-muted py-14 text-center">No graded work in this category yet.</p>
        </section>

        <section class="card p-5 xl:col-span-4 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">Attendance</h2>
                <a href="/attendance" class="text-xs text-brand font-semibold hover:underline">Full history</a>
            </div>
            <?php if ($c['attendance']): ?>
                <div data-donut-wrap class="relative h-[165px] w-full flex items-center justify-center">
                    <canvas id="student-att-donut" aria-label="Attendance breakdown ring"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                        <span data-donut-value class="text-2xl font-bold tabular-nums leading-none">—</span>
                        <span data-donut-label class="text-[11px] text-muted mt-1 truncate max-w-[125px]"></span>
                    </div>
                </div>

                <!-- Interactive Session Tile Matrix + Live Inspector -->
                <div class="space-y-2.5 pt-2 border-t border-line">
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Class session attendance tiles">
                        <?php foreach ($c['attendance'] as $r):
                            $t = $tone[$r['status']] ?? $tone['excused'];
                        ?>
                            <button
                                type="button"
                                data-att-tile
                                data-topic="<?= $e($r['topic']) ?>"
                                data-date="<?= $e(Dt::show($r['starts_at'], 'D, M j')) ?>"
                                data-course="<?= $e($r['course_title'] ?? '') ?>"
                                data-status-label="<?= $e($t['word']) ?>"
                                class="w-7 h-7 rounded-md inline-flex items-center justify-center text-[11px] font-bold transition-transform hover:scale-110 focus:outline-none <?= $t['text'] ?>"
                                style="background: <?= $t['bg'] ?>"
                            ><?= $t['letter'] ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div id="student-att-inspector" class="rounded-control bg-subtle px-3 py-2 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p data-insp-topic class="font-semibold truncate">—</p>
                            <p data-insp-meta class="text-[11px] text-muted truncate"></p>
                        </div>
                        <span data-insp-status class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-surface border border-line shrink-0"></span>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-[13px] text-muted py-12 text-center">No class sessions recorded yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- Enrolled Courses + Actionable To-Do & Schedule -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        <section class="card p-5 xl:col-span-7 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">My courses</h2>
                <a href="/courses" class="text-xs text-brand font-semibold hover:underline">Catalog</a>
            </div>
            <?php if (empty($myCourses)): ?>
                <p class="rounded-control bg-subtle p-6 text-center text-[13px] text-muted">You are not enrolled in any courses yet. Explore the catalog to begin.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($myCourses as $mc):
                        $cid = (int) $mc['id'];
                        $p = $progress[$cid] ?? ['done' => 0, 'total' => 0, 'pct' => 0];
                        $resumeUrl = '/learn/' . rawurlencode($mc['slug']) . (!empty($nextLessonSlugByCourse[$cid]) ? '/' . rawurlencode($nextLessonSlugByCourse[$cid]) : '');
                    ?>
                        <div class="rounded-control border border-line p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-brand/50 transition-colors">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="/courses/<?= $cid ?>" class="font-semibold text-sm truncate hover:text-brand"><?= $e($mc['title']) ?></a>
                                    <span class="text-xs font-semibold tabular-nums text-muted shrink-0"><?= $p['done'] ?>/<?= $p['total'] ?> · <?= $p['pct'] ?>%</span>
                                </div>
                                <?= component('ui/progress', ['value' => $p['pct'], 'label' => $mc['title'] . ' progress']) ?>
                            </div>
                            <a href="<?= $e($resumeUrl) ?>" class="btn btn-primary h-8 px-3 text-xs shrink-0">
                                <?= component('ui/icon', ['name' => 'play', 'class' => 'w-3.5 h-3.5']) ?> <?= $p['done'] > 0 ? 'Continue' : 'Start' ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <div class="xl:col-span-5 space-y-4">
            <section class="card p-5 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">Up next</h2>
                    <a href="/assignments" class="text-xs text-brand font-semibold hover:underline">All work</a>
                </div>
                <ul class="divide-y divide-line -my-1 text-[13px]">
                    <?php foreach ($a['pending'] as $x): $late = Dt::isPast($x['due_at']); ?>
                        <li>
                            <a href="/assignments/<?= (int) $x['id'] ?>" class="py-2.5 flex items-center justify-between gap-3 hover:text-brand">
                                <span class="truncate flex items-center gap-2"><?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-4 h-4 text-muted']) ?><span class="truncate"><?= $e($x['title']) ?></span></span>
                                <span class="text-xs whitespace-nowrap <?= $late ? 'text-danger font-semibold' : 'text-muted' ?>"><?= $late ? 'Overdue' : 'Due ' . $e(Dt::show($x['due_at'], 'M j')) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php foreach ($a['quizzes'] as $q): ?>
                        <li>
                            <a href="/quizzes/<?= (int) $q['id'] ?>" class="py-2.5 flex items-center justify-between gap-3 hover:text-brand">
                                <span class="truncate flex items-center gap-2"><?= component('ui/icon', ['name' => 'help', 'class' => 'w-4 h-4 text-brand']) ?><span class="truncate"><?= $e($q['title']) ?></span></span>
                                <span class="text-xs text-muted whitespace-nowrap"><?= $q['opens_at'] && strtotime($q['opens_at']) > time() ? 'Opens ' . $e(Dt::show($q['opens_at'], 'M j')) : ($q['closes_at'] ? 'Closes ' . $e(Dt::show($q['closes_at'], 'M j')) : 'Open') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$todo): ?><li class="py-3 text-muted text-center">No pending assignments or quizzes.</li><?php endif; ?>
                </ul>
            </section>

            <section class="card p-5 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">Next classes</h2>
                    <a href="/classes" class="text-xs text-brand font-semibold hover:underline">Schedule</a>
                </div>
                <ul class="divide-y divide-line -my-1 text-[13px]">
                    <?php foreach (array_slice($a['upcoming'], 0, 3) as $s): ?>
                        <li class="py-2 flex items-center justify-between gap-3">
                            <span class="truncate font-medium"><?= $e($s['topic']) ?></span>
                            <span class="text-xs text-muted whitespace-nowrap tabular-nums"><?= $e(Dt::show($s['starts_at'], 'D, M j · g:i A')) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$a['upcoming']): ?><li class="py-2 text-muted">Nothing scheduled</li><?php endif; ?>
                </ul>
                <?php foreach (array_slice($a['announcements'], 0, 1) as $n): ?>
                    <a href="/courses/<?= (int) $n['course_id'] ?>/announcements" class="flex items-center gap-2.5 rounded-control bg-subtle px-3 py-2.5 text-[13px] hover:bg-brand/10 transition-colors">
                        <?= component('ui/icon', ['name' => 'megaphone', 'class' => 'w-4 h-4 text-brand shrink-0']) ?>
                        <span class="truncate font-semibold"><?= $e($n['title']) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>
        </div>
    </div>
</div>
