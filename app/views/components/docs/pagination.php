<?php
/**
 * Reusable Docs Previous / Next Pagination Component
 *
 * Props:
 *   - ?array $prev ['title' => ..., 'eyebrow' => ..., 'url' => ...]
 *   - ?array $next ['title' => ..., 'eyebrow' => ..., 'url' => ...]
 */
$prev = $prev ?? null;
$next = $next ?? null;
?>
<?php if ($prev || $next): ?>
    <nav class="mt-16 pt-8 border-t border-line grid grid-cols-1 sm:grid-cols-2 gap-4" aria-label="Lesson pagination">
        <div>
            <?php if ($prev): ?>
                <a
                    href="<?= htmlspecialchars($prev['url'], ENT_QUOTES, 'UTF-8') ?>"
                    class="group block rounded-lg border border-line hover:border-muted/50 bg-surface p-4 transition-colors"
                >
                    <span class="text-[11px] text-muted">← Previous</span>
                    <p class="mt-1 text-sm font-medium text-ink group-hover:text-ink transition-colors">
                        <?= htmlspecialchars($prev['title'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </a>
            <?php endif; ?>
        </div>
        <div>
            <?php if ($next): ?>
                <a
                    href="<?= htmlspecialchars($next['url'], ENT_QUOTES, 'UTF-8') ?>"
                    class="group block rounded-lg border border-line hover:border-muted/50 bg-surface p-4 text-right transition-colors"
                >
                    <span class="text-[11px] text-muted">Next →</span>
                    <p class="mt-1 text-sm font-medium text-ink group-hover:text-ink transition-colors">
                        <?= htmlspecialchars($next['title'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
