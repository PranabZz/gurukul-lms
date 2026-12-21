@layout('app', ['title' => 'Notifications'])
<?php
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$unread = count(array_filter($items, fn ($n) => !(int) $n['is_read']));
ob_start(); ?>
<?php if ($unread): ?><form action="/notifications/read-all" method="POST"><?php csrf(); ?><button class="btn btn-ghost">Mark all as read</button></form><?php endif; ?>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'notifications', 'title' => 'Notifications', 'subtitle' => $unread ? $unread . ' unread' : 'You are all caught up', 'actions' => $actions]) ?>
<section class="card overflow-hidden">
    <?php if (!$items): ?><p class="p-8 text-center text-[13px] text-muted">Nothing yet. Course updates, grades and new work will show up here.</p><?php endif; ?>
    <ul class="divide-y divide-line">
        <?php foreach ($items as $n): $new = !(int) $n['is_read']; ?>
            <li>
                <a href="/notifications/<?= (int) $n['id'] ?>" class="flex items-start gap-3 px-5 py-4 hover:bg-subtle/60 <?= $new ? '' : 'text-muted' ?>">
                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 <?= $new ? 'bg-brand' : 'bg-transparent' ?>" aria-hidden="true"></span>
                    <span class="min-w-0">
                        <span class="block text-[13px] <?= $new ? 'font-semibold' : '' ?>"><?= $e($n['message']) ?><?= $new ? '<span class="sr-only"> (unread)</span>' : '' ?></span>
                        <span class="block text-xs text-muted mt-0.5"><?= $e(Dt::show($n['created_at'])) ?></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?= component('ui/app-close') ?>
