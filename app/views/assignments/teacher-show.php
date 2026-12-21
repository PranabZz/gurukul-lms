@layout('app', ['title' => ($a['title'] ?? 'Assignment') . ' · Assignments'])
<?php
use App\Services\Dt;
use App\Services\LmsMarkdown;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$aid = (int) $a['id'];
$base = "/assignments/{$aid}";
$typeLabel = ['either' => 'PDF or GitHub link', 'pdf' => 'PDF', 'github' => 'GitHub link', 'both' => 'PDF and GitHub link'][$a['submission_type']] ?? '';
$submittedTotal = $counts['all'] - $counts['missing'];
$progress = $submittedTotal ? (int) round($counts['graded'] / $submittedTotal * 100) : 0;
ob_start(); ?>
<?php if ($a['status'] === 'draft'): ?>
    <form action="<?= $base ?>/publish" method="POST"><?php csrf(); ?><button class="btn btn-primary">Publish to students</button></form>
<?php elseif ($unpublished): ?>
    <form action="<?= $base ?>/publish-grades" method="POST"><?php csrf(); ?><button class="btn btn-primary">Publish <?= (int) $unpublished ?> grades</button></form>
<?php endif; ?>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => $a['title'], 'subtitle' => $course['title'] . ' · due ' . Dt::show($a['due_at']) . ' · ' . (int) $a['max_marks'] . ' marks', 'crumbs' => ['Assignments' => '/assignments', $a['title'] => null], 'actions' => $actions]) ?>

