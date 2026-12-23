<?php
/**
 * App sidebar. Props: section (a key from App\Services\Nav). Items depend on the signed-in user's role.
 */
use App\Services\Access;
use App\Services\Nav;
use App\Services\Notify;
$section = $section ?? '';
$navUser = \Sphp\Auth\Auth::user();
$main = Nav::items($navUser);
$account = Nav::account(Notify::unreadCount((int) ($navUser['id'] ?? 0)));
$chatBadge = Nav::badge(Nav::unreadChats($navUser));
$roleLabel = ['admin' => 'Admin', 'teacher' => 'Teacher', 'user' => 'Student'][Access::role($navUser)];
?>
<aside class="hidden lg:flex w-60 shrink-0 flex-col justify-between bg-surface border-r border-line px-3 py-5 sticky top-0 h-screen">
    <div class="space-y-7 min-h-0 overflow-y-auto">
        <a href="/" class="flex items-center gap-2 px-3">
            <img src="<?= asset('img/logo.svg') ?>" alt="" class="w-6 h-6">
            <span class="text-lg font-bold tracking-tight">Gurukul</span>
        </a>
        <nav class="space-y-6" aria-label="Main">
            <div class="space-y-0.5">
                <?php foreach ($main as $key => [$href, $label, $icon]): ?>
                    <?= component('ui/nav-item', [
                        'href' => $href,
                        'label' => $label,
                        'icon' => $icon,
                        'active' => $section === $key,
                        'badge' => $key === 'chats' ? $chatBadge : '',
                        'badgeKey' => $key === 'chats' ? 'chats' : '',
                    ]) ?>
                <?php endforeach; ?>
            </div>
            <div class="space-y-0.5">
                <p class="px-3 pb-1 text-[11px] font-semibold text-muted">Account</p>
                <?php foreach ($account as $key => [$href, $label, $icon]): ?>
                    <?= component('ui/nav-item', ['href' => $href, 'label' => $label, 'icon' => $icon, 'active' => $section === $key]) ?>
                <?php endforeach; ?>
            </div>
        </nav>
    </div>
    <div class="pt-4 border-t border-line space-y-1">
        <div class="flex items-center gap-2.5 px-3 py-1.5">
            <?= component('ui/avatar', ['name' => $navUser['name'] ?? '', 'size' => 'sm']) ?>
            <div class="min-w-0">
                <p class="text-[13px] font-semibold truncate"><?= htmlspecialchars((string) ($navUser['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-[11px] text-muted"><?= $roleLabel ?></p>
            </div>
        </div>
        <form action="/logout" method="POST" class="m-0">
            <?php csrf(); ?>
            <button type="submit" class="flex items-center gap-3 h-9 px-3 w-full rounded-control text-[13px] text-muted hover:text-danger hover:bg-subtle transition-colors cursor-pointer">
                <?= component('ui/icon', ['name' => 'logout']) ?> Log out
            </button>
        </form>
    </div>
</aside>
