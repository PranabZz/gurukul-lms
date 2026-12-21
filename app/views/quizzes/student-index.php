@layout('app', ['title' => 'Quizzes & exams'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$rows = $buckets[$status];
$labels = ['available' => 'Available', 'upcoming' => 'Upcoming', 'done' => 'Completed'];
?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => 'Quizzes & exams', 'subtitle' => 'Assessments from your courses.']) ?>
<?= component('ui/filters', [
    'tabs' => array_map(fn ($k) => [$labels[$k], count($buckets[$k])], array_combine(array_keys($labels), array_keys($labels))),
    'tab' => $status, 'courses' => $courses, 'course' => $course, 'q' => $q, 'placeholder' => 'Search',
]) ?>
<div class="rounded-card border border-line bg-surface overflow-hidden">
    <?php if (!$rows): ?>
        <?= component('ui/empty', ['title' => ['available' => 'Nothing to take right now.', 'upcoming' => 'Nothing scheduled.', 'done' => 'No completed assessments yet.'][$status]]) ?>
    <?php else: ?>
        <ul class="divide-y divide-line">
            <?php foreach ($rows as $r): $done = array_filter($r['my_attempts'], fn ($a) => $a['status'] !== 'in_progress'); $best = $done ? max(array_map(fn ($a) => (float) $a['score'], $done)) : null; ?>
                <li>
                    <a href="/quizzes/<?= (int) $r['id'] ?>" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-4 hover:bg-subtle/60">
                        <span class="min-w-0">
                            <span class="block text-xs text-muted"><?= $e($r['course_title']) ?> · <?= $r['kind'] === 'exam' ? 'Exam' : 'Quiz' ?></span>
                            <span class="block font-semibold text-[13px] truncate"><?= $e($r['title']) ?></span>
                        </span>
                        <span class="flex items-center gap-3 text-[13px] text-muted shrink-0">
                            <span><?= (int) $r['questions'] ?> questions · <?= (int) $r['time_limit'] ? (int) $r['time_limit'] . ' min' : 'untimed' ?></span>
                            <?php if ($status === 'upcoming'): ?><span>Opens <?= $e(Dt::show($r['opens_at'], 'M j, g:i A')) ?></span>
                            <?php elseif ($status === 'done'): ?>
                                <?= (int) $r['results_published'] && $best !== null ? '<span class="font-semibold text-ink tabular-nums">' . $e($best) . ' / ' . (int) $r['total_marks'] . '</span>' : component('ui/chip', ['label' => $done ? 'Awaiting results' : 'Missed']) ?>
                            <?php else: ?>
                                <?= $r['closes_at'] ? '<span>Closes ' . $e(Dt::show($r['closes_at'], 'M j, g:i A')) . '</span>' : '' ?>
                                <?= component('ui/chip', array_filter($r['my_attempts'], fn ($a) => $a['status'] === 'in_progress') ? ['label' => 'In progress', 'variant' => 'warning'] : ['label' => 'Ready', 'variant' => 'success']) ?>
                            <?php endif; ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?= component('ui/app-close') ?>
