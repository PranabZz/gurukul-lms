<?php
/**
 * Teacher interactive dashboard.
 * Props: agenda (Dashboards::teacher + charts), courses, enrollCounts, selectedCourseId.
 */
use App\Services\Dt;

$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$a = $agenda + ['students' => 0, 'upcoming' => [], 'pendingAttendance' => [], 'toGrade' => [], 'toGradeCount' => 0, 'quizReview' => 0, 'exams' => [], 'charts' => []];
$c = $a['charts'] + [
    'attendanceTrend' => [],
    'attendanceTrendPoints' => [],
    'gradeBands' => [],
    'gradeMean' => null,
    'gradeCount' => 0,
    'quizAverages' => [],
    'quizDetails' => [],
    'courseBreakdown' => [],
    'work' => ['graded' => 0, 'waiting' => 0, 'missing' => 0],
    'attendanceSplit' => [],
];
$courses = $courses ?? [];
$enrollCounts = $enrollCounts ?? [];
$selectedCourseId = (int) ($selectedCourseId ?? 0);

$trendPoints = $c['attendanceTrendPoints'];
$att = $c['attendanceSplit'] + ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
$attCounted = $att['present'] + $att['late'] + $att['absent'];
$attRate = $attCounted ? (int) round(($att['present'] + $att['late']) / $attCounted * 100) : null;
$quizDetails = $c['quizDetails'];
$quizAvg = $quizDetails ? (int) round(array_sum(array_column($quizDetails, 'pct')) / count($quizDetails)) : null;
$toGradeTotal = (int) $a['toGradeCount'] + (int) $a['quizReview'];
$lateToGrade = count(array_filter($a['toGrade'], fn ($s) => (int) ($s['is_late'] ?? 0) === 1));

$attDelta = null;
if (count($trendPoints) >= 2) {
    $last = end($trendPoints)['pct'];
    $prev = $trendPoints[count($trendPoints) - 2]['pct'];
    $diff = $last - $prev;
    $attDelta = ($diff >= 0 ? '+' : '') . $diff . '%';
}

