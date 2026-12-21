<?php
/**
 * Inline SVG line chart (no JS library).
 * Props: labels (string[]), series ([['name' => , 'values' => int[], 'color' => hex, 'dashed' => bool]]), label (accessible name)
 * The first series gets a soft area fill. Optional: max (fixed axis top, e.g. 100), suffix ('%'), height.
 */
$labels = $labels ?? [];
$series = $series ?? [];
$n = count($labels);
$W = 720; $H = $height ?? 240; $padL = !empty($suffix) ? 46 : 36; $padR = 12; $padT = 12; $padB = 28;
$plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;

$axisMax = isset($max) ? (float) $max : 0.0;
$dataMax = 0;
foreach ($series as $s) { $dataMax = max($dataMax, ...($s['values'] ?: [0])); }
$step = $axisMax > 0 ? $axisMax / 4 : max(1, (int) ceil($dataMax / 4)); // 4 gridlines
$top = $step * 4;
$suffix = $suffix ?? '';
$gid = 'lc-' . substr(md5(json_encode([$labels, $series])), 0, 8);

$x = fn (int $i) => $padL + ($n > 1 ? $i * $plotW / ($n - 1) : $plotW / 2);
$y = fn (float $v) => $padT + $plotH - ($v / $top) * $plotH;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div>
    <div class="flex flex-wrap gap-4 mb-3">
        <?php foreach ($series as $s): ?>
            <span class="inline-flex items-center gap-2 text-xs text-muted">
                <span class="w-3 h-0.5 rounded-full" style="background: <?= $e($s['color']) ?>"></span><?= $e($s['name']) ?>
            </span>
        <?php endforeach; ?>
    </div>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="w-full h-auto" role="img" aria-label="<?= $e($label ?? 'Line chart') ?>">
        <?php for ($t = 0; $t <= 4; $t++): $gy = $y($t * $step); ?>
            <line x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= $gy ?>" y2="<?= $gy ?>" stroke="rgb(var(--line))" stroke-width="1"/>
            <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="11" fill="rgb(var(--muted))"><?= round($t * $step) . $suffix ?></text>
        <?php endfor; ?>

        <?php foreach ($labels as $i => $lbl): if ($n > 8 && ($n - 1 - $i) % 2 === 1) continue; // every other day, always ending on today ?>
            <text x="<?= $x($i) ?>" y="<?= $H - 8 ?>" text-anchor="<?= $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') ?>" font-size="11" fill="rgb(var(--muted))"><?= $e($lbl) ?></text>
        <?php endforeach; ?>

        <?php foreach ($series as $si => $s):
            $pts = [];
            foreach ($s['values'] as $i => $v) { $pts[] = round($x($i), 1) . ',' . round($y($v), 1); }
            if (!$pts) continue;
        ?>
            <?php if ($si === 0): ?>
                <defs><linearGradient id="<?= $gid ?>" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="<?= $e($s['color']) ?>" stop-opacity=".22"/><stop offset="1" stop-color="<?= $e($s['color']) ?>" stop-opacity="0"/></linearGradient></defs>
                <polygon points="<?= round($x(0), 1) ?>,<?= $y(0) ?> <?= implode(' ', $pts) ?> <?= round($x($n - 1), 1) ?>,<?= $y(0) ?>" fill="url(#<?= $gid ?>)"/>
            <?php endif; ?>
            <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="<?= $e($s['color']) ?>" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"<?= !empty($s['dashed']) ? ' stroke-dasharray="5 5"' : '' ?>/>
            <?php foreach ($s['values'] as $i => $v): ?>
                <circle cx="<?= round($x($i), 1) ?>" cy="<?= round($y($v), 1) ?>" r="3.5" fill="<?= $e($s['color']) ?>" stroke="rgb(var(--surface))" stroke-width="1.5"><title><?= $e($labels[$i] . ': ' . $v . $suffix . ' ' . strtolower($s['name'])) ?></title></circle>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </svg>
</div>
