<?php
/**
 * Reusable ⌘K Search Modal Component
 *
 * Props:
 *   - array $searchIndex From Curriculum::searchIndex()
 */
$searchIndex = $searchIndex ?? [];
?>
<div
    id="docs-search-modal"
    class="hidden fixed inset-0 z-50 flex items-start justify-center pt-[12vh] px-4 bg-black/75 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-label="Search documentation"
>
    <div class="w-full max-w-xl rounded-xl border border-line bg-surface shadow-2xl overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3.5 border-b border-line">
            <svg class="w-4 h-4 text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
            </svg>
            <input
                id="docs-search-input"
                type="text"
                placeholder="Search workshop lessons and topics..."
                class="w-full bg-transparent text-sm text-ink placeholder-muted focus:outline-none"
                autocomplete="off"
            >
            <kbd class="text-[11px] font-mono text-muted border border-line rounded px-1.5 py-0.5">ESC</kbd>
        </div>
        <div id="docs-search-results" class="max-h-80 overflow-y-auto p-2 space-y-1"></div>
    </div>
</div>
<script>
    window.__DOCS_SEARCH_INDEX__ = <?= json_encode($searchIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
