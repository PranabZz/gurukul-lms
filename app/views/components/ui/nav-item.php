<?php
/**
 * Sidebar nav link. Props: href, label, icon, active (bool)
 */
$active = !empty($active);
?>
<a href="<?= htmlspecialchars((string) $href, ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>
   class="flex items-center gap-3 h-9 px-3 rounded-control text-[13px] transition-colors <?= $active ? 'bg-brand/10 text-brand font-semibold' : 'text-muted hover:text-ink hover:bg-subtle' ?>">
    <?= component('ui/icon', ['name' => $icon ?? '']) ?>
    <span><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
</a>
