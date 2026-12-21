<?php
/**
 * Admin interactive platform dashboard.
 * Props: stats, activity, activity30, charts (Dashboards::adminCharts).
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$ac = ($charts ?? []) + ['roles' => [], 'work' => [], 'workAssignments' => [], 'workQuizzes' => [], 'courses' => []];
$act30 = $activity30 ?? ['labels' => $activity['labels'] ?? [], 'enrollments' => $activity['enrollments'] ?? [], 'completions' => $activity['completions'] ?? []];

$chartPayload = json_encode([
    'activity' => [
        'labels' => array_values($act30['labels'] ?? []),
        'enrollments' => array_values($act30['enrollments'] ?? []),
        'completions' => array_values($act30['completions'] ?? []),
    ],
    'roles' => $ac['roles'],
    'workAssignments' => array_values($ac['workAssignments'] ?: $ac['work']),
    'workQuizzes' => array_values($ac['workQuizzes'] ?: array_fill(0, count($ac['work']), 0)),
    'courses' => array_values($ac['courses']),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div id="admin-dashboard-root" data-charts="<?= $e($chartPayload) ?>" class="space-y-6">
    <!-- Interactive KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?= component('ui/kpi', [
            'label' => 'Total users',
            'value' => (int) ($stats['total_students'] ?? 0),
            'href' => '/admin/users',
            'icon' => 'users',
            'note' => (int) ($ac['roles']['teacher'] ?? 0) . ' teachers · ' . (int) ($ac['roles']['user'] ?? 0) . ' students',
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Courses',
            'value' => (int) ($stats['total_courses'] ?? 0),
            'icon' => 'book',
            'note' => (int) ($stats['published_lessons'] ?? 0) . ' published lessons',
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Enrollments',
            'value' => (int) ($stats['total_enrollments'] ?? 0),
            'icon' => 'layers',
            'spark' => $activity['enrollments'] ?? [],
            'sparkLabels' => $activity['labels'] ?? [],
            'sparkColor' => '#22c55e',
            'note' => array_sum($activity['enrollments'] ?? []) . ' in last 14 days',
        ]) ?>
        <?= component('ui/kpi', [
            'label' => 'Lessons completed',
            'value' => (int) ($stats['total_completions'] ?? 0),
            'icon' => 'check',
            'spark' => $activity['completions'] ?? [],
            'sparkLabels' => $activity['labels'] ?? [],
            'sparkColor' => '#7047eb',
            'note' => array_sum($activity['completions'] ?? []) . ' in last 14 days',
        ]) ?>
    </div>

    <!-- Primary Analytics Row: Interactive Activity Explorer + User Roles Doughnut -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
        <section class="card p-5 xl:col-span-8 flex flex-col justify-between gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold">Platform learning activity</h2>
                    <p class="text-xs text-muted mt-0.5">Switch timeframe, chart style, or toggle series below</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <div data-admin-range class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-range="7" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">7D</button>
                        <button type="button" data-range="14" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm">14D</button>
                        <button type="button" data-range="30" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">30D</button>
                    </div>
                    <div data-admin-mode class="inline-flex p-1 rounded-control bg-subtle gap-1">
                        <button type="button" data-mode="line" aria-pressed="true" class="h-7 px-2.5 rounded-md text-xs font-semibold bg-brand text-white shadow-sm">Area</button>
                        <button type="button" data-mode="bar" aria-pressed="false" class="h-7 px-2.5 rounded-md text-xs font-semibold text-muted hover:text-ink">Bars</button>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 text-xs">
                <button type="button" data-admin-series="completions" aria-pressed="true" class="inline-flex items-center gap-1.5 font-medium text-ink transition-opacity">
                    <span class="w-2.5 h-2.5 rounded-full bg-brand"></span>Lesson completions
                </button>
                <button type="button" data-admin-series="enrollments" aria-pressed="true" class="inline-flex items-center gap-1.5 font-medium text-ink transition-opacity">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#22c55e]"></span>Enrollments
                </button>
            </div>

            <div class="relative h-[250px] w-full">
                <canvas id="admin-activity-chart" aria-label="Platform learning activity chart"></canvas>
            </div>
        </section>

        <section class="card p-5 xl:col-span-4 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">User roles</h2>
                <a href="/admin/users" class="text-xs text-brand font-semibold hover:underline">Manage users</a>
            </div>
            <div data-donut-wrap class="relative h-[185px] w-full flex items-center justify-center">
                <canvas id="admin-roles-donut" aria-label="User role breakdown doughnut"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                    <span data-donut-value class="text-2xl font-bold tabular-nums leading-none">—</span>
                    <span data-donut-label class="text-[11px] text-muted mt-1 truncate max-w-[125px]"></span>
                </div>
            </div>
            <div id="admin-roles-legend" class="space-y-1 pt-1 border-t border-line"></div>
        </section>
    </div>

    <!-- Secondary Analytics Row: Stacked Coursework + Course Engagement -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <section class="card p-5 xl:col-span-7 space-y-4">
            <div>
                <h2 class="text-sm font-semibold">Daily coursework submitted</h2>
                <p class="text-xs text-muted mt-0.5">Assignments and quiz attempts per day (syncs with timeframe above)</p>
            </div>
            <div class="relative h-[230px] w-full">
                <canvas id="admin-work-chart" aria-label="Daily coursework submitted chart"></canvas>
            </div>
        </section>

        <section class="card p-5 xl:col-span-5 space-y-4">
            <div>
                <h2 class="text-sm font-semibold">Course engagement</h2>
                <p class="text-xs text-muted mt-0.5">Enrollments vs. completed lessons per course</p>
            </div>
            <?php if (!empty($ac['courses'])): ?>
                <div class="relative h-[230px] w-full">
                    <canvas id="admin-courses-chart" aria-label="Course engagement bar chart"></canvas>
                </div>
            <?php else: ?>
                <p class="text-[13px] text-muted py-14 text-center">No courses created yet.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
