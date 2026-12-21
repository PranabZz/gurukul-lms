<?php
/**
 * Reusable Docs Page Header Component
 *
 * Props:
 *   - string $eyebrow
 *   - string $title
 *   - string $summary
 */
$eyebrow = $eyebrow ?? '';
$title = $title ?? '';
$summary = $summary ?? '';
?>
<header class="mb-10">
    <?php if ($eyebrow !== ''): ?>
        <p class="text-[11px] font-semibold text-muted mb-3">
            <?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>
    <h1 class="text-3xl sm:text-[38px] font-semibold tracking-tight text-ink leading-tight">
        <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <?php if ($summary !== ''): ?>
        <p class="mt-4 text-[16px] leading-7 text-muted">
            <?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>
</header>
