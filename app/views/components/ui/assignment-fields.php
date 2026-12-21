<?php
/**
 * Assignment form: essentials first, the rest behind "More options".
 * Props: a (row, optional), courses ([id => row], only when choosing a course), course (selected id), withAttachment (bool).
 */
use App\Services\Dt;
$a = $a ?? [];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$types = ['either' => 'PDF or GitHub link', 'pdf' => 'PDF only', 'github' => 'GitHub link only', 'both' => 'PDF and GitHub link'];
$due = $a['due_at'] ?? date('Y-m-d 23:59:00', strtotime('+7 days')); // smart default: one week out, end of day
$aiBtn = 'inline-flex items-center gap-1 h-7 px-2 rounded-control text-xs font-semibold text-brand hover:bg-brand/10';
$star = component('ui/icon', ['name' => 'sparkle', 'class' => 'w-3.5 h-3.5']);
?>
<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-[1fr_220px] gap-4">
        <div>
            <label class="label" for="a-title">Title</label>
            <input id="a-title" name="title" required maxlength="200" value="<?= $e($a['title'] ?? '') ?>" class="field" placeholder="e.g. Build a REST controller" autofocus>
        </div>
        <?php if (!empty($courses)): ?>
            <div>
                <label class="label" for="a-course">Course</label>
                <select id="a-course" name="course_id" class="field" required>
                    <?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= (int) ($course ?? 0) === (int) $cid ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
    </div>
    <div>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <label class="label mb-0" for="a-ins">Instructions <span class="font-normal text-muted">(Markdown supported)</span></label>
            <div class="flex flex-wrap gap-1 pb-1.5">
                <button type="button" class="<?= $aiBtn ?>" data-ai-prompt="I teach the course &quot;{{#a-course}}&quot;. Suggest 5 practical assignment ideas<?= empty($a) ? '' : ' similar to &quot;{{#a-title}}&quot;' ?>. For each give a title, a two-sentence brief and what students should submit (a PDF or a GitHub repository)."><?= $star ?> Ideas</button>
                <button type="button" class="<?= $aiBtn ?>" data-ai-prompt="Rewrite these assignment instructions so a student understands exactly what to build, what to submit and how it is marked. Keep it short, use Markdown headings and a checklist.&#10;&#10;Title: {{#a-title}}&#10;&#10;Instructions:&#10;{{#a-ins}}"><?= $star ?> Improve instructions</button>
                <button type="button" class="<?= $aiBtn ?>" data-ai-prompt="Suggest a grading rubric for this assignment out of {{#a-max}} marks. Give 3 to 5 criteria, each with marks and one line describing full marks. Plain text, one criterion per line.&#10;&#10;Title: {{#a-title}}&#10;Instructions:&#10;{{#a-ins}}"><?= $star ?> Suggest rubric</button>
            </div>
        </div>
        <textarea id="a-ins" name="instructions" rows="7" required class="field h-auto py-2.5 font-mono text-[13px]" placeholder="What should students build or write? What must they hand in?"><?= $e($a['instructions'] ?? '') ?></textarea>
    </div>
    <div class="max-w-xs">
        <label class="label" for="a-due">Due</label>
        <input id="a-due" type="datetime-local" name="due_at" required value="<?= $e(Dt::toInput($due)) ?>" class="field">
    </div>

    <details class="group rounded-control border border-line" <?= !empty($a) ? 'open' : '' ?>>
        <summary class="flex items-center justify-between px-4 h-11 cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[13px] font-semibold">
            More options <span class="font-normal text-muted">marks, submission type, late work, rubric<?= !empty($withAttachment) ? ', reference PDF' : '' ?></span>
            <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-4 h-4 text-muted transition-transform group-open:rotate-180']) ?>
        </summary>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 border-t border-line">
            <div>
                <label class="label" for="a-max">Maximum marks</label>
                <input id="a-max" type="number" min="1" max="1000" name="max_marks" value="<?= (int) ($a['max_marks'] ?? 100) ?>" class="field">
            </div>
            <div>
                <label class="label" for="a-type">Students submit</label>
                <select id="a-type" name="submission_type" class="field">
                    <?php foreach ($types as $k => $label): ?><option value="<?= $k ?>" <?= ($a['submission_type'] ?? 'either') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2">
                <input type="hidden" name="allow_late" value="0">
                <label class="flex items-center gap-2.5 text-[13px]">
                    <input type="checkbox" name="allow_late" value="1" <?= (int) ($a['allow_late'] ?? 1) ? 'checked' : '' ?> class="w-4 h-4 accent-[#7047eb]"> Accept late submissions (they are marked late)
                </label>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="a-rubric">Rubric</label>
                <textarea id="a-rubric" name="rubric" rows="3" class="field h-auto py-2.5" placeholder="Routes work (40) · Validation (30) · Code quality (30)"><?= $e($a['rubric'] ?? '') ?></textarea>
            </div>
            <?php if (!empty($withAttachment)): ?>
                <div class="sm:col-span-2">
                    <label class="label" for="a-att">Reference PDF (up to 10 MB)</label>
                    <input id="a-att" type="file" name="attachment" accept="application/pdf,.pdf" class="block text-[13px] text-muted file:mr-3 file:h-9 file:px-3 file:rounded-control file:border file:border-line file:bg-surface file:text-ink file:text-[13px]">
                </div>
            <?php endif; ?>
        </div>
    </details>
</div>
