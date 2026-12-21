<?php
/** Teacher dashboard: numbers and charts first, short action lists after. Props: agenda (Dashboards::teacher + charts), courses. */
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$a = $agenda + ['students' => 0, 'upcoming' => [], 'pendingAttendance' => [], 'toGrade' => [], 'toGradeCount' => 0, 'quizReview' => 0, 'exams' => [], 'charts' => []];
$c = $a['charts'] + ['attendanceTrend' => [], 'gradeBands' => [], 'quizAverages' => [], 'work' => ['graded' => 0, 'waiting' => 0, 'missing' => 0], 'attendanceSplit' => []];
$trend = $c['attendanceTrend'];
$att = $c['attendanceSplit'] + ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
$attRate = ($att['present'] + $att['late'] + $att['absent']) ? (int) round(($att['present'] + $att['late']) / ($att['present'] + $att['late'] + $att['absent']) * 100) : null;
$quizAvg = $c['quizAverages'] ? (int) round(array_sum(array_column($c['quizAverages'], 1)) / count($c['quizAverages'])) : null;
$card = 'card p-5 space-y-4';
$h2 = 'text-[13px] font-semibold';
?>
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <?= component('ui/kpi', ['label' => 'Students', 'value' => (int) $a['students'], 'href' => '/students']) ?>
    <?= component('ui/kpi', ['label' => 'To grade', 'value' => (int) $a['toGradeCount'] + (int) $a['quizReview'], 'href' => '/assignments?status=grading', 'tone' => $a['toGradeCount'] + $a['quizReview'] ? 'warning' : null, 'note' => $a['quizReview'] ? (int) $a['quizReview'] . ' written quiz answers' : null]) ?>
    <?= component('ui/kpi', ['label' => 'Attendance', 'value' => $attRate ?? '—', 'suffix' => $attRate === null ? '' : '%', 'href' => '/attendance/reports', 'spark' => array_values($trend), 'tone' => $attRate !== null && $attRate < 75 ? 'warning' : null]) ?>
    <?= component('ui/kpi', ['label' => 'Quiz average', 'value' => $quizAvg ?? '—', 'suffix' => $quizAvg === null ? '' : '%', 'href' => '/quizzes', 'spark' => array_column($c['quizAverages'], 1)]) ?>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
    <section class="<?= $card ?> xl:col-span-2">
        <div class="flex items-center justify-between"><h2 class="<?= $h2 ?>">Attendance per class</h2><a href="/attendance/reports" class="text-xs text-brand font-semibold">Report</a></div>
        <?php if (count($trend) > 1): ?>
            <?= component('ui/line-chart', ['labels' => array_keys($trend), 'series' => [['name' => 'Attended', 'values' => array_values($trend), 'color' => '#7047eb']], 'max' => 100, 'suffix' => '%', 'height' => 200, 'label' => 'Share of students who attended each finalised class']) ?>
        <?php else: ?><p class="text-[13px] text-muted py-10 text-center">Finalise two classes to see the trend</p><?php endif; ?>
    </section>
    <div class="space-y-4">
        <section class="<?= $card ?>">
            <h2 class="<?= $h2 ?>">Assignment work</h2>
            <?= component('ui/segbar', ['label' => 'Assignment work', 'parts' => [['Graded', $c['work']['graded'], '#15803d'], ['To grade', $c['work']['waiting'], '#f5a524'], ['Not submitted', $c['work']['missing'], 'rgb(var(--muted) / .45)']]]) ?>
        </section>
        <section class="<?= $card ?>">
            <h2 class="<?= $h2 ?>">Attendance marks</h2>
            <?= component('ui/segbar', ['label' => 'Attendance marks', 'parts' => [['Present', $att['present'], '#15803d'], ['Late', $att['late'], '#f5a524'], ['Absent', $att['absent'], '#dc2626'], ['Excused', $att['excused'], 'rgb(var(--muted) / .45)']]]) ?>
        </section>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <section class="<?= $card ?>">
        <h2 class="<?= $h2 ?>">Assignment grades <span class="font-normal text-muted">· students per band</span></h2>
        <?= component('ui/columns', ['items' => array_map(fn ($k, $v) => [$k, $v, "{$k}: {$v} submissions"], array_keys($c['gradeBands']), $c['gradeBands']), 'label' => 'Number of graded submissions per score band', 'height' => 170]) ?>
    </section>
    <section class="<?= $card ?>">
        <h2 class="<?= $h2 ?>">Quiz averages</h2>
        <?= component('ui/columns', ['items' => $c['quizAverages'], 'max' => 100, 'suffix' => '%', 'label' => 'Average score per quiz', 'height' => 170]) ?>
    </section>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
    <section class="<?= $card ?>">
        <div class="flex items-center justify-between"><h2 class="<?= $h2 ?>">Grade next</h2><a href="/assignments?status=grading" class="text-xs text-brand font-semibold">All</a></div>
        <?php if (!$a['toGrade']): ?><p class="text-[13px] text-muted">All caught up</p><?php endif; ?>
        <ul class="divide-y divide-line -my-1">
            <?php foreach (array_slice($a['toGrade'], 0, 5) as $s): ?>
                <li><a href="/assignments/<?= (int) $s['assignment_id'] ?>/submissions/<?= (int) $s['id'] ?>" class="py-2 flex items-center justify-between gap-3 text-[13px] hover:text-brand">
                    <span class="min-w-0 flex items-center gap-2.5"><?= component('ui/avatar', ['name' => $s['name'], 'size' => 'sm']) ?><span class="truncate"><b class="font-semibold"><?= $e($s['name']) ?></b> <span class="text-muted">· <?= $e($s['title']) ?></span></span></span>
                    <?= (int) $s['is_late'] ? component('ui/chip', ['label' => 'Late', 'variant' => 'danger']) : '<span class="text-xs text-muted">' . $e(Dt::show($s['submitted_at'], 'M j')) . '</span>' ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="<?= $card ?>">
        <div class="flex items-center justify-between"><h2 class="<?= $h2 ?>">Coming up</h2><a href="/classes" class="text-xs text-brand font-semibold">Classes</a></div>
        <ul class="divide-y divide-line -my-1 text-[13px]">
            <?php foreach ($a['pendingAttendance'] as $s): ?>
                <li class="py-2 flex items-center justify-between gap-3">
                    <span class="truncate"><span class="text-[#b7791f] dark:text-warning font-semibold">Attendance</span> · <?= $e($s['topic']) ?></span>
                    <a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="btn btn-primary h-7 px-3 text-xs">Take</a>
                </li>
            <?php endforeach; ?>
            <?php foreach (array_slice($a['upcoming'], 0, 3) as $s): ?>
                <li class="py-2 flex items-center justify-between gap-3"><span class="truncate"><?= $e($s['topic']) ?></span><span class="text-xs text-muted whitespace-nowrap"><?= $e(Dt::show($s['starts_at'], 'D g:i A')) ?></span></li>
            <?php endforeach; ?>
            <?php foreach (array_slice($a['exams'], 0, 3) as $q): ?>
                <li class="py-2 flex items-center justify-between gap-3"><a href="/quizzes/<?= (int) $q['id'] ?>/results" class="truncate hover:text-brand"><?= $e($q['title']) ?></a><span class="text-xs text-muted whitespace-nowrap"><?= $q['closes_at'] ? 'Closes ' . $e(Dt::show($q['closes_at'], 'M j')) : 'Open' ?></span></li>
            <?php endforeach; ?>
            <?php if (!$a['pendingAttendance'] && !$a['upcoming'] && !$a['exams']): ?><li class="py-2 text-muted">Nothing scheduled</li><?php endif; ?>
        </ul>
    </section>
</div>
