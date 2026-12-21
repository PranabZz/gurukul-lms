<?php
/**
 * Reusable Docs Code Block Component with Copy Button
 *
 * Props:
 *   - string $code
 *   - string $lang
 *   - string $filename
 */
$code = $code ?? '';
$lang = $lang ?? '';
$filename = $filename ?? '';
?>
<div class="my-5 rounded-lg border border-zinc-800/90 bg-[#111113] overflow-hidden">
    <div class="flex items-center justify-between px-4 py-2 border-b border-zinc-800/80 bg-[#141417] text-xs text-zinc-400">
        <span class="font-mono text-[12px] text-zinc-400">
            <?= htmlspecialchars($filename !== '' ? $filename : ($lang !== '' ? $lang : 'code'), ENT_QUOTES, 'UTF-8') ?>
        </span>
        <button
            type="button"
            data-copy-code
            class="inline-flex items-center gap-1.5 text-[11px] text-zinc-400 hover:text-white transition-colors"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"></path>
            </svg>
            <span data-copy-code-label>Copy</span>
        </button>
    </div>
    <pre class="p-4 overflow-x-auto text-[13px] leading-relaxed font-mono text-zinc-200"><code class="<?= $lang !== '' ? 'language-' . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') : '' ?>"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></code></pre>
</div>
