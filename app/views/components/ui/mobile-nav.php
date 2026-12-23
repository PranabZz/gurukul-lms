<?php
/** Horizontal nav for small screens. Props: section. Same items as the sidebar. */
$section = $section ?? '';
$navUser = \Sphp\Auth\Auth::user();
$items = \App\Services\Nav::items($navUser) + \App\Services\Nav::account(0);
$chatBadge = \App\Services\Nav::badge(\App\Services\Nav::unreadChats($navUser));
?>
<nav class="lg:hidden flex gap-1.5 px-5 sm:px-8 pt-4 overflow-x-auto" aria-label="Main">
    <?php foreach ($items as $key => [$href, $label]): ?>
        <a href="<?= $href ?>"<?= $section === $key ? ' aria-current="page"' : '' ?> class="h-8 px-3 shrink-0 inline-flex items-center gap-1.5 rounded-full text-xs font-medium <?= $section === $key ? 'bg-brand text-white' : 'bg-surface border border-line text-muted' ?>">
            <span><?= $label ?></span>
            <?php if ($key === 'chats'): ?>
                <span data-nav-badge="chats" class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold leading-none <?= $section === $key ? 'bg-white/25 text-white' : 'bg-brand text-white' ?><?= $chatBadge === '' ? ' hidden' : '' ?>"><?= htmlspecialchars($chatBadge, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
