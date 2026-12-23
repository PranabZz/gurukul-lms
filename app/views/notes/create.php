@layout('app', ['title' => 'New Note · Gurukul'])
<?php
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$courses = $courses ?? [];
?>

<div class="min-h-screen bg-[#fffdf7] dark:bg-surface p-8 sm:p-12 pl-12 sm:pl-16 relative">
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
                <a href="/notes" class="h-7 px-2.5 inline-flex items-center text-xs text-muted hover:text-ink">Cancel</a>
                <button type="submit" class="h-7 px-3.5 rounded-control bg-brand text-white text-xs font-semibold hover:opacity-95 cursor-pointer">Publish Note</button>
            </div>
        </div>

        <input type="text" name="title" required maxlength="200" autofocus placeholder="Title" class="w-full bg-transparent border-0 p-0 text-2xl sm:text-3xl font-bold tracking-tight text-ink placeholder:text-stone-300 dark:placeholder:text-muted/40 focus:outline-none">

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
</div>

<script>
    (function () {
        const penBtn = document.getElementById('toggle-pen-btn');
        const sketchpad = document.getElementById('pen-sketchpad');
        const canvas = document.getElementById('note-canvas');
        const colorEl = document.getElementById('pen-color');
        const sizeEl = document.getElementById('pen-size');
        const clearBtn = document.getElementById('pen-clear');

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
    })();
</script>
