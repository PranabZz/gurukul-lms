@layout('app', ['title' => 'Take attendance'])
<?php
use App\Controllers\ClassroomController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$steps = ['course' => 'Course', 'session' => 'Class', 'roster' => 'Mark'];
$tones = ['present' => 'peer-checked:bg-success peer-checked:text-white', 'absent' => 'peer-checked:bg-danger peer-checked:text-white', 'late' => 'peer-checked:bg-warning peer-checked:text-[#1f1400]', 'excused' => 'peer-checked:bg-ink peer-checked:text-canvas'];
$crumbs = ['Attendance' => '/attendance', 'Take attendance' => null];
?>
<?= component('ui/app-open', ['section' => 'attendance', 'title' => $step === 'roster' ? $session['topic'] : 'Take attendance', 'subtitle' => $step === 'roster' ? $session['course_title'] . ' · ' . Dt::show($session['starts_at']) : 'Choose a course, then a class.', 'crumbs' => $crumbs]) ?>

<ol class="flex items-center gap-2 text-xs" aria-label="Steps">
    <?php $i = 0; foreach ($steps as $k => $label): $i++; $done = array_search($k, array_keys($steps)) < array_search($step, array_keys($steps)); ?>
        <li class="flex items-center gap-2 <?= $k === $step ? 'text-ink font-semibold' : 'text-muted' ?>" <?= $k === $step ? 'aria-current="step"' : '' ?>>
            <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[11px] <?= $k === $step ? 'bg-brand text-white' : ($done ? 'bg-success text-white' : 'bg-subtle') ?>"><?= $done ? '✓' : $i ?></span><?= $label ?>
        </li>
        <?php if ($i < 3): ?><li aria-hidden="true" class="w-6 h-px bg-line"></li><?php endif; ?>
    <?php endforeach; ?>
</ol>

<?php if ($step === 'course'): ?>
    <div>
        <?php if (!$courses): ?><?= component('ui/empty', ['title' => 'No courses yet', 'text' => 'Create a course and enroll students first.']) ?>
        <?php else: ?>
            <ul class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3"><?php foreach ($courses as $cid => $c): ?><li><a href="/attendance/take?course=<?= (int) $cid ?>" class="card flex items-center justify-between p-5 text-[13px] font-semibold hover:border-brand/50"><?= $e($c['title']) ?> <span class="text-muted">→</span></a></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </div>

<?php elseif ($step === 'session'): ?>
    <div class="grid grid-cols-1 xl:grid-cols-[420px_minmax(0,1fr)] gap-6 items-start">
        <section class="rounded-card border border-line bg-surface p-5 space-y-4">
            <h2 class="text-[13px] font-semibold">Start a class now</h2>
            <form action="/attendance/sessions" method="POST" class="space-y-3">
                <?php csrf(); ?>
                <input type="hidden" name="course_id" value="<?= (int) $course ?>">
                <div><label class="label" for="qs-topic">Topic <span class="font-normal text-muted">(optional)</span></label><input id="qs-topic" name="topic" maxlength="200" class="field" placeholder="Class on <?= $e(date('M j')) ?>"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label" for="qs-start">Started</label><input id="qs-start" type="datetime-local" name="starts_at" value="<?= $e(date('Y-m-d\TH:i')) ?>" class="field"></div>
                    <div><label class="label" for="qs-min">Length (minutes)</label><input id="qs-min" type="number" name="minutes" min="15" max="600" value="60" class="field"></div>
                </div>
                <button class="btn btn-primary">Create and open roster</button>
            </form>
        </section>
        <section class="space-y-2">
            <h2 class="text-[13px] font-semibold">Or pick a scheduled class · <?= $e($courses[$course]['title']) ?></h2>
            <div class="rounded-card border border-line bg-surface overflow-hidden">
                <?php if (!$sessions): ?><p class="px-5 py-6 text-[13px] text-muted">No scheduled classes in this course.</p>
                <?php else: ?>
                    <ul class="divide-y divide-line">
                        <?php foreach ($sessions as $s): ?>
                            <li><a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-subtle/60">
                                <span class="min-w-0"><span class="block text-[13px] font-semibold truncate"><?= $e($s['topic']) ?></span><span class="block text-xs text-muted"><?= $e(Dt::show($s['starts_at'])) ?></span></span>
                                <?= (int) $s['attendance_taken'] ? component('ui/chip', ['label' => 'Finalised', 'variant' => 'success']) : (strtotime($s['starts_at']) > time() ? '<span class="text-xs text-muted">Upcoming</span>' : component('ui/chip', ['label' => 'Pending', 'variant' => 'warning'])) ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php if (count($courses) > 1): ?><a href="/attendance/take?course=0" class="text-xs text-muted hover:text-ink">← Other course</a><?php endif; ?>
        </section>
    </div>

