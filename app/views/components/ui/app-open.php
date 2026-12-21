<?php
/**
 * Opens the authenticated app shell: body, sidebar, header, <main>. Close with component('ui/app-close').
 * Props: section, title, subtitle, crumbs ([label => href|null]), actions (trusted HTML from the view).
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen">
    <?= component('toaster') ?>
    <script src="<?= asset('js/ai-assist.js') ?>" defer></script>
    <div class="flex min-h-screen">
        <?= component('ui/sidebar', ['section' => $section ?? '']) ?>
        <div class="flex-1 min-w-0">
            <header class="flex flex-wrap items-start justify-between gap-4 px-5 sm:px-8 pt-6">
                <div class="min-w-0">
                    <?php if (!empty($crumbs)): ?>
                        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted mb-1.5" aria-label="Breadcrumb">
                            <?php $last = array_key_last($crumbs); foreach ($crumbs as $label => $href): ?>
                                <?php if ($href && $label !== $last): ?>
                                    <a href="<?= $e($href) ?>" class="hover:text-ink transition-colors"><?= $e($label) ?></a><span aria-hidden="true">/</span>
                                <?php else: ?>
                                    <span class="text-ink" aria-current="page"><?= $e($label) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight"><?= $e($title ?? '') ?></h1>
                    <?php if (!empty($subtitle)): ?><p class="text-[13px] text-muted mt-0.5"><?= $e($subtitle) ?></p><?php endif; ?>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <?= $actions ?? '' ?>
                    <?= component('theme-toggle', ['class' => 'w-9 h-9 inline-flex items-center justify-center rounded-full bg-surface border border-line !text-muted hover:!text-ink']) ?>
                </div>
            </header>
            <?= component('ui/mobile-nav', ['section' => $section ?? '']) ?>
            <main class="px-5 sm:px-8 py-6 space-y-6">
