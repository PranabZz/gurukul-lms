@layout('app', ['title' => 'Notes · Gurukul'])
<?php
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$courses = $courses ?? [];
$courseNotes = $courseNotes ?? [];
?>

<div class="min-h-screen flex">
    <?= component('ui/sidebar', ['active' => 'notes', 'user' => $user ?? null]) ?>

    <div class="flex-1 min-w-0">
        <?= component('ui/mobile-nav', ['active' => 'notes', 'user' => $user ?? null]) ?>

        <main class="px-5 sm:px-8 py-6 space-y-6 w-full">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold text-ink">Course Notes</h1>
                    <p class="text-xs text-muted mt-0.5">Personal Medium-style notebook &amp; sketchpad for your courses.</p>
                </div>
                <?php if (!empty($courses)): ?>
                    <a href="/notes/create" class="h-9 px-4 rounded-control bg-brand text-white text-xs font-semibold hover:opacity-95 inline-flex items-center gap-1.5">
                        + Create new note
                    </a>
                <?php endif; ?>
            </div>

            <!-- Medium-style full-screen paper editor -->
            <?php if (!empty($courses)): ?>
                <section id="new-note-editor" class="hidden fixed inset-0 z-50 overflow-y-auto bg-[#fffdf7] dark:bg-surface p-8 sm:p-12 pl-12 sm:pl-16">
                    <span class="pointer-events-none fixed inset-y-0 left-8 sm:left-11 w-px bg-rose-400/70"></span>
                    <form action="/notes/course" method="POST" id="course-note-form" class="w-full max-w-5xl mx-auto space-y-5">
                        <?php csrf(); ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200/80 dark:border-line pb-3">
                            <select name="course_id" required class="rounded-control border border-stone-200 dark:border-line bg-transparent px-2.5 py-1 text-xs text-muted focus:outline-none focus:border-brand">
                                <?php foreach ($courses as $mc): ?>
                                    <option value="<?= (int) $mc['id'] ?>"><?= $e($mc['title']) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <div class="flex items-center gap-2">
                                <button type="button" id="toggle-pen-btn" class="h-7 px-2.5 rounded-control border border-stone-200 dark:border-line text-xs text-ink hover:bg-subtle inline-flex items-center gap-1.5 cursor-pointer" title="Toggle Pen Sketchpad">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    Pen
                                </button>
                                <button type="button" id="cancel-new-note" class="h-7 px-2.5 text-xs text-muted hover:text-ink cursor-pointer">Cancel</button>
                                <button type="submit" class="h-7 px-3.5 rounded-control bg-brand text-white text-xs font-semibold hover:opacity-95 cursor-pointer">Publish Note</button>
                            </div>
                        </div>

                        <input type="text" name="title" required maxlength="200" placeholder="Title" class="w-full bg-transparent border-0 p-0 text-2xl sm:text-3xl font-bold tracking-tight text-ink placeholder:text-stone-300 dark:placeholder:text-muted/40 focus:outline-none">

                        <textarea name="content" rows="16" required placeholder="Tell your story or write your course notes..." class="w-full min-h-[60vh] bg-transparent border-0 p-0 text-[15px] leading-[32px] text-ink/90 placeholder:text-stone-300 dark:placeholder:text-muted/40 focus:outline-none resize-y" style="background-image: repeating-linear-gradient(transparent, transparent 31px, rgba(120, 113, 108, 0.16) 31px, rgba(120, 113, 108, 0.16) 32px); background-attachment: local;"></textarea>

                        <!-- Pen Sketchpad -->
                        <div id="pen-sketchpad" class="hidden space-y-2 pt-2 border-t border-dashed border-stone-200 dark:border-line">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-muted font-medium">Sketchpad</span>
                                <div class="flex items-center gap-2">
                                    <input type="color" id="pen-color" value="#1c1917" class="w-6 h-6 rounded border-0 bg-transparent cursor-pointer" title="Pen color">
                                    <input type="range" id="pen-size" min="1" max="10" value="2" class="w-20 cursor-pointer" title="Pen size">
                                    <button type="button" id="pen-clear" class="text-xs text-muted hover:text-ink underline cursor-pointer">Clear</button>
                                </div>
                            </div>
                            <canvas id="note-canvas" width="700" height="240" class="w-full h-60 rounded border border-stone-200 dark:border-line bg-white dark:bg-canvas cursor-crosshair touch-none"></canvas>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <!-- Notes Index -->
            <?php if (empty($courseNotes)): ?>
                <div class="card p-10 text-center space-y-2">
                    <p class="text-sm font-medium text-ink">No course notes yet</p>
                    <p class="text-xs text-muted">Click "+ Create new note" to write your first Medium-style note.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php foreach ($courseNotes as $cn): ?>
                        <a href="/notes/<?= (int) $cn['id'] ?>" class="block relative rounded-sm border border-stone-200/90 dark:border-line bg-[#fffdf7] dark:bg-surface p-6 pl-9 shadow-[2px_4px_14px_rgba(0,0,0,0.04)] hover:shadow-[4px_8px_22px_rgba(0,0,0,0.08)] transition-shadow space-y-3 overflow-hidden">
                            <span class="absolute inset-y-0 left-5 w-px bg-rose-300/70 dark:bg-rose-500/25"></span>
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-block text-[10px] font-medium px-2 py-0.5 rounded bg-subtle text-muted"><?= $e($cn['course_title'] ?? 'Course') ?></span>
                                <span class="text-[11px] text-brand font-medium">Open notebook →</span>
                            </div>
                            <h2 class="text-lg font-bold text-ink leading-snug"><?= $e($cn['title']) ?></h2>
                            <p class="text-[14px] text-ink/80 leading-relaxed whitespace-pre-wrap"><?= $e($cn['content']) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Notebook Reader Modal (Full Screen) -->
