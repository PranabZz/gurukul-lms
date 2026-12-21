<?php
/**
 * Reusable Docs Left Sidebar Component
 *
 * Props:
 *   - array  $weeks        All curriculum weeks from Curriculum::weeks()
 *   - string $activeWeekId Current week ID (e.g. 'week-1')
 *   - string $activeSlug   Current page slug
 */
$weeks = $weeks ?? [];
$activeWeekId = $activeWeekId ?? '';
$activeSlug = $activeSlug ?? '';
?>
<aside
    id="docs-sidebar"
    class="fixed inset-y-0 left-0 z-40 w-[268px] bg-canvas border-r border-line flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200"
>
    <!-- Search Trigger -->
    <div class="px-5 pt-5 pb-4 border-b border-line flex items-center gap-2">
        <button
            type="button"
            data-open-search
            class="flex-1 flex items-center justify-between px-3 py-2 text-sm text-muted bg-subtle hover:bg-line/60 border border-line rounded-md transition-colors"
        >
            <span class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
                <span>Search</span>
            </span>
            <kbd class="text-[11px] font-mono text-muted tracking-tight">⌘ K</kbd>
        </button>
        <?= component('theme-toggle', ['class' => 'w-8 h-8 inline-flex items-center justify-center rounded-full border border-line !text-muted hover:!text-ink']) ?>
    </div>

    <!-- Collapsible Week Groups -->
    <nav class="flex-1 overflow-y-auto px-5 py-6 space-y-5" aria-label="Workshop documentation">
        <?php foreach ($weeks as $week): ?>
            <?php
                $isActiveWeek = ($week['id'] === $activeWeekId);
                $hasPages = !empty($week['pages']);
                $isOpen = $isActiveWeek;
            ?>
            <div data-nav-group class="select-none">
                <button
                    type="button"
                    data-nav-toggle
                    aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                    class="w-full flex items-center justify-between py-1.5 text-left text-[14px] font-medium transition-colors <?= $isActiveWeek ? 'text-ink' : 'text-muted hover:text-ink' ?>"
                >
                    <span class="truncate pr-2"><?= htmlspecialchars($week['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <svg
                        data-nav-chevron
                        class="w-3.5 h-3.5 text-muted shrink-0 transition-transform duration-150 <?= $isOpen ? 'rotate-90' : '' ?>"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>

                <div data-nav-items class="<?= $isOpen ? '' : 'hidden' ?> mt-2 ml-0.5 border-l border-line space-y-0.5">
                    <?php if ($hasPages): ?>
                        <?php foreach ($week['pages'] as $navPage): ?>
                            <?php
                                $isCurrent = $isActiveWeek && ($navPage['slug'] === $activeSlug);
                                $href = '/docs/' . rawurlencode($week['id']) . '/' . rawurlencode($navPage['slug']);
                            ?>
                            <a
                                href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                                class="block pl-4 py-1.5 text-[13.5px] -ml-px border-l-2 transition-colors <?= $isCurrent
                                    ? 'border-brand text-brand font-medium'
                                    : 'border-transparent text-muted hover:text-ink hover:border-muted/50' ?>"
                            >
                                <?= htmlspecialchars($navPage['nav_label'] ?? $navPage['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="pl-4 py-1.5 text-xs text-muted/70 italic">Coming soon</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </nav>

    <!-- Footer brand & Student Auth / Admin / Dashboard links -->
    <div class="px-5 py-3.5 border-t border-line space-y-2 text-xs">
        <?php if (!empty($user)): ?>
            <div class="flex items-center justify-between gap-2">
                <a href="/dashboard" class="font-medium text-ink hover:text-ink truncate transition-colors">
                    <?= htmlspecialchars($user['name'] ?? $user['email'] ?? 'Student', ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a href="/dashboard" class="text-brand hover:underline shrink-0">Dashboard →</a>
            </div>
        <?php else: ?>
            <div class="flex items-center justify-between gap-2">
                <a href="/login" class="text-ink hover:text-ink transition-colors">Student Login</a>
                <a href="/register" class="text-brand hover:underline">Register</a>
            </div>
        <?php endif; ?>
        <div class="flex items-center justify-between text-[11px] text-muted">
            <a href="/" class="hover:text-ink transition-colors">← Gurukul</a>
            <span class="font-mono">v1.0</span>
        </div>
    </div>
</aside>
