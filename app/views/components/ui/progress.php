<?php
/**
 * Progress bar. Props: value (0-100), label (accessible name)
 */
$value = max(0, min(100, (int) ($value ?? 0)));
?>
<div class="h-1.5 w-full rounded-full bg-subtle overflow-hidden" role="progressbar" aria-valuenow="<?= $value ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= htmlspecialchars((string) ($label ?? 'Progress'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="h-full rounded-full bg-brand" style="width: <?= $value ?>%"></div>
</div>