<?php else: $final = (int) $session['attendance_taken'] === 1; $cancelled = $session['status'] === 'cancelled'; ?>
    <?php if ($cancelled): ?><p class="rounded-card border border-line bg-danger/10 px-4 py-3 text-[13px]">This class was cancelled, so attendance cannot be taken.</p><?php endif; ?>
    <?php if ($final): ?><p class="rounded-card border border-line bg-success/10 px-4 py-3 text-[13px]">Finalised. You can still correct marks; every change is logged below.</p>
    <?php elseif ($marks): ?><p class="rounded-card border border-line bg-warning/10 px-4 py-3 text-[13px]">Draft saved. It does not count until you finalise.</p><?php endif; ?>

    <?php if (!$students): ?>
        <div class="rounded-card border border-line bg-surface"><?= component('ui/empty', ['title' => 'No students enrolled', 'text' => 'Enroll students from the course\'s People tab.']) ?></div>
    <?php else: ?>
        <form id="roster" action="/attendance/sessions/<?= (int) $session['id'] ?>" method="POST" class="space-y-3">
            <?php csrf(); ?>
            <div class="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-surface px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="sr-only" for="r-search">Find a student</label>
                    <input id="r-search" type="search" class="field h-8 py-0 text-[13px] w-48" placeholder="Find a student">
                    <button type="button" class="btn btn-ghost h-8" data-all="present">All present</button>
                    <button type="button" class="btn btn-ghost h-8" data-all="absent">All absent</button>
                </div>
                <p class="text-[13px] flex flex-wrap gap-3" aria-live="polite">
                    <?php foreach (ClassroomController::STATUSES as $k => $label): ?><span><span class="text-muted"><?= $label ?></span> <b class="tabular-nums" data-count="<?= $k ?>">0</b></span><?php endforeach; ?>
                </p>
            </div>
            <div class="rounded-card border border-line bg-surface overflow-hidden">
                <ul class="divide-y divide-line">
                    <?php foreach ($students as $st): $uid = (int) $st['id']; $cur = $marks[$uid] ?? 'present'; ?>
                        <li class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-2.5" data-student="<?= $e(mb_strtolower($st['name'] . ' ' . $st['email'])) ?>">
                            <span class="flex items-center gap-3 min-w-0">
                                <?= component('ui/avatar', ['name' => $st['name'], 'size' => 'sm']) ?>
                                <span class="min-w-0"><span class="block text-[13px] font-semibold truncate"><?= $e($st['name']) ?></span><span class="block text-xs text-muted truncate"><?= $e($st['email']) ?><?= isset($marks[$uid]) ? '' : ' · not marked yet' ?></span></span>
                            </span>
                            <fieldset class="flex rounded-control border border-line p-0.5 shrink-0" <?= $cancelled ? 'disabled' : '' ?>>
                                <legend class="sr-only">Attendance for <?= $e($st['name']) ?></legend>
                                <?php foreach (ClassroomController::STATUSES as $k => $label): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="status[<?= $uid ?>]" value="<?= $k ?>" class="peer sr-only" <?= $cur === $k ? 'checked' : '' ?>>
                                        <span class="inline-flex h-7 px-3 items-center rounded-[8px] text-xs font-semibold text-muted hover:text-ink peer-focus-visible:ring-2 peer-focus-visible:ring-brand/50 <?= $tones[$k] ?>"><?= $label ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if (!$cancelled): ?>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if ($final): ?>
                        <button name="action" value="finalize" class="btn btn-primary">Save corrections</button>
                    <?php else: ?>
                        <button name="action" value="finalize" class="btn btn-primary" data-confirm>Finalise attendance</button>
                        <button name="action" value="draft" class="btn btn-ghost">Save progress</button>
                    <?php endif; ?>
                    <a href="/attendance" class="btn btn-ghost">Back</a>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>

    <?php if ($log): ?>
        <section class="space-y-2">
            <h2 class="text-[13px] font-semibold">Change history</h2>
            <div class="rounded-card border border-line bg-surface overflow-hidden">
                <ul class="divide-y divide-line text-[13px]">
                    <?php foreach ($log as $l): ?>
                        <li class="px-5 py-2.5 flex flex-wrap justify-between gap-2">
                            <span><b><?= $e($l['name']) ?></b>: <?= $e(ClassroomController::STATUSES[$l['old_status']] ?? $l['old_status']) ?> → <?= $e(ClassroomController::STATUSES[$l['new_status']] ?? $l['new_status']) ?></span>
                            <span class="text-xs text-muted"><?= $e($l['by_name'] ?? 'Teacher') ?> · <?= $e(Dt::show($l['changed_at'], 'M j, g:i A')) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
    <script>
        (() => {
            const form = document.getElementById('roster');
            if (!form) return;
            const rows = [...form.querySelectorAll('[data-student]')];
            const count = () => {
                const c = { present: 0, absent: 0, late: 0, excused: 0 };
                form.querySelectorAll('input[type=radio]:checked').forEach((r) => c[r.value]++);
                Object.entries(c).forEach(([k, v]) => { form.querySelector(`[data-count="${k}"]`).textContent = v; });
                return c;
            };
            form.addEventListener('change', count);
            count();
            form.querySelectorAll('[data-all]').forEach((b) => b.addEventListener('click', () => {
                rows.filter((r) => !r.hidden).forEach((r) => { r.querySelector(`input[value="${b.dataset.all}"]`).checked = true; });
                count();
            }));
            document.getElementById('r-search').addEventListener('input', (e) => {
                const q = e.target.value.toLowerCase();
                rows.forEach((r) => { r.hidden = q && !r.dataset.student.includes(q); });
            });
            form.querySelector('[data-confirm]')?.addEventListener('click', (e) => {
                const c = count();
                if (!confirm(`Finalise attendance?\n\nPresent ${c.present} · Late ${c.late} · Absent ${c.absent} · Excused ${c.excused}\n\nYou can still correct it later; changes are logged.`)) e.preventDefault();
            });
        })();
    </script>
<?php endif; ?>
<?= component('ui/app-close') ?>
