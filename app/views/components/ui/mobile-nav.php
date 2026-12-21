<?php
/** Horizontal nav for small screens. Props: section. Same items as the sidebar. */
$section = $section ?? '';
$navUser = \Sphp\Auth\Auth::user();
$items = \App\Services\Nav::items($navUser) + \App\Services\Nav::account(0);
?>
<nav class="lg:hidden flex gap-1.5 px-5 sm:px-8 pt-4 overflow-x-auto" aria-label="Main">
    <?php foreach ($items as $key => [$href, $label]): ?>
        <a href="<?= $href ?>"<?= $section === $key ? ' aria-current="page"' : '' ?> class="h-8 px-3 shrink-0 inline-flex items-center rounded-full text-xs font-medium <?= $section === $key ? 'bg-brand text-white' : 'bg-surface border border-line text-muted' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
