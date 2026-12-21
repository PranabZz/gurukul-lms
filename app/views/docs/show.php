@layout('docs', ['title' => $page['title'] . ' — Laravel Workshop Docs'])

<body class="bg-canvas text-ink antialiased selection:bg-brand/30 selection:text-ink">
    <!-- Mobile Top Bar -->
    <div class="lg:hidden sticky top-0 z-30 flex items-center justify-between px-4 py-3 bg-canvas/95 backdrop-blur border-b border-line">
        <button
            type="button"
            data-toggle-sidebar
            class="inline-flex items-center gap-2 text-sm text-ink hover:text-ink"
            aria-label="Toggle navigation"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span class="font-medium">Laravel Workshop</span>
        </button>
        <button
            type="button"
            data-open-search
            class="px-2.5 py-1 text-xs text-muted border border-line rounded bg-subtle"
        >
            Search ⌘K
        </button>
    </div>

    <!-- Mobile Backdrop -->
    <div id="docs-sidebar-backdrop" class="hidden fixed inset-0 z-30 bg-black/70 lg:hidden"></div>

    <!-- Left Sidebar -->
    @component('docs/sidebar', [
        'weeks' => $weeks,
        'activeWeekId' => $week['id'],
        'activeSlug' => $page['slug'],
        'user' => $user ?? null
    ])

    <!-- Main Content + Right TOC -->
    <div class="lg:pl-[268px] min-h-screen">
        <div class="max-w-[1140px] mx-auto px-6 sm:px-10 lg:px-14 py-10 lg:py-14 flex items-start gap-14">
            <!-- Center Article -->
            <main class="min-w-0 flex-1 max-w-[740px]">
                @component('docs/section-header', [
                    'eyebrow' => $week['short_label'],
                    'title' => $page['title'],
                    'summary' => $page['summary'] ?? ''
                ])

                <article class="space-y-11" data-ask-ai="<?= htmlspecialchars($page['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php foreach ($page['sections'] ?? [] as $section): ?>
                        <section id="<?= htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8') ?>" class="scroll-mt-20">
                            <?php if (($section['level'] ?? 2) === 3): ?>
                                <h3 class="text-xl font-semibold text-ink tracking-tight mb-3">
                                    <?= htmlspecialchars($section['heading'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                            <?php else: ?>
                                <h2 class="text-[23px] font-semibold text-ink tracking-tight mb-3.5">
                                    <?= htmlspecialchars($section['heading'], ENT_QUOTES, 'UTF-8') ?>
                                </h2>
                            <?php endif; ?>

                            <?php if (!empty($section['lead'])): ?>
                                <p class="text-[15.5px] leading-7 text-ink mb-4">
                                    <?= htmlspecialchars($section['lead'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>

                            <?php foreach ($section['blocks'] ?? [] as $block): ?>
                                <?php $type = $block['type'] ?? 'paragraph'; ?>
                                <?php if ($type === 'paragraph'): ?>
                                    <p class="text-[15px] leading-[1.8] text-muted mb-4">
                                        <?= htmlspecialchars($block['text'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php elseif ($type === 'list'): ?>
                                    <ul class="my-4 space-y-2.5 pl-5 list-disc marker:text-muted/70 text-[15px] leading-7 text-muted">
                                        <?php foreach ($block['items'] ?? [] as $item): ?>
                                            <li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php elseif ($type === 'code'): ?>
                                    <?php echo component('docs/code-block', [
                                        'code' => $block['code'] ?? '',
                                        'lang' => $block['lang'] ?? '',
                                        'filename' => $block['filename'] ?? '',
                                    ]); ?>
                                <?php elseif ($type === 'callout'): ?>
                                    <?php echo component('docs/callout', [
                                        'variant' => $block['variant'] ?? 'note',
                                        'title' => $block['title'] ?? 'Note',
                                        'text' => $block['text'] ?? '',
                                    ]); ?>
                                <?php elseif ($type === 'diagram'): ?>
                                    <?php echo component('docs/rough-diagram', [
                                        'diagram' => $block['diagram'] ?? 'mvc-lifecycle',
                                        'caption' => $block['caption'] ?? '',
                                    ]); ?>
                                <?php elseif ($type === 'table'): ?>
                                    <div class="my-6 overflow-x-auto rounded-lg border border-line">
                                        <table class="w-full text-left border-collapse text-sm">
                                            <thead>
                                                <tr class="border-b border-line bg-subtle text-ink">
                                                    <?php foreach ($block['headers'] ?? [] as $header): ?>
                                                        <th class="px-4 py-2.5 font-medium text-xs">
                                                            <?= htmlspecialchars($header, ENT_QUOTES, 'UTF-8') ?>
                                                        </th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-line bg-surface">
                                                <?php foreach ($block['rows'] ?? [] as $row): ?>
                                                    <tr class="hover:bg-subtle transition-colors">
                                                        <?php foreach ($row as $idx => $cell): ?>
                                                            <td class="px-4 py-2.5 <?= $idx === 0 ? 'font-mono text-ink' : 'text-muted' ?>">
                                                                <?= htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') ?>
                                                            </td>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>
                </article>

                @component('docs/pagination', ['prev' => $prev, 'next' => $next])
            </main>

            <!-- Right Sidebar: Copy as markdown + ON THIS PAGE -->
            @component('docs/toc', [
                'sections' => $page['sections'] ?? [],
                'markdown' => $markdown
            ])
        </div>
    </div>

    <!-- ⌘K Search Modal -->
    @component('docs/search-modal', ['searchIndex' => $searchIndex])

    <script>
        (function () {
            // 0. Syntax highlighting via Highlight.js
            if (typeof hljs !== 'undefined') {
                hljs.highlightAll();
            }

            // 0b. Rough.js hand-drawn architecture diagrams
            if (typeof rough !== 'undefined') {
                const presets = {
                    'workshop-architecture': {
                        nodes: [
                            { x: 18, y: 68, w: 120, h: 66, label: 'PHP 8.3+', sub: 'Composer / CLI', accent: false },
                            { x: 174, y: 68, w: 130, h: 66, label: 'Laravel MVC', sub: 'Routes & Artisan', accent: true },
                            { x: 342, y: 20, w: 140, h: 58, label: 'Blade + Vite', sub: 'Tailwind & JS', accent: false },
                            { x: 342, y: 122, w: 140, h: 58, label: 'SQLite / MySQL', sub: 'Migrations & Seed', accent: false },
                            { x: 522, y: 68, w: 156, h: 66, label: 'Boost MCP', sub: 'AI Dev Workflow', accent: true },
                        ],
                        edges: [
                            [138, 101, 172, 101],
                            [304, 86, 340, 50],
                            [304, 114, 340, 150],
                            [482, 54, 520, 88],
                            [482, 146, 520, 114],
                        ],
                    },
                    'mvc-lifecycle': {
                        nodes: [
                            { x: 18, y: 65, w: 105, h: 64, label: 'Browser', sub: 'HTTP Req', accent: false },
                            { x: 158, y: 65, w: 115, h: 64, label: 'routes/web', sub: 'Router', accent: true },
                            { x: 308, y: 65, w: 115, h: 64, label: 'Middleware', sub: 'CSRF / Auth', accent: false },
                            { x: 458, y: 20, w: 110, h: 58, label: 'Controller', sub: 'Model / DB', accent: true },
                            { x: 458, y: 122, w: 110, h: 58, label: 'Blade View', sub: 'HTML / JSON', accent: false },
                            { x: 598, y: 65, w: 86, h: 64, label: 'Response', sub: '200 OK', accent: false },
                        ],
                        edges: [
                            [123, 97, 156, 97],
                            [273, 97, 306, 97],
                            [423, 85, 456, 52],
                            [513, 78, 513, 120],
                            [568, 148, 596, 108],
                        ],
                    },
                    'eloquent-erd': {
                        nodes: [
                            { x: 24, y: 68, w: 130, h: 68, label: 'User', sub: 'hasMany Posts', accent: false },
                            { x: 230, y: 68, w: 145, h: 68, label: 'Post', sub: 'belongsTo User', accent: true },
                            { x: 455, y: 22, w: 190, h: 58, label: 'Comment', sub: 'post_id (1:N)', accent: false },
                            { x: 455, y: 120, w: 190, h: 58, label: 'Tag (Pivot)', sub: 'post_tag (M:N)', accent: true },
                        ],
                        edges: [
                            [154, 102, 228, 102],
                            [375, 86, 453, 52],
                            [375, 116, 453, 148],
                        ],
                    },
                    'filament-ai-stack': {
                        nodes: [
                            { x: 20, y: 68, w: 135, h: 68, label: 'Filament Panel', sub: 'TALL Stack', accent: true },
                            { x: 195, y: 22, w: 145, h: 58, label: 'Form & Table', sub: 'live() / Filters', accent: false },
                            { x: 195, y: 120, w: 145, h: 58, label: 'RBAC & Policy', sub: 'Spatie Roles', accent: false },
                            { x: 385, y: 68, w: 130, h: 68, label: 'Async Queue', sub: 'Jobs / Mail', accent: true },
                            { x: 555, y: 68, w: 125, h: 68, label: 'Laravel AI', sub: 'SEO / Summary', accent: false },
                        ],
                        edges: [
                            [155, 88, 193, 52],
                            [155, 114, 193, 148],
                            [340, 56, 383, 92],
                            [340, 144, 383, 112],
                            [515, 102, 553, 102],
                        ],
                    },
                    'atomic-checkout': {
                        nodes: [
                            { x: 16, y: 68, w: 108, h: 66, label: 'Cart', sub: 'Session', accent: false },
                            { x: 158, y: 68, w: 142, h: 66, label: 'DB::transaction', sub: 'lockForUpdate()', accent: true },
                            { x: 336, y: 68, w: 130, h: 66, label: 'Order (Cents)', sub: 'Stock - qty', accent: false },
                            { x: 502, y: 68, w: 176, h: 66, label: 'eSewa / Stripe', sub: 'Idempotent Webhook', accent: true },
                        ],
                        edges: [
                            [124, 101, 156, 101],
                            [300, 101, 334, 101],
                            [466, 101, 500, 101],
                        ],
                    },
                };

                document.querySelectorAll('[data-rough-diagram]').forEach((svg) => {
                    const key = svg.getAttribute('data-rough-diagram');
                    const spec = presets[key] || presets['mvc-lifecycle'];
                    const rc = rough.svg(svg);

                    spec.edges.forEach(([x1, y1, x2, y2]) => {
                        svg.appendChild(rc.line(x1, y1, x2, y2, { stroke: '#71717a', strokeWidth: 1.6, roughness: 1.4 }));
                        // Simple hand-drawn arrowhead
                        const angle = Math.atan2(y2 - y1, x2 - x1);
                        const len = 8;
                        svg.appendChild(rc.line(x2, y2, x2 - len * Math.cos(angle - 0.45), y2 - len * Math.sin(angle - 0.45), { stroke: '#a1a1aa', strokeWidth: 1.5, roughness: 1 }));
                        svg.appendChild(rc.line(x2, y2, x2 - len * Math.cos(angle + 0.45), y2 - len * Math.sin(angle + 0.45), { stroke: '#a1a1aa', strokeWidth: 1.5, roughness: 1 }));
                    });

                    spec.nodes.forEach((n) => {
                        svg.appendChild(rc.rectangle(n.x, n.y, n.w, n.h, {
                            stroke: n.accent ? '#ff2d20' : '#a1a1aa',
                            strokeWidth: 1.7,
                            fill: n.accent ? 'rgba(255, 45, 32, 0.14)' : 'rgba(39, 39, 42, 0.45)',
                            fillStyle: 'hachure',
                            hachureGap: 6,
                            roughness: 1.5,
                        }));

                        const t1 = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                        t1.setAttribute('x', n.x + n.w / 2);
                        t1.setAttribute('y', n.y + n.h / 2 - 4);
                        t1.setAttribute('text-anchor', 'middle');
                        t1.setAttribute('fill', '#f4f4f5');
                        t1.setAttribute('font-size', '12.5');
                        t1.setAttribute('font-weight', '600');
                        t1.setAttribute('font-family', 'JetBrains Mono, monospace');
                        t1.textContent = n.label;
                        svg.appendChild(t1);

                        const t2 = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                        t2.setAttribute('x', n.x + n.w / 2);
                        t2.setAttribute('y', n.y + n.h / 2 + 14);
                        t2.setAttribute('text-anchor', 'middle');
                        t2.setAttribute('fill', '#a1a1aa');
                        t2.setAttribute('font-size', '10.5');
                        t2.setAttribute('font-family', 'Inter, sans-serif');
                        t2.textContent = n.sub;
                        svg.appendChild(t2);
                    });
                });
            }

            // 1. Sidebar accordion toggles
            document.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const group = btn.closest('[data-nav-group]');
                    const items = group.querySelector('[data-nav-items]');
                    const chevron = btn.querySelector('[data-nav-chevron]');
                    const isHidden = items.classList.toggle('hidden');
                    btn.setAttribute('aria-expanded', String(!isHidden));
                    if (chevron) chevron.classList.toggle('rotate-90', !isHidden);
                });
            });

            // 2. Mobile sidebar drawer
            const sidebar = document.getElementById('docs-sidebar');
            const backdrop = document.getElementById('docs-sidebar-backdrop');
            function toggleDrawer(forceClose) {
                if (!sidebar || !backdrop) return;
                const open = forceClose ? false : sidebar.classList.contains('-translate-x-full');
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
            }
            document.querySelectorAll('[data-toggle-sidebar]').forEach((el) => el.addEventListener('click', () => toggleDrawer(false)));
            if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(true));

            // 3. Copy as markdown
            const copyMdBtn = document.querySelector('[data-copy-markdown]');
            const mdSource = document.getElementById('page-markdown-source');
            if (copyMdBtn && mdSource) {
                copyMdBtn.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(mdSource.value);
                        const label = copyMdBtn.querySelector('[data-copy-markdown-label]');
                        if (label) {
                            const prev = label.textContent;
                            label.textContent = 'Copied!';
                            setTimeout(() => { label.textContent = prev; }, 1600);
                        }
                    } catch (_) {}
                });
            }

            // 4. Copy code block buttons
            document.querySelectorAll('[data-copy-code]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const pre = btn.closest('div').nextElementSibling;
                    if (!pre) return;
                    try {
                        await navigator.clipboard.writeText(pre.innerText);
                        const label = btn.querySelector('[data-copy-code-label]');
                        if (label) {
                            label.textContent = 'Copied';
                            setTimeout(() => { label.textContent = 'Copy'; }, 1500);
                        }
                    } catch (_) {}
                });
            });

            // 5. Scroll-spy for ON THIS PAGE
            const tocLinks = Array.from(document.querySelectorAll('[data-toc-link]'));
            if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
                const setActive = (id) => {
                    tocLinks.forEach((link) => {
                        const active = link.getAttribute('data-toc-link') === id;
                        link.classList.toggle('text-ink', active);
                        link.classList.toggle('border-brand', active);
                        link.classList.toggle('text-muted', !active);
                        link.classList.toggle('border-transparent', !active);
                    });
                };
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) setActive(entry.target.id);
                    });
                }, { rootMargin: '-15% 0px -70% 0px' });

                tocLinks.forEach((link) => {
                    const target = document.getElementById(link.getAttribute('data-toc-link'));
                    if (target) observer.observe(target);
                });
            }

            // 6. ⌘K / Ctrl+K Search Modal
            const modal = document.getElementById('docs-search-modal');
            const input = document.getElementById('docs-search-input');
            const results = document.getElementById('docs-search-results');
            const index = window.__DOCS_SEARCH_INDEX__ || [];

            function escapeHtml(str) {
                return String(str).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            function renderResults(query) {
                if (!results) return;
                const q = query.trim().toLowerCase();
                const matches = q === ''
                    ? index.slice(0, 8)
                    : index.filter((item) =>
                        item.title.toLowerCase().includes(q) ||
                        item.section.toLowerCase().includes(q) ||
                        (item.summary && item.summary.toLowerCase().includes(q))
                    ).slice(0, 10);

                if (matches.length === 0) {
                    results.innerHTML = '<p class="px-3 py-6 text-center text-sm text-muted">No matching lessons or sections.</p>';
                    return;
                }

                results.innerHTML = matches.map((item) => `
                    <a href="${escapeHtml(item.url)}" class="block rounded-lg px-3 py-2.5 hover:bg-subtle transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium text-ink">${escapeHtml(item.title)}</span>
                            <span class="text-[11px] text-muted">${escapeHtml(item.type)}</span>
                        </div>
                        <p class="text-xs text-muted mt-0.5 truncate">${escapeHtml(item.section)}</p>
                    </a>
                `).join('');
            }

            function openSearch() {
                if (!modal) return;
                modal.classList.remove('hidden');
                if (input) {
                    input.value = '';
                    renderResults('');
                    setTimeout(() => input.focus(), 10);
                }
            }

            function closeSearch() {
                if (modal) modal.classList.add('hidden');
            }

            document.querySelectorAll('[data-open-search]').forEach((el) => el.addEventListener('click', openSearch));
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeSearch();
                });
            }
            if (input) {
                input.addEventListener('input', (e) => renderResults(e.target.value));
            }
            document.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (modal && modal.classList.contains('hidden')) openSearch();
                    else closeSearch();
                } else if (e.key === 'Escape') {
                    closeSearch();
                }
            });
        })();
    </script>
</body>
</html>
