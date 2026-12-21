<?php
/** Quiz/exam settings. Props: quiz (optional), courses + course (only when creating), compact (bool: one column). */
use App\Services\Dt;
$q = $quiz ?? [];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$grid = !empty($compact) ? 'grid grid-cols-1 gap-4' : 'grid grid-cols-1 sm:grid-cols-2 gap-4';
?>
<div class="space-y-4">
    <div class="<?= $grid ?>">
        <div class="<?= empty($compact) ? 'sm:col-span-2' : '' ?>">
            <label class="label" for="q-title">Title</label>
            <input id="q-title" name="title" required maxlength="200" value="<?= $e($q['title'] ?? '') ?>" class="field" placeholder="e.g. Week 1 checkpoint" <?= empty($q) ? 'autofocus' : '' ?>>
        </div>
        <?php if (!empty($courses)): ?>
            <div>
                <label class="label" for="q-course">Course</label>
                <select id="q-course" name="course_id" class="field">
                    <?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= (int) ($course ?? 0) === (int) $cid ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div>
            <span class="label">Type</span>
            <div class="flex rounded-control border border-line p-0.5 w-fit" role="radiogroup">
                <?php foreach (['quiz' => 'Quiz', 'exam' => 'Exam'] as $k => $label): ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="kind" value="<?= $k ?>" class="peer sr-only" <?= ($q['kind'] ?? 'quiz') === $k ? 'checked' : '' ?>>
                        <span class="inline-flex h-8 px-4 items-center rounded-[8px] text-[13px] text-muted peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/50"><?= $label ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="<?= empty($compact) ? 'sm:col-span-2' : '' ?>">
            <label class="label" for="q-desc">Instructions for students <span class="font-normal text-muted">(optional)</span></label>
            <textarea id="q-desc" name="description" rows="2" class="field h-auto py-2.5"><?= $e($q['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="label" for="q-limit">Duration (minutes, 0 = untimed)</label>
            <input id="q-limit" type="number" min="0" max="600" name="time_limit" value="<?= (int) ($q['time_limit'] ?? 20) ?>" class="field">
        </div>
        <div>
            <label class="label" for="q-att">Attempts (0 = unlimited)</label>
            <input id="q-att" type="number" min="0" max="20" name="max_attempts" value="<?= (int) ($q['max_attempts'] ?? 1) ?>" class="field">
        </div>
        <div>
            <label class="label" for="q-open">Opens <span class="font-normal text-muted">(blank = when published)</span></label>
            <input id="q-open" type="datetime-local" name="opens_at" value="<?= $e(Dt::toInput($q['opens_at'] ?? null)) ?>" class="field">
        </div>
        <div>
            <label class="label" for="q-close">Closes <span class="font-normal text-muted">(optional)</span></label>
            <input id="q-close" type="datetime-local" name="closes_at" value="<?= $e(Dt::toInput($q['closes_at'] ?? null)) ?>" class="field">
        </div>
    </div>
    <details class="group rounded-control border border-line">
        <summary class="flex items-center justify-between px-4 h-10 cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[13px] font-semibold">Advanced <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-4 h-4 text-muted transition-transform group-open:rotate-180']) ?></summary>
        <div class="<?= $grid ?> p-4 border-t border-line">
            <div>
                <label class="label" for="q-pass">Pass mark (0 = none)</label>
                <input id="q-pass" type="number" min="0" name="pass_marks" value="<?= (int) ($q['pass_marks'] ?? 0) ?>" class="field">
            </div>
            <div>
                <label class="label" for="q-neg">Negative marking per wrong answer</label>
                <input id="q-neg" type="number" min="0" max="100" step="0.25" name="negative_marks" value="<?= $e((float) ($q['negative_marks'] ?? 0)) ?>" class="field">
                <p class="text-[11px] text-muted mt-1">0 turns it off. Blank answers never lose marks.</p>
            </div>
            <label class="flex items-center gap-2.5 text-[13px]"><input type="checkbox" name="shuffle_questions" value="1" <?= (int) ($q['shuffle_questions'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 accent-[#7047eb]"> Randomise question order</label>
            <label class="flex items-center gap-2.5 text-[13px]"><input type="checkbox" name="shuffle_options" value="1" <?= (int) ($q['shuffle_options'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 accent-[#7047eb]"> Randomise answer options</label>
        </div>
    </details>
</div>
