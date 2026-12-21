@layout('app', ['title' => 'Result · ' . ($quiz['title'] ?? 'Quiz')])
<?php
use App\Controllers\QuizController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$answers = json_decode($attempt['answers_json'] ?: '{}', true);
$manual = json_decode($attempt['manual_json'] ?: '{}', true);
$passed = (int) $quiz['pass_marks'] > 0 ? (float) $attempt['score'] >= (int) $quiz['pass_marks'] : null;
$showKey = !empty($showKey);
?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => $quiz['title'], 'subtitle' => 'Submitted ' . Dt::show($attempt['submitted_at']) . ($attempt['status'] === 'expired' ? ' · closed when time ran out' : ''), 'crumbs' => ['Quizzes & exams' => '/quizzes', $quiz['title'] => '/quizzes/' . (int) $quiz['id'], 'Result' => null]]) ?>
<div class="space-y-4">
    <?php if (!$published): ?>
        <section class="rounded-card border border-line bg-surface p-8 text-center space-y-2">
            <p class="text-lg font-semibold">Your answers are in.</p>
            <p class="text-[13px] text-muted">Your teacher publishes results when marking is done. You will get a notification.</p>
        </section>
    <?php else: ?>
        <section class="rounded-card border border-line bg-surface p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs text-muted">Score</p>
                <p class="text-3xl font-semibold tabular-nums"><?= $e((float) $attempt['score']) ?> <span class="text-lg text-muted">/ <?= (int) $total ?></span></p>
            </div>
            <div class="flex gap-2">
                <?php if ((int) $attempt['needs_review']): ?><?= component('ui/chip', ['label' => 'Some answers are still being marked', 'variant' => 'warning']) ?><?php endif; ?>
                <?php if ($passed !== null && !(int) $attempt['needs_review']): ?><?= component('ui/chip', ['label' => $passed ? 'Passed' : 'Not passed', 'variant' => $passed ? 'success' : 'danger']) ?><?php endif; ?>
            </div>
        </section>
        <?php if (!$showKey): ?>
            <p class="rounded-card border border-line bg-subtle px-4 py-3 text-xs text-muted">
                Correct answers and explanations are hidden while the quiz is still open and attempts remain.
            </p>
        <?php endif; ?>
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
        <?php foreach ($questions as $i => $q):
            $a = $answers[$q['id']] ?? null;
            $pts = QuizController::autoScore($q, $a) ?? (isset($manual[$q['id']]) ? (float) $manual[$q['id']] : null);
            $opts = json_decode((string) $q['options_json'], true) ?: [];
            $show = fn ($v) => $opts ? implode(', ', array_map(fn ($k) => $opts[(int) $k] ?? '', (array) $v)) : ($v === 'true' ? 'True' : ($v === 'false' ? 'False' : (string) $v));
            $key = json_decode((string) $q['answer_json'], true);
            $blank = $a === null || $a === '' || $a === [];
        ?>
            <section class="rounded-card border border-line bg-surface p-5 space-y-2 text-[13px]">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-semibold whitespace-pre-line"><?= $i + 1 ?>. <?= $e($q['prompt']) ?></p>
                    <span class="shrink-0 text-xs font-semibold tabular-nums <?= $pts === null ? 'text-muted' : ($pts >= (float) $q['marks'] ? 'text-success' : 'text-danger') ?>"><?= $pts === null ? 'Not marked yet' : $e($pts) . ' / ' . (int) $q['marks'] ?></span>
                </div>
                <p><span class="text-muted">Your answer:</span> <?= $blank ? '<span class="text-muted">No answer</span>' : nl2br($e($show($a))) ?></p>
                <?php if ($showKey && $key !== null && $q['type'] !== 'long'): ?><p><span class="text-muted">Correct:</span> <span class="text-success font-semibold"><?= $e(in_array($q['type'], ['short', 'fill'], true) ? implode(' · ', $key) : $show($key)) ?></span></p><?php endif; ?>
                <?php if ($showKey && !empty($q['explanation'])): ?><p class="rounded-control bg-subtle p-3 text-xs"><?= $e($q['explanation']) ?></p><?php endif; ?>
            </section>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= component('ui/app-close') ?>
