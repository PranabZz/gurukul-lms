@layout('app', ['title' => 'New assignment'])
<?php $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<?= component('ui/app-open', ['section' => 'assignments', 'title' => 'New assignment', 'subtitle' => 'Title, course, instructions and a due date are all you need.', 'crumbs' => ['Assignments' => '/assignments', 'New' => null]]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_300px] gap-6 items-start">
    <form action="/assignments" method="POST" enctype="multipart/form-data" class="card p-6 space-y-5" id="assignment-form" data-draft-key="gurukul:new-assignment">
        <?php csrf(); ?>
        <?= component('ui/assignment-fields', ['courses' => $courses, 'course' => $course, 'withAttachment' => true]) ?>
        <div class="flex flex-wrap items-center gap-2.5 pt-1">
            <button type="submit" name="status" value="published" class="btn btn-primary">Publish</button>
            <button type="submit" name="status" value="draft" class="btn btn-ghost">Save as draft</button>
            <span class="text-xs text-muted" data-draft-state aria-live="polite"></span>
        </div>
    </form>

    <aside class="space-y-4">
        <?php if ($templates): ?>
            <form action="" method="POST" class="card p-5 space-y-3" id="template-form">
                <?php csrf(); ?>
                <h2 class="text-[13px] font-semibold">Start from an existing assignment</h2>
                <p class="text-xs text-muted">Makes a draft copy you can edit.</p>
                <select class="field" id="template-select" required aria-label="Assignment to copy">
                    <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"><?= $e($t['title'] . ' · ' . $t['course_title']) ?></option><?php endforeach; ?>
                </select>
                <input type="hidden" name="course_id" id="template-course" value="<?= (int) $course ?>">
                <button class="btn btn-ghost w-full">Copy into this course</button>
            </form>
        <?php endif; ?>
        <div class="text-xs text-muted space-y-1.5 px-1">
            <p>Students are notified when you publish.</p>
            <p>The AI buttons open ChatGPT with a prompt built from what you typed. Paste back only what you want.</p>
        </div>
    </aside>
</div>
<script>
    (() => {
        // Keep an unsent form as a local draft, so a closed tab never loses work.
        const form = document.getElementById('assignment-form');
        const key = form.dataset.draftKey, state = form.querySelector('[data-draft-state]');
        const fields = ['title', 'instructions', 'due_at', 'max_marks', 'submission_type', 'rubric', 'course_id'];
        try {
            const saved = JSON.parse(localStorage.getItem(key) || 'null');
            if (saved && (saved.title || saved.instructions)) {
                fields.forEach((f) => { if (saved[f] !== undefined && form.elements[f]) form.elements[f].value = saved[f]; });
                state.textContent = 'Restored your unsaved draft.';
            }
        } catch {}
        let t;
        form.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(() => {
                const data = {}; fields.forEach((f) => { if (form.elements[f]) data[f] = form.elements[f].value; });
                localStorage.setItem(key, JSON.stringify(data));
                state.textContent = 'Draft kept on this device';
            }, 400);
        });
        form.addEventListener('submit', () => localStorage.removeItem(key));

        const tf = document.getElementById('template-form');
        if (tf) {
            const course = document.getElementById('a-course');
            tf.addEventListener('submit', () => {
                tf.action = '/assignments/' + document.getElementById('template-select').value + '/duplicate';
                document.getElementById('template-course').value = course.value;
            });
        }
    })();
</script>
<?= component('ui/app-close') ?>
