@layout('docs', ['title' => ($lesson ? 'Edit Lesson' : 'New Lesson') . ' · ' . ($course['title'] ?? 'Course') . ' · Gurukul'])

<?php
$cid = (int) $course['id'];
$isEdit = $lesson !== null;
$actionUrl = $isEdit
    ? '/courses/' . $cid . '/lessons/' . (int) $lesson['id'] . '/update'
    : '/courses/' . $cid . '/lessons';
$titleVal = $lesson['title'] ?? '';
$moduleVal = $lesson['week_label'] ?? ($defaultModule ?? 'Module 1');
$slugVal = $lesson['slug'] ?? '';
$summaryVal = $lesson['summary'] ?? '';
$orderVal = (int) ($lesson['sort_order'] ?? ($nextOrder ?? 1));
$isPublished = $isEdit ? ((int) ($lesson['is_published'] ?? 1) === 1) : true;
?>

<body class="bg-canvas text-ink font-sans antialiased min-h-screen">
    @component('toaster')

    <div class="flex min-h-screen">
        <?= component('ui/sidebar', ['section' => 'courses', 'isAdmin' => true]) ?>

        <div class="flex-1 min-w-0 flex flex-col">
    <!-- Top bar -->
    <header class="flex flex-wrap items-start justify-between gap-4 px-5 sm:px-8 pt-6">
        <div class="min-w-0">
            <nav class="flex items-center gap-1.5 text-xs text-muted mb-1.5" aria-label="Breadcrumb">
                <a href="/courses" class="hover:text-ink transition-colors">Courses</a>
                <span aria-hidden="true">/</span>
                <a href="/courses/<?= $cid ?>" class="hover:text-ink transition-colors"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></a>
                <span aria-hidden="true">/</span>
                <span class="text-ink" aria-current="page"><?= $isEdit ? 'Edit lesson' : 'New lesson' ?></span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight"><?= $isEdit ? htmlspecialchars($titleVal, ENT_QUOTES, 'UTF-8') : 'New lesson' ?></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <?= component('theme-toggle', ['class' => 'w-9 h-9 inline-flex items-center justify-center rounded-full bg-surface border border-line !text-muted hover:!text-ink']) ?>
            <button type="button" id="toggle-grid" class="btn btn-ghost">Grid: Off</button>
            <button type="button" id="toggle-cheatsheet" class="btn btn-ghost">Rough.js guide</button>
            <?php if ($isEdit): ?>
                <a href="/learn/<?= rawurlencode($course['slug']) ?>/<?= rawurlencode($lesson['slug']) ?>" class="btn btn-ghost"><?= component('ui/icon', ['name' => 'play']) ?> View live</a>
            <?php endif; ?>
            <button type="submit" form="lesson-editor-form" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create lesson' ?></button>
        </div>
    </header>

    <main class="flex-1 px-5 sm:px-8 py-6 space-y-6 min-h-0">
    <!-- Collapsible Rough.js Markdown DSL Cheat Sheet -->
    <div id="rough-cheatsheet" class="hidden card p-5 text-xs text-ink">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="font-semibold text-ink mb-1">1. One-Liner Flowchart</p>
                <pre class="p-2.5 rounded bg-canvas border border-line font-mono text-[11px] overflow-x-auto">```rough
title: Checkout Pipeline
flow: Cart -> Validate -> Charge -> Email
```</pre>
            </div>
            <div>
                <p class="font-semibold text-ink mb-1">2. Custom Shapes, Groups &amp; Arrows</p>
                <pre class="p-2.5 rounded bg-canvas border border-line font-mono text-[11px] overflow-x-auto">```rough
canvas 720x230
group "Backend" at 210,20 size 480,180 color #52525b
box api "API" at 40,80 size 120,60 color #ff2d20
circle cache "Redis" at 310,110 r 36 color #f59e0b
box db "SQLite\nPrimary" at 470,80 size 140,60 color #10b981
arrow api -> cache "Hit?"
arrow cache -> db "Miss"
```</pre>
            </div>
            <div>
                <p class="font-semibold text-ink mb-1">3. DSL Reference</p>
                <ul class="space-y-1 text-muted font-mono text-[11px]">
                    <li><code>title: Diagram Caption</code> · <code>canvas WxH</code></li>
                    <li><code>flow: A -> B -> C</code> (multi-row supported)</li>
                    <li><code>group "Name" at x,y size w,h color #hex</code></li>
                    <li><code>box id "Label\nSub" at x,y size w,h color #hex</code></li>
                    <li><code>circle id "Label" at x,y r 36 color #hex</code></li>
                    <li><code>diamond id "Check?" at x,y size w,h color #hex</code></li>
                    <li><code>arrow from -> to "Label"</code> · <code>note "Text" at x,y</code></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Split Editor + Live Preview -->
    <form id="lesson-editor-form" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
        <?php csrf(); ?>

        <!-- Left Pane: Metadata & Markdown Editor -->
        <div class="card p-6 flex flex-col gap-4">
            <div>
                <h2 class="text-base font-semibold">Lesson details</h2>
                <p class="text-[13px] text-muted mt-0.5">Markdown with ```rough diagram blocks</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="label">Lesson Title</label>
                    <input id="title-input" name="title" required value="<?= htmlspecialchars($titleVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Routing & Middleware Architecture" class="field">
                </div>
                <div>
                    <label class="label">Module / Week</label>
                    <input id="module-input" name="week_label" required value="<?= htmlspecialchars($moduleVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Module 1" class="field">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <p class="label">URL slug</p>
                        <p id="slug-preview" class="field font-mono flex items-center text-muted truncate cursor-default" title="Generated from the title<?= $isEdit ? ' when the lesson was created' : '' ?>"><?= htmlspecialchars($slugVal !== '' ? $slugVal : 'from-title', ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div>
                        <label class="label">Order</label>
                        <input name="sort_order" type="number" value="<?= $orderVal ?>" class="field font-mono">
                    </div>
                </div>
                <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                    <input id="summary-input" name="summary" value="<?= htmlspecialchars($summaryVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Short lesson summary shown under the title" class="field flex-1">
                    <label class="inline-flex items-center gap-2 text-xs text-ink cursor-pointer select-none">
                        <input type="checkbox" name="is_published" value="1" <?= $isPublished ? 'checked' : '' ?> class="rounded border-line bg-subtle text-brand">
                        <span>Published</span>
                    </label>
                </div>
            </div>

            <!-- Snippet Toolbar -->
            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-line">
                <span class="text-[11px] text-muted mr-1">Insert:</span>
                <button type="button" data-insert="flow" class="btn btn-ghost h-8 px-2.5 text-xs">+ Flow</button>
                <button type="button" data-insert="arch" class="btn btn-ghost h-8 px-2.5 text-xs">+ Architecture</button>
                <button type="button" data-insert="decision" class="btn btn-ghost h-8 px-2.5 text-xs">+ Decision</button>
                <button type="button" data-insert="callout" class="btn btn-ghost h-8 px-2.5 text-xs">+ Callout</button>
                <button type="button" data-insert="code" class="btn btn-ghost h-8 px-2.5 text-xs">+ Code</button>
                <button type="button" data-insert="table" class="btn btn-ghost h-8 px-2.5 text-xs">+ Table</button>
                <button type="button" data-insert="video" class="btn btn-ghost h-8 px-2.5 text-xs">+ YouTube video</button>
            </div>

            <!-- Markdown Textarea -->
            <textarea
                id="md-input"
                name="content_md"
                rows="20"
                placeholder="Write Markdown + ```rough diagrams here..."
                class="flex-1 min-h-[460px] w-full rounded-control bg-subtle border border-transparent p-4 font-mono text-[13px] leading-relaxed text-ink focus:outline-none focus:border-brand focus:bg-surface resize-y"
            ><?= htmlspecialchars($markdown ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <!-- Right Pane: Live Rendered Preview -->
        <div class="card p-6 sm:p-8 xl:sticky xl:top-6 xl:max-h-[calc(100vh-3rem)] xl:overflow-y-auto">
            <div class="flex items-center justify-between pb-3 mb-6 border-b border-line">
                <h2 class="text-base font-semibold">Student preview</h2>
                <span id="preview-status" class="text-[11px] text-muted">Synced</span>
            </div>

            <div class="max-w-[700px]">
                <div class="pb-6 mb-6 border-b border-line">
                    <p id="preview-module" class="text-xs font-semibold text-brand"><?= htmlspecialchars($moduleVal, ENT_QUOTES, 'UTF-8') ?></p>
                    <h1 id="preview-title" class="text-2xl sm:text-3xl font-bold text-ink mt-1"><?= htmlspecialchars($titleVal ?: 'Untitled Lesson', ENT_QUOTES, 'UTF-8') ?></h1>
                    <p id="preview-summary" class="text-sm text-muted mt-2 <?= $summaryVal === '' ? 'hidden' : '' ?>"><?= htmlspecialchars($summaryVal, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <article id="md-preview"></article>
            </div>
        </div>
    </form>
    </main>
        </div>
    </div>

    <script>
        (function () {
            const formEl = document.getElementById('lesson-editor-form');
            const input = document.getElementById('md-input');
            const titleInput = document.getElementById('title-input');
            // New lessons: preview the slug the server will generate from the title (mirrors LmsMarkdown::slugify).
            const slugPreview = document.getElementById('slug-preview');
            <?php if (!$isEdit): ?>
            titleInput?.addEventListener('input', () => {
                slugPreview.textContent = titleInput.value.replace(/[^a-z0-9]+/gi, '-').replace(/^-+|-+$/g, '').toLowerCase() || 'from-title';
            });
            <?php endif; ?>
            const moduleInput = document.getElementById('module-input');
            const summaryInput = document.getElementById('summary-input');
            const preview = document.getElementById('md-preview');
            const status = document.getElementById('preview-status');
            const gridBtn = document.getElementById('toggle-grid');
            let showGrid = false;

            const snippets = {
                flow: "\n```rough Request Pipeline\ntitle: Request Pipeline\nflow: Client -> Middleware -> Controller -> Database\n```\n",
                arch: "\n```rough System Architecture\ncanvas 720x230\ntitle: Service Architecture\ngroup \"Backend Services\" at 210,20 size 480,185 color #52525b\nbox web \"Web App\" at 30,80 size 130,60 color #ff2d20\ncircle cache \"Redis\" at 300,110 r 36 color #f59e0b\nbox db \"SQLite\\nPrimary\" at 460,80 size 150,60 color #10b981\narrow web -> cache \"Lookup\"\narrow cache -> db \"Fallback\"\n```\n",
                decision: "\n```rough Auth Check\ncanvas 720x220\ntitle: Auth Decision\nbox req \"Request\" at 20,75 size 120,54 color #38bdf8\ndiamond auth \"Logged In?\" at 220,62 size 130,80 color #f59e0b\nbox ok \"Allow\" at 450,30 size 120,50 color #10b981\nbox deny \"403 / Login\" at 450,125 size 120,50 color #ff2d20\narrow req -> auth\narrow auth -> ok \"Yes\"\narrow auth -> deny \"No\"\n```\n",
                callout: "\n> [!TIP] Pro Tip\n> Use `rough` fenced code blocks to draw hand-drawn architecture diagrams directly inside Markdown.\n",
                code: "\n```php Example.php\n<" + "?php\necho 'Hello Gurukul';\n```\n",
                table: "\n| Route | Method | Description |\n| --- | --- | --- |\n| `/courses` | GET | Course catalog |\n| `/learn/{slug}` | GET | Student player |\n"
            };

            document.getElementById('toggle-cheatsheet')?.addEventListener('click', () => {
                document.getElementById('rough-cheatsheet')?.classList.toggle('hidden');
            });

            gridBtn?.addEventListener('click', () => {
                showGrid = !showGrid;
                gridBtn.textContent = showGrid ? 'Grid: On' : 'Grid: Off';
                gridBtn.classList.toggle('text-brand', showGrid);
                if (window.LmsRough) {
                    window.LmsRough.renderAll(preview, { grid: showGrid });
                }
            });

            // Sync metadata header live
            titleInput?.addEventListener('input', () => {
                document.getElementById('preview-title').textContent = titleInput.value.trim() || 'Untitled Lesson';
            });
            moduleInput?.addEventListener('input', () => {
                document.getElementById('preview-module').textContent = moduleInput.value.trim() || 'Module';
            });
            summaryInput?.addEventListener('input', () => {
                const el = document.getElementById('preview-summary');
                el.textContent = summaryInput.value.trim();
                el.classList.toggle('hidden', summaryInput.value.trim() === '');
            });

            document.querySelectorAll('[data-insert]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const key = btn.getAttribute('data-insert');
                    let text = snippets[key] || '';
                    if (key === 'video') {
                        // A YouTube link on its own line renders as an embedded player.
                        const url = (window.prompt('Paste a YouTube link (watch, youtu.be or shorts URL)') || '').trim();
                        if (!url) return;
                        text = '\n\n' + url + '\n\n';
                    }
                    const start = input.selectionStart || input.value.length;
                    input.value = input.value.slice(0, start) + text + input.value.slice(start);
                    input.focus();
                    schedulePreview();
                });
            });

            let timer = null;
            async function renderPreview() {
                status.textContent = 'Rendering...';
                try {
                    const csrfInput = formEl.querySelector('input[name="csrf_token"]');
                    const token = csrfInput ? csrfInput.value : '';
                    const form = new URLSearchParams();
                    form.append('csrf_token', token);
                    form.append('markdown', input.value);
                    const res = await fetch('/courses/preview-markdown', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json',
                            'X-CSRF-Token': token
                        },
                        body: form.toString()
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    preview.innerHTML = data.html || '';
                    if (typeof hljs !== 'undefined') {
                        preview.querySelectorAll('pre code').forEach(el => hljs.highlightElement(el));
                    }
                    if (window.LmsRough) {
                        window.LmsRough.renderAll(preview, { grid: showGrid });
                    }
                    status.textContent = 'Synced';
                } catch (e) {
                    status.textContent = 'Preview error';
                }
            }

            function schedulePreview() {
                clearTimeout(timer);
                timer = setTimeout(renderPreview, 220);
            }

            input.addEventListener('input', schedulePreview);
            renderPreview();
        })();
    </script>
</body>
</html>
