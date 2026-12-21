@layout('app', ['title' => 'Assignments'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$rows = $buckets[$status];
$labels = ['todo' => 'To do', 'overdue' => 'Overdue', 'submitted' => 'Submitted', 'graded' => 'Graded'];
$empty = ['todo' => 'Nothing to do right now.', 'overdue' => 'Nothing overdue. Nice work.', 'submitted' => 'Nothing waiting for a grade.', 'graded' => 'No published grades yet.'];
?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => 'Assignments', 'subtitle' => 'Work from all your courses in one place.']) ?>
<?= component('ui/filters', [
    'tabs' => array_map(fn ($k) => [$labels[$k], count($buckets[$k])], array_combine(array_keys($labels), array_keys($labels))),
    'tab' => $status, 'courses' => $courses, 'course' => $course, 'q' => $q, 'placeholder' => 'Search assignments',
]) ?>
<div class="rounded-card border border-line bg-surface overflow-hidden">
    <?php if (!$rows): ?>
        <?= component('ui/empty', ['title' => $empty[$status], 'text' => $courses ? '' : 'Enroll in a course to get assignments.']) ?>
    <?php else: ?>
        <ul class="divide-y divide-line">
            <?php foreach ($rows as $r): $returned = $r['sub_status'] === 'returned'; ?>
                <li>
                    <a href="/assignments/<?= (int) $r['id'] ?>" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-4 hover:bg-subtle/60">
                        <span class="min-w-0">
                            <span class="block text-xs text-muted"><?= $e($r['course_title']) ?></span>
                            <span class="block font-semibold text-[13px] truncate"><?= $e($r['title']) ?></span>
                            <?php if ($status === 'graded' && $r['feedback']): ?><span class="block text-xs text-muted mt-0.5 truncate">“<?= $e($r['feedback']) ?>”</span><?php endif; ?>
                        </span>
                        <span class="flex items-center gap-3 shrink-0 text-[13px]">
                            <?php if ($status === 'graded'): ?>
                                <span class="font-semibold tabular-nums"><?= $e((float) $r['marks']) ?> / <?= (int) $r['max_marks'] ?></span>
                            <?php else: ?>
                                <span class="text-muted tabular-nums"><?= (int) $r['max_marks'] ?> marks</span>
                                <?php if ($returned): ?><?= component('ui/chip', ['label' => 'Revise and resubmit', 'variant' => 'warning']) ?><?php endif; ?>
                                <?php if ($status === 'submitted'): ?><?= component('ui/chip', ['label' => (int) $r['is_late'] ? 'Submitted late' : 'Submitted', 'variant' => 'brand']) ?><?php endif; ?>
                                <span class="whitespace-nowrap <?= $status === 'overdue' ? 'text-danger font-semibold' : 'text-muted' ?>">
                                    <?= $status === 'submitted' ? 'Sent ' . $e(Dt::show($r['submitted_at'], 'M j')) : ($status === 'overdue' ? 'Was due ' : 'Due ') . $e(Dt::show($r['due_at'], 'M j, g:i A')) ?>
                                </span>
                            <?php endif; ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?= component('ui/app-close') ?>
