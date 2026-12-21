@layout('app', ['title' => ($quiz['title'] ?? 'Quiz')])
<?php
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$qid = (int) $quiz['id'];
$base = $attempt ? "/quizzes/{$qid}/attempts/" . (int) $attempt['id'] : '';
$n = count($questions);
$requireFullscreen = !$preview && !empty($requireFullscreen);
$blockTabSwitch = !$preview && !empty($blockTabSwitch);
$blockCopy = !$preview && !empty($blockCopy);
$hasProctor = $requireFullscreen || $blockTabSwitch || $blockCopy;
$maxViolations = (int) ($maxViolations ?? \App\Controllers\QuizController::MAX_VIOLATIONS);
$initialViolations = (int) ($attempt['violations_count'] ?? 0);
?>
<style>
    <?php if ($blockCopy): ?>
    body.exam-no-copy {
        user-select: none;
        -webkit-user-select: none;
        -webkit-touch-callout: none;
    }
    body.exam-no-copy input,
    body.exam-no-copy textarea {
        user-select: text;
        -webkit-user-select: text;
    }
    body.exam-no-copy img,
    body.exam-no-copy video,
    body.exam-no-copy audio,
    body.exam-no-copy svg,
    body.exam-no-copy canvas {
        -webkit-user-drag: none;
        user-drag: none;
        pointer-events: none;
    }
    @media print {
        body.exam-no-copy { display: none !important; }
    }
    <?php endif; ?>
    #exam-shell.exam-blurred {
        filter: blur(12px);
        pointer-events: none;
        user-select: none;
    }
</style>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen <?= $blockCopy ? 'exam-no-copy' : '' ?>">
<?= component('toaster') ?>

<?php if ($hasProctor): ?>
<!-- Exam Protocol Gate (shown on load when fullscreen is required, or on violation) -->
<div id="proctor-gate" class="<?= $requireFullscreen ? '' : 'hidden' ?> fixed inset-0 z-50 bg-canvas/95 backdrop-blur-md flex items-center justify-center p-5">
    <div class="card max-w-md w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-line">
        <div class="space-y-1.5">
            <p id="proctor-eyebrow" class="text-xs font-semibold uppercase tracking-wider text-brand">Exam Protocols</p>
            <h1 id="proctor-title" class="text-xl font-semibold text-ink"><?= $e($quiz['title']) ?></h1>
            <p id="proctor-msg" class="text-[13px] text-muted leading-relaxed">
                Your teacher enabled the following exam protocols for this quiz.
            </p>
        </div>

        <ul class="space-y-2.5 text-[13px] text-ink rounded-control bg-subtle p-4">
            <?php if ($requireFullscreen): ?>
                <li class="flex items-start gap-2.5">
                    <span class="text-brand font-bold shrink-0">•</span>
                    <span><strong>Fullscreen required.</strong> Exiting fullscreen locks the quiz and logs a violation.</span>
                </li>
            <?php endif; ?>
            <?php if ($blockTabSwitch): ?>
                <li class="flex items-start gap-2.5">
                    <span class="text-brand font-bold shrink-0">•</span>
                    <span><strong>No tab or window switching.</strong> Leaving this tab is logged as a violation.</span>
                </li>
            <?php endif; ?>
            <?php if ($blockCopy): ?>
                <li class="flex items-start gap-2.5">
                    <span class="text-brand font-bold shrink-0">•</span>
                    <span><strong>No copying text or media.</strong> Copy/paste, right-click, media drag, print, and DevTools shortcuts are blocked and logged.</span>
                </li>
            <?php endif; ?>
            <?php if ($maxViolations > 0): ?>
                <li class="flex items-start gap-2.5 text-muted text-xs pt-1 border-t border-line">
                    <span>Reaching <strong class="text-ink"><?= $maxViolations ?> <?= $maxViolations === 1 ? 'violation' : 'violations' ?></strong> automatically submits your quiz.</span>
                </li>
            <?php endif; ?>
        </ul>

        <div id="proctor-strike-box" class="<?= $initialViolations > 0 ? '' : 'hidden' ?> rounded-control border border-danger/40 bg-danger/10 px-3.5 py-2.5 text-xs text-danger font-medium">
            Violations recorded: <span id="proctor-gate-count"><?= $initialViolations ?></span><?= $maxViolations > 0 ? ' / ' . $maxViolations : '' ?>
        </div>

        <button type="button" id="enter-fullscreen-btn" class="btn btn-primary w-full h-11 text-[14px]">
            <?= $requireFullscreen ? 'Enter Fullscreen &amp; Continue →' : 'Return to Quiz →' ?>
        </button>
    </div>
