<?php
/**
 * Reusable Docs Callout Component
 *
 * Props:
 *   - string $variant 'note'|'tip'|'warning'
 *   - string $title
 *   - string $text
 */
$variant = $variant ?? 'note';
$title = $title ?? 'Note';
$text = $text ?? '';

$accentClass = match ($variant) {
    'tip' => 'border-l-brand bg-brand/5',
    'warning' => 'border-l-warning bg-warning/10',
    default => 'border-l-muted bg-subtle',
};
?>
<div class="my-6 rounded-r-lg border border-line border-l-2 <?= $accentClass ?> px-5 py-4">
    <p class="text-xs font-semibold text-ink mb-1.5">
        <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
    </p>
    <p class="text-[14.5px] leading-relaxed text-ink">
        <?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?>
    </p>
</div>
