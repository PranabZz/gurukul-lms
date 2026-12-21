@layout('app', ['title' => 'Review ' . ($student['name'] ?? '') . ' · ' . ($quiz['title'] ?? 'Quiz')])
<?php
use App\Controllers\QuizController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$base = '/quizzes/' . (int) $quiz['id'];
$answers = json_decode($attempt['answers_json'] ?: '{}', true) ?: [];
$manual = json_decode($attempt['manual_json'] ?: '{}', true) ?: [];
$neg = (float) $quiz['negative_marks'];
$ids = array_map('intval', array_column($roster, 'id'));
$pos = array_search((int) $attempt['id'], $ids, true);
$prev = $pos > 0 ? $ids[$pos - 1] : null;
$next = $pos !== false && $pos < count($ids) - 1 ? $ids[$pos + 1] : null;
$toMark = count(array_filter($roster, fn ($r) => (int) $r['needs_review']));
$manualCount = count(array_filter($questions, fn ($q) => !in_array($q['type'], QuizController::AUTO, true)));
?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => $student['name'], 'subtitle' => $quiz['title'] . ' · submitted ' . Dt::show($attempt['submitted_at'], 'M j, g:i A') . ($attempt['status'] === 'expired' ? ' · time ran out' : ''), 'crumbs' => ['Quizzes & exams' => '/quizzes', $quiz['title'] => $base . '/edit', 'Results' => $base . '/results', $student['name'] => null]]) ?>

