@layout('app', ['title' => 'Attendance reports'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$low = array_values(array_filter($rows, fn ($r) => $r['rate'] !== null && $r['rate'] < 75));
$streaks = array_values(array_filter($rows, fn ($r) => $r['streak'] >= 2));
$totals = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
foreach ($rows as $r) { foreach ($totals as $k => $_) { $totals[$k] += $r['counts'][$k]; } }
$letter = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'excused' => 'E'];
$cell = ['present' => 'text-success', 'absent' => 'text-danger font-semibold', 'late' => 'text-[#b7791f] dark:text-warning', 'excused' => 'text-muted'];
// Pseudonymised summary for the AI prompt: no names or emails leave the page.
$aiLines = [];
foreach ($rows as $i => $r) {
    $aiLines[] = 'Student ' . ($i + 1) . ': ' . ($r['rate'] === null ? 'no data' : $r['rate'] . '%') . ", present {$r['counts']['present']}, late {$r['counts']['late']}, absent {$r['counts']['absent']}, excused {$r['counts']['excused']}, absent in a row at the end {$r['streak']}";
}
$csv = '/attendance/reports?' . http_build_query(array_filter(['course' => $course, 'from' => $from, 'to' => $to, 'format' => 'csv']));
ob_start(); ?><a href="<?= $e($csv) ?>" class="btn btn-ghost" <?= $sessions ? '' : 'aria-disabled="true"' ?>>Export CSV</a><?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'attendance', 'title' => 'Attendance reports', 'subtitle' => $courses[$course]['title'] . ' · finalised classes only', 'crumbs' => ['Attendance' => '/attendance', 'Reports' => null], 'actions' => $actions]) ?>

<form method="GET" class="flex flex-wrap items-end gap-3">
    <?php if (count($courses) > 1): ?>
        <div><label class="label" for="r-course">Course</label><select id="r-course" name="course" class="field h-9 py-0 text-[13px]"><?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= $cid === $course ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?></select></div>
    <?php else: ?><input type="hidden" name="course" value="<?= (int) $course ?>"><?php endif; ?>
    <div><label class="label" for="r-from">From</label><input id="r-from" type="date" name="from" value="<?= $e($from) ?>" class="field h-9 py-0 text-[13px]"></div>
    <div><label class="label" for="r-to">To</label><input id="r-to" type="date" name="to" value="<?= $e($to) ?>" class="field h-9 py-0 text-[13px]"></div>
    <button class="btn btn-primary h-9">Apply</button>
    <?php if ($from || $to): ?><a href="/attendance/reports?course=<?= (int) $course ?>" class="btn btn-ghost h-9">Clear dates</a><?php endif; ?>
</form>

<?= component('ui/stat-strip', ['items' => [
    ['Course attendance', $overall === null ? '—' : $overall . '%', count($sessions) . ' classes'],
    ['Present', $totals['present']],
    ['Late', $totals['late']],
    ['Absent', $totals['absent'], '', $totals['absent'] ? 'danger' : null],
    ['Excused', $totals['excused']],
    ['Below 75%', count($low), 'students', $low ? 'warning' : null],
]]) ?>

<?php if ($low || $streaks): ?>
    <section class="rounded-card border border-line bg-surface p-5 space-y-2 text-[13px]">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">Needs attention</h2>
            <textarea id="ai-data" hidden><?= $e(implode("\n", $aiLines)) ?></textarea>
            <button type="button" class="inline-flex items-center gap-1 h-7 px-2 rounded-control text-xs font-semibold text-brand hover:bg-brand/10" data-ai-prompt="I am a teacher. Here is my class's attendance (<?= count($sessions) ?> classes, students anonymised). Summarise the patterns in a few bullet points, flag who needs a check-in and suggest supportive next steps.&#10;&#10;{{#ai-data}}"><?= component('ui/icon', ['name' => 'sparkle', 'class' => 'w-3.5 h-3.5']) ?> Summarise with ChatGPT</button>
        </div>
        <?php foreach ($low as $r): ?><p><b><?= $e($r['name']) ?></b> is at <?= (int) $r['rate'] ?>%.</p><?php endforeach; ?>
        <?php foreach ($streaks as $r): ?><p><b><?= $e($r['name']) ?></b> missed the last <?= (int) $r['streak'] ?> classes.</p><?php endforeach; ?>
        <p class="text-xs text-muted">The ChatGPT summary only sends anonymised numbers, never names or emails.</p>
    </section>
<?php endif; ?>

<div class="rounded-card border border-line bg-surface overflow-hidden">
    <?php if (!$rows): ?><?= component('ui/empty', ['title' => 'No students enrolled in this course.']) ?>
    <?php elseif (!$sessions): ?><?= component('ui/empty', ['title' => 'No finalised classes in this range.', 'text' => 'Take attendance and finalise it to see reports.', 'action' => '<a href="/attendance/take?course=' . (int) $course . '" class="btn btn-primary">Take attendance</a>']) ?>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead class="border-b border-line">
                    <tr>
                        <th class="th sticky left-0 bg-surface">Student</th><th class="th">Rate</th><th class="th">P</th><th class="th">L</th><th class="th">A</th><th class="th">E</th>
                        <?php foreach ($sessions as $s): ?><th class="th text-center !px-1.5" title="<?= $e($s['topic']) ?>"><a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="hover:text-brand"><?= $e(Dt::show($s['starts_at'], 'M j')) ?></a></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($rows as $r): ?>
                        <tr class="hover:bg-subtle/60">
                            <td class="td sticky left-0 bg-surface whitespace-nowrap font-semibold"><?= $e($r['name']) ?></td>
                            <td class="td tabular-nums font-semibold <?= $r['rate'] !== null && $r['rate'] < 75 ? 'text-danger' : '' ?>"><?= $r['rate'] === null ? '—' : (int) $r['rate'] . '%' ?></td>
                            <?php foreach (['present', 'late', 'absent', 'excused'] as $k): ?><td class="td tabular-nums"><?= (int) $r['counts'][$k] ?></td><?php endforeach; ?>
                            <?php foreach ($r['statuses'] as $st): ?><td class="td text-center !px-1.5 <?= $st ? $cell[$st] : 'text-muted' ?>"><?= $st ? $letter[$st] : '·' ?></td><?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<p class="text-xs text-muted">P present · L late · A absent · E excused. Late counts as attended; excused is left out of the rate.</p>
<?= component('ui/app-close') ?>