</div>
<?php endif; ?>

<div id="exam-shell" class="<?= $requireFullscreen ? 'exam-blurred' : '' ?>">
<?php if ($preview): ?><div class="bg-brand text-white text-center text-xs font-semibold py-1.5">Preview: this is what students see. Answers are not saved and the timer does not run.</div><?php endif; ?>
<header class="sticky top-0 z-20 bg-canvas/90 backdrop-blur border-b border-line">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 h-14 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[11px] text-muted truncate"><?= $e($course['title']) ?></p>
            <p class="text-[13px] font-semibold truncate"><?= $e($quiz['title']) ?></p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <span id="save-state" class="hidden sm:inline text-xs text-muted" aria-live="polite"><?= $preview ? '' : 'Answers save automatically' ?></span>
            <?php if ($hasProctor): ?>
                <span id="violation-badge" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-full border text-xs font-semibold tabular-nums <?= $initialViolations > 0 ? 'border-danger/50 bg-danger/10 text-danger' : 'border-line bg-surface text-muted' ?>" title="Proctoring violations">
                    Flags: <span id="violation-count"><?= $initialViolations ?></span><?= $maxViolations > 0 ? '/' . $maxViolations : '' ?>
                </span>
            <?php endif; ?>
            <?php if ($remaining !== null): ?>
                <span class="h-9 px-3 inline-flex items-center gap-2 rounded-full border border-line bg-surface text-[13px] font-semibold tabular-nums" role="timer">
                    <span id="quiz-timer" data-remaining="<?= (int) $remaining ?>" <?= $preview ? 'data-frozen' : '' ?>>--:--</span>
                </span>
            <?php endif; ?>
            <?= component('theme-toggle', ['class' => 'w-9 h-9 inline-flex items-center justify-center rounded-full border border-line !text-muted hover:!text-ink']) ?>
        </div>
    </div>
    <div class="h-1 bg-subtle"><div id="progress" class="h-1 bg-brand transition-all" style="width:0%"></div></div>
</header>

