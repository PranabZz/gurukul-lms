// Quiz question builder: type buttons, option rows with a correct tick, accepted answers, marks stepper.
// Every [data-qform] on the page is independent (the add form and each inline edit form).
(function () {
    function init(f) {
        const typeInput = f.querySelector('[data-qtype]');
        const opts = f.querySelector('[data-opts]');
        const tpl = f.querySelector('[data-opt-template]');
        let next = opts ? opts.querySelectorAll('[data-opt-row]').length : 0;

        const sync = () => {
            const t = typeInput.value;
            f.querySelectorAll('[data-type-btn]').forEach((b) => b.setAttribute('aria-checked', String(b.dataset.typeBtn === t)));
            f.querySelectorAll('[data-for]').forEach((el) => {
                const on = el.dataset.for.split(' ').includes(t);
                el.hidden = !on;
                el.querySelectorAll('input, textarea').forEach((i) => { i.disabled = !on; });
            });
            // Single choice = round radio, multiple = square checkbox.
            f.querySelectorAll('[data-correct]').forEach((c) => {
                const multi = t === 'multi';
                if (!multi && c.type === 'checkbox' && c.checked && f.querySelectorAll('[data-correct]:checked').length > 1) c.checked = false;
                c.type = multi ? 'checkbox' : 'radio';
                c.nextElementSibling.classList.toggle('rounded-full', !multi);
                c.nextElementSibling.classList.toggle('rounded-md', multi);
            });
            f.querySelector('[data-hint-mcq]')?.toggleAttribute('hidden', t !== 'mcq');
            f.querySelector('[data-hint-multi]')?.toggleAttribute('hidden', t !== 'multi');
        };

        const addOpt = (text = '', correct = false, focus = true) => {
            const html = tpl.innerHTML.replaceAll('999', String(next)).replaceAll('Option 1000', 'Option ' + (opts.children.length + 1));
            next++;
            opts.insertAdjacentHTML('beforeend', html);
            const row = opts.lastElementChild;
            row.querySelector('[data-opt]').value = text;
            row.querySelector('[data-correct]').checked = correct;
            sync();
            if (focus) row.querySelector('[data-opt]').focus();
            return row;
        };

        f.querySelectorAll('[data-type-btn]').forEach((b) => b.addEventListener('click', () => {
            typeInput.value = b.dataset.typeBtn;
            try { localStorage.setItem('gurukul:last-qtype', b.dataset.typeBtn); } catch {}
            sync();
            f.querySelector('[data-prompt]').focus();
        }));

        f.addEventListener('click', (e) => {
            if (e.target.closest('[data-add-opt]')) addOpt();
            const rm = e.target.closest('[data-remove-opt]');
            if (rm && opts.children.length > 2) rm.closest('[data-opt-row]').remove();
            else if (rm) rm.closest('[data-opt-row]').querySelector('[data-opt]').value = '';
            if (e.target.closest('[data-add-accept]')) {
                const list = f.querySelector('[data-accepts]');
                const row = list.firstElementChild.cloneNode(true);
                row.querySelector('input').value = '';
                row.querySelector('input').placeholder = 'Another acceptable answer';
                list.append(row);
                row.querySelector('input').focus();
            }
            const ra = e.target.closest('[data-remove-accept]');
            if (ra) {
                const list = f.querySelector('[data-accepts]');
                list.children.length > 1 ? ra.closest('[data-accept-row]').remove() : (ra.closest('[data-accept-row]').querySelector('input').value = '');
            }
            if (e.target.closest('[data-paste-opts]')) {
                (opts.querySelector('[data-opt]:placeholder-shown') || opts.querySelector('[data-opt]')).focus();
                window.toast?.info('Paste a list into any option. Each line becomes an option; start a line with * to mark it correct.', 6000);
            }
            const step = e.target.closest('[data-marks-step]');
            if (step) {
                const m = f.querySelector('[data-marks]');
                m.value = Math.min(100, Math.max(1, (parseInt(m.value, 10) || 1) + Number(step.dataset.marksStep)));
            }
        });

        // Enter in an option: next option (or a new one). Backspace in an empty option: remove it.
        f.addEventListener('keydown', (e) => {
            const opt = e.target.closest('[data-opt]');
            if (opt && e.key === 'Enter') {
                e.preventDefault();
                const nextRow = opt.closest('[data-opt-row]').nextElementSibling;
                nextRow ? nextRow.querySelector('[data-opt]').focus() : addOpt();
            }
            if (opt && e.key === 'Backspace' && opt.value === '' && opts.children.length > 2) {
                e.preventDefault();
                const row = opt.closest('[data-opt-row]');
                const prev = row.previousElementSibling;
                row.remove();
                prev?.querySelector('[data-opt]').focus();
            }
            if (e.target.closest('[data-accept]') && e.key === 'Enter') {
                e.preventDefault();
                f.querySelector('[data-add-accept]').click();
            }
            if (e.key === 'Enter' && (e.metaKey || e.ctrlKey)) {
                e.preventDefault();
                f.closest('form').requestSubmit();
            }
        });

        // Pasting several lines into an option fills the list (works with ChatGPT's "Suggest options").
        f.addEventListener('paste', (e) => {
            const opt = e.target.closest('[data-opt]');
            const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            const lines = text.split(/\r?\n/).map((l) => l.replace(/^\s*(?:[-•]|[A-Ha-h][.)]|\d+[.)])\s*/, '').trim()).filter(Boolean);
            if (!opt || lines.length < 2) return;
            e.preventDefault();
            opt.closest('[data-opt-row]').remove();
            [...opts.querySelectorAll('[data-opt]')].filter((i) => !i.value).forEach((i) => opts.children.length > 1 && i.closest('[data-opt-row]').remove());
            lines.forEach((l) => addOpt(l.replace(/^\*\s*/, ''), l.startsWith('*'), false));
            if (opts.querySelectorAll('[data-correct]:checked').length > 1 && typeInput.value === 'mcq') { typeInput.value = 'multi'; sync(); }
        });

        // Check before sending so the teacher fixes it in place, not after a reload.
        f.closest('form').addEventListener('submit', (e) => {
            const t = typeInput.value;
            let msg = '';
            if (t === 'mcq' || t === 'multi') {
                const filled = [...opts.querySelectorAll('[data-opt-row]')].filter((r) => r.querySelector('[data-opt]').value.trim());
                const right = filled.filter((r) => r.querySelector('[data-correct]').checked);
                if (filled.length < 2) msg = 'Add at least two options.';
                else if (!right.length) msg = 'Tick the correct answer.';
                else if (t === 'mcq' && right.length > 1) msg = 'Single choice has one correct answer. Switch to Multiple choice for more.';
            } else if (t === 'tf' && !f.querySelector('[data-for="tf"] input:checked')) msg = 'Pick True or False.';
            else if ((t === 'short' || t === 'fill') && ![...f.querySelectorAll('[data-accept]')].some((i) => i.value.trim())) msg = 'Give the expected answer.';
            if (msg) { e.preventDefault(); window.toast ? window.toast.error(msg) : alert(msg); }
        });

        // New questions start with the type used last.
        if (f.dataset.qform === '' && f.closest('[data-panel="manual"]')) {
            try { const last = localStorage.getItem('gurukul:last-qtype'); if (last && f.querySelector(`[data-type-btn="${last}"]`) && !f.querySelector('[data-prompt]').value) typeInput.value = last; } catch {}
        }
        sync();
    }
    document.querySelectorAll('[data-qform]').forEach(init);
})();
