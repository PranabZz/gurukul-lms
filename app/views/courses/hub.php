@layout('app', ['title' => ($course['title'] ?? 'Course')])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cid = (int) $course['id'];
ob_start(); ?>
<a href="/learn/<?= rawurlencode($course['slug']) ?>" class="btn btn-primary"><?= component('ui/icon', ['name' => 'play']) ?> Continue learning</a>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'courses', 'title' => $course['title'], 'subtitle' => $course['description'] ?? '', 'crumbs' => ['Courses' => '/courses', $course['title'] => null], 'actions' => $actions]) ?>
<?= component('ui/course-tabs', ['course' => $course, 'active' => 'overview']) ?>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <?= component('ui/stat-card', ['label' => 'Your progress', 'value' => $progress, 'suffix' => '%', 'caption' => $done . ' of ' . $lessons . ' lessons done']) ?>
    <section class="card p-5 sm:col-span-2">
        <p class="text-[13px] text-muted">Next class</p>
        <?php if ($nextClass): ?>
            <p class="text-lg font-semibold mt-1"><?= $e($nextClass['topic']) ?></p>
            <p class="text-[13px] text-muted"><?= $e(Dt::show($nextClass['starts_at'])) ?><?= $nextClass['location'] ? ' · ' . $e($nextClass['location']) : '' ?></p>
            <?php if ($nextClass['meeting_url']): ?><a href="<?= $e($nextClass['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost mt-3">Join online</a><?php endif; ?>
        <?php else: ?>
            <p class="text-[13px] mt-2">No class scheduled.</p>
        <?php endif; ?>
    </section>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <section class="card p-6 space-y-3">
        <div class="flex items-center justify-between"><h2 class="text-base font-semibold">Due soon</h2><a href="/assignments?course=<?= $cid ?>" class="text-[13px] text-brand font-semibold">All assignments</a></div>
        <?php if (!$dueSoon): ?><p class="text-[13px] text-muted">Nothing due.</p><?php endif; ?>
        <ul class="divide-y divide-line">
            <?php foreach ($dueSoon as $a): ?>
                <li class="py-2.5 flex items-center justify-between gap-3 text-[13px]">
                    <a href="/assignments/<?= (int) $a['id'] ?>" class="font-semibold hover:text-brand"><?= $e($a['title']) ?></a>
                    <span class="text-muted whitespace-nowrap"><?= $e(Dt::show($a['due_at'], 'M j, g:i A')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="card p-6 space-y-3">
        <div class="flex items-center justify-between"><h2 class="text-base font-semibold">Announcements</h2><a href="/courses/<?= $cid ?>/announcements" class="text-[13px] text-brand font-semibold">See all</a></div>
        <?php if (!$announcements): ?><p class="text-[13px] text-muted">No announcements yet.</p><?php endif; ?>
        <?php foreach ($announcements as $an): ?>
            <article class="rounded-control bg-subtle p-4">
                <p class="font-semibold text-[13px]"><?= $e($an['title']) ?></p>
                <p class="text-[13px] mt-1 line-clamp-3 whitespace-pre-line"><?= $e($an['body']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>
</div>
<?= component('ui/app-close') ?>
