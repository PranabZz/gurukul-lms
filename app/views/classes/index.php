@layout('app', ['title' => 'Classes'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$open = $editing || ($manage && !$upcoming && !$past && $courses);
$row = function (array $s, bool $isPast) use ($e, $manage) {
    $cancelled = $s['status'] === 'cancelled'; ?>
    <tr class="hover:bg-subtle/60 align-top">
        <td class="td whitespace-nowrap">
            <span class="block font-semibold"><?= $e(Dt::show($s['starts_at'], 'D, M j')) ?></span>
            <span class="text-xs text-muted"><?= $e(Dt::show($s['starts_at'], 'g:i A')) ?> – <?= $e(Dt::show($s['ends_at'], 'g:i A')) ?></span>
        </td>
        <td class="td">
            <span class="block font-semibold <?= $cancelled ? 'line-through text-muted' : '' ?>"><?= $e($s['topic']) ?></span>
            <span class="text-xs text-muted"><?= $e($s['course_title']) ?><?= $s['location'] ? ' · ' . $e($s['location']) : '' ?></span>
            <?php if ($s['description']): ?><p class="text-xs text-muted mt-1 max-w-lg"><?= nl2br($e($s['description'])) ?></p><?php endif; ?>
        </td>
        <td class="td">
            <?php if ($cancelled): ?><?= component('ui/chip', ['label' => 'Cancelled', 'variant' => 'danger']) ?>
            <?php elseif ($isPast && $manage): ?><?= component('ui/chip', (int) $s['attendance_taken'] ? ['label' => 'Attendance done', 'variant' => 'success'] : ['label' => 'Attendance pending', 'variant' => 'warning']) ?>
            <?php elseif (!$isPast && strtotime($s['starts_at']) <= time()): ?><?= component('ui/chip', ['label' => 'Now', 'variant' => 'brand']) ?><?php endif; ?>
        </td>
        <td class="td text-right whitespace-nowrap">
            <?php if (!$cancelled && $s['meeting_url'] && !$isPast): ?><a href="<?= $e($s['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary h-8">Join</a><?php endif; ?>
            <?php if ($manage && !$cancelled): ?>
                <?php if (strtotime($s['starts_at']) <= time() + 3600): ?><a href="/attendance/take?session=<?= (int) $s['id'] ?>" class="btn btn-ghost h-8">Attendance</a><?php endif; ?>
                <?php if (!$isPast): ?><a href="/classes?edit=<?= (int) $s['id'] ?>#form" class="btn btn-ghost h-8">Edit</a><?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
<?php };
ob_start(); if ($manage && $courses): ?><a href="#form" class="btn btn-primary" onclick="document.getElementById('form').open = true"><?= component('ui/icon', ['name' => 'plus']) ?> Schedule class</a><?php endif; $actions = ob_get_clean();
?>
<?= component('ui/app-open', ['section' => 'classes', 'title' => 'Classes', 'subtitle' => $manage ? 'Your schedule across all courses.' : 'Upcoming and past classes in your courses.', 'actions' => $actions]) ?>

<?php if ($manage && $courses): ?>
    <details id="form" class="rounded-card border border-line bg-surface" <?= $open ? 'open' : '' ?>>
        <summary class="px-5 h-12 flex items-center justify-between cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[13px] font-semibold"><?= $editing ? 'Edit class' : 'Schedule a class' ?> <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-4 h-4 text-muted']) ?></summary>
        <form action="<?= $editing ? '/classes/' . (int) $editing['id'] . '/update' : '/classes' ?>" method="POST" class="px-5 pb-5 space-y-4">
            <?php csrf(); ?>
            <?= component('ui/class-fields', $editing ? ['s' => $editing] : ['courses' => $courses, 'course' => $course]) ?>
            <div class="flex flex-wrap items-center gap-2">
                <button class="btn btn-primary"><?= $editing ? 'Save changes' : 'Schedule and notify students' ?></button>
                <?php if ($editing): ?><a href="/classes" class="btn btn-ghost">Cancel</a><?php endif; ?>
            </div>
        </form>
        <?php if ($editing && $editing['status'] !== 'cancelled'): ?>
            <form action="/classes/<?= (int) $editing['id'] ?>/cancel" method="POST" class="px-5 pb-5 -mt-2" onsubmit="return confirm('Cancel this class? Students will be notified.')"><?php csrf(); ?><button class="text-xs font-semibold text-danger hover:underline">Cancel this class</button></form>
        <?php endif; ?>
    </details>
<?php endif; ?>

<?= component('ui/filters', ['courses' => $courses, 'course' => $course, 'search' => false]) ?>

<?php foreach (['Upcoming' => [$upcoming, false], 'Past' => [$past, true]] as $label => [$list, $isPast]): ?>
    <section class="space-y-2">
        <h2 class="text-[13px] font-semibold"><?= $label ?> <span class="text-muted font-normal"><?= count($list) ?></span></h2>
        <div class="rounded-card border border-line bg-surface overflow-hidden">
            <?php if (!$list): ?>
                <?= component('ui/empty', ['title' => $isPast ? 'No past classes.' : 'No upcoming classes.', 'text' => !$isPast && $manage ? 'Schedule one and students are notified.' : '']) ?>
            <?php else: ?>
                <div class="overflow-x-auto"><table class="w-full text-[13px]"><tbody class="divide-y divide-line"><?php foreach ($list as $s) { $row($s, $isPast); } ?></tbody></table></div>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
<script>
    document.querySelectorAll('[data-start]').forEach((s) => s.addEventListener('change', () => {
        const end = s.form.querySelector('[data-end]');
        if (!s.value) return;
        const d = new Date(s.value); d.setHours(d.getHours() + 1);
        const pad = (n) => String(n).padStart(2, '0');
        if (!end.value || end.value <= s.value) end.value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }));
</script>
<?= component('ui/app-close') ?>
