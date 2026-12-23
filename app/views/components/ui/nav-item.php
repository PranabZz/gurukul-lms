<?php
/**
 * Sidebar nav link. Props: href, label, icon, active (bool), badge (string), badgeKey (string)
 */
$active = !empty($active);
$badge = (string) ($badge ?? '');
$badgeKey = (string) ($badgeKey ?? '');
?>
<a href="<?= htmlspecialchars((string) $href, ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>
   class="flex items-center gap-3 h-9 px-3 rounded-control text-[13px] transition-colors <?= $active ? 'bg-brand/10 text-brand font-semibold' : 'text-muted hover:text-ink hover:bg-subtle' ?>">
    <?= component('ui/icon', ['name' => $icon ?? '']) ?>
    <span class="truncate"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
    <?php if ($badge !== '' || $badgeKey !== ''): ?>
        <span<?= $badgeKey !== '' ? ' data-nav-badge="' . htmlspecialchars($badgeKey, ENT_QUOTES, 'UTF-8') . '"' : '' ?> class="ml-auto px-1.5 py-0.5 rounded-full bg-brand text-white text-[10px] font-semibold leading-none shrink-0<?= $badge === '' ? ' hidden' : '' ?>"><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
</a>
