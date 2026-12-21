@layout('app', ['title' => 'Students'])
<?php
use App\Controllers\ClassroomController;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?= component('ui/app-open', ['section' => 'students', 'title' => 'Students', 'subtitle' => 'Everyone enrolled in your courses. Enroll students from a course\'s People tab.']) ?>
<?= component('ui/filters', ['courses' => $courses, 'course' => $course, 'q' => $q, 'placeholder' => 'Name or email']) ?>
<div class="rounded-card border border-line bg-surface overflow-hidden">
    <?php if (!$students): ?>
        <?= component('ui/empty', ['title' => $q ? 'No students match.' : 'No students yet', 'text' => $q ? '' : 'Open a course and use People to enroll students.']) ?>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="border-b border-line"><tr><th class="th">Student</th><th class="th">Courses</th><th class="th">Attendance</th><th class="th">Assignments</th><th class="th">Quiz average</th></tr></thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($students as $s): $rate = ClassroomController::rate($s['statuses']); $avg = $s['quiz'] ? (int) round(array_sum($s['quiz']) / count($s['quiz'])) : null; ?>
                        <tr class="hover:bg-subtle/60">
                            <td class="td"><span class="flex items-center gap-3"><?= component('ui/avatar', ['name' => $s['name'], 'size' => 'sm']) ?><span class="min-w-0"><span class="block font-semibold"><?= $e($s['name']) ?></span><span class="block text-xs text-muted"><?= $e($s['email']) ?></span></span></span></td>
                            <td class="td text-muted"><?= $e(implode(', ', $s['courses'])) ?></td>
                            <td class="td tabular-nums font-semibold <?= $rate !== null && $rate < 75 ? 'text-danger' : '' ?>"><?= $rate === null ? '<span class="text-muted font-normal">—</span>' : $rate . '%' ?></td>
                            <td class="td tabular-nums"><?= (int) $s['submitted'] ?> <span class="text-muted">/ <?= (int) $assignments ?></span></td>
                            <td class="td tabular-nums"><?= $avg === null ? '<span class="text-muted">—</span>' : $avg . '%' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= component('ui/app-close') ?>
