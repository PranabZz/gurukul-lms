@layout('app', ['title' => ($a['title'] ?? 'Assignment') . ' · Assignments'])
<?php
use App\Services\Dt;
use App\Services\LmsMarkdown;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$base = '/assignments/' . (int) $a['id'];
$type = $a['submission_type'];
$past = Dt::isPast($a['due_at']);
?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => $a['title'], 'subtitle' => $course['title'] . ' · due ' . Dt::show($a['due_at']) . ' · ' . (int) $a['max_marks'] . ' marks', 'crumbs' => ['Assignments' => '/assignments', $a['title'] => null]]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_380px] gap-6 items-start">
    <section class="rounded-card border border-line bg-surface p-6 space-y-4 min-w-0">
        <div class="lms-prose text-[14px]" data-ask-ai="<?= $e($a['title']) ?>"><?= LmsMarkdown::render((string) $a['instructions']) ?></div>
        <?php if ($a['attachment_path']): ?><a href="<?= $base ?>/attachment" target="_blank" class="inline-flex items-center gap-2 text-[13px] text-brand font-semibold"><?= component('ui/icon', ['name' => 'file']) ?><?= $e($a['attachment_name']) ?></a><?php endif; ?>
        <?php if ($a['rubric'] !== ''): ?><div class="rounded-control bg-subtle p-4 text-[13px] whitespace-pre-line"><p class="font-semibold mb-1">How it is marked</p><?= $e($a['rubric']) ?></div><?php endif; ?>
    </section>

    <aside class="rounded-card border border-line bg-surface p-5 space-y-4">
        <h2 class="text-[13px] font-semibold">Your work</h2>
        <?php if ($mine): ?>
            <div class="text-[13px] space-y-1.5">
                <p class="text-muted">Sent <?= $e(Dt::show($mine['submitted_at'])) ?><?= (int) $mine['is_late'] ? ' · <span class="text-danger font-semibold">late</span>' : '' ?></p>
                <?php if ($mine['pdf_path']): ?><a class="flex items-center gap-2 text-brand font-semibold" target="_blank" href="<?= $base ?>/submissions/<?= (int) $mine['id'] ?>/file"><?= component('ui/icon', ['name' => 'file']) ?><?= $e($mine['pdf_name']) ?></a><?php endif; ?>
                <?php if ($mine['github_url']): ?><a class="block text-brand font-semibold break-all" target="_blank" rel="noopener noreferrer" href="<?= $e($mine['github_url']) ?>"><?= $e($mine['github_url']) ?></a><?php endif; ?>
            </div>
            <?php if ($mine['status'] === 'returned'): ?>
                <div class="rounded-control border-l-4 border-l-warning bg-warning/10 p-3 text-[13px]"><p class="font-semibold mb-1">Revision requested</p><p class="whitespace-pre-line"><?= $e($mine['feedback']) ?></p></div>
            <?php elseif ($mine['marks'] !== null): ?>
                <div class="rounded-control bg-subtle p-4">
                    <p class="text-2xl font-semibold tabular-nums"><?= $e((float) $mine['marks']) ?> <span class="text-base text-muted">/ <?= (int) $a['max_marks'] ?></span></p>
                    <?php if ($mine['feedback']): ?><p class="text-[13px] mt-2 whitespace-pre-line"><?= $e($mine['feedback']) ?></p><?php endif; ?>
                </div>
            <?php else: ?>
                <p class="text-[13px] text-muted">Waiting for your teacher to grade it.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($canSubmit): ?>
            <form action="<?= $base ?>/submit" method="POST" enctype="multipart/form-data" class="space-y-4 <?= $mine ? 'pt-4 border-t border-line' : '' ?>">
                <?php csrf(); ?>
                <?php if ($past): ?><p class="text-[13px] text-danger">The due date has passed. This will be marked late.</p><?php endif; ?>
                <?php if ($type !== 'github'): ?>
                    <div>
                        <label class="label" for="pdf">PDF <?= $type === 'either' ? '<span class="font-normal text-muted">(or a GitHub link below)</span>' : '' ?></label>
                        <input id="pdf" type="file" name="pdf" accept="application/pdf,.pdf" <?= in_array($type, ['pdf', 'both'], true) ? 'required' : '' ?> class="block w-full text-[13px] text-muted file:mr-3 file:h-9 file:px-3 file:rounded-control file:border file:border-line file:bg-surface file:text-ink file:text-[13px]">
                        <p class="text-[11px] text-muted mt-1">Up to 10 MB.</p>
                    </div>
                <?php endif; ?>
                <?php if ($type !== 'pdf'): ?>
                    <div>
                        <label class="label" for="gh">GitHub repository</label>
                        <input id="gh" type="url" name="github_url" <?= in_array($type, ['github', 'both'], true) ? 'required' : '' ?> pattern="https://(www\.)?github\.com/.+/.+" value="<?= $e($mine['github_url'] ?? '') ?>" class="field" placeholder="https://github.com/you/project">
                    </div>
                <?php endif; ?>
                <button class="btn btn-primary w-full"><?= $mine ? 'Resubmit' : 'Submit' ?></button>
            </form>
        <?php elseif (!$mine): ?>
            <p class="rounded-control bg-subtle p-4 text-center text-[13px] text-muted">Submissions are closed.</p>
        <?php endif; ?>
    </aside>
</div>
<?= component('ui/app-close') ?>
