<?php
/**
 * Question builder (add and inline edit). Props: q (row, optional), uid (unique suffix for ids).
 * Posts type, prompt, marks, opt[] + correct[] (choices), answer (true/false), accept[] (typed answers), explanation.
 * Behaviour lives in public/js/question-builder.js; sections for other types are disabled so they are not sent.
 */

$q = $q ?? [];
$u = $uid ?? 'new';
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$type = $q['type'] ?? 'mcq';
$key = json_decode((string) ($q['answer_json'] ?? 'null'), true);
$opts = json_decode((string) ($q['options_json'] ?? 'null'), true) ?: ['', '', '', ''];
$correct = in_array($type, ['mcq', 'multi'], true) ? array_map('intval', (array) $key) : [];
$accepts = in_array($type, ['short', 'fill'], true) && is_array($key) ? $key : [''];
$types = [
    'mcq' => ['Single choice', 'M12 21a9 9 0 100-18 9 9 0 000 18zm0-5a4 4 0 100-8 4 4 0 000 8z'],
    'multi' => ['Multiple choice', 'M4 5h6v6H4zM4 15h6v4H4zM14 7h6M14 17h6M5.5 8l1.5 1.5L9 6.5'],
    'tf' => ['True / false', 'M5 12l4 4L19 6'],
    'short' => ['Short answer', 'M4 7h16M4 12h10'],
    'fill' => ['Fill the blank', 'M4 15h4m4 0h8M4 9h16'],
    'long' => ['Written', 'M4 6h16M4 10h16M4 14h16M4 18h10'],
];
$aiBtn = 'inline-flex items-center gap-1 h-7 px-2 rounded-control text-xs font-semibold text-brand hover:bg-brand/10';
$star = component('ui/icon', ['name' => 'sparkle', 'class' => 'w-3.5 h-3.5']);
$optRow = function (int $i, string $text, bool $on) use ($e, $type) { ?>
    <div class="flex items-center gap-2 group/opt" data-opt-row>
        <label class="shrink-0 cursor-pointer" title="Mark as correct">
            <input type="<?= $type === 'multi' ? 'checkbox' : 'radio' ?>" name="correct[]" value="<?= $i ?>" <?= $on ? 'checked' : '' ?> class="peer sr-only" data-correct>
            <span class="w-7 h-7 inline-flex items-center justify-center border-2 border-line text-transparent peer-checked:border-success peer-checked:bg-success peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/50 hover:border-success/60 transition-colors" data-shape>
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l4 4L19 6"/></svg>
            </span>
            <span class="sr-only">Correct answer</span>
        </label>
        <input name="opt[<?= $i ?>]" value="<?= $e($text) ?>" class="field h-10 flex-1" placeholder="Option <?= $i + 1 ?>" aria-label="Option <?= $i + 1 ?>" data-opt>
        <button type="button" class="w-8 h-8 shrink-0 inline-flex items-center justify-center rounded-control text-muted hover:text-danger hover:bg-subtle opacity-60 group-hover/opt:opacity-100" data-remove-opt aria-label="Remove option"><?= component('ui/icon', ['name' => 'x']) ?></button>
    </div>
<?php };
?>
<div class="space-y-5" data-qform>
    <input type="hidden" name="type" value="<?= $e($type) ?>" data-qtype>

    <div role="radiogroup" aria-label="Question type" class="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
        <?php foreach ($types as $k => [$label, $path]): ?>
            <button type="button" role="radio" aria-checked="<?= $type === $k ? 'true' : 'false' ?>" data-type-btn="<?= $k ?>"
                class="flex flex-col items-center justify-center gap-1.5 h-16 rounded-control border text-[11px] font-semibold transition-colors border-line text-muted hover:text-ink hover:border-ink/30 aria-checked:border-brand aria-checked:bg-brand/10 aria-checked:text-brand">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg>
                <?= $label ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="flex items-start gap-3">
        <div class="flex-1">
            <label class="sr-only" for="qp-<?= $u ?>">Question</label>
            <textarea id="qp-<?= $u ?>" name="prompt" rows="2" required class="field h-auto py-3 text-[15px] font-semibold resize-y" placeholder="Type your question" data-prompt><?= $e($q['prompt'] ?? '') ?></textarea>
            <p class="text-[11px] text-muted mt-1" data-for="fill">Write ___ where the blank goes, e.g. "Laravel's ORM is called ___".</p>
        </div>
        <div class="shrink-0">
            <span class="sr-only" id="qm-l-<?= $u ?>">Marks</span>
            <div class="flex items-center h-[50px] rounded-control border border-line" role="group" aria-labelledby="qm-l-<?= $u ?>">
                <button type="button" class="w-8 h-full text-muted hover:text-ink" data-marks-step="-1" aria-label="Fewer marks">−</button>
                <input type="number" min="1" max="100" name="marks" value="<?= (int) ($q['marks'] ?? 1) ?>" class="w-10 bg-transparent text-center font-semibold tabular-nums focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" aria-label="Marks" data-marks>
                <button type="button" class="w-8 h-full text-muted hover:text-ink" data-marks-step="1" aria-label="More marks">+</button>
            </div>
            <p class="text-[11px] text-muted text-center mt-1">marks</p>
        </div>
    </div>

    <div data-for="mcq multi" class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-muted" data-hint-mcq>Tick the correct answer.</p>
            <p class="text-xs text-muted" data-hint-multi hidden>Tick every correct answer.</p>
            <button type="button" class="<?= $aiBtn ?>" data-ai-prompt="Write 4 answer options for this quiz question: one correct and three plausible wrong ones. Output only the options, one per line, with * at the start of the correct one.&#10;&#10;Question: {{#qp-<?= $u ?>}}"><?= $star ?> Suggest options</button>
        </div>
        <div class="space-y-2" data-opts>
            <?php foreach ($opts as $i => $text) { $optRow($i, (string) $text, in_array($i, $correct, true)); } ?>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-control text-[13px] font-semibold text-brand hover:bg-brand/10" data-add-opt><?= component('ui/icon', ['name' => 'plus', 'class' => 'w-4 h-4']) ?> Add option</button>
            <button type="button" class="text-xs text-muted hover:text-ink" data-paste-opts>Paste a list</button>
        </div>
        <template data-opt-template><?php $optRow(999, '', false); ?></template>
    </div>

    <div data-for="tf" role="radiogroup" aria-label="Correct answer" class="grid grid-cols-2 gap-2 max-w-sm">
        <?php foreach (['true' => 'True', 'false' => 'False'] as $v => $label): ?>
            <label class="cursor-pointer">
                <input type="radio" name="answer" value="<?= $v ?>" <?= $type === 'tf' && $key === $v ? 'checked' : '' ?> class="peer sr-only">
                <span class="flex items-center justify-center gap-2 h-12 rounded-control border-2 border-line text-[14px] font-semibold text-muted peer-checked:border-success peer-checked:bg-success/10 peer-checked:text-success peer-focus-visible:ring-2 peer-focus-visible:ring-brand/50"><?= $label ?></span>
            </label>
        <?php endforeach; ?>
        <p class="col-span-2 text-xs text-muted">Pick the correct answer.</p>
    </div>

    <div data-for="short fill" class="space-y-2">
        <p class="text-xs text-muted">Expected answer. You mark this question yourself; the expected answer is shown beside each student's answer.</p>
        <div class="space-y-2" data-accepts>
            <?php foreach ($accepts as $i => $a): ?>
                <div class="flex items-center gap-2" data-accept-row>
                    <input name="accept[]" value="<?= $e($a) ?>" class="field h-10 flex-1" placeholder="<?= $i === 0 ? 'Expected answer' : 'Another acceptable answer' ?>" aria-label="Accepted answer" data-accept>
                    <button type="button" class="w-8 h-8 shrink-0 inline-flex items-center justify-center rounded-control text-muted hover:text-danger hover:bg-subtle" data-remove-accept aria-label="Remove answer"><?= component('ui/icon', ['name' => 'x']) ?></button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-control text-[13px] font-semibold text-brand hover:bg-brand/10" data-add-accept><?= component('ui/icon', ['name' => 'plus', 'class' => 'w-4 h-4']) ?> Add another acceptable answer</button>
    </div>

    <p data-for="long" class="rounded-control bg-subtle px-4 py-3 text-[13px] text-muted">Students write a free answer. You mark it on the results page.</p>

    <details class="group" <?= !empty($q['explanation']) ? 'open' : '' ?>>
        <summary class="inline-flex items-center gap-1 text-[13px] font-semibold text-muted hover:text-ink cursor-pointer list-none [&::-webkit-details-marker]:hidden">
            <?= component('ui/icon', ['name' => 'plus', 'class' => 'w-4 h-4 group-open:rotate-45 transition-transform']) ?> Explanation <span class="font-normal">(shown after results are published)</span>
        </summary>
        <div class="flex items-center gap-2 mt-2">
            <label class="sr-only" for="qx-<?= $u ?>">Explanation</label>
            <input id="qx-<?= $u ?>" name="explanation" value="<?= $e($q['explanation'] ?? '') ?>" class="field h-10 flex-1" placeholder="Why the answer is right">
            <button type="button" class="<?= $aiBtn ?> shrink-0" data-ai-prompt="Write a one or two sentence explanation a student will read after answering this quiz question. Explain why the correct answer is right.&#10;&#10;Question: {{#qp-<?= $u ?>}}"><?= $star ?> Write it</button>
        </div>
    </details>
</div>