<form id="quiz-form"
      action="<?= $preview ? '#' : $base . '/submit' ?>"
      method="POST"
      data-save="<?= $preview ? '' : $base . '/save' ?>"
      data-violation="<?= $hasProctor ? $base . '/violation' : '' ?>"
      data-require-fullscreen="<?= $requireFullscreen ? '1' : '0' ?>"
      data-block-tab="<?= $blockTabSwitch ? '1' : '0' ?>"
      data-block-copy="<?= $blockCopy ? '1' : '0' ?>"
      data-max-violations="<?= $maxViolations ?>"
      data-initial-violations="<?= $initialViolations ?>"
      class="max-w-7xl mx-auto px-5 sm:px-8 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_280px] gap-10">
    <?php csrf(); ?>
    <input type="hidden" name="proctor_auto_submit" id="proctor-auto-submit" value="0">
    <div class="space-y-6 min-w-0">
        <?php if ($quiz['description']): ?><p class="text-[13px] text-muted whitespace-pre-line rounded-control bg-subtle p-4"><?= $e($quiz['description']) ?></p><?php endif; ?>
        <?php foreach ($questions as $i => $q):
            $id = (int) $q['id'];
            $opts = json_decode((string) $q['options_json'], true) ?: [];
            $ans = $answers[$id] ?? null;
            $name = "answers[{$id}]";
            $choice = 'flex items-center gap-3 rounded-control border border-line px-4 py-3 text-[14px] cursor-pointer hover:bg-subtle has-[:checked]:border-brand has-[:checked]:bg-brand/5';
        ?>
            <fieldset class="space-y-4" data-question="<?= $i ?>" data-qid="<?= $id ?>">
                <legend class="w-full">
                    <span class="flex items-center justify-between text-xs text-muted">
                        <span>Question <?= $i + 1 ?> of <?= $n ?></span>
                        <span><?= (int) $q['marks'] ?> <?= (int) $q['marks'] === 1 ? 'mark' : 'marks' ?></span>
                    </span>
                    <span class="block text-lg font-semibold mt-2 whitespace-pre-line"><?= $e($q['prompt']) ?></span>
                </legend>
                <?php if ($q['type'] === 'mcq' || $q['type'] === 'multi'): ?>
                    <?php if ($q['type'] === 'multi'): ?><p class="text-xs text-muted">Select all that apply.</p><?php endif; ?>
                    <div class="space-y-2">
                        <?php foreach ($optionOrder[$id] ?? array_keys($opts) as $oi): $checked = $q['type'] === 'mcq' ? (string) $ans === (string) $oi : in_array((string) $oi, (array) $ans, true); ?>
                            <label class="<?= $choice ?>">
                                <input type="<?= $q['type'] === 'mcq' ? 'radio' : 'checkbox' ?>" name="<?= $name ?><?= $q['type'] === 'multi' ? '[]' : '' ?>" value="<?= (int) $oi ?>" <?= $checked ? 'checked' : '' ?> class="w-4 h-4 accent-[#7047eb]">
                                <?= $e($opts[$oi] ?? '') ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($q['type'] === 'tf'): ?>
                    <div class="grid grid-cols-2 gap-2 max-w-sm">
                        <?php foreach (['true' => 'True', 'false' => 'False'] as $v => $label): ?>
                            <label class="<?= $choice ?>"><input type="radio" name="<?= $name ?>" value="<?= $v ?>" <?= $ans === $v ? 'checked' : '' ?> class="w-4 h-4 accent-[#7047eb]"> <?= $label ?></label>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($q['type'] === 'long'): ?>
                    <textarea name="<?= $name ?>" rows="8" maxlength="10000" class="field h-auto py-3 text-[14px]" aria-label="Your answer"><?= $e($ans ?? '') ?></textarea>
                <?php else: ?>
                    <input name="<?= $name ?>" maxlength="500" value="<?= $e($ans ?? '') ?>" class="field text-[14px]" autocomplete="off" aria-label="Your answer">
                <?php endif; ?>
                <label class="inline-flex items-center gap-2 text-xs text-muted cursor-pointer select-none">
                    <input type="checkbox" class="w-3.5 h-3.5 accent-[#f5a524]" data-review="<?= $id ?>"> Mark for review
                </label>
            </fieldset>
        <?php endforeach; ?>
        <div class="flex items-center justify-between gap-3 pt-2 border-t border-line">
            <button type="button" class="btn btn-ghost" data-step="-1">← Previous</button>
            <button type="button" class="btn btn-ghost" data-step="1">Next →</button>
            <?php if (!$preview): ?><button type="button" class="btn btn-primary" data-open-submit hidden data-last-submit>Submit answers</button><?php endif; ?>
        </div>
    </div>

    <aside class="lg:sticky lg:top-24 self-start space-y-4">
        <div>
            <p class="text-xs text-muted mb-2"><span id="answered-count">0</span> of <?= $n ?> answered</p>
            <nav class="grid grid-cols-6 lg:grid-cols-5 gap-1.5" aria-label="Questions">
                <?php foreach ($questions as $i => $q): ?>
                    <button type="button" data-goto="<?= $i ?>" class="h-9 rounded-control border border-line text-xs font-semibold tabular-nums relative" aria-label="Question <?= $i + 1 ?>"><?= $i + 1 ?></button>
                <?php endforeach; ?>
            </nav>
            <p class="text-[11px] text-muted mt-2 flex flex-wrap gap-x-3 gap-y-1">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-brand"></span>Answered</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-warning"></span>For review</span>
            </p>
        </div>
        <?php if ($preview): ?>
            <button type="button" class="btn btn-ghost w-full" onclick="window.close()">Close preview</button>
        <?php else: ?>
            <button type="button" class="btn btn-primary w-full" data-open-submit>Submit answers</button>
        <?php endif; ?>
    </aside>

    <dialog id="submit-dialog" class="rounded-card border border-line bg-surface text-ink p-0 backdrop:bg-black/50 w-[min(92vw,420px)]">
        <div class="p-6 space-y-3">
            <h2 class="text-base font-semibold">Submit your answers?</h2>
            <p class="text-[13px] text-muted" id="submit-summary"></p>
            <p class="text-[13px] text-muted">You cannot change them afterwards.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-ghost" data-close-submit>Keep working</button>
                <button type="submit" class="btn btn-primary" data-final-submit>Submit</button>
            </div>
        </div>
    </dialog>