<?= component('ui/stat-strip', ['items' => [
    ['Enrolled', $counts['all']],
    ['Submitted', $submittedTotal, $counts['missing'] . ' missing'],
    ['Pending grading', $counts['submitted'], '', $counts['submitted'] ? 'warning' : null],
    ['Late', $counts['late'], '', $counts['late'] ? 'danger' : null],
    ['Graded', $progress . '%', $counts['graded'] . ' of ' . $submittedTotal . ' submissions'],
]]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
    <section class="space-y-3 min-w-0">
        <?= component('ui/filters', [
            'tabs' => ['all' => ['All', $counts['all']], 'submitted' => ['Needs grading', $counts['submitted']], 'missing' => ['Missing', $counts['missing']], 'late' => ['Late', $counts['late']], 'graded' => ['Graded', $counts['graded']], 'returned' => ['Returned', $counts['returned']]],
            'tab' => $filter, 'q' => $q, 'placeholder' => 'Search students',
        ]) ?>
        <div class="rounded-card border border-line bg-surface overflow-hidden">
            <?php if (!$rows): ?>
                <?= component('ui/empty', ['title' => $counts['all'] ? 'No students match' : 'No students enrolled yet', 'text' => $counts['all'] ? '' : 'Enroll students from the course page.']) ?>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-[13px]">
                        <thead class="border-b border-line"><tr><th class="th">Student</th><th class="th">Status</th><th class="th">Submitted</th><th class="th">Work</th><th class="th">Grade</th><th class="th"><span class="sr-only">Open</span></th></tr></thead>
                        <tbody class="divide-y divide-line">
                            <?php foreach ($rows as $r): $s = $r['sub']; $st = $r['student']; ?>
                                <tr class="hover:bg-subtle/60">
                                    <td class="td"><p class="font-semibold"><?= $e($st['name']) ?></p><p class="text-[11px] text-muted"><?= $e($st['email']) ?></p></td>
                                    <td class="td"><?= component('ui/chip', match (true) {
                                        !$s => ['label' => Dt::isPast($a['due_at']) ? 'Missing' : 'Not submitted', 'variant' => Dt::isPast($a['due_at']) ? 'danger' : 'neutral'],
                                        $s['status'] === 'submitted' => ['label' => (int) $s['is_late'] ? 'Late · to grade' : 'To grade', 'variant' => 'warning'],
                                        $s['status'] === 'returned' => ['label' => 'Returned'],
                                        default => ['label' => (int) $s['grade_published'] ? 'Published' : 'Graded · unpublished', 'variant' => (int) $s['grade_published'] ? 'success' : 'brand'],
                                    }) ?></td>
                                    <td class="td whitespace-nowrap text-muted"><?= $s ? $e(Dt::show($s['submitted_at'], 'M j, g:i A')) : '—' ?></td>
                                    <td class="td whitespace-nowrap">
                                        <?php if ($s && $s['pdf_path']): ?><span class="inline-flex items-center gap-1 text-muted"><?= component('ui/icon', ['name' => 'file']) ?>PDF</span><?php endif; ?>
                                        <?php if ($s && $s['github_url']): ?><a href="<?= $e($s['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="ml-2 text-brand font-semibold">GitHub</a><?php endif; ?>
                                    </td>
                                    <td class="td tabular-nums"><?= $s && $s['marks'] !== null ? $e((float) $s['marks']) . '<span class="text-muted"> / ' . (int) $a['max_marks'] . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                    <td class="td text-right"><?php if ($s): ?><a href="<?= $base ?>/submissions/<?= (int) $s['id'] ?>" class="btn btn-ghost h-8"><?= $s['status'] === 'submitted' ? 'Grade' : 'Open' ?></a><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-card border border-line bg-surface p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-[13px] font-semibold">Details</h2>
                <?= component('ui/chip', $a['status'] === 'draft' ? ['label' => 'Draft · hidden'] : ['label' => 'Published', 'variant' => 'success']) ?>
            </div>
            <div class="lms-prose text-[13px] max-h-72 overflow-y-auto"><?= LmsMarkdown::render((string) $a['instructions']) ?></div>
            <?php if ($a['attachment_path']): ?><a href="<?= $base ?>/attachment" target="_blank" class="flex items-center gap-2 text-[13px] text-brand font-semibold"><?= component('ui/icon', ['name' => 'file']) ?><?= $e($a['attachment_name']) ?></a><?php endif; ?>
            <dl class="text-xs grid grid-cols-2 gap-y-1.5 pt-3 border-t border-line">
                <dt class="text-muted">Submit as</dt><dd><?= $e($typeLabel) ?></dd>
                <dt class="text-muted">Late work</dt><dd><?= (int) $a['allow_late'] ? 'Accepted, marked late' : 'Not accepted' ?></dd>
            </dl>
            <?php if ($a['rubric'] !== ''): ?><div class="rounded-control bg-subtle p-3 text-xs whitespace-pre-line"><?= $e($a['rubric']) ?></div><?php endif; ?>
        </section>

        <details class="rounded-card border border-line bg-surface group">
            <summary class="px-5 h-11 flex items-center justify-between cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[13px] font-semibold">Edit assignment <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-4 h-4 text-muted group-open:rotate-180 transition-transform']) ?></summary>
            <form action="<?= $base ?>/update" method="POST" class="p-5 pt-1 space-y-4">
                <?php csrf(); ?>
                <?= component('ui/assignment-fields', ['a' => $a]) ?>
                <button class="btn btn-primary">Save changes</button>
            </form>
        </details>

        <section class="rounded-card border border-line bg-surface p-5 space-y-3">
            <h2 class="text-[13px] font-semibold">Reuse</h2>
            <form action="<?= $base ?>/duplicate" method="POST" class="flex gap-2">
                <?php csrf(); ?>
                <label class="sr-only" for="dup-course">Copy into course</label>
                <select id="dup-course" name="course_id" class="field h-9 py-0 text-[13px] min-w-0">
                    <?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= (int) $cid === (int) $course['id'] ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-ghost h-9 shrink-0">Duplicate</button>
            </form>
            <form action="<?= $base ?>/delete" method="POST" onsubmit="return confirm('Delete this assignment and every submission? This cannot be undone.')">
                <?php csrf(); ?><button class="text-xs font-semibold text-danger hover:underline">Delete assignment</button>
            </form>
        </section>
    </aside>
</div>
<?= component('ui/app-close') ?>
