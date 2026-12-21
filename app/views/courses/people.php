@layout('app', ['title' => 'People · ' . ($course['title'] ?? 'Course')])
<?php
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cid = (int) $course['id'];
?>
<?= component('ui/app-open', ['section' => 'courses', 'title' => $course['title'], 'subtitle' => 'People', 'crumbs' => ['Courses' => '/courses', $course['title'] => "/courses/{$cid}", 'People' => null]]) ?>
<?= component('ui/course-tabs', ['course' => $course, 'active' => 'people']) ?>

<div class="grid grid-cols-1 xl:grid-cols-[320px_minmax(0,1fr)] gap-6 items-start">
<section class="card p-6 space-y-3">
    <h2 class="text-base font-semibold">Teacher</h2>
    <?php if ($teacher): ?>
        <div class="flex items-center gap-3">
            <?= component('ui/avatar', ['name' => $teacher['name']]) ?>
            <div><p class="font-semibold text-[13px]"><?= $e($teacher['name']) ?></p><p class="text-xs text-muted"><?= $e($teacher['email']) ?></p></div>
        </div>
    <?php else: ?>
        <p class="text-[13px] text-muted">No teacher assigned yet.</p>
    <?php endif; ?>
</section>
<section class="card p-6 space-y-3">
    <div class="flex items-center justify-between">
        <h2 class="text-base font-semibold">Students (<?= count($students) ?>)</h2>
        <?php if ($manage): ?><a href="/courses/<?= $cid ?>#students" class="text-[13px] text-brand font-semibold">Manage enrollment</a><?php endif; ?>
    </div>
    <?php if (!$students): ?><p class="text-[13px] text-muted">No students enrolled yet.</p><?php endif; ?>
    <ul class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-2">
        <?php foreach ($students as $st): ?>
            <li class="rounded-control border border-line px-3 py-2.5 flex items-center gap-3 min-w-0">
                <?= component('ui/avatar', ['name' => $st['name'], 'size' => 'sm']) ?>
                <span class="min-w-0"><span class="block text-[13px] font-semibold truncate"><?= $e($st['name']) ?></span><?php if ($manage): ?><span class="block text-xs text-muted truncate"><?= $e($st['email']) ?></span><?php endif; ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
</div>
<?= component('ui/app-close') ?>
