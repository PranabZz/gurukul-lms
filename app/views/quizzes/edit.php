@layout('app', ['title' => 'Edit · ' . ($quiz['title'] ?? 'Quiz')])
<?php
use App\Controllers\QuizController;
use App\Services\Dt;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$qid = (int) $quiz['id'];
$base = "/quizzes/{$qid}";
$locked = $attemptCount > 0;
$total = array_sum(array_column($questions, 'marks'));
$auto = count(array_filter($questions, fn ($q) => in_array($q['type'], QuizController::AUTO, true)));
$state = QuizController::state($quiz);
$stateChip = ['draft' => ['label' => 'Draft', 'variant' => 'neutral'], 'scheduled' => ['label' => 'Scheduled', 'variant' => 'brand'], 'open' => ['label' => 'Open', 'variant' => 'success'], 'closed' => ['label' => 'Closed']][$state];
$iconBtn = 'w-8 h-8 inline-flex items-center justify-center rounded-control text-muted hover:text-ink hover:bg-subtle';
ob_start(); ?>
<a href="<?= $base ?>/preview" target="_blank" class="btn btn-ghost">Preview as student</a>
<a href="<?= $base ?>/results" class="btn btn-ghost">Results</a>
<?php if ($quiz['status'] === 'draft'): ?>
    <form action="<?= $base ?>/publish" method="POST" onsubmit="return confirm('Publish to students now? They will be notified.')"><?php csrf(); ?><button class="btn btn-primary" <?= $questions ? '' : 'disabled' ?>>Publish</button></form>
