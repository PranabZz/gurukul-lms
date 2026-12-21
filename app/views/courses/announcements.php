@layout('app', ['title' => 'Announcements · ' . ($course['title'] ?? 'Course')])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cid = (int) $course['id'];
?>
<?= component('ui/app-open', ['section' => 'courses', 'title' => $course['title'], 'subtitle' => 'Announcements', 'crumbs' => ['Courses' => '/courses', $course['title'] => "/courses/{$cid}", 'Announcements' => null]]) ?>
<?= component('ui/course-tabs', ['course' => $course, 'active' => 'announcements']) ?>


<div class="grid grid-cols-1 <?= $manage ? 'xl:grid-cols-[minmax(0,1fr)_400px]' : '' ?> gap-6 items-start">
<div class="space-y-3 min-w-0 <?= $manage ? 'order-2 xl:order-1' : '' ?>">
    <?php if (!$announcements): ?><p class="card p-8 text-center text-[13px] text-muted">No announcements yet.</p><?php endif; ?>
    <?php foreach ($announcements as $an): ?>
        <article class="card p-6 space-y-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold"><?= $e($an['title']) ?></h3>
                    <p class="text-xs text-muted"><?= $e($an['author'] ?? '') ?> · <?= $e(Dt::show($an['created_at'])) ?></p>
                </div>
                <?php if ($manage): ?>
                    <form action="/courses/<?= $cid ?>/announcements/<?= (int) $an['id'] ?>/delete" method="POST" onsubmit="return confirm('Remove this announcement?')">
                        <?php csrf(); ?><button class="w-8 h-8 inline-flex items-center justify-center rounded-control text-muted hover:text-danger hover:bg-danger/10" aria-label="Remove announcement"><?= component('ui/icon', ['name' => 'x']) ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <p class="text-[13px] leading-relaxed whitespace-pre-line"><?= $e($an['body']) ?></p>
        </article>
    <?php endforeach; ?>
</div>
<?php if ($manage): ?>
    <form action="/courses/<?= $cid ?>/announcements" method="POST" class="card p-6 space-y-4 xl:sticky xl:top-6 order-1 xl:order-2">
        <?php csrf(); ?>
        <h2 class="text-base font-semibold">Post an announcement</h2>
        <div><label class="label" for="an-title">Title</label><input id="an-title" name="title" required maxlength="200" class="field"></div>
        <div><label class="label" for="an-body">Message</label><textarea id="an-body" name="body" rows="4" required class="field h-auto py-2.5"></textarea></div>
        <button class="btn btn-primary">Post and notify students</button>
    </form>
<?php endif; ?>
</div>
<?= component('ui/app-close') ?>
