@layout('app', ['title' => 'Attendance'])
<?php
use App\Controllers\ClassroomController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tone = ['present' => 'success', 'late' => 'warning', 'absent' => 'danger', 'excused' => 'neutral'];
?>
<?= component('ui/app-open', ['section' => 'attendance', 'title' => 'Attendance', 'subtitle' => 'Your record across all courses. Late counts as attended; excused classes are left out.']) ?>
<?= component('ui/stat-strip', ['items' => [
    ['Overall', $overall === null ? '—' : $overall . '%', '', $overall !== null && $overall < 75 ? 'warning' : null],
    ['Present', $counts['present']],
    ['Late', $counts['late']],
    ['Absent', $counts['absent'], '', $counts['absent'] ? 'danger' : null],
    ['Excused', $counts['excused']],
]]) ?>
<?php if ($overall !== null && $overall < 75): ?><p class="rounded-card border border-line bg-warning/10 px-4 py-3 text-[13px]">Your attendance is below 75%. Talk to your teacher if something is keeping you from class.</p><?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    <div class="space-y-6 min-w-0">
        <section class="space-y-2">
            <h2 class="text-[13px] font-semibold">By course</h2>
            <div class="rounded-card border border-line bg-surface overflow-x-auto">
                <?php if (!$perCourse): ?><?= component('ui/empty', ['title' => 'You are not enrolled in any courses yet.']) ?>
                <?php else: ?>
                    <table class="w-full text-[13px]">
                        <thead class="border-b border-line"><tr><th class="th">Course</th><th class="th">Present</th><th class="th">Late</th><th class="th">Absent</th><th class="th">Excused</th><th class="th">Rate</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            <?php foreach ($perCourse as $c): ?>
                                <tr><td class="td font-semibold"><?= $e($c['title']) ?></td><?php foreach (['present', 'late', 'absent', 'excused'] as $k): ?><td class="td tabular-nums"><?= (int) $c['counts'][$k] ?></td><?php endforeach; ?><td class="td font-semibold tabular-nums <?= $c['rate'] !== null && $c['rate'] < 75 ? 'text-danger' : '' ?>"><?= $c['rate'] === null ? '—' : (int) $c['rate'] . '%' ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>
        <section class="space-y-2">
            <h2 class="text-[13px] font-semibold">History</h2>
            <div class="rounded-card border border-line bg-surface overflow-hidden">
                <?php if (!$records): ?><?= component('ui/empty', ['title' => 'No attendance recorded yet.']) ?>
                <?php else: ?>
                    <ul class="divide-y divide-line">
                        <?php foreach ($records as $r): ?>
                            <li class="flex items-center justify-between gap-3 px-5 py-3 text-[13px]">
                                <span class="min-w-0"><span class="block font-semibold truncate"><?= $e($r['topic']) ?></span><span class="block text-xs text-muted"><?= $e($r['course_title']) ?> · <?= $e(Dt::show($r['starts_at'], 'D, M j · g:i A')) ?></span></span>
                                <?= component('ui/chip', ['label' => ClassroomController::STATUSES[$r['status']] ?? $r['status'], 'variant' => $tone[$r['status']] ?? 'neutral']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <section class="space-y-2">
        <h2 class="text-[13px] font-semibold">Upcoming classes</h2>
        <div class="rounded-card border border-line bg-surface overflow-hidden">
            <?php if (!$upcoming): ?><p class="px-5 py-6 text-[13px] text-muted">Nothing scheduled.</p>
            <?php else: ?>
                <ul class="divide-y divide-line">
                    <?php foreach ($upcoming as $s): ?>
                        <li class="px-5 py-3 text-[13px]">
                            <span class="block font-semibold"><?= $e($s['topic']) ?></span>
                            <span class="block text-xs text-muted"><?= $e($s['course_title']) ?> · <?= $e(Dt::show($s['starts_at'], 'D, M j · g:i A')) ?></span>
                            <?php if ($s['meeting_url']): ?><a href="<?= $e($s['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand">Join link</a><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
<?= component('ui/app-close') ?>