<?php endif; ?>
<?php $actions = ob_get_clean(); ?>
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => $quiz['title'], 'subtitle' => $course['title'] . ' · ' . ($quiz['kind'] === 'exam' ? 'Exam' : 'Quiz'), 'crumbs' => ['Quizzes & exams' => '/quizzes', $quiz['title'] => null], 'actions' => $actions]) ?>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
    <div class="space-y-4 min-w-0">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-card border border-line bg-surface px-4 py-3 text-[13px] sticky top-0 z-10">
            <?= component('ui/chip', $stateChip) ?>
            <span><b class="tabular-nums" data-live-count><?= count($questions) ?></b> questions</span>
            <span><b class="tabular-nums" data-live-total><?= (int) $total ?></b> marks</span>
            <span class="text-muted"><?= $auto ?> auto-marked · <?= count($questions) - $auto ?> marked by you</span>
            <?php if ((float) $quiz['negative_marks'] > 0): ?><span class="text-danger text-xs">−<?= $e((float) $quiz['negative_marks']) ?> per wrong answer</span><?php endif; ?>
        </div>
        <?php if ($locked): ?><p class="rounded-card border border-line bg-warning/10 px-4 py-3 text-[13px]"><?= (int) $attemptCount ?> students have started, so questions are locked to keep marking fair. Settings can still change.</p><?php endif; ?>

        <?php if ($imported): ?>
            <section id="import" class="rounded-card border-2 border-brand/40 bg-surface p-5 space-y-3">
                <h2 class="text-[13px] font-semibold">Review <?= count($imported['questions']) ?> questions before adding</h2>
                <?php foreach ($imported['errors'] as $err): ?><p class="text-xs text-danger"><?= $e($err) ?></p><?php endforeach; ?>
                <ol class="space-y-2 text-[13px] max-h-96 overflow-y-auto">
                    <?php foreach ($imported['questions'] as $i => $q): $o = json_decode((string) $q['options_json'], true) ?: []; $k = json_decode((string) $q['answer_json'], true); ?>
                        <li class="rounded-control border border-line p-3">
                            <p class="text-xs text-muted"><?= $i + 1 ?> · <?= $e(QuizController::TYPES[$q['type']]) ?> · <?= (int) $q['marks'] ?> marks</p>
                            <p class="font-semibold whitespace-pre-line"><?= $e($q['prompt']) ?></p>
                            <?php foreach ($o as $oi => $opt): ?><p class="<?= in_array($oi, (array) $k, true) ? 'text-success font-semibold' : 'text-muted' ?>"><?= in_array($oi, (array) $k, true) ? '✓' : '○' ?> <?= $e($opt) ?></p><?php endforeach; ?>
                            <?php if (!$o && $k !== null): ?><p class="text-success font-semibold">Answer: <?= $e(is_array($k) ? implode(' · ', $k) : $k) ?></p><?php endif; ?>
                            <?php if ($q['explanation']): ?><p class="text-xs text-muted mt-1"><?= $e($q['explanation']) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <form action="<?= $base ?>/import" method="POST" class="flex gap-2">
                    <?php csrf(); ?>
                    <button name="step" value="add" class="btn btn-primary" <?= $imported['questions'] ? '' : 'disabled' ?>>Add these questions</button>
                    <button name="step" value="cancel" class="btn btn-ghost">Discard</button>
                </form>
            </section>
        <?php endif; ?>

        <?php if (!$questions): ?>
            <div class="rounded-card border border-dashed border-line"><?= component('ui/empty', ['title' => 'No questions yet', 'text' => 'Add one below, paste a list, or generate questions from a lesson.']) ?></div>
        <?php endif; ?>
        <ol id="qlist" class="space-y-2" data-reorder="<?= $base ?>/reorder">
            <?php foreach ($questions as $i => $q): $o = json_decode((string) $q['options_json'], true) ?: []; $k = json_decode((string) $q['answer_json'], true); $isAuto = in_array($q['type'], QuizController::AUTO, true); ?>
                <li id="q<?= (int) $q['id'] ?>" data-id="<?= (int) $q['id'] ?>" data-marks="<?= (int) $q['marks'] ?>" <?= $locked ? '' : 'draggable="true"' ?> class="group rounded-card border border-line bg-surface">
                    <div class="flex items-start gap-3 p-4">
                        <?php if (!$locked): ?><span class="mt-0.5 cursor-grab text-muted select-none" title="Drag to reorder" aria-hidden="true">⋮⋮</span><?php endif; ?>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                <span class="font-semibold text-ink" data-num><?= $i + 1 ?></span>
                                <span><?= $e(QuizController::TYPES[$q['type']]) ?></span>
                                <span class="inline-flex h-5 px-1.5 items-center rounded bg-subtle font-semibold text-ink tabular-nums"><?= (int) $q['marks'] ?> <?= (int) $q['marks'] === 1 ? 'mark' : 'marks' ?></span>
                                <span class="<?= $isAuto ? 'text-success' : 'text-[#b7791f] dark:text-warning' ?>"><?= $isAuto ? 'Auto-marked' : 'You mark it' ?></span>
                            </div>
                            <p class="font-semibold text-[13px] mt-1 whitespace-pre-line"><?= $e($q['prompt']) ?></p>
                            <?php if ($o): ?>
                                <ul class="mt-1.5 grid sm:grid-cols-2 gap-x-4 gap-y-0.5 text-[13px]">
                                    <?php foreach ($o as $oi => $opt): $right = in_array($oi, (array) $k, true); ?><li class="<?= $right ? 'text-success font-semibold' : 'text-muted' ?>"><?= $right ? '✓' : '○' ?> <?= $e($opt) ?></li><?php endforeach; ?>
                                </ul>
                            <?php elseif ($q['type'] === 'tf'): ?><p class="text-[13px] text-success font-semibold mt-1"><?= $k === 'true' ? 'True' : 'False' ?></p>
                            <?php elseif (is_array($k)): ?><p class="text-[13px] text-success font-semibold mt-1"><?= $e(implode(' · ', $k)) ?></p><?php endif; ?>
                            <?php if (!empty($q['explanation'])): ?><p class="text-xs text-muted mt-1.5">Why: <?= $e($q['explanation']) ?></p><?php endif; ?>
                        </div>
                        <?php if (!$locked): ?>
                            <div class="flex items-center gap-0.5 shrink-0">
                                <button type="button" class="<?= $iconBtn ?> text-xs font-semibold w-auto px-2" data-edit-toggle="#qe<?= (int) $q['id'] ?>">Edit</button>
                                <form action="<?= $base ?>/questions/<?= (int) $q['id'] ?>/duplicate" method="POST"><?php csrf(); ?><button class="<?= $iconBtn ?>" aria-label="Duplicate question <?= $i + 1 ?>" title="Duplicate"><?= component('ui/icon', ['name' => 'layers']) ?></button></form>
                                <form action="<?= $base ?>/questions/<?= (int) $q['id'] ?>/delete" method="POST" onsubmit="return confirm('Remove this question?')"><?php csrf(); ?><button class="<?= $iconBtn ?> hover:text-danger" aria-label="Remove question <?= $i + 1 ?>" title="Remove"><?= component('ui/icon', ['name' => 'x']) ?></button></form>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!$locked): ?>
                        <form id="qe<?= (int) $q['id'] ?>" hidden action="<?= $base ?>/questions/<?= (int) $q['id'] ?>/update" method="POST" class="px-4 pb-4 pt-3 border-t border-line space-y-3">
                            <?php csrf(); ?>
                            <?= component('ui/question-form', ['q' => $q, 'uid' => 'e' . (int) $q['id']]) ?>
                            <div class="flex gap-2"><button class="btn btn-primary h-9">Save question</button><button type="button" class="btn btn-ghost h-9" data-edit-toggle="#qe<?= (int) $q['id'] ?>">Cancel</button></div>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if (!$locked): ?>
            <section id="add" class="rounded-card border-2 border-brand/30 bg-surface">
                <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-4">
                    <h2 class="text-[13px] font-semibold">Question <?= count($questions) + 1 ?></h2>
                    <div class="flex rounded-control bg-subtle p-0.5 text-xs" role="tablist">
                        <?php foreach (['manual' => 'Build', 'paste' => 'Paste or generate', 'bank' => 'Question bank'] as $k => $label): ?>
                            <button type="button" role="tab" data-tab="<?= $k ?>" class="h-7 px-3 rounded-[8px] text-muted aria-selected:bg-surface aria-selected:text-ink aria-selected:font-semibold aria-selected:shadow-sm" aria-selected="<?= $k === 'manual' ? 'true' : 'false' ?>"><?= $label ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <form data-panel="manual" action="<?= $base ?>/questions" method="POST" class="p-5 space-y-4">
                    <?php csrf(); ?>
                    <?= component('ui/question-form', ['uid' => 'new']) ?>
                    <div class="flex items-center gap-3 pt-1 border-t border-line">
                        <button class="btn btn-primary mt-3">Add question</button>
                        <span class="text-xs text-muted mt-3 hidden sm:inline">or press Ctrl/⌘ + Enter</span>
                    </div>
                </form>
                <div data-panel="paste" hidden class="p-5 space-y-4">
                    <div class="rounded-control bg-subtle p-4 space-y-3">
                        <p class="text-[13px] font-semibold">Generate questions from a lesson</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="sr-only" for="gen-lesson">Lesson</label>
                            <select id="gen-lesson" class="field h-9 py-0 text-[13px] max-w-xs" data-lesson-url="<?= $base ?>/lessons/">
                                <option value="">Choose a lesson…</option>
                                <?php foreach ($lessons as $l): ?><option value="<?= (int) $l['id'] ?>"><?= $e($l['title']) ?></option><?php endforeach; ?>
                            </select>
                            <label class="text-[13px] flex items-center gap-1.5">Questions <input id="gen-count" type="number" min="1" max="30" value="5" class="field h-9 w-16 py-0"></label>
                            <input type="hidden" id="gen-title"><textarea id="gen-source" hidden></textarea>
                            <button type="button" id="gen-btn" disabled class="btn btn-ghost h-9" data-ai-prompt="Write {{#gen-count}} quiz questions for my students based on the lesson below. Mix single choice, multiple choice, true/false and short answers. Reply with ONLY the questions in exactly this format:&#10;&#10;Q: question text [marks]&#10;- wrong option&#10;* correct option&#10;- wrong option&#10;Explanation: one sentence on why the answer is right&#10;&#10;Q: a true or false statement [1]&#10;Answer: true&#10;Explanation: ...&#10;&#10;Q: a short answer question [1]&#10;Answer: accepted answer | another accepted spelling&#10;Explanation: ...&#10;&#10;Lesson: {{#gen-title}}&#10;&#10;{{#gen-source}}"><?= component('ui/icon', ['name' => 'sparkle']) ?> Generate with ChatGPT</button>
                        </div>
                        <p class="text-xs text-muted">ChatGPT opens with the lesson and the format. Paste its answer below and preview. Nothing is added until you confirm, and the quiz stays a draft.</p>
                    </div>
                    <form action="<?= $base ?>/import" method="POST" class="space-y-3">
                        <?php csrf(); ?>
                        <label class="label" for="import-text">Paste questions</label>
                        <textarea id="import-text" name="text" rows="10" required class="field h-auto py-2.5 font-mono text-xs" placeholder="Q: Which verb creates a resource? [2]&#10;- GET&#10;* POST&#10;Explanation: POST sends new data.&#10;&#10;Q: PHP 8 has enums.&#10;Answer: true&#10;&#10;Q: Laravel's ORM is called ___&#10;Answer: Eloquent&#10;&#10;Q: Explain middleware. [5]&#10;Type: written"><?= $e($imported['text'] ?? '') ?></textarea>
                        <button name="step" value="preview" class="btn btn-primary">Preview questions</button>
                    </form>
                </div>
                <form data-panel="bank" hidden action="<?= $base ?>/bank" method="POST" class="p-5 space-y-3">
                    <?php csrf(); ?>
                    <?php if (!$bank): ?>
                        <p class="text-[13px] text-muted">Questions from your other quizzes appear here so you can reuse them.</p>
                    <?php else: ?>
                        <input type="search" class="field h-9" placeholder="Search your questions" data-bank-search aria-label="Search question bank">
                        <ul class="max-h-80 overflow-y-auto divide-y divide-line rounded-control border border-line">
                            <?php foreach ($bank as $b): ?>
                                <li data-bank-item="<?= $e(mb_strtolower($b['prompt'] . ' ' . $b['quiz_title'])) ?>">
                                    <label class="flex items-start gap-3 px-3 py-2.5 text-[13px] cursor-pointer hover:bg-subtle">
                                        <input type="checkbox" name="ids[]" value="<?= (int) $b['id'] ?>" class="mt-0.5 w-4 h-4 accent-[#7047eb]">
                                        <span class="min-w-0"><span class="block truncate"><?= $e($b['prompt']) ?></span><span class="block text-[11px] text-muted"><?= $e(QuizController::TYPES[$b['type']] . ' · ' . $b['marks'] . ' marks · ' . $b['quiz_title']) ?></span></span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <button class="btn btn-primary">Copy selected</button>
                    <?php endif; ?>
                </form>
            </section>
        <?php endif; ?>
    </div>

    <aside class="space-y-4 xl:sticky xl:top-6">
        <form id="settings-form" action="<?= $base ?>/settings" method="POST" class="rounded-card border border-line bg-surface p-5 space-y-4">
            <?php csrf(); ?>
            <div class="flex items-center justify-between"><h2 class="text-[13px] font-semibold">Settings</h2><span class="text-xs text-muted" data-save-state aria-live="polite">Changes save automatically</span></div>
            <?= component('ui/quiz-settings', ['quiz' => $quiz, 'compact' => true]) ?>
            <noscript><button class="btn btn-primary">Save settings</button></noscript>
        </form>
        <div class="rounded-card border border-line bg-surface p-5 space-y-2">
            <form action="<?= $base ?>/duplicate" method="POST"><?php csrf(); ?><button class="btn btn-ghost w-full">Duplicate as a new draft</button></form>
            <form action="<?= $base ?>/delete" method="POST" onsubmit="return confirm('Delete this and all attempts? This cannot be undone.')"><?php csrf(); ?><button class="w-full text-xs font-semibold text-danger hover:underline pt-1">Delete</button></form>
        </div>
    </aside>