<form action="<?= $base ?>/attempts/<?= (int) $attempt['id'] ?>/grade" method="POST" class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_320px] gap-6 items-start">
    <?php csrf(); ?>
    <div class="space-y-4 min-w-0">
        <?php foreach ($questions as $i => $q):
            $qid = (int) $q['id'];
            $a = $answers[$qid] ?? null;
            $blank = $a === null || $a === '' || $a === [];
            $isAuto = in_array($q['type'], QuizController::AUTO, true);
            $opts = json_decode((string) $q['options_json'], true) ?: [];
            $key = json_decode((string) $q['answer_json'], true);
            $show = fn ($v) => $opts ? implode(', ', array_map(fn ($k) => $opts[(int) $k] ?? '', (array) $v)) : ($v === 'true' ? 'True' : ($v === 'false' ? 'False' : (string) $v));
            $pts = $isAuto ? QuizController::autoScore($q, $a) : null;
            if ($isAuto && !$blank && $pts == 0 && $neg > 0) { $pts = -$neg; }
            $tone = $isAuto ? ($blank ? 'border-line' : ($pts > 0 ? 'border-success/40' : 'border-danger/40')) : (isset($manual[$qid]) ? 'border-line' : ($blank ? 'border-line' : 'border-warning'));
        ?>
            <section class="card p-5 space-y-3 border <?= $tone ?>" id="q-<?= $qid ?>">
                <div class="flex items-start justify-between gap-4">
                    <p class="text-[14px] font-semibold whitespace-pre-line"><span class="text-muted"><?= $i + 1 ?>.</span> <?= $e($q['prompt']) ?></p>
                    <span class="shrink-0 text-xs text-muted"><?= $e(QuizController::TYPES[$q['type']] ?? $q['type']) ?></span>
                </div>

                <?php if ($opts): ?>
                    <ul class="grid grid-cols-1 md:grid-cols-2 gap-2 text-[13px]">
                        <?php foreach ($opts as $oi => $label): $picked = in_array((string) $oi, array_map('strval', (array) $a), true); $right = in_array((int) $oi, array_map('intval', (array) $key), true); ?>
                            <li class="flex items-center gap-2 rounded-control border px-3 py-2 <?= $picked ? ($right ? 'border-success bg-success/10' : 'border-danger bg-danger/10') : ($right ? 'border-success/50 border-dashed' : 'border-line') ?>">
                                <span class="w-4 shrink-0 text-center font-bold <?= $right ? 'text-success' : ($picked ? 'text-danger' : 'text-muted') ?>"><?= $picked ? ($right ? '✓' : '✗') : ($right ? '✓' : '') ?></span>
                                <span><?= $e($label) ?></span>
                                <?php if ($picked): ?><span class="ml-auto text-[11px] text-muted">picked</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div>
                        <p class="text-xs text-muted mb-1"><?= $e($student['name']) ?>'s answer</p>
                        <div class="rounded-control bg-subtle p-3.5 text-[14px] whitespace-pre-line <?= $q['type'] === 'long' ? 'min-h-24' : '' ?>"><?= $blank ? '<span class="text-muted">No answer</span>' : $e($show($a)) ?></div>
                    </div>
                    <?php if ($key !== null && $key !== []): ?>
                        <p class="text-[13px]"><span class="text-muted"><?= $isAuto ? 'Correct' : 'Expected' ?>:</span> <span class="text-success font-semibold"><?= $e(is_array($key) ? implode(' · ', $key) : $show($key)) ?></span></p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!empty($q['explanation'])): ?><p class="text-xs text-muted"><?= $e($q['explanation']) ?></p><?php endif; ?>

                <div class="flex items-center justify-end gap-3 pt-1 border-t border-line">
                    <?php if ($isAuto): ?>
                        <span class="pt-2 text-xs text-muted">Marked automatically</span>
                        <span class="pt-2 text-[13px] font-semibold tabular-nums <?= $blank ? 'text-muted' : ($pts > 0 ? 'text-success' : 'text-danger') ?>"><?= $blank ? 'Blank · 0' : $e($pts) ?> / <?= (int) $q['marks'] ?></span>
                    <?php else: ?>
                        <?php if (!$blank): ?>
                            <span class="pt-2 flex gap-1">
                                <button type="button" class="h-8 px-2.5 rounded-control border border-line text-xs font-semibold hover:border-success hover:text-success" data-set="<?= $qid ?>" data-val="<?= (int) $q['marks'] ?>">Full marks</button>
                                <button type="button" class="h-8 px-2.5 rounded-control border border-line text-xs font-semibold hover:border-danger hover:text-danger" data-set="<?= $qid ?>" data-val="0">Zero</button>
                            </span>
                        <?php endif; ?>
                        <label class="pt-2 flex items-center gap-2 text-[13px]">Marks
                            <input type="number" step="0.5" min="0" max="<?= (int) $q['marks'] ?>" name="manual[<?= $qid ?>]" value="<?= $e($manual[$qid] ?? ($blank ? '0' : '')) ?>" class="field h-9 w-20 tabular-nums" id="m-<?= $qid ?>" <?= $blank ? '' : 'required' ?>>
                            <span class="text-muted">/ <?= (int) $q['marks'] ?></span>
                        </label>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <aside class="xl:sticky xl:top-6 space-y-4">
        <section class="card p-5 space-y-4">
            <div class="flex items-center gap-3">
                <?= component('ui/avatar', ['name' => $student['name']]) ?>
                <div class="min-w-0"><p class="font-semibold text-[13px] truncate"><?= $e($student['name']) ?></p><p class="text-xs text-muted truncate"><?= $e($student['email']) ?></p></div>
            </div>
            <div class="flex items-end justify-between">
                <div><p class="text-xs text-muted">Score</p><p class="text-3xl font-semibold tabular-nums"><?= $e((float) $attempt['score']) ?> <span class="text-base text-muted">/ <?= (int) $total ?></span></p></div>
                <?= (int) $attempt['needs_review'] ? component('ui/chip', ['label' => 'Needs marking', 'variant' => 'warning']) : component('ui/chip', ['label' => 'Marked', 'variant' => 'success']) ?>
            </div>
            <?php if ($manualCount): ?>
                <div class="grid gap-2">
                    <button name="then" value="next" class="btn btn-primary w-full">Save and next student</button>
                    <button class="btn btn-ghost w-full">Save</button>
                </div>
            <?php else: ?>
                <p class="text-xs text-muted">Every question here is marked automatically.</p>
            <?php endif; ?>
            <div class="flex justify-between text-[13px]">
                <?php if ($prev): ?><a href="<?= $base ?>/attempts/<?= $prev ?>/review" class="text-brand font-semibold">← Previous</a><?php else: ?><span></span><?php endif; ?>
                <span class="text-xs text-muted"><?= $pos + 1 ?> of <?= count($ids) ?></span>
                <?php if ($next): ?><a href="<?= $base ?>/attempts/<?= $next ?>/review" class="text-brand font-semibold">Next →</a><?php else: ?><span></span><?php endif; ?>
            </div>
        </section>
        <?php
        $vLog = json_decode((string) ($attempt['violations_json'] ?? '[]'), true);
        $vLog = is_array($vLog) ? $vLog : [];
        if (!empty($vLog)):
        ?>
        <section class="card p-4 space-y-2.5 border border-danger/40">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-danger">Proctoring log</p>
                <?= component('ui/chip', ['label' => (int) ($attempt['violations_count'] ?? 0) . ' strikes', 'variant' => 'danger']) ?>
            </div>
            <ul class="space-y-1.5 text-xs max-h-48 overflow-y-auto">
                <?php foreach ($vLog as $ev): ?>
                    <li class="flex items-center justify-between gap-2 text-muted">
                        <span class="text-ink"><?= $e(QuizController::VIOLATION_LABELS[$ev['type'] ?? ''] ?? ($ev['type'] ?? 'Event')) ?></span>
                        <span class="shrink-0 tabular-nums"><?= $e(Dt::show($ev['at'] ?? '', 'g:i:s A')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
        <section class="card p-3">
            <p class="px-2 pb-2 text-xs text-muted"><?= $toMark ?> still to mark</p>
            <ul class="max-h-80 overflow-y-auto">
                <?php foreach ($roster as $r): $cur = (int) $r['id'] === (int) $attempt['id']; ?>
                    <li><a href="<?= $base ?>/attempts/<?= (int) $r['id'] ?>/review" class="flex items-center justify-between gap-2 rounded-control px-2 py-1.5 text-[13px] <?= $cur ? 'bg-brand/10 text-brand font-semibold' : 'hover:bg-subtle' ?>" <?= $cur ? 'aria-current="page"' : '' ?>>
                        <span class="truncate"><?= $e($r['name']) ?></span>
                        <?= (int) $r['needs_review'] ? '<span class="w-2 h-2 rounded-full bg-warning shrink-0" title="Needs marking"></span><span class="sr-only">needs marking</span>' : '<span class="text-xs text-muted tabular-nums">' . $e((float) $r['score']) . '</span>' ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</form>
<script>
    document.querySelectorAll('[data-set]').forEach((b) => b.addEventListener('click', () => { document.getElementById('m-' + b.dataset.set).value = b.dataset.val; }));
</script>
<?= component('ui/app-close') ?>
