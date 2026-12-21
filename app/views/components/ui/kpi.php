<?php
/**
 * Compact stat tile. Props: label, value, suffix, href, tone (warning|danger|success), spark (number[] for a trend line), note.
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tones = ['warning' => 'text-[#b7791f] dark:text-warning', 'danger' => 'text-danger', 'success' => 'text-success'];
$tag = !empty($href) ? 'a' : 'div';
$spark = array_values($spark ?? []);
?>
<<?= $tag ?> <?= $tag === 'a' ? 'href="' . $e($href) . '"' : '' ?> class="card p-4 flex items-end justify-between gap-3 min-w-0 <?= $tag === 'a' ? 'hover:border-brand/50 transition-colors' : '' ?>">
    <div class="min-w-0">
        <p class="text-xs text-muted truncate"><?= $e($label ?? '') ?></p>
        <p class="mt-1.5 text-[28px] leading-none font-semibold tracking-tight tabular-nums <?= $tones[$tone ?? ''] ?? '' ?>"><?= $e($value ?? '') ?><?php if (!empty($suffix)): ?><span class="text-sm font-medium text-muted ml-0.5"><?= $e($suffix) ?></span><?php endif; ?></p>
        <?php if (!empty($note)): ?><p class="text-[11px] text-muted mt-1 truncate"><?= $e($note) ?></p><?php endif; ?>
    </div>
    <?php if (count($spark) > 1): $mx = max(1, ...$spark); $mn = min(0, ...$spark); $w = 84; $h = 32; $pts = []; foreach ($spark as $i => $v) { $pts[] = round($i * $w / (count($spark) - 1), 1) . ',' . round($h - 2 - ($v - $mn) / ($mx - $mn ?: 1) * ($h - 4), 1); } ?>
        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" class="w-20 h-8 shrink-0" aria-hidden="true"><polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#7047eb" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/><circle cx="<?= explode(',', end($pts))[0] ?>" cy="<?= explode(',', end($pts))[1] ?>" r="2.5" fill="#7047eb"/></svg>
    <?php endif; ?>
</<?= $tag ?>>
