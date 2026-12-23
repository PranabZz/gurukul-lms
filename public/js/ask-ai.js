// Select text inside [data-ask-ai] to get "Ask ChatGPT / Claude / Gemini" with a simple-explanation prompt,
// plus "Imagine", which asks ChatGPT to draw a picture of the idea.
(function () {
    const MAX_CHARS = 1500; // keeps the prefilled URL well under browser/server length limits
    // A page cannot type into another site (browser security), so prefill relies on each site's ?q= support.
    // shortcut: only ChatGPT reliably honours ?q= today; Claude web and Gemini may open empty, so the prompt
    // is always copied first and the toast tells the student to paste. Re-test these URLs if behaviour changes.
    const chatgpt = (q) => 'https://chatgpt.com/?q=' + encodeURIComponent(q);
    const assistants = [
        { name: 'ChatGPT', label: 'Ask ChatGPT', url: chatgpt },
        { name: 'Claude', label: 'Ask Claude', url: (q) => 'https://claude.ai/new?q=' + encodeURIComponent(q) },
        { name: 'Gemini', label: 'Ask Gemini', url: (q) => 'https://gemini.google.com/app?q=' + encodeURIComponent(q) },
        { name: 'ChatGPT', label: 'Imagine', imagine: true, url: chatgpt },
        { name: 'Notes', label: 'Add Notes', addNote: true },
        { name: 'Ask teacher', label: 'Ask teacher', askTeacher: true }
    ];
    const STAR = '<svg aria-hidden="true" viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="currentColor"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>';
    const pasteKey = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent) ? '⌘V' : 'Ctrl+V';

    let menu = null;
    let selected = { text: '', lesson: '' };

    function buildPrompt(text, lesson, imagine) {
        const clipped = text.length > MAX_CHARS ? text.slice(0, MAX_CHARS) + '…' : text;
        const from = lesson ? ` It is from the lesson "${lesson}".` : '';
        if (imagine) {
            return `Create an image that helps me picture and understand this idea.${from} Use a simple real-world scene or analogy, then explain the picture in two or three plain sentences.\n\n"${clipped}"`;
        }
        return `Make me understand this in a simple way.${from}\n\n"${clipped}"`;
    }

    function ensureMenu() {
        if (menu) return menu;
        menu = document.createElement('div');
        menu.setAttribute('role', 'menu');
        menu.setAttribute('aria-label', 'Ask an AI assistant about the selected text');
        menu.className = 'hidden fixed z-50 flex items-center gap-1 p-1 rounded-control bg-surface border border-line shadow-lg';
        assistants.forEach((a) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('role', 'menuitem');
            btn.className = 'h-8 px-3 inline-flex items-center gap-1.5 rounded-[8px] text-xs font-semibold hover:bg-subtle hover:text-brand transition-colors cursor-pointer whitespace-nowrap '
                + (a.imagine ? 'text-brand border-l border-line rounded-l-none ml-0.5' : 'text-ink');
            if (a.imagine) {
                btn.innerHTML = STAR;
                btn.title = 'Ask ChatGPT to draw a picture of this';
            }
            btn.appendChild(document.createTextNode(a.label));
            btn.addEventListener('click', () => {
                if (a.addNote) {
                    const sel = window.getSelection();
                    const node = sel?.anchorNode?.nodeType === 3 ? sel.anchorNode.parentElement : sel?.anchorNode;
                    const p = node?.closest?.('.lms-prose p[data-line]');
                    const line = p ? p.getAttribute('data-line') : null;
                    hide();
                    document.dispatchEvent(new CustomEvent('lms:add-sticky-note', { detail: { line, text: selected.text } }));
                    return;
                }
                if (a.askTeacher) {
                    const detail = { text: selected.text, lesson: selected.lesson };
                    hide();
                    document.dispatchEvent(new CustomEvent('lms:ask-teacher', { detail }));
                    return;
                }
                ask(a);
            });
            menu.appendChild(btn);
        });
        // Keep the text selection alive while clicking a menu button.
        menu.addEventListener('mousedown', (e) => e.preventDefault());
        document.body.appendChild(menu);
        return menu;
    }

    function hide() {
        if (menu) menu.classList.add('hidden');
    }

    function ask(a) {
        const prompt = buildPrompt(selected.text, selected.lesson, a.imagine);
        // Copy inside the click so the clipboard write keeps the user gesture, then open the assistant.
        const copied = navigator.clipboard ? navigator.clipboard.writeText(prompt).then(() => true, () => false) : Promise.resolve(false);
        window.open(a.url(prompt), '_blank', 'noopener');
        copied.then((ok) => {
            if (!window.toast) return;
            if (ok) window.toast.info(`Prompt copied. If ${a.name} opens with an empty box, click it and press ${pasteKey}.`, 7000);
            else window.toast.warning('Could not copy the prompt. Select the text and copy it manually.');
        });
        hide();
    }

    function onSelect() {
        const sel = window.getSelection();
        const text = sel ? sel.toString().trim() : '';
        if (!sel || sel.isCollapsed || text.length < 3) return hide();

        const range = sel.getRangeAt(0);
        const node = range.commonAncestorContainer;
        const scope = (node.nodeType === 1 ? node : node.parentElement)?.closest('[data-ask-ai]');
        if (!scope) return hide();

        selected = { text, lesson: scope.getAttribute('data-ask-ai') || '' };
        const m = ensureMenu();
        m.classList.remove('hidden');

        const r = range.getBoundingClientRect();
        const w = m.offsetWidth, h = m.offsetHeight, gap = 8;
        const left = Math.min(Math.max(gap, r.left + r.width / 2 - w / 2), window.innerWidth - w - gap);
        const top = r.top - h - gap >= gap ? r.top - h - gap : r.bottom + gap;
        m.style.left = left + 'px';
        m.style.top = top + 'px';
    }

    const later = () => setTimeout(onSelect, 0); // let the browser finish updating the selection
    document.addEventListener('mouseup', later);
    document.addEventListener('touchend', later);
    document.addEventListener('keyup', (e) => (e.key === 'Escape' ? hide() : later()));
    window.addEventListener('scroll', hide, { passive: true });
    document.addEventListener('selectionchange', () => {
        if (window.getSelection()?.isCollapsed) hide();
    });
})();
