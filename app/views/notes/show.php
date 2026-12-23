@layout('app', ['title' => htmlspecialchars((string) ($note['title'] ?? 'Note'), ENT_QUOTES, 'UTF-8') . ' · Gurukul'])
<?php
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<div class="min-h-screen bg-[#fffdf7] dark:bg-surface p-8 sm:p-12 pl-12 sm:pl-16 relative">
    <span class="pointer-events-none fixed inset-y-0 left-8 sm:left-11 w-px bg-rose-400/70"></span>

    <div class="w-full max-w-5xl mx-auto">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <a href="/notes" class="text-xs text-muted hover:text-ink">← Notes</a>
                <span class="text-[11px] font-medium px-2.5 py-0.5 rounded bg-subtle text-muted"><?= $e($note['course_title'] ?? 'Course') ?></span>
            </div>
            <button type="button" id="nb-edit-toggle" class="text-xs font-medium text-brand hover:underline cursor-pointer">Edit</button>
        </div>

        <div id="nb-read-view" class="space-y-4">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink leading-tight"><?= $e($note['title']) ?></h1>
            <div class="text-[15px] leading-[32px] text-ink/90 whitespace-pre-wrap min-h-[65vh]" style="background-image: repeating-linear-gradient(transparent, transparent 31px, rgba(120, 113, 108, 0.16) 31px, rgba(120, 113, 108, 0.16) 32px); background-attachment: local;"><?= $e($note['content']) ?></div>
        </div>

        <form id="nb-edit-form" action="/notes/edit" method="POST" class="hidden space-y-4">
            <?php csrf(); ?>
            <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
            <input type="text" name="title" value="<?= $e($note['title']) ?>" required maxlength="200" class="w-full bg-transparent border-b border-stone-300 dark:border-line pb-2 text-2xl sm:text-3xl font-bold text-ink focus:outline-none focus:border-brand">
            <textarea name="content" rows="16" required class="w-full min-h-[65vh] bg-transparent border-0 p-0 text-[15px] leading-[32px] text-ink/90 focus:outline-none resize-y" style="background-image: repeating-linear-gradient(transparent, transparent 31px, rgba(120, 113, 108, 0.16) 31px, rgba(120, 113, 108, 0.16) 32px); background-attachment: local;"><?= $e($note['content']) ?></textarea>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" id="nb-edit-cancel" class="text-xs text-muted hover:text-ink cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-1.5 rounded-control bg-brand text-white text-xs font-semibold cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const readView = document.getElementById('nb-read-view');
        const editForm = document.getElementById('nb-edit-form');
        document.getElementById('nb-edit-toggle')?.addEventListener('click', () => {
            readView?.classList.add('hidden');
            editForm?.classList.remove('hidden');
        });
        document.getElementById('nb-edit-cancel')?.addEventListener('click', () => {
            editForm?.classList.add('hidden');
            readView?.classList.remove('hidden');
        });
    })();
</script>
