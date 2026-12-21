<?php
/**
 * Solid status chip; same colors in light and dark.
 * Props: label, variant (brand|success|warning|danger|neutral)
 */
$variants = [
    'brand' => 'bg-brand text-white',
    'success' => 'bg-success text-white',
    'warning' => 'bg-warning text-[#1f1400]',
    'danger' => 'bg-danger text-white',
    'neutral' => 'bg-subtle text-ink',
];
?>
<span class="inline-flex items-center h-6 px-2.5 rounded-full text-[11px] font-semibold whitespace-nowrap <?= $variants[$variant ?? 'neutral'] ?? $variants['neutral'] ?>"><?= htmlspecialchars((string) ($label ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
