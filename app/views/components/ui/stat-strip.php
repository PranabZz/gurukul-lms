<?php
/**
 * Compact row of numbers in one bordered strip (not separate cards).
 * Props: items: list of [label, value, hint?, tone?] where tone is warning|danger|success|null.
 */
$tones = ['warning' => 'text-[#b7791f] dark:text-warning', 'danger' => 'text-danger', 'success' => 'text-success'];
?>
<dl class="grid grid-cols-2 sm:grid-cols-3 <?= count($items) >= 6 ? 'xl:grid-cols-6' : (count($items) === 5 ? 'xl:grid-cols-5' : 'xl:grid-cols-4') ?> rounded-card border border-line bg-surface divide-x divide-y sm:divide-y-0 divide-line overflow-hidden">
    <?php foreach ($items as $it): [$label, $value] = $it; $hint = $it[2] ?? ''; $tone = $tones[$it[3] ?? ''] ?? ''; ?>
        <div class="px-4 py-3.5 min-w-0">
            <dt class="text-xs text-muted truncate"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums <?= $tone ?>"><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></dd>
            <?php if ($hint !== ''): ?><dd class="text-[11px] text-muted truncate"><?= htmlspecialchars((string) $hint, ENT_QUOTES, 'UTF-8') ?></dd><?php endif; ?>
        </div>
    <?php endforeach; ?>
</dl>
