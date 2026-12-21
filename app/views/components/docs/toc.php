<?php
/**
 * Reusable Right-Hand Table of Contents ("ON THIS PAGE") Component
 *
 * Props:
 *   - array  $sections Page sections with 'id', 'heading', 'level'
 *   - string $markdown Raw markdown string for "Copy as markdown"
 */
$sections = $sections ?? [];
$markdown = $markdown ?? '';
?>
<aside class="hidden xl:block w-[230px] shrink-0">
    <div class="sticky top-10 space-y-7">
        <!-- Copy as markdown button -->
        <button
            type="button"
            data-copy-markdown
            class="inline-flex items-center gap-2 text-[13px] text-muted hover:text-ink transition-colors"
        >
            <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"></path>
            </svg>
            <span data-copy-markdown-label>Copy as markdown</span>
        </button>

        <textarea id="page-markdown-source" class="hidden" aria-hidden="true"><?= htmlspecialchars($markdown, ENT_QUOTES, 'UTF-8') ?></textarea>

        <?php if (!empty($sections)): ?>
            <div>
                <p class="text-[11px] font-semibold text-muted mb-3">
                    ON THIS PAGE
                </p>
                <ul class="space-y-2 border-l border-line text-[13px]">
                    <?php foreach ($sections as $section): ?>
                        <?php
                            $level = (int) ($section['level'] ?? 2);
                            $indent = $level >= 3 ? 'pl-6' : 'pl-3.5';
                        ?>
                        <li>
                            <a
                                href="#<?= htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8') ?>"
                                data-toc-link="<?= htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8') ?>"
                                class="block <?= $indent ?> py-0.5 -ml-px border-l border-transparent text-muted hover:text-ink transition-colors leading-snug"
                            >
                                <?= htmlspecialchars($section['heading'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</aside>