</form>
</div>

<script>
    (() => {
        const form = document.getElementById('quiz-form');
        const qs = [...form.querySelectorAll('[data-question]')];
        const nav = [...form.querySelectorAll('[data-goto]')];
        const preview = !form.dataset.save;
        const reviewKey = 'gurukul:review:' + (form.dataset.save || 'preview');
        let current = 0, dirty = false, submitting = false;
        const review = new Set(JSON.parse(localStorage.getItem(reviewKey) || '[]'));

        const answered = (fs) => [...fs.querySelectorAll('input:not([data-review]), textarea')].some((i) => ((i.type === 'radio' || i.type === 'checkbox') ? i.checked : i.value.trim() !== ''));
        const paint = () => {
            let count = 0;
            qs.forEach((fs, i) => {
                const a = answered(fs); if (a) count++;
                const r = review.has(fs.dataset.qid);
                nav[i].className = 'h-9 rounded-control border text-xs font-semibold tabular-nums ' +
                    (r ? 'bg-warning/20 border-warning text-ink ' : a ? 'bg-brand border-brand text-white ' : 'border-line text-muted ') +
                    (i === current ? 'ring-2 ring-offset-2 ring-offset-canvas ring-brand' : '');
                fs.querySelector('[data-review]').checked = r;
            });
            document.getElementById('answered-count').textContent = count;
            document.getElementById('progress').style.width = (qs.length ? count / qs.length * 100 : 0) + '%';
            return count;
        };
        const go = (i) => {
            current = Math.max(0, Math.min(qs.length - 1, i));
            qs.forEach((fs, k) => { fs.hidden = k !== current; });
            form.querySelector('[data-step="-1"]').disabled = current === 0;
            const last = current === qs.length - 1;
            form.querySelector('[data-step="1"]').hidden = last;
            const fin = form.querySelector('[data-last-submit]'); if (fin) fin.hidden = !last;
            paint();
        };
        nav.forEach((b) => b.addEventListener('click', () => go(Number(b.dataset.goto))));
        form.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => go(current + Number(b.dataset.step))));
        form.querySelectorAll('[data-review]').forEach((c) => c.addEventListener('change', () => {
            c.checked ? review.add(c.dataset.review) : review.delete(c.dataset.review);
            localStorage.setItem(reviewKey, JSON.stringify([...review]));
            paint();
        }));
        form.addEventListener('input', (e) => { if (!e.target.matches('[data-review]')) { dirty = true; paint(); } });
        go(0);

        // Submit confirmation with a summary of what is left.
        const dlg = document.getElementById('submit-dialog');
        form.querySelectorAll('[data-open-submit]').forEach((b) => b.addEventListener('click', () => {
            const left = qs.length - paint();
            document.getElementById('submit-summary').textContent = (left ? left + ' unanswered' : 'All questions answered') + (review.size ? ' · ' + review.size + ' marked for review.' : '.');
            dlg.showModal();
        }));
        form.querySelector('[data-close-submit]').addEventListener('click', () => dlg.close());
        form.addEventListener('submit', (e) => {
            if (preview) { e.preventDefault(); return; }
            submitting = true; localStorage.removeItem(reviewKey);
        });

        if (preview) return;

        // Autosave every 15s and when the tab is hidden.
        const state = document.getElementById('save-state');
        const save = async () => {
            if (!dirty || submitting) return;
            dirty = false;
            try {
                const res = await fetch(form.dataset.save, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } });
                state.textContent = res.ok ? 'Saved ' + new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) : 'Time is up';
            } catch { dirty = true; state.textContent = 'Offline, will retry'; }
        };
        setInterval(save, 15000);
        document.addEventListener('visibilitychange', () => { if (document.hidden) save(); });

        // ============================================================
        // Per-Quiz Configurable Exam Proctoring Protocols
        // ============================================================
        const requireFs = form.dataset.requireFullscreen === '1';
        const blockTab = form.dataset.blockTab === '1';
        const blockCopy = form.dataset.blockCopy === '1';
        const maxViolations = Number(form.dataset.maxViolations || 0);
        const csrfToken = form.querySelector('input[name="csrf_token"]')?.value || '';

        if (requireFs || blockTab || blockCopy) {
            const shell = document.getElementById('exam-shell');
            const gate = document.getElementById('proctor-gate');
            const gateBtn = document.getElementById('enter-fullscreen-btn');
            const gateTitle = document.getElementById('proctor-title');
            const gateMsg = document.getElementById('proctor-msg');
            const gateEyebrow = document.getElementById('proctor-eyebrow');
            const strikeBox = document.getElementById('proctor-strike-box');
            const gateCount = document.getElementById('proctor-gate-count');
            const badge = document.getElementById('violation-badge');
            const badgeCount = document.getElementById('violation-count');

            let examStarted = !requireFs;
            let violations = Number(form.dataset.initialViolations || 0);
            let lastTabViolationAt = 0;
            let lastCopyViolationAt = 0;

            const isFullscreen = () => Boolean(document.fullscreenElement || document.webkitFullscreenElement);

            const requestFs = async () => {
                const el = document.documentElement;
                try {
                    if (el.requestFullscreen) await el.requestFullscreen();
                    else if (el.webkitRequestFullscreen) await el.webkitRequestFullscreen();
                } catch (_) {}
            };

            const updateViolationUI = (count) => {
                violations = count;
                if (badgeCount) badgeCount.textContent = String(count);
                if (gateCount) gateCount.textContent = String(count);
                if (count > 0) {
                    strikeBox?.classList.remove('hidden');
                    if (badge) {
                        badge.classList.remove('border-line', 'bg-surface', 'text-muted');
                        badge.classList.add('border-danger/50', 'bg-danger/10', 'text-danger');
                    }
                }
            };

            const showGate = (eyebrow, title, msg) => {
                if (gateEyebrow) gateEyebrow.textContent = eyebrow;
                if (gateTitle) gateTitle.textContent = title;
                if (gateMsg) gateMsg.textContent = msg;
                shell?.classList.add('exam-blurred');
                gate?.classList.remove('hidden');
            };

            const hideGate = () => {
                gate?.classList.add('hidden');
                shell?.classList.remove('exam-blurred');
            };

            const limitLabel = (next) => maxViolations > 0 ? ` (${next}/${maxViolations})` : ` (${next})`;

            const reportViolation = async (type, warningText) => {
                if (submitting || !form.dataset.violation) return;
                await save();
                try {
                    const body = new URLSearchParams({ csrf_token: csrfToken, type });
                    const res = await fetch(form.dataset.violation, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrfToken },
                        body: body.toString(),
                    });
                    const data = await res.json();
                    if (data && typeof data.count === 'number') {
                        updateViolationUI(data.count);
                        if (data.auto_submit && !submitting) {
                            submitting = true;
                            document.getElementById('proctor-auto-submit').value = '1';
                            if (typeof window.toast === 'function') window.toast('Maximum violations reached. Auto-submitting quiz...', 'error', 4000);
                            window.location.href = form.action.replace(/\/submit$/, '/result');
                            return;
                        }
                    }
                } catch (_) {}
                if (warningText && typeof window.toast === 'function') {
                    window.toast(warningText, 'warning', 4500);
                }
            };

            gateBtn?.addEventListener('click', async () => {
                if (requireFs) {
                    await requestFs();
                    examStarted = true;
                    if (isFullscreen()) {
                        hideGate();
                    } else if (typeof window.toast === 'function') {
                        window.toast('Fullscreen permission is required to continue this quiz.', 'error', 4000);
                    }
                } else {
                    examStarted = true;
                    hideGate();
                }
            });

            if (requireFs) {
                const onFsChange = () => {
                    if (!examStarted || submitting) return;
                    if (!isFullscreen()) {
                        save();
                        showGate(
                            'Fullscreen Exited',
                            'Return to Fullscreen to Continue',
                            'Exiting fullscreen during this quiz is logged as a violation. Click below to re-enter fullscreen.'
                        );
                        reportViolation('fullscreen_exit', `Violation recorded: Exited fullscreen${limitLabel(violations + 1)}.`);
                    } else {
                        hideGate();
                    }
                };
                document.addEventListener('fullscreenchange', onFsChange);
                document.addEventListener('webkitfullscreenchange', onFsChange);
            }

            if (blockTab) {
                const onLeaveTab = () => {
                    if (!examStarted || submitting) return;
                    const now = Date.now();
                    if (now - lastTabViolationAt < 1000) return;
                    lastTabViolationAt = now;
                    save();
                    showGate(
                        'Tab Switch Detected',
                        'Stay on the Quiz Window',
                        'Switching tabs or leaving the quiz window is not allowed and has been logged.' +
                        (maxViolations > 0 ? ` Reaching ${maxViolations} violations will auto-submit your quiz.` : '')
                    );
                    reportViolation('tab_switch', `Violation recorded: Tab or window switch${limitLabel(violations + 1)}.`);
                };
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) onLeaveTab();
                });
                window.addEventListener('blur', onLeaveTab);
            }

            if (blockCopy) {
                const handleCopyAttempt = (e, label) => {
                    e.preventDefault();
                    if (!examStarted || submitting) return;
                    const now = Date.now();
                    if (now - lastCopyViolationAt > 1500) {
                        lastCopyViolationAt = now;
                        reportViolation('copy_attempt', `${label} is disabled and logged${limitLabel(violations + 1)}.`);
                    }
                };

                document.addEventListener('copy', (e) => handleCopyAttempt(e, 'Copying'));
                document.addEventListener('cut', (e) => handleCopyAttempt(e, 'Cutting'));
                document.addEventListener('paste', (e) => handleCopyAttempt(e, 'Pasting'));
                document.addEventListener('contextmenu', (e) => handleCopyAttempt(e, 'Right-click'));
                document.addEventListener('dragstart', (e) => handleCopyAttempt(e, 'Dragging media'));
                document.addEventListener('drop', (e) => handleCopyAttempt(e, 'Dropping content'));
                document.addEventListener('selectstart', (e) => {
                    if (!e.target.closest('input, textarea')) e.preventDefault();
                });
                window.addEventListener('beforeprint', (e) => handleCopyAttempt(e, 'Printing'));

                document.addEventListener('keydown', (e) => {
                    const mod = e.ctrlKey || e.metaKey;
                    const key = (e.key || '').toLowerCase();
                    const inInput = Boolean(e.target && e.target.closest && e.target.closest('input, textarea'));
                    if (
                        key === 'f12' ||
                        key === 'printscreen' ||
                        (mod && ['c', 'x', 'v', 's', 'p', 'u'].includes(key)) ||
                        (mod && key === 'a' && !inInput) ||
                        (mod && e.shiftKey && ['i', 'j', 'c'].includes(key))
                    ) {
                        handleCopyAttempt(e, 'This shortcut');
                    }
                });
            }
        }

        // Display only: the server decides when time is up.
        const timer = document.getElementById('quiz-timer');
        if (timer) {
            const end = Date.now() + Number(timer.dataset.remaining) * 1000;
            const tick = () => {
                const left = Math.max(0, Math.round((end - Date.now()) / 1000));
                timer.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
                timer.parentElement.classList.toggle('text-danger', left <= 60);
                if (left === 0 && !submitting) { submitting = true; form.submit(); return; }
                setTimeout(tick, 1000);
            };
            tick();
        }
    })();
    (() => { // preview: static timer
        const t = document.querySelector('#quiz-timer[data-frozen]');
        if (t) { const s = Number(t.dataset.remaining); t.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':00'; }
    })();
</script>
</body>
</html>
