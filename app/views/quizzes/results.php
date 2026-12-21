@layout('app', ['title' => 'Results · ' . ($quiz['title'] ?? 'Quiz')])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$base = '/quizzes/' . (int) $quiz['id'];
$done = array_values(array_filter($attempts, fn ($a) => $a['status'] !== 'in_progress'));
$pending = count(array_filter($done, fn ($a) => (int) $a['needs_review']));
$avg = $done ? round(array_sum(array_map(fn ($a) => (float) $a['score'], $done)) / count($done), 1) : null;
$passRate = $done && (int) $quiz['pass_marks'] > 0 ? (int) round(count(array_filter($done, fn ($a) => (float) $a['score'] >= (int) $quiz['pass_marks'])) / count($done) * 100) : null;
$students = count(array_unique(array_column($done, 'user_id')));
ob_start(); ?>
<a href="<?= $base ?>/edit" class="btn btn-ghost">Edit</a>
<?php if (!(int) $quiz['results_published']): ?>
    <form action="<?= $base ?>/publish-results" method="POST" onsubmit="return <?= $pending ? "confirm('{$pending} attempts still have unmarked answers. Publish anyway?')" : 'true' ?>"><?php csrf(); ?><button class="btn btn-primary" <?= $done ? '' : 'disabled' ?>>Publish results</button></form>
<?php else: ?><?= component('ui/chip', ['label' => 'Results published', 'variant' => 'success']) ?><?php endif; ?>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => $quiz['title'], 'subtitle' => $course['title'] . ' · results', 'crumbs' => ['Quizzes & exams' => '/quizzes', $quiz['title'] => $base . '/edit', 'Results' => null], 'actions' => $actions]) ?>

<?= component('ui/stat-strip', ['items' => [
    ['Students attempted', $students, 'of ' . (int) $enrolled . ' enrolled'],
    ['Submitted attempts', count($done)],
    ['Average score', $avg === null ? '—' : $avg, 'out of ' . (int) $total],
    ['Pass rate', $passRate === null ? '—' : $passRate . '%', (int) $quiz['pass_marks'] ? 'pass mark ' . (int) $quiz['pass_marks'] : 'no pass mark set'],
    ['To mark', $pending, 'attempts', $pending ? 'warning' : null],
]]) ?>

<div class="rounded-card border border-line bg-surface overflow-hidden">
    <?php if (!$attempts): ?>
        <?= component('ui/empty', ['title' => 'No attempts yet', 'text' => $quiz['status'] === 'draft' ? 'Publish it so students can start.' : 'Attempts appear here as students submit.']) ?>
    <?php else: ?>
        <ul class="divide-y divide-line">
            <?php foreach ($attempts as $a): $open = $a['status'] !== 'in_progress'; ?>
                <li id="attempt-<?= (int) $a['id'] ?>">
                    <<?= $open ? 'a href="' . $base . '/attempts/' . (int) $a['id'] . '/review"' : 'div' ?> class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 <?= $open ? 'hover:bg-subtle/60' : '' ?>">
                        <span class="flex items-center gap-3 min-w-0">
                            <?= component('ui/avatar', ['name' => $a['name'], 'size' => 'sm']) ?>
                            <span class="min-w-0"><span class="block font-semibold text-[13px] truncate"><?= $e($a['name']) ?></span><span class="block text-xs text-muted"><?= $a['submitted_at'] ? 'Submitted ' . $e(Dt::show($a['submitted_at'], 'M j, g:i A')) : 'Started ' . $e(Dt::show($a['started_at'], 'M j, g:i A')) ?></span></span>
                        </span>
                        <span class="flex items-center gap-3">
                            <?php if (!$open): ?><?= component('ui/chip', ['label' => 'In progress', 'variant' => 'brand']) ?>
                            <?php else: ?>
                                <?php $vCount = (int) ($a['violations_count'] ?? 0); ?>
                                <?php if ($vCount > 0): ?><?= component('ui/chip', ['label' => $vCount . ' proctor ' . ($vCount === 1 ? 'flag' : 'flags'), 'variant' => 'danger']) ?><?php endif; ?>
                                <?php if ($a['status'] === 'expired'): ?><?= component('ui/chip', ['label' => 'Time ran out']) ?><?php endif; ?>
                                <?php if ((int) $a['needs_review']): ?><?= component('ui/chip', ['label' => 'Needs marking', 'variant' => 'warning']) ?><?php endif; ?>
                                <span class="w-24 h-1.5 rounded-full bg-subtle overflow-hidden hidden sm:block"><span class="block h-full rounded-full bg-brand" style="width: <?= $total ? round((float) $a['score'] / $total * 100, 1) : 0 ?>%"></span></span>
                                <span class="text-[13px] font-semibold tabular-nums w-16 text-right"><?= $e((float) $a['score']) ?> / <?= (int) $total ?></span>
                                <span class="text-[13px] text-brand font-semibold"><?= (int) $a['needs_review'] ? 'Mark' : 'Review' ?> →</span>
                            <?php endif; ?>
                        </span>
                    </<?= $open ? 'a' : 'div' ?>>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?= component('ui/app-close') ?>
