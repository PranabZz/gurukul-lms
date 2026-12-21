<?php
/**
 * Thin segmented bar + legend with figures (part-to-whole). Props: parts ([[label, value, color]]), label.
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$parts = array_values(array_filter($parts ?? [], fn ($p) => $p[1] > 0));
$total = array_sum(array_column($parts, 1));
?>
<div class="space-y-2.5">
    <div class="flex h-3 gap-[2px] rounded-full overflow-hidden bg-subtle" role="img" aria-label="<?= $e(($label ?? 'Split') . ': ' . implode(', ', array_map(fn ($p) => $p[0] . ' ' . $p[1], $parts))) ?>">
        <?php foreach ($parts as [$lbl, $v, $c]): ?><span style="width: <?= $total ? round($v / $total * 100, 2) : 0 ?>%; background: <?= $e($c) ?>" title="<?= $e($lbl . ': ' . $v) ?>"></span><?php endforeach; ?>
    </div>
    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs">
        <?php foreach ($parts as [$lbl, $v, $c]): ?>
            <li class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm" style="background: <?= $e($c) ?>"></span><span class="text-muted"><?= $e($lbl) ?></span><span class="font-semibold tabular-nums"><?= (int) $v ?></span></li>
        <?php endforeach; ?>
    </ul>
</div>
