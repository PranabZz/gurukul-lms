@layout('app', ['title' => 'Attendance'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$rates = array_filter(array_column($perCourse, 'rate'), fn ($r) => $r !== null);
$list = function (array $rows, string $empty, string $cta) use ($e) { ?>
    <div class="rounded-card border border-line bg-surface overflow-hidden">
        <?php if (!$rows): ?><p class="px-5 py-6 text-[13px] text-muted"><?= $e($empty) ?></p>
        <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($rows as $s): ?>
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="min-w-0">
                            <span class="block text-[13px] font-semibold truncate"><?= $e($s['topic']) ?></span>
                            <span class="block text-xs text-muted"><?= $e($s['course_title']) ?> · <?= $e(Dt::show($s['starts_at'], 'D, M j · g:i A')) ?><?= (int) $s['marked'] && !(int) $s['attendance_taken'] ? ' · draft saved' : '' ?></span>
                        </span>
                        <a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="btn <?= $cta === 'View' ? 'btn-ghost' : 'btn-primary' ?> h-8 shrink-0"><?= $cta === 'Take' && (int) $s['marked'] ? 'Continue' : $cta ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php };
ob_start(); ?>
<a href="/attendance/reports" class="btn btn-ghost">Reports</a>
<a href="/attendance/take" class="btn btn-primary"><?= component('ui/icon', ['name' => 'check']) ?> Take attendance</a>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'attendance', 'title' => 'Attendance', 'subtitle' => 'Mark a class in a few clicks. Only finalised classes count towards rates.', 'actions' => $actions]) ?>

<?= component('ui/stat-strip', ['items' => [
    ["Today's classes", count($today)],
    ['Need finalising', count($needs), 'past classes', count($needs) ? 'warning' : null],
    ['Recently finalised', count($recent)],
    ['Average attendance', $rates ? (int) round(array_sum($rates) / count($rates)) . '%' : '—', 'across courses'],
]]) ?>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <section class="space-y-2"><h2 class="text-[13px] font-semibold">Today</h2><?php $list($today, 'No classes today. Use Take attendance to start one now.', 'Take'); ?></section>
    <section class="space-y-2"><h2 class="text-[13px] font-semibold">Needs finalising</h2><?php $list($needs, 'All caught up.', 'Take'); ?></section>
</div>

<section class="space-y-2">
    <h2 class="text-[13px] font-semibold">By course</h2>
    <div class="rounded-card border border-line bg-surface overflow-x-auto">
        <?php if (!$perCourse): ?><?= component('ui/empty', ['title' => 'No courses yet']) ?>
        <?php else: ?>
            <table class="w-full text-[13px]">
                <thead class="border-b border-line"><tr><th class="th">Course</th><th class="th">Students</th><th class="th">Classes counted</th><th class="th w-1/3">Attendance</th><th class="th"></th></tr></thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($perCourse as $cid => $c): ?>
                        <tr class="hover:bg-subtle/60">
                            <td class="td font-semibold"><?= $e($c['title']) ?></td>
                            <td class="td tabular-nums"><?= (int) $c['students'] ?></td>
                            <td class="td tabular-nums"><?= (int) $c['sessions'] ?></td>
                            <td class="td"><?php if ($c['rate'] === null): ?><span class="text-muted">No data yet</span><?php else: ?>
                                <span class="flex items-center gap-2"><span class="flex-1 h-1.5 rounded-full bg-subtle overflow-hidden"><span class="block h-full <?= $c['rate'] < 75 ? 'bg-warning' : 'bg-success' ?>" style="width: <?= (int) $c['rate'] ?>%"></span></span><span class="tabular-nums font-semibold w-10 text-right"><?= (int) $c['rate'] ?>%</span></span>
                            <?php endif; ?></td>
                            <td class="td text-right whitespace-nowrap"><a href="/attendance/take?course=<?= (int) $cid ?>" class="btn btn-ghost h-8">Take</a> <a href="/attendance/reports?course=<?= (int) $cid ?>" class="btn btn-ghost h-8">Report</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<section class="space-y-2"><h2 class="text-[13px] font-semibold">Recently finalised</h2><?php $list($recent, 'Nothing finalised yet.', 'View'); ?></section>
<?= component('ui/app-close') ?>
