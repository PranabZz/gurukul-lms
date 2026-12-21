<?php
/**
 * Reusable Rough.js Hand-Drawn Architecture Diagram Component
 *
 * Props:
 *   - string $diagram  Preset diagram ID: 'mvc-lifecycle'|'eloquent-erd'|'filament-ai-stack'|'atomic-checkout'
 *   - string $caption  Optional caption displayed below the sketch
 */
$diagram = $diagram ?? 'mvc-lifecycle';
$caption = $caption ?? '';
$uid = 'rough-' . preg_replace('/[^a-z0-9_-]/i', '', $diagram) . '-' . substr(md5($diagram . $caption), 0, 6);
?>
<figure class="my-7 rounded-xl border border-zinc-800/90 bg-[#0e0e11] p-4 sm:p-5 overflow-hidden">
    <div class="flex items-center justify-between mb-3 text-[11px] text-zinc-500">
        <span class="font-mono">Rough.js Architecture Sketch</span>
        <span class="font-mono text-[#a48bff]"><?= htmlspecialchars($diagram, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="w-full overflow-x-auto">
        <svg
            id="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>"
            data-rough-diagram="<?= htmlspecialchars($diagram, ENT_QUOTES, 'UTF-8') ?>"
            viewBox="0 0 700 210"
            class="w-full min-w-[540px] h-auto block"
            role="img"
            aria-label="<?= htmlspecialchars($caption !== '' ? $caption : $diagram, ENT_QUOTES, 'UTF-8') ?>"
        ></svg>
    </div>
    <?php if ($caption !== ''): ?>
        <figcaption class="mt-3 text-xs text-zinc-400 text-center">
            <?= htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') ?>
        </figcaption>
    <?php endif; ?>
</figure>