$chartPayload = json_encode([
    'attendanceTrendPoints' => $trendPoints,
    'courseBreakdown' => $c['courseBreakdown'],
    'work' => $c['work'],
    'attendanceSplit' => $att,
    'gradeBands' => $c['gradeBands'],
    'gradeMean' => $c['gradeMean'],
    'quizDetails' => $quizDetails,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div id="teacher-dashboard-root" data-charts="<?= $e($chartPayload) ?>" class="space-y-6">
    <!-- Command Bar: Course Scope Filter + Quick Actions -->
    <section class="card p-3.5 sm:p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 flex-wrap" role="navigation" aria-label="Filter dashboard by course">
            <a href="/dashboard" class="h-8 px-3 rounded-full text-xs font-semibold inline-flex items-center gap-1.5 transition-colors <?= $selectedCourseId === 0 ? 'bg-brand text-white shadow-sm' : 'bg-subtle text-muted hover:text-ink' ?>">
                All courses
                <span class="px-1.5 py-0.5 rounded-full text-[10px] <?= $selectedCourseId === 0 ? 'bg-white/20 text-white' : 'bg-surface text-muted' ?>"><?= count($courses) ?></span>
            </a>
            <?php foreach ($courses as $course): $cid = (int) $course['id']; $active = $selectedCourseId === $cid; ?>
                <a href="/dashboard?course=<?= $cid ?>" class="h-8 px-3 rounded-full text-xs font-semibold inline-flex items-center gap-1.5 transition-colors max-w-[230px] <?= $active ? 'bg-brand text-white shadow-sm' : 'bg-subtle text-muted hover:text-ink' ?>">
                    <span class="truncate"><?= $e($course['title']) ?></span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] shrink-0 <?= $active ? 'bg-white/20 text-white' : 'bg-surface text-muted' ?>"><?= (int) ($enrollCounts[$cid] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <?php if (!empty($a['pendingAttendance'])): ?>
                <a href="/attendance/take?session=<?= (int) $a['pendingAttendance'][0]['id'] ?>" class="btn btn-primary h-8 px-3 text-xs">
                    <?= component('ui/icon', ['name' => 'check', 'class' => 'w-3.5 h-3.5']) ?> Take attendance
                </a>
            <?php endif; ?>
            <a href="/assignments?status=grading" class="btn btn-ghost h-8 px-3 text-xs">
                <?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-3.5 h-3.5']) ?> Grade work
            </a>
            <a href="/courses#create" class="btn btn-ghost h-8 px-3 text-xs">
                <?= component('ui/icon', ['name' => 'plus', 'class' => 'w-3.5 h-3.5']) ?> New course
            </a>
        </div>
    </section>

    <!-- Interactive KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?= component('ui/kpi', [
            'label' => 'Active students',
            'value' => (int) $a['students'],
            'href' => '/students',
            'icon' => 'users',
            'note' => count($c['courseBreakdown']) . ' course' . (count($c['courseBreakdown']) === 1 ? '' : 's') . ' in view',
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Waiting to grade',
            'value' => $toGradeTotal,
            'href' => '/assignments?status=grading',
            'icon' => 'clipboard',
            'tone' => $toGradeTotal > 0 ? 'warning' : 'success',
            'badge' => $lateToGrade > 0 ? $lateToGrade . ' late' : ($toGradeTotal === 0 ? 'Caught up' : null),
            'badgeTone' => $lateToGrade > 0 ? 'danger' : 'success',
            'note' => $a['quizReview'] ? (int) $a['quizReview'] . ' written quiz answer' . ((int) $a['quizReview'] === 1 ? '' : 's') : ((int) $a['toGradeCount'] . ' assignment submission' . ((int) $a['toGradeCount'] === 1 ? '' : 's')),
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Attendance rate',
            'value' => $attRate ?? '—',
            'suffix' => $attRate === null ? '' : '%',
            'href' => '/attendance/reports',
            'icon' => 'calendar',
            'tone' => $attRate !== null && $attRate < 75 ? 'warning' : null,
            'badge' => $attDelta,
            'badgeTone' => $attDelta !== null && str_starts_with($attDelta, '-') ? 'danger' : 'success',
            'spark' => array_column($trendPoints, 'pct'),
            'sparkLabels' => array_column($trendPoints, 'label'),
            'sparkColor' => '#7047eb',
            'note' => $attCounted ? ($att['present'] + $att['late']) . ' of ' . $attCounted . ' check-ins' : 'No classes finalised',
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Quiz average',
            'value' => $quizAvg ?? '—',
            'suffix' => $quizAvg === null ? '' : '%',
            'href' => '/quizzes',
            'icon' => 'help',
            'badge' => $c['gradeMean'] !== null ? 'Assign ' . $c['gradeMean'] . '%' : null,
            'badgeTone' => 'brand',
            'spark' => array_column($quizDetails, 'pct'),
            'sparkLabels' => array_column($quizDetails, 'title'),
            'sparkColor' => '#22c55e',
            'note' => count($quizDetails) . ' graded quiz' . (count($quizDetails) === 1 ? '' : 'zes'),
        ]) ?>
    </div>

    <!-- Primary Analytics Bento: Interactive Main Hub + Switchable Live Doughnut -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
        <section class="card p-5 xl:col-span-8 flex flex-col justify-between gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold">Class performance & attendance</h2>
                    <p class="text-xs text-muted mt-0.5">Hover for exact session breakdown · click any point or bar to drill in</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <div data-teacher-main-tabs class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-tab="attendance" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm transition-colors">Attendance</button>
                        <button type="button" data-tab="courses" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink transition-colors">Courses</button>
                    </div>
                    <div data-teacher-main-mode class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-mode="line" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm transition-colors">Area</button>
                        <button type="button" data-mode="bar" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink transition-colors">Bars</button>
                    </div>
                </div>
            </div>
            <div class="relative h-[260px] w-full">
                <canvas id="teacher-main-chart" aria-label="Attendance and course engagement chart"></canvas>
            </div>
            <p id="teacher-main-empty" class="hidden text-[13px] text-muted py-16 text-center">Finalise a class session to unlock the interactive attendance trend.</p>
        </section>

        <section class="card p-5 xl:col-span-4 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold">Breakdown</h2>
                <div data-teacher-donut-tabs class="inline-flex p-1 rounded-control bg-subtle gap-1">
                    <button type="button" data-donut-tab="work" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm transition-colors">Work</button>
                    <button type="button" data-donut-tab="attendance" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink transition-colors">Attendance</button>
                </div>
            </div>
            <div data-donut-wrap class="relative h-[185px] w-full flex items-center justify-center">
                <canvas id="teacher-donut-chart" aria-label="Status breakdown doughnut"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                    <span data-donut-value class="text-2xl font-bold tracking-tight tabular-nums leading-none">—</span>
                    <span data-donut-label class="text-[11px] text-muted mt-1 truncate max-w-[130px]"></span>
                </div>
            </div>
            <div id="teacher-donut-legend" class="space-y-1 pt-1 border-t border-line"></div>
        </section>
    </div>

    <!-- Secondary Interactive Analytics: Grade Distribution + Clickable Quiz Averages -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <section class="card p-5 xl:col-span-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold">Assignment grade distribution</h2>
                    <p class="text-xs text-muted mt-0.5"><?= (int) $c['gradeCount'] ?> graded submissions<?= $c['gradeMean'] !== null ? ' · class mean ' . (int) $c['gradeMean'] . '%' : '' ?></p>
                </div>
                <a href="/assignments" class="text-xs text-brand font-semibold hover:underline">Assignments</a>
            </div>
            <?php if ((int) $c['gradeCount'] > 0): ?>
                <div class="relative h-[220px] w-full">
                    <canvas id="teacher-grades-chart" aria-label="Assignment grade distribution chart"></canvas>
                </div>
            <?php else: ?>
                <p class="text-[13px] text-muted py-14 text-center">Grade submissions to see the score distribution.</p>
            <?php endif; ?>
        </section>

        <section class="card p-5 xl:col-span-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold">Quiz performance</h2>
                    <p class="text-xs text-muted mt-0.5">Click any bar to inspect student attempts and question accuracy</p>
                </div>
                <a href="/quizzes" class="text-xs text-brand font-semibold hover:underline">All quizzes</a>
            </div>
            <?php if (!empty($quizDetails)): ?>
                <div class="relative h-[220px] w-full">
                    <canvas id="teacher-quizzes-chart" aria-label="Quiz averages bar chart"></canvas>
                </div>
            <?php else: ?>
                <p class="text-[13px] text-muted py-14 text-center">Student quiz attempts will appear here once submitted.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- Action Workspace: Filterable Grading Queue + Schedule & Exams -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        <section class="card p-5 xl:col-span-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold">Grading queue</h2>
                    <?php if ($a['toGrade']): ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-warning/15 text-[#b7791f] dark:text-warning tabular-nums"><?= (int) $a['toGradeCount'] ?></span>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-2">
                    <?php if ($a['toGrade']): ?>
                        <div data-grade-filter class="inline-flex p-0.5 rounded-control bg-subtle gap-0.5">
                            <button type="button" data-filter="all" aria-pressed="true" class="h-6 px-2 rounded-md text-[11px] font-semibold bg-brand text-white shadow-sm">All</button>
                            <button type="button" data-filter="late" aria-pressed="false" class="h-6 px-2 rounded-md text-[11px] font-semibold text-muted hover:text-ink">Late (<?= $lateToGrade ?>)</button>
                        </div>
                    <?php endif; ?>
                    <a href="/assignments?status=grading" class="text-xs text-brand font-semibold hover:underline">View all</a>
                </div>
            </div>
            <?php if (!$a['toGrade']): ?>
                <p class="rounded-control bg-subtle p-6 text-center text-[13px] text-muted">All submissions are graded. You are caught up.</p>
            <?php else: ?>
                <ul class="divide-y divide-line -my-1">
                    <?php foreach (array_slice($a['toGrade'], 0, 6) as $s): $isLate = (int) ($s['is_late'] ?? 0); ?>
                        <li data-grade-row data-late="<?= $isLate ?>">
                            <a href="/assignments/<?= (int) $s['assignment_id'] ?>/submissions/<?= (int) $s['id'] ?>" class="py-2.5 flex items-center justify-between gap-3 text-[13px] group">
                                <span class="min-w-0 flex items-center gap-3">
                                    <?= component('ui/avatar', ['name' => $s['name'], 'size' => 'sm']) ?>
                                    <span class="min-w-0">
                                        <span class="block font-semibold truncate group-hover:text-brand transition-colors"><?= $e($s['name']) ?></span>
                                        <span class="block text-xs text-muted truncate"><?= $e($s['title']) ?></span>
                                    </span>
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <?php if ($isLate): ?>
                                        <?= component('ui/chip', ['label' => 'Late', 'variant' => 'danger']) ?>
                                    <?php else: ?>
                                        <span class="text-xs text-muted"><?= $e(Dt::show($s['submitted_at'], 'M j')) ?></span>
                                    <?php endif; ?>
                                    <span class="btn btn-ghost h-7 px-2.5 text-xs group-hover:border-brand/50 group-hover:text-brand">Grade</span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p data-grade-filter-empty class="hidden rounded-control bg-subtle p-5 text-center text-xs text-muted">No late submissions waiting to grade.</p>
            <?php endif; ?>
        </section>

        <section class="card p-5 xl:col-span-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">Schedule & open quizzes</h2>
                <a href="/classes" class="text-xs text-brand font-semibold hover:underline">Classes</a>
            </div>
            <ul class="divide-y divide-line -my-1 text-[13px]">
                <?php foreach ($a['pendingAttendance'] as $s): ?>
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] uppercase tracking-wide font-semibold text-[#b7791f] dark:text-warning">Attendance pending</span>
                            <p class="font-medium truncate"><?= $e($s['topic']) ?></p>
                        </div>
                        <a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="btn btn-primary h-7 px-3 text-xs shrink-0">Take</a>
                    </li>
                <?php endforeach; ?>
                <?php foreach (array_slice($a['upcoming'], 0, 3) as $s): ?>
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium truncate"><?= $e($s['topic']) ?></p>
                            <p class="text-xs text-muted truncate"><?= $e($s['course_title'] ?? '') ?></p>
                        </div>
                        <span class="text-xs text-muted whitespace-nowrap tabular-nums"><?= $e(Dt::show($s['starts_at'], 'D g:i A')) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php foreach (array_slice($a['exams'], 0, 3) as $q): ?>
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <a href="/quizzes/<?= (int) $q['id'] ?>/results" class="min-w-0 group">
                            <p class="font-medium truncate group-hover:text-brand transition-colors"><?= $e($q['title']) ?></p>
                            <p class="text-xs text-muted truncate"><?= $e($q['course_title'] ?? '') ?></p>
                        </a>
                        <span class="text-xs text-muted whitespace-nowrap"><?= $q['closes_at'] ? 'Closes ' . $e(Dt::show($q['closes_at'], 'M j')) : 'Open' ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$a['pendingAttendance'] && !$a['upcoming'] && !$a['exams']): ?>
                    <li class="py-6 text-center text-muted">Nothing scheduled this week.</li>
                <?php endif; ?>
            </ul>
        </section>
    </div>
</div>
