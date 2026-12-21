// Teacher AI helpers. No API keys: a button builds a prompt from the page, copies it and opens ChatGPT.
// Nothing comes back automatically; the teacher pastes what they want to keep, so nothing is published unreviewed.
// Markup: <button data-ai-prompt="Improve: {{#field-id}}" data-ai-title="Improve instructions">
(function () {
    const MAX = 6000; // ChatGPT's ?q= handles a few KB; the full prompt is always on the clipboard anyway
    const pasteKey = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent) ? '⌘V' : 'Ctrl+V';

    function fill(template) {
        return template.replace(/\{\{([^}]+)\}\}/g, (_, sel) => {
            const el = document.querySelector(sel.trim());
            if (!el) return '';
            const v = 'value' in el ? el.value : el.textContent;
            if (el.tagName === 'SELECT') return el.options[el.selectedIndex]?.text || '';
            return (v || '').trim() || '(not written yet)';
        });
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-ai-prompt]');
        if (!btn) return;
        e.preventDefault();
        const prompt = fill(btn.getAttribute('data-ai-prompt'));
        const copied = navigator.clipboard ? navigator.clipboard.writeText(prompt).then(() => true, () => false) : Promise.resolve(false);
        window.open('https://chatgpt.com/?q=' + encodeURIComponent(prompt.slice(0, MAX)), '_blank', 'noopener');
        copied.then((ok) => {
            if (!window.toast) return;
            if (ok) window.toast.info(`Prompt copied and ChatGPT opened. Review the answer, then paste what you want to keep (${pasteKey}).`, 7000);
            else window.toast.warning('Could not copy the prompt. ChatGPT opened with it prefilled.');
        });
    });
})();
