@layout('app', ['title' => ($quiz['title'] ?? 'Quiz') . ' · Quizzes'])
<?php
use App\Controllers\QuizController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$qid = (int) $quiz['id'];
$done = array_values(array_filter($attempts, fn ($a) => $a['status'] !== 'in_progress'));
$published = (int) $quiz['results_published'] === 1;
$best = $done ? max(array_map(fn ($a) => (float) $a['score'], $done)) : null;
$state = QuizController::state($quiz);
$chip = ['scheduled' => ['Opens ' . Dt::show($quiz['opens_at'], 'M j, g:i A'), 'brand'], 'open' => ['Open', 'success'], 'closed' => ['Closed', 'neutral'], 'draft' => ['Draft', 'neutral']][$state];
$maxV = (int) ($quiz['max_violations'] ?? QuizController::MAX_VIOLATIONS);
$limitNote = $maxV > 0 ? " Auto-submits after {$maxV} " . ($maxV === 1 ? 'violation' : 'violations') . '.' : ' Violations are logged for your teacher.';
$rules = array_filter([
    (int) $quiz['time_limit'] ? ['clock', (int) $quiz['time_limit'] . ' minutes once you start. The timer is kept by the server, so closing the tab does not pause it.'] : ['clock', 'No time limit.'],
    ['check', 'Answers save automatically while you work.'],
    (int) ($quiz['require_fullscreen'] ?? 1) ? ['flag', 'Fullscreen mode is required. Exiting fullscreen logs a violation.' . $limitNote] : null,
    (int) ($quiz['block_tab_switch'] ?? 1) ? ['flag', 'Switching tabs or leaving the quiz window is not allowed and logs a violation.' . $limitNote] : null,
    (int) ($quiz['block_copy'] ?? 1) ? ['x', 'Copying text or media, right-clicking, pasting, printing, and DevTools shortcuts are blocked and logged.'] : null,
    $quiz['closes_at'] ? ['calendar', 'Closes ' . Dt::show($quiz['closes_at']) . '.'] : null,
    (float) $quiz['negative_marks'] > 0 ? ['x', 'Wrong answers lose ' . (float) $quiz['negative_marks'] . ' marks. Blank answers lose nothing.', true] : null,
    (int) $quiz['pass_marks'] ? ['flag', 'Pass mark: ' . (int) $quiz['pass_marks'] . ' of ' . (int) $total . '.'] : null,
]);
$icon = ['clock' => 'M12 7v5l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z', 'check' => 'M5 12l4 4L19 6', 'calendar' => 'M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z', 'x' => 'M6 18L18 6M6 6l12 12', 'flag' => 'M5 21V4m0 0h11l-2 4 2 4H5'];
?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => $quiz['title'], 'subtitle' => $course['title'] . ' · ' . ($quiz['kind'] === 'exam' ? 'Exam' : 'Quiz'), 'crumbs' => ['Quizzes & exams' => '/quizzes', $quiz['title'] => null]]) ?>

<?= component('ui/stat-strip', ['items' => [
    ['Questions', (int) $questionCount],
    ['Total marks', (int) $total],
    ['Time', (int) $quiz['time_limit'] ? (int) $quiz['time_limit'] . ' min' : 'Untimed'],
    ['Attempts used', count($attempts) . ' / ' . ((int) $quiz['max_attempts'] ?: '∞')],
    ['Best score', $best === null ? '—' : ($published ? $best . ' / ' . (int) $total : 'Pending'), $best !== null && !$published ? 'results not published yet' : ''],
]]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_400px] gap-6 items-start">
    <section class="card p-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-control bg-brand/10 text-brand inline-flex items-center justify-center"><?= component('ui/icon', ['name' => 'help', 'class' => 'w-5 h-5']) ?></span>
                <div>
                    <p class="text-base font-semibold"><?= $open ? 'You have an attempt in progress' : ($why ? ($attempts ? 'Submitted' : 'Locked') : 'Ready when you are') ?></p>
                    <?= component('ui/chip', ['label' => $chip[0], 'variant' => $chip[1]]) ?>
                </div>
            </div>
            <?php if ($open || !$why): ?>
                <form action="/quizzes/<?= $qid ?>/start" method="POST"><?php csrf(); ?><button class="btn btn-primary h-11 px-6 text-[14px]"><?= $open ? 'Continue attempt' : ($attempts ? 'Start another attempt' : 'Start ' . ($quiz['kind'] === 'exam' ? 'exam' : 'quiz')) ?> →</button></form>
            <?php else: ?>
                <span class="text-[13px] text-muted"><?= $e($why) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($quiz['description']): ?><p class="text-[14px] leading-relaxed whitespace-pre-line rounded-control bg-subtle p-4"><?= $e($quiz['description']) ?></p><?php endif; ?>
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?php foreach ($rules as $r): ?>
                <li class="flex items-start gap-3 rounded-control border border-line p-3.5 text-[13px] <?= !empty($r[2]) ? 'text-danger' : '' ?>">
                    <svg class="w-4 h-4 mt-0.5 shrink-0 <?= !empty($r[2]) ? '' : 'text-brand' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $icon[$r[0]] ?>"/></svg>
                    <?= $e($r[1]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card p-6 space-y-4">
        <h2 class="text-[13px] font-semibold">Your attempts</h2>
        <?php if (!$done): ?><p class="text-[13px] text-muted">None yet.</p><?php endif; ?>
        <ul class="space-y-3">
            <?php foreach ($done as $i => $a): $pct = $total ? (float) $a['score'] / $total * 100 : 0; ?>
                <li>
                    <a href="/quizzes/<?= $qid ?>/attempts/<?= (int) $a['id'] ?>/result" class="block rounded-control border border-line p-4 hover:border-brand/50 transition-colors space-y-2.5">
                        <span class="flex items-center justify-between text-[13px]">
                            <span class="font-semibold">Attempt <?= count($done) - $i ?></span>
                            <span class="text-xs text-muted"><?= $e(Dt::show($a['submitted_at'], 'M j, g:i A')) ?><?= $a['status'] === 'expired' ? ' · time ran out' : '' ?></span>
                        </span>
                        <?php if ($published): ?>
                            <span class="flex items-center gap-3">
                                <span class="flex-1 h-2 rounded-full bg-subtle overflow-hidden"><span class="block h-full rounded-full bg-brand" style="width: <?= round($pct, 1) ?>%"></span></span>
                                <span class="text-[13px] font-semibold tabular-nums"><?= $e((float) $a['score']) ?> / <?= (int) $total ?></span>
                            </span>
                        <?php else: ?>
                            <span class="block text-xs text-muted">Submitted. Your teacher publishes results after marking.</span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?= component('ui/app-close') ?>
