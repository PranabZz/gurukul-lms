@layout('app', ['title' => 'Review · ' . ($a['title'] ?? 'Assignment')])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$base = '/assignments/' . (int) $a['id'];
$sid = (int) $sub['id'];
ob_start(); ?>
<span class="text-xs text-muted tabular-nums"><?= (int) $position ?> of <?= (int) $total ?></span>
<a <?= $prev ? 'href="' . $base . '/submissions/' . (int) $prev . '"' : 'aria-disabled="true"' ?> class="btn btn-ghost h-9 <?= $prev ? '' : 'opacity-40 pointer-events-none' ?>" aria-label="Previous submission">←</a>
<a <?= $next ? 'href="' . $base . '/submissions/' . (int) $next . '"' : 'aria-disabled="true"' ?> class="btn btn-ghost h-9 <?= $next ? '' : 'opacity-40 pointer-events-none' ?>" aria-label="Next submission">→</a>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => $student['name'] ?? 'Student', 'subtitle' => $a['title'] . ' · ' . $course['title'], 'crumbs' => ['Assignments' => '/assignments', $a['title'] => $base, 'Review' => null], 'actions' => $actions]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    <section class="space-y-3 min-w-0">
        <?php if ($sub['github_url']): ?>
            <a href="<?= $e($sub['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-3 rounded-card border border-line bg-surface px-4 py-3 hover:border-brand">
                <span class="min-w-0"><span class="block text-xs text-muted">GitHub repository</span><span class="block text-[13px] font-semibold truncate"><?= $e($sub['github_url']) ?></span></span>
                <span class="text-xs font-semibold text-brand shrink-0">Open ↗</span>
            </a>
        <?php endif; ?>
        <?php if ($sub['pdf_path']): ?>
            <div class="rounded-card border border-line bg-surface overflow-hidden">
                <div class="flex items-center justify-between px-4 h-10 border-b border-line text-[13px]">
                    <span class="flex items-center gap-2 font-semibold"><?= component('ui/icon', ['name' => 'file']) ?><?= $e($sub['pdf_name']) ?></span>
                    <a href="<?= $base ?>/submissions/<?= $sid ?>/file" target="_blank" class="text-xs font-semibold text-brand">Open in new tab</a>
                </div>
                <iframe src="<?= $base ?>/submissions/<?= $sid ?>/file" title="Submitted PDF" class="w-full h-[70vh] bg-subtle"></iframe>
            </div>
        <?php elseif (!$sub['github_url']): ?>
            <p class="rounded-card border border-line bg-surface p-8 text-center text-[13px] text-muted">No files in this submission.</p>
        <?php endif; ?>
    </section>

    <aside class="rounded-card border border-line bg-surface p-5 space-y-4 xl:sticky xl:top-6">
        <div class="flex flex-wrap gap-1.5">
            <?php if ((int) $sub['is_late']): ?><?= component('ui/chip', ['label' => 'Late', 'variant' => 'danger']) ?><?php endif; ?>
            <?= component('ui/chip', ['label' => 'Attempt ' . (int) $sub['attempt']]) ?>
            <?= component('ui/chip', match ($sub['status']) {
                'graded' => ['label' => (int) $sub['grade_published'] ? 'Grade published' : 'Graded · unpublished', 'variant' => (int) $sub['grade_published'] ? 'success' : 'brand'],
                'returned' => ['label' => 'Returned for revision', 'variant' => 'warning'],
                default => ['label' => 'Needs grading', 'variant' => 'warning'],
            }) ?>
        </div>
        <p class="text-xs text-muted">Submitted <?= $e(Dt::show($sub['submitted_at'])) ?> · due <?= $e(Dt::show($a['due_at'])) ?></p>
        <?php if ($a['rubric'] !== ''): ?><div class="rounded-control bg-subtle p-3 text-xs whitespace-pre-line"><p class="font-semibold mb-1">Rubric</p><?= $e($a['rubric']) ?></div><?php endif; ?>
        <form action="<?= $base ?>/submissions/<?= $sid ?>/grade" method="POST" class="space-y-3">
            <?php csrf(); ?>
            <div>
                <label class="label" for="marks">Marks out of <?= (int) $a['max_marks'] ?></label>
                <input id="marks" type="number" step="0.5" min="0" max="<?= (int) $a['max_marks'] ?>" name="marks" value="<?= $e($sub['marks'] ?? '') ?>" class="field text-lg font-semibold tabular-nums" autofocus>
            </div>
            <div>
                <label class="label" for="feedback">Feedback</label>
                <textarea id="feedback" name="feedback" rows="6" class="field h-auto py-2.5" placeholder="What went well, what to improve"><?= $e($sub['feedback'] ?? '') ?></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button name="action" value="publish" class="btn btn-primary col-span-2">Publish grade &amp; next</button>
                <button name="action" value="save" class="btn btn-ghost">Save draft</button>
                <button name="action" value="return" class="btn btn-ghost" formnovalidate>Return</button>
            </div>
            <p class="text-[11px] text-muted">"Return" sends it back for revision with your feedback. After saving you jump to the next submission that needs grading.</p>
        </form>
    </aside>
</div>
<?= component('ui/app-close') ?>