</div>
<script src="<?= asset('js/question-builder.js') ?>"></script>
<script>
    (() => {
        const csrf = document.querySelector('input[name=csrf_token]')?.value || '';

        document.querySelectorAll('[data-edit-toggle]').forEach((b) => b.addEventListener('click', () => {
            const form = document.querySelector(b.dataset.editToggle);
            form.hidden = !form.hidden;
            if (!form.hidden) form.querySelector('textarea')?.focus();
        }));

        // Add / paste / bank tabs.
        const tabs = document.querySelectorAll('[data-tab]');
        const show = (k) => {
            tabs.forEach((t) => t.setAttribute('aria-selected', String(t.dataset.tab === k)));
            document.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== k; });
        };
        tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.tab)));
        if (location.hash === '#add' || !document.querySelector('#qlist li')) document.getElementById('qp-new')?.focus({ preventScroll: location.hash !== '#add' });
        if (location.hash === '#import' && document.getElementById('import-text')?.value) show('paste');

        // Question bank search.
        document.querySelector('[data-bank-search]')?.addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase();
            document.querySelectorAll('[data-bank-item]').forEach((li) => { li.hidden = q && !li.dataset.bankItem.includes(q); });
        });

        // Lesson text for the generator prompt.
        const lesson = document.getElementById('gen-lesson'), genBtn = document.getElementById('gen-btn');
        lesson?.addEventListener('change', async () => {
            genBtn.disabled = true;
            if (!lesson.value) return;
            const res = await fetch(lesson.dataset.lessonUrl + lesson.value);
            if (!res.ok) return window.toast?.error('Could not load that lesson.');
            const data = await res.json();
            document.getElementById('gen-title').value = data.title;
            document.getElementById('gen-source').value = data.text || '(This lesson has no text yet.)';
            genBtn.disabled = false;
        });

        // Drag and drop reorder.
        const list = document.getElementById('qlist');
        let dragged = null;
        const renumber = () => list.querySelectorAll('[data-num]').forEach((n, i) => { n.textContent = i + 1; });
        list?.addEventListener('dragstart', (e) => { dragged = e.target.closest('li'); dragged?.classList.add('opacity-50'); });
        list?.addEventListener('dragend', async () => {
            if (!dragged) return;
            dragged.classList.remove('opacity-50'); dragged = null; renumber();
            const order = [...list.children].map((li) => li.dataset.id);
            const res = await fetch(list.dataset.reorder, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ order }) });
            window.toast?.[res.ok ? 'success' : 'error'](res.ok ? 'Order saved' : 'Could not save the order', 1800);
        });
        list?.addEventListener('dragover', (e) => {
            if (!dragged) return;
            e.preventDefault();
            const over = e.target.closest('li');
            if (!over || over === dragged) return;
            const after = e.clientY > over.getBoundingClientRect().top + over.offsetHeight / 2;
            list.insertBefore(dragged, after ? over.nextSibling : over);
        });

        // Settings autosave.
        const sf = document.getElementById('settings-form'), state = sf.querySelector('[data-save-state]');
        let t;
        const save = async () => {
            state.textContent = 'Saving…';
            try {
                const res = await fetch(sf.action, { method: 'POST', body: new FormData(sf), headers: { 'X-Requested-With': 'fetch' } });
                const data = await res.json();
                state.textContent = res.ok ? 'Saved' : (data.error || 'Not saved');
                state.classList.toggle('text-danger', !res.ok);
            } catch { state.textContent = 'Offline, not saved'; }
        };
        const scheduleSave = () => { clearTimeout(t); t = setTimeout(save, 500); };
        sf.addEventListener('input', scheduleSave);
        sf.addEventListener('change', scheduleSave);
        sf.addEventListener('submit', (e) => { e.preventDefault(); save(); });
    })();
</script>
<?= component('ui/app-close') ?>
