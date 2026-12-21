@layout('app', ['title' => 'Assignments'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$all = $buckets['all'];
$pending = array_sum(array_map(fn ($r) => (int) $r['to_grade'], $all));
$newUrl = '/assignments/new' . ($course ? '?course=' . (int) $course : '');
ob_start(); ?><a href="<?= $newUrl ?>" class="btn btn-primary"><?= component('ui/icon', ['name' => 'plus']) ?> Create assignment</a><?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => 'Assignments', 'subtitle' => 'Everything you have set across your courses.', 'actions' => $actions]) ?>

<?= component('ui/stat-strip', ['items' => [
    ['Total', count($all)],
    ['Published', count(array_filter($all, fn ($r) => $r['status'] === 'published'))],
    ['Drafts', count($buckets['draft'])],
    ['Pending grading', $pending, $pending ? 'submissions waiting' : 'all caught up', $pending ? 'warning' : null],
    ['Open now', count($buckets['open']), 'accepting submissions'],
]]) ?>

<section class="space-y-3">
    <?= component('ui/filters', [
        'tabs' => ['all' => ['All', count($all)], 'grading' => ['Needs grading', count($buckets['grading'])], 'open' => ['Open', count($buckets['open'])], 'closed' => ['Past due', count($buckets['closed'])], 'draft' => ['Drafts', count($buckets['draft'])]],
        'tab' => $status, 'courses' => $courses, 'course' => $course, 'q' => $q, 'placeholder' => 'Search assignments',
    ]) ?>
    <div class="rounded-card border border-line bg-surface overflow-hidden">
        <?php if (!$rows): ?>
            <?= component('ui/empty', $all ? ['title' => 'Nothing here', 'text' => 'No assignments match this filter.'] : ['title' => 'No assignments yet', 'text' => 'Create one in under a minute: a title, a course, instructions and a due date.', 'action' => '<a href="' . $newUrl . '" class="btn btn-primary">Create assignment</a>']) ?>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="border-b border-line"><tr><th class="th">Assignment</th><th class="th">Course</th><th class="th">Due</th><th class="th">Submitted</th><th class="th">To grade</th><th class="th">Status</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <?php foreach ($rows as $r): $past = Dt::isPast($r['due_at']); ?>
                            <tr class="hover:bg-subtle/60">
                                <td class="td"><a href="/assignments/<?= (int) $r['id'] ?>" class="font-semibold hover:text-brand"><?= $e($r['title']) ?></a></td>
                                <td class="td text-muted"><?= $e($r['course_title']) ?></td>
                                <td class="td whitespace-nowrap <?= $past ? 'text-muted' : '' ?>"><?= $e(Dt::show($r['due_at'], 'M j, g:i A')) ?></td>
                                <td class="td tabular-nums"><?= (int) $r['submitted'] ?><span class="text-muted"> / <?= (int) $r['enrolled'] ?></span><?= (int) $r['late'] ? ' <span class="text-xs text-danger">· ' . (int) $r['late'] . ' late</span>' : '' ?></td>
                                <td class="td"><?= (int) $r['to_grade'] ? '<a href="/assignments/' . (int) $r['id'] . '?status=submitted" class="font-semibold text-brand">' . (int) $r['to_grade'] . ' waiting</a>' : '<span class="text-muted">—</span>' ?></td>
                                <td class="td"><?= component('ui/chip', $r['status'] === 'draft' ? ['label' => 'Draft'] : ($past ? ['label' => 'Past due', 'variant' => 'neutral'] : ['label' => 'Open', 'variant' => 'success'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($recent): ?>
    <section class="space-y-2">
        <h2 class="text-[13px] font-semibold">Recently completed</h2>
        <ul class="rounded-card border border-line bg-surface divide-y divide-line">
            <?php foreach ($recent as $r): ?>
                <li class="px-4 py-2.5 flex items-center justify-between gap-3 text-[13px]">
                    <a href="/assignments/<?= (int) $r['id'] ?>" class="font-semibold hover:text-brand truncate"><?= $e($r['title']) ?></a>
                    <span class="text-muted whitespace-nowrap"><?= (int) $r['submitted'] ?> of <?= (int) $r['enrolled'] ?> submitted · fully graded</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
<?= component('ui/app-close') ?>
