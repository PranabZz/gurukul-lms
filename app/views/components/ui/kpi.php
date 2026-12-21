<?php
/**
 * Interactive KPI stat tile with optional icon badge, delta pill, and hover-scrubbing Chart.js sparkline.
 * Props: label, value, suffix, href, tone (warning|danger|success), spark (number[]), sparkLabels (string[]),
 *        sparkColor, note, icon, badge, badgeTone (success|warning|danger|brand|neutral).
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tones = [
    'warning' => 'text-[#b7791f] dark:text-warning',
    'danger' => 'text-danger',
    'success' => 'text-success dark:text-[#4ade80]',
];
$badgeTones = [
    'success' => 'bg-success/10 text-success dark:text-[#4ade80]',
    'warning' => 'bg-warning/15 text-[#b7791f] dark:text-warning',
    'danger' => 'bg-danger/10 text-danger',
    'brand' => 'bg-brand/10 text-brand',
    'neutral' => 'bg-subtle text-muted',
];
$tag = !empty($href) ? 'a' : 'div';
$spark = array_values($spark ?? []);
$sparkLabels = array_values($sparkLabels ?? []);
$sparkPayload = count($spark) > 1 ? json_encode([
    'values' => array_map('floatval', $spark),
    'labels' => $sparkLabels,
    'color' => $sparkColor ?? '#7047eb',
    'suffix' => $suffix ?? '',
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : null;
?>
<<?= $tag ?> <?= $tag === 'a' ? 'href="' . $e($href) . '"' : '' ?> data-kpi-card class="group relative card p-4 sm:p-5 flex flex-col justify-between gap-3 min-w-0 <?= $tag === 'a' ? 'hover:border-brand/60 hover:-translate-y-0.5 transition-all' : '' ?>">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-muted truncate"><?= $e($label ?? '') ?></span>
        <?php if (!empty($icon)): ?>
            <span class="w-8 h-8 rounded-control bg-subtle text-muted group-hover:text-brand group-hover:bg-brand/10 inline-flex items-center justify-center transition-colors shrink-0">
                <?= component('ui/icon', ['name' => $icon, 'class' => 'w-4 h-4']) ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="flex items-end justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-baseline gap-2 flex-wrap">
                <p class="text-[28px] leading-none font-semibold tracking-tight tabular-nums <?= $tones[$tone ?? ''] ?? '' ?>"><?= $e($value ?? '') ?><?php if (!empty($suffix)): ?><span class="text-sm font-medium text-muted ml-0.5"><?= $e($suffix) ?></span><?php endif; ?></p>
                <?php if (!empty($badge)): ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums <?= $badgeTones[$badgeTone ?? 'neutral'] ?? $badgeTones['neutral'] ?>"><?= $e($badge) ?></span>
                <?php endif; ?>
            </div>
            <?php if (!empty($note)): ?>
                <p class="text-[11px] text-muted mt-1.5 truncate"><?= $e($note) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($sparkPayload !== null): ?>
            <div class="relative w-24 h-10 shrink-0">
                <canvas data-kpi-spark="<?= $e($sparkPayload) ?>" aria-hidden="true"></canvas>
                <span data-kpi-hover-readout class="pointer-events-none opacity-0 transition-opacity absolute -top-6 right-0 whitespace-nowrap rounded-md bg-ink text-surface text-[10px] font-semibold px-1.5 py-0.5 shadow-sm tabular-nums"></span>
            </div>
        <?php endif; ?>
    </div>
</<?= $tag ?>>
