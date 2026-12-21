<?php
/** Student dashboard body. Props: agenda (Dashboards::student + charts). */
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$a = $agenda + ['upcoming' => [], 'pending' => [], 'quizzes' => [], 'grades' => [], 'announcements' => [], 'attendanceRate' => null, 'charts' => []];
$c = $a['charts'] + ['scores' => [], 'attendance' => [], 'lessons' => [0, 0], 'average' => null];
[$done, $total] = $c['lessons'];
$progress = $total ? (int) round($done / $total * 100) : 0;
$todo = count($a['pending']) + count($a['quizzes']);
$rate = $a['attendanceRate'];
$tone = ['present' => ['#15803d', 'P', 'Present'], 'late' => ['#f5a524', 'L', 'Late'], 'absent' => ['#dc2626', 'A', 'Absent'], 'excused' => ['rgb(var(--muted) / .45)', 'E', 'Excused']];
$card = 'card p-5 space-y-4';
$h2 = 'text-[13px] font-semibold';
?>
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <?= component('ui/kpi', ['label' => 'Course progress', 'value' => $progress, 'suffix' => '%', 'note' => "{$done} of {$total} lessons", 'href' => '/courses']) ?>
    <?= component('ui/kpi', ['label' => 'Attendance', 'value' => $rate ?? '—', 'suffix' => $rate === null ? '' : '%', 'href' => '/attendance', 'tone' => $rate !== null && $rate < 75 ? 'warning' : null]) ?>
    <?= component('ui/kpi', ['label' => 'Average score', 'value' => $c['average'] ?? '—', 'suffix' => $c['average'] === null ? '' : '%', 'spark' => array_map(fn ($p) => (int) round($p[2]), $c['scores'])]) ?>
    <?= component('ui/kpi', ['label' => 'To do', 'value' => $todo, 'href' => '/assignments', 'tone' => $todo ? 'warning' : null]) ?>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
    <section class="<?= $card ?> xl:col-span-2">
        <h2 class="<?= $h2 ?>">Your scores</h2>
        <?php if (count($c['scores']) > 1): ?>
            <?= component('ui/line-chart', [
                'labels' => array_map(fn ($p) => date('M j', strtotime($p[0])), $c['scores']),
                'series' => [
                    ['name' => 'You', 'values' => array_map(fn ($p) => (int) round($p[2]), $c['scores']), 'color' => '#7047eb'],
                    ['name' => 'Class average', 'values' => array_map(fn ($p) => (int) round($p[3]), $c['scores']), 'color' => 'rgb(var(--muted))', 'dashed' => true],
                ],
                'max' => 100, 'suffix' => '%', 'height' => 200, 'label' => 'Your score on each graded assignment and quiz compared with the class average',
            ]) ?>
        <?php else: ?><p class="text-[13px] text-muted py-10 text-center">Your chart appears after two graded pieces of work</p><?php endif; ?>
    </section>
    <section class="<?= $card ?>">
        <div class="flex items-center justify-between"><h2 class="<?= $h2 ?>">Attendance</h2><a href="/attendance" class="text-xs text-brand font-semibold">History</a></div>
        <?php if ($c['attendance']): ?>
            <ul class="flex flex-wrap gap-1.5" aria-label="Attendance per class, oldest first">
                <?php foreach ($c['attendance'] as $r): [$col, $letter, $word] = $tone[$r['status']] ?? $tone['excused']; ?>
                    <li class="w-8 h-8 rounded-md inline-flex items-center justify-center text-[11px] font-bold <?= $r['status'] === 'late' ? 'text-[#1f1400]' : 'text-white' ?>" style="background: <?= $col ?>" title="<?= $e(Dt::show($r['starts_at'], 'M j') . ' · ' . $r['topic'] . ': ' . $word) ?>"><?= $letter ?></li>
                <?php endforeach; ?>
            </ul>
            <?php $counts = array_count_values(array_column($c['attendance'], 'status')); ?>
            <?= component('ui/segbar', ['label' => 'Your attendance', 'parts' => array_map(fn ($k) => [$tone[$k][2], $counts[$k] ?? 0, $tone[$k][0]], array_keys($tone))]) ?>
        <?php else: ?><p class="text-[13px] text-muted">No classes recorded yet</p><?php endif; ?>
    </section>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
    <section class="<?= $card ?>">
        <h2 class="<?= $h2 ?>">To do</h2>
        <ul class="divide-y divide-line -my-1 text-[13px]">
            <?php foreach ($a['pending'] as $x): $late = Dt::isPast($x['due_at']); ?>
                <li><a href="/assignments/<?= (int) $x['id'] ?>" class="py-2 flex items-center justify-between gap-3 hover:text-brand"><span class="truncate"><?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-4 h-4 inline text-muted mr-1.5']) ?><?= $e($x['title']) ?></span><span class="text-xs whitespace-nowrap <?= $late ? 'text-danger font-semibold' : 'text-muted' ?>"><?= $late ? 'Overdue' : 'Due ' . $e(Dt::show($x['due_at'], 'M j')) ?></span></a></li>
            <?php endforeach; ?>
            <?php foreach ($a['quizzes'] as $q): ?>
                <li><a href="/quizzes/<?= (int) $q['id'] ?>" class="py-2 flex items-center justify-between gap-3 hover:text-brand"><span class="truncate"><?= component('ui/icon', ['name' => 'help', 'class' => 'w-4 h-4 inline text-muted mr-1.5']) ?><?= $e($q['title']) ?></span><span class="text-xs text-muted whitespace-nowrap"><?= $q['opens_at'] && strtotime($q['opens_at']) > time() ? 'Opens ' . $e(Dt::show($q['opens_at'], 'M j')) : ($q['closes_at'] ? 'Closes ' . $e(Dt::show($q['closes_at'], 'M j')) : 'Open') ?></span></a></li>
            <?php endforeach; ?>
            <?php if (!$todo): ?><li class="py-2 text-muted">All done</li><?php endif; ?>
        </ul>
    </section>
    <section class="<?= $card ?>">
        <h2 class="<?= $h2 ?>">Next classes</h2>
        <ul class="divide-y divide-line -my-1 text-[13px]">
            <?php foreach (array_slice($a['upcoming'], 0, 4) as $s): ?>
                <li class="py-2 flex items-center justify-between gap-3"><span class="truncate"><?= $e($s['topic']) ?></span><span class="text-xs text-muted whitespace-nowrap"><?= $e(Dt::show($s['starts_at'], 'D, M j · g:i A')) ?></span></li>
            <?php endforeach; ?>
            <?php if (!$a['upcoming']): ?><li class="py-2 text-muted">Nothing scheduled</li><?php endif; ?>
        </ul>
        <?php foreach (array_slice($a['announcements'], 0, 1) as $n): ?>
            <a href="/courses/<?= (int) $n['course_id'] ?>/announcements" class="flex items-center gap-2 rounded-control bg-subtle px-3 py-2 text-[13px] hover:bg-brand/5"><?= component('ui/icon', ['name' => 'megaphone', 'class' => 'w-4 h-4 text-brand shrink-0']) ?><span class="truncate font-semibold"><?= $e($n['title']) ?></span></a>
        <?php endforeach; ?>
    </section>
</div>
