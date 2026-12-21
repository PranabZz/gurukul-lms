<?php
/**
 * Column chart, one hue (magnitude). Inline SVG, native tooltips.
 * Props: items ([[label, value, tooltip?]]), max (axis top, default from data), suffix ('%'), label (accessible name),
 *        highlight (index drawn in brand; others lighter) or null for all brand, height, width (viewBox; use ~1100 for full-width cards).
 */
$items = array_values($items ?? []);
$n = count($items);
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$suffix = $suffix ?? '';
$top = (float) ($max ?? 0) ?: max(1, ...array_map(fn ($i) => (float) $i[1], $items ?: [[0, 1]]));
$W = (int) ($width ?? 560); $H = $height ?? 180; $padL = $suffix !== '' ? 42 : 30; $padB = 22; $padT = 16;
$plotW = $W - $padL; $plotH = $H - $padB - $padT;
$slot = $n ? $plotW / $n : $plotW;
$bw = min(36, $slot * .62);
$hl = $highlight ?? null;
?>
<?php if (!$n): ?>
    <p class="text-[13px] text-muted py-10 text-center">No data yet</p>
<?php else: ?>
<svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="w-full h-auto" role="img" aria-label="<?= $e($label ?? 'Column chart') ?>">
    <?php foreach ([0, .5, 1] as $t): $gy = $padT + $plotH * (1 - $t); ?>
        <line x1="<?= $padL ?>" x2="<?= $W ?>" y1="<?= $gy ?>" y2="<?= $gy ?>" stroke="rgb(var(--line))" stroke-width="1" <?= $t ? 'stroke-dasharray="2 4"' : '' ?>/>
        <text x="<?= $padL - 6 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="11" fill="rgb(var(--muted))"><?= $e(round($top * $t) . $suffix) ?></text>
    <?php endforeach; ?>
    <?php foreach ($items as $i => $it):
        [$lbl, $v] = $it;
        $h = max(0, min(1, (float) $v / $top)) * $plotH;
        $x = $padL + $slot * $i + ($slot - $bw) / 2;
        $y = $padT + $plotH - $h;
        $r = min(4, $h, $bw / 2);
        $fill = $hl === null || $hl === $i ? '#7047eb' : 'rgb(112 71 235 / .35)';
    ?>
        <g>
            <title><?= $e($it[2] ?? ($lbl . ': ' . $v . $suffix)) ?></title>
            <rect x="<?= $x - 4 ?>" y="<?= $padT ?>" width="<?= $bw + 8 ?>" height="<?= $plotH ?>" fill="transparent"/>
            <?php if ($h > 0): ?><path d="M<?= $x ?>,<?= $y + $h ?> V<?= $y + $r ?> Q<?= $x ?>,<?= $y ?> <?= $x + $r ?>,<?= $y ?> H<?= $x + $bw - $r ?> Q<?= $x + $bw ?>,<?= $y ?> <?= $x + $bw ?>,<?= $y + $r ?> V<?= $y + $h ?> Z" fill="<?= $fill ?>"/><?php endif; ?>
            <?php if ($n <= 10): ?><text x="<?= $x + $bw / 2 ?>" y="<?= $y - 5 ?>" text-anchor="middle" font-size="11" font-weight="600" fill="rgb(var(--ink))"><?= $e($v . $suffix) ?></text><?php endif; ?>
            <text x="<?= $x + $bw / 2 ?>" y="<?= $H - 6 ?>" text-anchor="middle" font-size="11" fill="rgb(var(--muted))"><?= $e(mb_strimwidth((string) $lbl, 0, $n > 8 ? 6 : 12, '…')) ?></text>
        </g>
    <?php endforeach; ?>
</svg>
<?php endif; ?>