<div id="notebook-reader-modal" class="hidden fixed inset-0 z-50 bg-[#fffdf7] dark:bg-surface overflow-y-auto p-8 sm:p-12 pl-12 sm:pl-16">
    <span class="pointer-events-none fixed inset-y-0 left-8 sm:left-11 w-px bg-rose-400/70"></span>
    <div class="w-full max-w-5xl mx-auto">
        <div class="flex items-center justify-between gap-4 mb-6">
            <span id="nb-course" class="text-[11px] font-medium px-2.5 py-0.5 rounded bg-subtle text-muted"></span>
            <div class="flex items-center gap-3">
                <button type="button" id="nb-edit-toggle" class="text-xs font-medium text-brand hover:underline cursor-pointer">Edit</button>
                <button type="button" id="nb-close" class="text-sm text-muted hover:text-ink cursor-pointer">✕</button>
            </div>
        </div>

        <div id="nb-read-view" class="space-y-4">
            <h2 id="nb-title" class="text-2xl sm:text-3xl font-bold text-ink leading-tight"></h2>
            <div id="nb-content" class="text-[15px] leading-[32px] text-ink/90 whitespace-pre-wrap min-h-[60vh]" style="background-image: repeating-linear-gradient(transparent, transparent 31px, rgba(120, 113, 108, 0.16) 31px, rgba(120, 113, 108, 0.16) 32px); background-attachment: local;"></div>
        </div>

        <form id="nb-edit-form" action="/notes/edit" method="POST" class="hidden space-y-4">
            <?php csrf(); ?>
            <input type="hidden" name="id" id="nb-edit-id">
            <input type="text" name="title" id="nb-edit-title" required maxlength="200" class="w-full bg-transparent border-b border-stone-300 dark:border-line pb-2 text-2xl sm:text-3xl font-bold text-ink focus:outline-none focus:border-brand">
            <textarea name="content" id="nb-edit-content" rows="16" required class="w-full min-h-[65vh] bg-transparent border-0 p-0 text-[15px] leading-[32px] text-ink/90 focus:outline-none resize-y" style="background-image: repeating-linear-gradient(transparent, transparent 31px, rgba(120, 113, 108, 0.16) 31px, rgba(120, 113, 108, 0.16) 32px); background-attachment: local;"></textarea>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" id="nb-edit-cancel" class="text-xs text-muted hover:text-ink cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-1.5 rounded-control bg-brand text-white text-xs font-semibold cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const editor = document.getElementById('new-note-editor');
        const toggleBtn = document.getElementById('toggle-new-note');
        const cancelBtn = document.getElementById('cancel-new-note');
        const penBtn = document.getElementById('toggle-pen-btn');
        const sketchpad = document.getElementById('pen-sketchpad');
        const canvas = document.getElementById('note-canvas');
        const colorEl = document.getElementById('pen-color');
        const sizeEl = document.getElementById('pen-size');
        const clearBtn = document.getElementById('pen-clear');

        toggleBtn?.addEventListener('click', () => {
            editor?.classList.remove('hidden');
            editor?.querySelector('input[name="title"]')?.focus();
        });
        cancelBtn?.addEventListener('click', () => editor?.classList.add('hidden'));
        penBtn?.addEventListener('click', () => sketchpad?.classList.toggle('hidden'));

        if (canvas) {
            const ctx = canvas.getContext('2d');
            let drawing = false;
            const pos = (e) => {
                const r = canvas.getBoundingClientRect();
                const pt = e.touches ? e.touches[0] : e;
                return {
                    x: (pt.clientX - r.left) * (canvas.width / r.width),
                    y: (pt.clientY - r.top) * (canvas.height / r.height),
                };
            };
            const start = (e) => {
                drawing = true;
                const p = pos(e);
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
            };
            const move = (e) => {
                if (!drawing) return;
                const p = pos(e);
                ctx.strokeStyle = colorEl?.value || '#1c1917';
                ctx.lineWidth = Number(sizeEl?.value || 2);
                ctx.lineCap = 'round';
                ctx.lineTo(p.x, p.y);
                ctx.stroke();
            };
            const stop = () => { drawing = false; };

            canvas.addEventListener('mousedown', start);
            canvas.addEventListener('mousemove', move);
            window.addEventListener('mouseup', stop);
            canvas.addEventListener('touchstart', (e) => { e.preventDefault(); start(e); }, { passive: false });
            canvas.addEventListener('touchmove', (e) => { e.preventDefault(); move(e); }, { passive: false });
            window.addEventListener('touchend', stop);
            clearBtn?.addEventListener('click', () => ctx.clearRect(0, 0, canvas.width, canvas.height));
        }

        const nbModal = document.getElementById('notebook-reader-modal');
        const nbCourse = document.getElementById('nb-course');
        const nbTitle = document.getElementById('nb-title');
        const nbContent = document.getElementById('nb-content');
        const nbReadView = document.getElementById('nb-read-view');
        const nbEditForm = document.getElementById('nb-edit-form');
        const nbEditId = document.getElementById('nb-edit-id');
        const nbEditTitle = document.getElementById('nb-edit-title');
        const nbEditContent = document.getElementById('nb-edit-content');

        document.querySelectorAll('.notebook-card').forEach((card) => {
            card.addEventListener('click', () => {
                nbCourse.textContent = card.dataset.course || 'Course';
                nbTitle.textContent = card.dataset.title || '';
                nbContent.textContent = card.dataset.content || '';
                nbEditId.value = card.dataset.id || '';
                nbEditTitle.value = card.dataset.title || '';
                nbEditContent.value = card.dataset.content || '';
                nbEditForm.classList.add('hidden');
                nbReadView.classList.remove('hidden');
                nbModal.classList.remove('hidden');
            });
        });

        document.getElementById('nb-close')?.addEventListener('click', () => nbModal?.classList.add('hidden'));
        nbModal?.addEventListener('click', (e) => { if (e.target === nbModal) nbModal.classList.add('hidden'); });
        document.getElementById('nb-edit-toggle')?.addEventListener('click', () => {
            nbReadView.classList.add('hidden');
            nbEditForm.classList.remove('hidden');
        });
        document.getElementById('nb-edit-cancel')?.addEventListener('click', () => {
            nbEditForm.classList.add('hidden');
            nbReadView.classList.remove('hidden');
        });
    })();
</script>
