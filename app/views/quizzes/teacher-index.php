@layout('app', ['title' => 'Quizzes & exams'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$all = $buckets['all'];
$review = array_sum(array_map(fn ($r) => (int) $r['to_review'], $all));
$newUrl = '/quizzes/new' . ($course ? '?course=' . (int) $course : '');
$stateChip = ['draft' => ['label' => 'Draft'], 'scheduled' => ['label' => 'Scheduled', 'variant' => 'brand'], 'open' => ['label' => 'Open', 'variant' => 'success'], 'closed' => ['label' => 'Closed']];
ob_start(); ?><a href="<?= $newUrl ?>" class="btn btn-primary"><?= component('ui/icon', ['name' => 'plus']) ?> Create assessment</a><?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => 'Quizzes & exams', 'subtitle' => 'Assessments across your courses, timed and marked by the server.', 'actions' => $actions]) ?>

<?= component('ui/stat-strip', ['items' => [
    ['Total', count($all)],
    ['Drafts', count($buckets['draft'])],
    ['Scheduled', count($buckets['scheduled'])],
    ['Open now', count($buckets['open']), '', count($buckets['open']) ? 'success' : null],
    ['Closed', count($buckets['closed'])],
    ['Awaiting marking', $review, 'written answers', $review ? 'warning' : null],
]]) ?>

<section class="space-y-3">
    <?= component('ui/filters', [
        'tabs' => ['all' => ['All', count($all)], 'open' => ['Open', count($buckets['open'])], 'scheduled' => ['Scheduled', count($buckets['scheduled'])], 'draft' => ['Drafts', count($buckets['draft'])], 'closed' => ['Closed', count($buckets['closed'])], 'review' => ['To mark', count($buckets['review'])]],
        'tab' => $status, 'courses' => $courses, 'course' => $course, 'q' => $q, 'placeholder' => 'Search', 'extra' => $kind ? ['type' => $kind] : [],
    ]) ?>
    <div class="flex gap-1 text-xs">
        <?php foreach (['' => 'Quizzes and exams', 'quiz' => 'Quizzes only', 'exam' => 'Exams only'] as $k => $label): ?>
            <a href="?<?= $e(http_build_query(array_filter(['status' => $status, 'course' => $course ?: null, 'q' => $q ?: null, 'type' => $k ?: null]))) ?>" class="h-7 px-2.5 inline-flex items-center rounded-full border <?= $kind === $k ? 'border-brand text-brand font-semibold' : 'border-line text-muted hover:text-ink' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="rounded-card border border-line bg-surface overflow-hidden">
        <?php if (!$rows): ?>
            <?= component('ui/empty', $all ? ['title' => 'Nothing here', 'text' => 'No assessments match this filter.'] : ['title' => 'No quizzes or exams yet', 'text' => 'Create one, then add questions by hand, paste them in, or generate them from a lesson.', 'action' => '<a href="' . $newUrl . '" class="btn btn-primary">Create assessment</a>']) ?>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="border-b border-line"><tr><th class="th">Title</th><th class="th">Course</th><th class="th">Questions</th><th class="th">Window</th><th class="th">Attempts</th><th class="th">Status</th><th class="th"></th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <?php foreach ($rows as $r): ?>
                            <tr class="hover:bg-subtle/60">
                                <td class="td">
                                    <a href="/quizzes/<?= (int) $r['id'] ?>/edit" class="font-semibold hover:text-brand"><?= $e($r['title']) ?></a>
                                    <span class="ml-1.5 text-[11px] text-muted"><?= $r['kind'] === 'exam' ? 'Exam' : 'Quiz' ?></span>
                                </td>
                                <td class="td text-muted"><?= $e($r['course_title']) ?></td>
                                <td class="td tabular-nums"><?= (int) $r['questions'] ?> <span class="text-muted">· <?= (int) $r['total_marks'] ?> marks</span></td>
                                <td class="td text-muted whitespace-nowrap"><?= $r['opens_at'] ? $e(Dt::show($r['opens_at'], 'M j')) : 'Now' ?> – <?= $r['closes_at'] ? $e(Dt::show($r['closes_at'], 'M j')) : 'no end' ?><?= (int) $r['time_limit'] ? ' · ' . (int) $r['time_limit'] . ' min' : '' ?></td>
                                <td class="td tabular-nums"><?= (int) $r['attempts'] ?><?= (int) $r['to_review'] ? ' <span class="text-xs text-[#b7791f] dark:text-warning font-semibold">· ' . (int) $r['to_review'] . ' to mark</span>' : '' ?></td>
                                <td class="td"><?= component('ui/chip', $stateChip[$r['state']]) ?></td>
                                <td class="td text-right"><a href="/quizzes/<?= (int) $r['id'] ?>/results" class="btn btn-ghost h-8">Results</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= component('ui/app-close') ?>
