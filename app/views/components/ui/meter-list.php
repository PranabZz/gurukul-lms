<?php
/**
 * Meter list: one ratio per row against its own whole. Props: rows ([[label, value, max, figure, tone?]]) tone: warning|null.
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<ul class="space-y-3">
    <?php foreach ($rows ?? [] as $r): [$lbl, $v, $mx, $fig] = $r; $pct = $mx > 0 ? max(0, min(100, $v / $mx * 100)) : 0; $warn = ($r[4] ?? null) === 'warning'; ?>
        <li class="grid grid-cols-[minmax(0,9rem)_1fr_auto] items-center gap-3 text-[13px]">
            <span class="truncate text-muted"><?= $e($lbl) ?></span>
            <span class="h-2 rounded-full bg-subtle overflow-hidden" role="meter" aria-valuenow="<?= round($pct) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= $e($lbl) ?>">
                <span class="block h-full rounded-full <?= $warn ? 'bg-warning' : 'bg-brand' ?>" style="width: <?= round($pct, 1) ?>%"></span>
            </span>
            <span class="font-semibold tabular-nums text-right <?= $warn ? 'text-[#b7791f] dark:text-warning' : '' ?>"><?= $e($fig) ?></span>
        </li>
    <?php endforeach; ?>
</ul>
