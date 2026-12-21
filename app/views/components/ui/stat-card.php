<?php
/**
 * KPI card. Props: label, value, suffix, chip, chipVariant, caption
 */
?>
<div class="card p-5 flex flex-col gap-4">
    <p class="text-[13px] font-medium text-ink"><?= htmlspecialchars((string) ($label ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <div class="flex items-end justify-between gap-3">
        <p class="text-[32px] leading-none font-semibold tracking-tight text-ink tabular-nums">
            <?= htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8') ?><?php if (!empty($suffix)): ?><span class="text-base font-medium text-muted ml-1"><?= htmlspecialchars((string) $suffix, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
        </p>
        <?php if (!empty($chip)): ?>
            <?= component('ui/chip', ['label' => $chip, 'variant' => $chipVariant ?? 'neutral']) ?>
        <?php endif; ?>
    </div>
    <?php if (!empty($caption)): ?>
        <p class="text-xs text-muted"><?= htmlspecialchars((string) $caption, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
</div>
