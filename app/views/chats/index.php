@layout('app', ['title' => 'Chats · Gurukul'])
<?php
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$initials = static function (?string $name): string {
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'U';
};

$chats = $chats ?? [];
$activeChat = $activeChat ?? null;
$otherUser = $otherUser ?? null;
$messages = $messages ?? [];
$threadsByParent = $threadsByParent ?? [];
$attachments = $attachments ?? [];
$assignments = $assignments ?? [];
$quizzes = $quizzes ?? [];
$sharedCourses = $sharedCourses ?? [];
$contacts = $contacts ?? [];
$lastMessageId = (int) ($lastMessageId ?? 0);
$oldestMessageId = (int) ($oldestMessageId ?? 0);
$hasMoreOlder = !empty($hasMoreOlder);
$syncAt = (string) ($syncAt ?? '');
$activeChatId = $activeChat ? (int) $activeChat['id'] : 0;
$csrfToken = $_SESSION['csrf_token'] ?? '';
$meName = (string) ($user['name'] ?? 'Me');
$meInitials = $initials($meName);

$initialInbox = array_map(static function (array $c): array {
    $timeRaw = (string) ($c['last_message_at'] ?: $c['created_at'] ?: '');
    return [
        'id' => (int) $c['id'],
        'other_name' => (string) ($c['other_name'] ?? 'User'),
        'other_email' => (string) ($c['other_email'] ?? ''),
        'preview' => (string) ($c['preview'] ?? ''),
        'unread' => (int) ($c['unread'] ?? 0),
        'time_label' => $timeRaw !== '' ? date('g:i a', strtotime($timeRaw)) : '',
    ];
}, $chats);

$initialPayload = $activeChat ? [
    'chat' => ['id' => $activeChatId],
    'other_user' => $otherUser ? [
        'id' => (int) $otherUser['id'],
        'name' => (string) ($otherUser['name'] ?? 'User'),
        'email' => (string) ($otherUser['email'] ?? ''),
        'role' => (($otherUser['role'] ?? 'user') === 'teacher') ? 'Teacher' : 'Student',
    ] : null,
    'messages' => $messages,
    'threads' => (object) $threadsByParent,
    'attachments' => $attachments,
    'assignments' => $assignments,
    'quizzes' => $quizzes,
    'shared_courses' => $sharedCourses,
    'last_message_id' => $lastMessageId,
    'oldest_message_id' => $oldestMessageId,
    'has_more_older' => $hasMoreOlder,
    'sync_at' => $syncAt,
] : null;
?>

<body class="bg-canvas text-ink antialiased">
@component('toaster')

<div class="min-h-screen flex">
    <?= component('ui/sidebar', ['section' => 'chats', 'user' => $user ?? null]) ?>

    <div class="flex-1 min-w-0 flex flex-col h-screen overflow-hidden">
        <?= component('ui/mobile-nav', ['section' => 'chats', 'user' => $user ?? null]) ?>

        <!-- 3-Column AJAX Messenger Workspace -->
        <div class="flex-1 min-h-0 flex overflow-hidden">

            <!-- LEFT PANE: Live Inbox List -->
            <aside id="inbox-pane" class="flex w-full md:w-[270px] xl:w-[290px] shrink-0 flex-col border-r border-line bg-surface">
                <div class="px-4 py-3.5 border-b border-line flex items-center justify-between gap-2">
                    <h1 class="text-base font-semibold text-ink">Inbox</h1>
                    <?php if (!empty($contacts)): ?>
                        <button type="button" id="new-chat-open" class="h-7 px-2.5 rounded-control bg-brand/10 hover:bg-brand/20 text-brand text-xs font-semibold transition-colors cursor-pointer border-0">
                            + New
                        </button>
                    <?php endif; ?>
                </div>

                <div class="p-3 border-b border-line">
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        <input type="text" id="inbox-search" placeholder="Search user or messages" class="w-full h-9 pl-8 pr-3 rounded-control bg-subtle border border-transparent text-xs text-ink placeholder:text-muted focus:outline-none focus:border-brand focus:bg-surface">
                    </div>
                </div>

                <div id="inbox-list" class="flex-1 overflow-y-auto divide-y divide-line/60"></div>
            </aside>

            <!-- CENTER PANE: Single Chat Box (with Inline Threads) -->
            <section id="chat-pane" class="hidden md:flex flex-1 min-w-0 flex-col bg-canvas">
                <!-- Empty State (shown when no chat selected) -->
                <div id="chat-no-selection" class="<?= $activeChatId > 0 ? 'hidden' : '' ?> flex-1 flex items-center justify-center p-8 text-center">
                    <div class="max-w-xs space-y-2">
                        <p class="text-sm font-semibold text-ink">Select a conversation</p>
                        <p class="text-xs text-muted">Each student and teacher has one continuous chat with inline threads for lesson questions.</p>
                    </div>
                </div>

                <!-- Active Chat Shell -->
                <div id="chat-active-shell" class="<?= $activeChatId > 0 ? '' : 'hidden' ?> flex-1 min-h-0 flex flex-col">
                    <header class="px-4 sm:px-6 py-3 bg-surface border-b border-line flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" id="mobile-back-inbox" class="md:hidden text-xs text-muted hover:text-ink bg-transparent border-0 cursor-pointer shrink-0">← Inbox</button>
                            <div id="chat-header-avatar" class="w-9 h-9 rounded-full bg-brand/15 text-brand font-semibold text-xs flex items-center justify-center shrink-0"></div>
                            <div class="min-w-0">
                                <p id="chat-header-name" class="text-sm font-semibold text-ink truncate"></p>
                                <p id="chat-header-sub" class="text-[11px] text-muted truncate"></p>
                            </div>
                        </div>
                        <button type="button" id="context-drawer-toggle" class="xl:hidden h-8 px-2.5 rounded-control border border-line bg-subtle text-xs text-ink cursor-pointer">
                            Details
                        </button>
                    </header>

                    <!-- Messages Feed -->
                    <div class="relative flex-1 min-h-0 flex flex-col">
                        <div id="chat-messages" class="flex-1 overflow-y-auto px-4 sm:px-6 py-5 space-y-5"></div>
                        <button type="button" id="scroll-bottom-btn" class="hidden absolute bottom-3 right-5 z-20 h-8 px-3 rounded-full bg-surface border border-line shadow-md text-xs font-medium text-ink hover:border-brand cursor-pointer">
                            ↓ Latest
                        </button>
                    </div>

                    <!-- Main Chat Composer -->
                    <div class="p-3 sm:px-5 sm:py-3.5 bg-surface border-t border-line shrink-0">
                        <div id="composer-reply-bar" class="hidden mb-2 flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-subtle border-l-2 border-brand text-xs">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold text-brand">Replying to <span id="composer-reply-user"></span></p>
                                <p id="composer-reply-text" class="text-muted truncate"></p>
                            </div>
                            <button type="button" id="composer-reply-clear" class="text-muted hover:text-ink cursor-pointer bg-transparent border-0 shrink-0">✕</button>
                        </div>

                        <div id="composer-file-chip" class="hidden mb-2 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-subtle border border-line text-xs text-ink">
                            <span id="composer-file-name" class="truncate max-w-[240px]"></span>
                            <button type="button" id="composer-file-clear" class="text-muted hover:text-danger cursor-pointer bg-transparent border-0">✕</button>
                        </div>

                        <form id="chat-composer" class="flex items-center gap-2 rounded-xl border border-line bg-canvas px-3 py-1.5 focus-within:border-brand">
                            <div class="hidden sm:flex w-7 h-7 rounded-full bg-brand/15 text-brand text-[10px] font-semibold items-center justify-center shrink-0">
                                <?= $e($meInitials) ?>
                            </div>
                            <input type="text" id="composer-body" name="body" placeholder="Write a message..." autocomplete="off" maxlength="4000" class="flex-1 min-w-0 h-9 bg-transparent border-0 text-sm text-ink placeholder:text-muted focus:outline-none">

                            <button type="button" id="attach-pdf-btn" title="Attach PDF (max 2 MB)" class="p-2 rounded-lg text-muted hover:text-ink hover:bg-subtle transition-colors cursor-pointer bg-transparent border-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </button>
                            <button type="button" id="attach-photo-btn" title="Attach photo (max 2 MB)" class="p-2 rounded-lg text-muted hover:text-ink hover:bg-subtle transition-colors cursor-pointer bg-transparent border-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </button>

                            <input type="file" id="composer-pdf-input" accept=".pdf,application/pdf" class="hidden">
                            <input type="file" id="composer-photo-input" accept="image/jpeg,image/png,image/webp" class="hidden">

                            <button type="submit" id="composer-send" class="h-9 px-4 rounded-control bg-brand hover:bg-brand-700 text-white text-xs font-semibold transition-colors cursor-pointer border-0 shrink-0">
                                Send
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- RIGHT PANE: Profile, Search in Conversation, Attachments, Assignments, Quizzes -->
            <aside id="chat-context-drawer" class="<?= $activeChatId > 0 ? 'hidden xl:flex' : 'hidden' ?> w-[300px] shrink-0 flex-col border-l border-line bg-surface overflow-y-auto">
                <div class="p-5 border-b border-line text-center space-y-2 relative">
                    <button type="button" id="context-drawer-close" class="xl:hidden absolute top-3 right-3 text-muted hover:text-ink bg-transparent border-0 cursor-pointer">✕</button>
                    <div id="ctx-avatar" class="w-16 h-16 mx-auto rounded-full bg-brand/15 text-brand font-bold text-lg flex items-center justify-center"></div>
                    <div>
                        <h2 id="ctx-name" class="text-sm font-semibold text-ink"></h2>
                        <p id="ctx-email" class="text-[11px] text-muted truncate"></p>
                    </div>
                    <div id="ctx-badges" class="flex flex-wrap items-center justify-center gap-1.5 pt-1"></div>
                </div>

                <div class="p-3.5 border-b border-line">
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        <input type="text" id="conversation-search" placeholder="Search in conversation" class="w-full h-9 pl-8 pr-3 rounded-control bg-subtle border border-transparent text-xs text-ink placeholder:text-muted focus:outline-none focus:border-brand focus:bg-surface">
                    </div>
                </div>

                <div class="divide-y divide-line">
                    <details open class="group">
                        <summary class="flex items-center justify-between px-4 py-3 cursor-pointer list-none select-none hover:bg-subtle/50">
                            <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                                <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                Attachments
                                <span id="ctx-att-count" class="px-1.5 py-0.5 rounded bg-brand/10 text-brand text-[10px] font-semibold">0</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-muted transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div id="ctx-att-list" class="px-4 pb-3 space-y-2"></div>
                    </details>

                    <details open class="group">
                        <summary class="flex items-center justify-between px-4 py-3 cursor-pointer list-none select-none hover:bg-subtle/50">
                            <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                                <?= component('ui/icon', ['name' => 'clipboard', 'class' => 'w-4 h-4 text-muted']) ?>
                                Assignments
                                <span id="ctx-asg-count" class="px-1.5 py-0.5 rounded bg-brand/10 text-brand text-[10px] font-semibold">0</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-muted transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div id="ctx-asg-list" class="px-4 pb-3 space-y-2"></div>
                    </details>

                    <details open class="group">
                        <summary class="flex items-center justify-between px-4 py-3 cursor-pointer list-none select-none hover:bg-subtle/50">
                            <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                                <?= component('ui/icon', ['name' => 'help', 'class' => 'w-4 h-4 text-muted']) ?>
                                Quizzes
                                <span id="ctx-quiz-count" class="px-1.5 py-0.5 rounded bg-brand/10 text-brand text-[10px] font-semibold">0</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-muted transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div id="ctx-quiz-list" class="px-4 pb-3 space-y-2"></div>
                    </details>
                </div>
            </aside>
        </div>
    </div>
</div>

<!-- Start New Chat Modal (AJAX) -->
<?php if (!empty($contacts)): ?>
    <div id="new-chat-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
        <div class="w-full max-w-sm rounded-card bg-surface border border-line shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-line">
                <h3 class="text-sm font-semibold text-ink">Start Conversation</h3>
                <button type="button" id="new-chat-close" class="text-muted hover:text-ink cursor-pointer bg-transparent border-0">✕</button>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-line">
                <?php foreach ($contacts as $ct): ?>
                    <button type="button" data-start-chat-user="<?= (int) $ct['id'] ?>" class="w-full flex items-center gap-3 px-4 py-3 hover:bg-subtle text-left cursor-pointer bg-transparent border-0">
                        <div class="w-8 h-8 rounded-full bg-brand/15 text-brand text-xs font-semibold flex items-center justify-center shrink-0">
                            <?= $e($initials($ct['name'])) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-ink truncate"><?= $e($ct['name']) ?></p>
                            <p class="text-[11px] text-muted truncate"><?= $e($ct['email']) ?></p>
                        </div>
                        <span class="text-xs text-brand font-medium">Open →</span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Photo Lightbox Modal -->
<div id="photo-lightbox" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xs">
    <button type="button" id="lightbox-close" class="absolute top-4 right-5 text-white/80 hover:text-white text-xl bg-transparent border-0 cursor-pointer">✕</button>
    <img id="lightbox-img" src="" alt="" class="max-w-[92vw] max-h-[88vh] rounded-xl shadow-2xl object-contain">
</div>

<script>
(function () {
    const MAX_BYTES = 2 * 1024 * 1024;
    const EMOJIS = ['👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '👏'];
    const csrfToken = <?= json_encode($csrfToken) ?>;
    const meName = <?= json_encode($meName) ?>;
    let inboxData = <?= json_encode($initialInbox, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const initialPayload = <?= json_encode($initialPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    let activeChatId = <?= $activeChatId ?>;
    let lastId = <?= $lastMessageId ?>;
    let oldestId = <?= $oldestMessageId ?>;
    let hasMoreOlder = <?= $hasMoreOlder ? 'true' : 'false' ?>;
    let loadingOlder = false;
    let syncAt = <?= json_encode($syncAt) ?>;
    let lastDayLabel = '';
    let selectedFile = null;
    let replyToMsg = null;
    let activeAbort = null;
    let tempSeq = 0;
    const msgStore = new Map();

    const inboxPane = document.getElementById('inbox-pane');
    const chatPane = document.getElementById('chat-pane');
    const inboxListEl = document.getElementById('inbox-list');
    const inboxSearchEl = document.getElementById('inbox-search');
    const convSearchEl = document.getElementById('conversation-search');
    const noSelectionEl = document.getElementById('chat-no-selection');
    const activeShellEl = document.getElementById('chat-active-shell');
    const messagesEl = document.getElementById('chat-messages');
    const ctxDrawer = document.getElementById('chat-context-drawer');

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const getInitials = (name) => (String(name || 'U').trim().split(/\s+/).slice(0, 2).map((p) => p[0] || '').join('').toUpperCase()) || 'U';
    const scrollBottomBtn = document.getElementById('scroll-bottom-btn');
    const isNearBottom = () => !messagesEl || (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 120;
    const scrollBottom = () => {
        if (!messagesEl) return;
        requestAnimationFrame(() => {
            messagesEl.scrollTop = messagesEl.scrollHeight;
            scrollBottomBtn?.classList.add('hidden');
        });
    };
    scrollBottomBtn?.addEventListener('click', scrollBottom);

    // Lightbox
    const lightbox = document.getElementById('photo-lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const openLightbox = (src, alt) => {
        if (!lightbox || !lightboxImg) return;
        lightboxImg.src = src;
        lightboxImg.alt = alt || '';
        lightbox.classList.remove('hidden');
    };
    document.getElementById('lightbox-close')?.addEventListener('click', () => lightbox?.classList.add('hidden'));
    lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) lightbox.classList.add('hidden'); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') lightbox?.classList.add('hidden'); });

    // Mobile pane switching
    const showMobileChat = () => {
        inboxPane?.classList.add('hidden', 'md:flex');
        chatPane?.classList.remove('hidden');
        chatPane?.classList.add('flex');
    };
    const showMobileInbox = () => {
        inboxPane?.classList.remove('hidden');
        chatPane?.classList.add('hidden', 'md:flex');
    };
    document.getElementById('mobile-back-inbox')?.addEventListener('click', showMobileInbox);

    // Context drawer toggle on < xl
    const toggleCtxDrawer = (forceClose = false) => {
        if (!ctxDrawer) return;
        const isOpen = ctxDrawer.classList.contains('fixed');
        if (forceClose || isOpen) {
            ctxDrawer.classList.remove('fixed', 'inset-y-0', 'right-0', 'z-40', 'shadow-2xl', 'flex');
            ctxDrawer.classList.add('hidden', 'xl:flex');
        } else {
            ctxDrawer.classList.remove('hidden');
            ctxDrawer.classList.add('flex', 'fixed', 'inset-y-0', 'right-0', 'z-40', 'shadow-2xl');
        }
    };
    document.getElementById('context-drawer-toggle')?.addEventListener('click', () => toggleCtxDrawer(false));
    document.getElementById('context-drawer-close')?.addEventListener('click', () => toggleCtxDrawer(true));

    const formatBadge = (n) => (n <= 0 ? '' : (n > 9 ? '9+' : String(n)));

    const syncSidebarChatBadge = () => {
        const total = inboxData.reduce((sum, c) => sum + (Number(c.id) === Number(activeChatId) ? 0 : Number(c.unread || 0)), 0);
        const label = formatBadge(total);
        document.querySelectorAll('[data-nav-badge="chats"]').forEach((el) => {
            el.textContent = label;
            el.classList.toggle('hidden', label === '');
        });
    };

    // Render Inbox List
    const renderInbox = () => {
        syncSidebarChatBadge();
        if (!inboxListEl) return;
        const q = (inboxSearchEl?.value || '').trim().toLowerCase();
        const filtered = inboxData.filter((c) => !q || (`${c.other_name} ${c.preview}`).toLowerCase().includes(q));

        if (!filtered.length) {
            inboxListEl.innerHTML = `<div class="p-6 text-center space-y-1.5">
                <p class="text-xs font-medium text-ink">${inboxData.length ? 'No matching chats' : 'No conversations yet'}</p>
                <p class="text-[11px] text-muted">${inboxData.length ? 'Try another search term.' : 'Highlight text in a lesson and click "Ask teacher", or click + New.'}</p>
            </div>`;
            return;
        }

        inboxListEl.innerHTML = filtered.map((c) => {
            const isActive = Number(c.id) === Number(activeChatId);
            const unread = isActive ? 0 : Number(c.unread || 0);
            const badge = formatBadge(unread);
            return `<a href="/chats/${c.id}" data-open-chat="${c.id}" class="flex items-center gap-3 px-4 py-3 transition-colors ${isActive ? 'bg-brand/10 border-l-2 border-brand' : 'hover:bg-subtle/70 border-l-2 border-transparent'}">
                <div class="w-9 h-9 rounded-full bg-brand/15 text-brand font-semibold text-xs flex items-center justify-center shrink-0">${esc(getInitials(c.other_name))}</div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-ink truncate">${esc(c.other_name)}</p>
                        <span class="text-[10px] text-muted shrink-0">${esc(c.time_label)}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-0.5">
                        <p class="text-[11px] ${unread > 0 ? 'text-ink font-medium' : 'text-muted'} truncate">${esc(c.preview)}</p>
                        ${badge ? `<span class="px-1.5 py-0.5 rounded-full bg-brand text-white text-[10px] font-semibold leading-none shrink-0">${badge}</span>` : ''}
                    </div>
                </div>
            </a>`;
        }).join('');
    };

    inboxListEl?.addEventListener('click', (e) => {
        const link = e.target.closest('[data-open-chat]');
        if (!link) return;
        e.preventDefault();
        const id = Number(link.getAttribute('data-open-chat'));
        if (id > 0) openChat(id, true);
    });
    inboxSearchEl?.addEventListener('input', renderInbox);

    const bumpInboxPreview = (id, previewText, timeLabel = 'Just now') => {
        const idx = inboxData.findIndex((c) => Number(c.id) === Number(id));
        if (idx >= 0) {
            const item = { ...inboxData[idx], preview: previewText, time_label: timeLabel, unread: 0 };
            inboxData.splice(idx, 1);
            inboxData.unshift(item);
            renderInbox();
        }
    };

    const refreshInbox = async () => {
        try {
            const res = await fetch('/chats/inbox', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            if (json.success && Array.isArray(json.chats)) {
                inboxData = json.chats;
                renderInbox();
            }
        } catch {}
    };

    // Attachment & Message Rendering
    const renderAttachmentHtml = (att, mine, compact = false) => {
        if (!att) return '';
        if (att.type === 'image') {
            const sz = compact ? 'max-w-[200px] max-h-44' : 'max-w-[260px] max-h-64';
            return `<button type="button" data-lightbox-src="${esc(att.url)}" data-lightbox-alt="${esc(att.name)}" class="block p-0 bg-transparent border-0 cursor-zoom-in">
                <img src="${esc(att.url)}" alt="${esc(att.name)}" class="${sz} rounded-lg object-cover border ${mine ? 'border-white/25' : 'border-line'}">
            </button>`;
        }
        if (compact) {
            return `<a href="${esc(att.url)}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-subtle border border-line text-[11px] font-medium text-ink hover:border-brand">
                <span class="px-1 py-0.5 rounded bg-danger text-white text-[9px] font-bold">PDF</span>
                <span class="truncate max-w-[180px]">${esc(att.name)}</span>
                <span class="text-muted">${esc(att.size_label)}</span>
            </a>`;
        }
        return `<div class="flex items-center gap-3 rounded-xl px-3 py-2.5 ${mine ? 'bg-white/15 text-white' : 'bg-subtle text-ink border border-line'}">
            <div class="w-8 h-9 rounded bg-danger text-white text-[9px] font-bold flex items-center justify-center shrink-0">PDF</div>
            <div class="min-w-0 flex-1">
                <a href="${esc(att.url)}" target="_blank" rel="noopener" class="block text-xs font-semibold truncate hover:underline">${esc(att.name)}</a>
                <p class="text-[10px] ${mine ? 'text-white/75' : 'text-muted'}">${esc(att.size_label)} · PDF</p>
            </div>
            <a href="${esc(att.download_url)}" title="Download PDF" class="p-1.5 rounded-lg ${mine ? 'hover:bg-white/20 text-white' : 'hover:bg-surface text-muted hover:text-ink'}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
            </a>
        </div>`;
    };

    const renderReactionsHtml = (m) => {
        const list = m.reactions || [];
        if (!list.length || m.is_deleted) return '';
        return `<div class="flex flex-wrap items-center gap-1 mt-1" data-reactions-for="${m.id}">`
            + list.map((r) => `<button type="button" data-react-msg="${m.id}" data-react-emoji="${esc(r.emoji)}" title="${esc((r.users || []).join(', '))}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] border cursor-pointer transition-colors ${r.reacted ? 'bg-brand/15 border-brand/50 text-brand font-semibold' : 'bg-surface border-line text-ink hover:bg-subtle'}">${esc(r.emoji)}<span>${r.count}</span></button>`).join('')
            + `</div>`;
    };

    const renderEditHistoryHtml = (m) => {
        if (!m.is_edited || m.is_deleted) return '';
        const edits = m.edits || [];
        const label = edits.length ? `edited · view previous (${edits.length})` : 'edited';
        const historyItems = edits.map((ed, i) => `
            <div class="rounded-lg bg-subtle/80 border border-line/80 px-2.5 py-1.5 text-[11px] space-y-0.5">
                <div class="flex items-center justify-between gap-2 text-[10px] text-muted">
                    <span>Previous #${i + 1}</span>
                    <span>${esc(ed.time_label || '')}</span>
                </div>
                <p class="text-ink/85 whitespace-pre-wrap break-words">${esc(ed.previous_body)}</p>
            </div>
        `).join('');
        return `<div class="mt-1">
            <button type="button" data-toggle-edits="${m.id}" class="text-[10px] text-muted hover:text-brand underline cursor-pointer bg-transparent border-0 p-0">(${label})</button>
            ${edits.length ? `<div id="edits-box-${m.id}" class="hidden mt-1.5 space-y-1 max-w-sm text-left">${historyItems}</div>` : ''}
        </div>`;
    };

    const renderActionsBarHtml = (m, isPending) => {
        if (isPending || m.is_deleted) return '';
        const picker = `<div id="rx-picker-${m.id}" class="hidden absolute z-30 bottom-full mb-1 ${m.is_mine ? 'right-0' : 'left-0'} flex items-center gap-0.5 px-1.5 py-1 rounded-full bg-surface border border-line shadow-lg">`
            + EMOJIS.map((em) => `<button type="button" data-react-msg="${m.id}" data-react-emoji="${em}" class="w-7 h-7 rounded-full hover:bg-subtle text-sm flex items-center justify-center cursor-pointer bg-transparent border-0">${em}</button>`).join('')
            + `</div>`;
        return `<div class="relative flex items-center gap-0.5 opacity-0 group-hover/msg:opacity-100 focus-within:opacity-100 transition-opacity shrink-0">
            ${picker}
            <button type="button" data-open-picker="${m.id}" title="React" class="w-6 h-6 rounded-full hover:bg-subtle text-muted hover:text-ink text-xs flex items-center justify-center cursor-pointer bg-transparent border-0">☺</button>
            <button type="button" data-reply-msg="${m.id}" title="Reply" class="w-6 h-6 rounded-full hover:bg-subtle text-muted hover:text-ink text-xs flex items-center justify-center cursor-pointer bg-transparent border-0">↩</button>
            ${m.is_mine ? `<button type="button" data-edit-msg="${m.id}" title="Edit" class="w-6 h-6 rounded-full hover:bg-subtle text-muted hover:text-ink text-[11px] flex items-center justify-center cursor-pointer bg-transparent border-0">✎</button>` : ''}
            ${m.is_mine ? `<button type="button" data-delete-msg="${m.id}" title="Delete" class="w-6 h-6 rounded-full hover:bg-danger/15 text-muted hover:text-danger text-[11px] flex items-center justify-center cursor-pointer bg-transparent border-0">🗑</button>` : ''}
        </div>`;
    };

    const renderBubbleInnerHtml = (m, mine, compact = false) => {
        if (m.is_deleted) {
            return `<p class="italic text-xs ${mine ? 'text-white/75' : 'text-muted'}">This message was deleted</p>`;
        }
        const replyHtml = m.reply_to
            ? `<button type="button" data-jump-msg="${m.reply_to.id}" class="w-full text-left rounded-lg px-2.5 py-1.5 text-[11px] border-l-2 cursor-pointer block ${mine ? 'bg-white/15 border-white/70 text-white/90 hover:bg-white/20' : 'bg-subtle border-brand text-muted hover:bg-subtle/80'}">
                <p class="font-semibold text-[10px] ${mine ? 'text-white' : 'text-brand'}">${esc(m.reply_to.sender_name)}</p>
                <p class="truncate">${esc(m.reply_to.body || (m.reply_to.attachment_name ? 'Attachment: ' + m.reply_to.attachment_name : ''))}</p>
              </button>`
            : '';
        const quoteHtml = (!compact && (m.quoted_text || m.lesson_title))
            ? `<div class="rounded-lg px-3 py-2 text-xs border-l-2 ${mine ? 'bg-white/15 border-white/70 text-white/95' : 'bg-subtle border-brand text-muted'}">
                ${m.lesson_title ? `<div class="font-semibold mb-0.5 ${mine ? 'text-white' : 'text-brand'}">${m.lesson_url ? `<a href="${esc(m.lesson_url)}" class="hover:underline">${esc(m.lesson_title)} →</a>` : esc(m.lesson_title)}</div>` : ''}
                ${m.quoted_text ? `<p class="whitespace-pre-wrap line-clamp-4">"${esc(m.quoted_text)}"</p>` : ''}
              </div>`
            : '';
        return `${replyHtml}${quoteHtml}${m.body ? `<p class="whitespace-pre-wrap break-words" data-body-text="${m.id}">${esc(m.body)}</p>` : ''}${renderAttachmentHtml(m.attachment, mine, compact)}`;
    };

    const renderReplyHtml = (rep, pending = false) => {
        if (!pending && rep.id) msgStore.set(Number(rep.id), rep);
        return `
        <div id="msg-${rep.id}" class="group/msg rounded-xl px-3 py-2 text-xs bg-surface border border-line space-y-1 ${pending ? 'opacity-60' : ''}">
            <div class="flex items-center justify-between gap-2 text-[10px] text-muted">
                <span class="font-semibold text-ink">${esc(rep.sender_name)}</span>
                <div class="flex items-center gap-1.5">
                    ${renderActionsBarHtml(rep, pending)}
                    <span>${pending ? 'Sending...' : esc(rep.time_label)}</span>
                </div>
            </div>
            <div data-bubble-body="${rep.id}" class="space-y-1.5">${renderBubbleInnerHtml(rep, false, true)}</div>
            <div data-meta-slot="${rep.id}">${renderEditHistoryHtml(rep)}${renderReactionsHtml(rep)}</div>
        </div>
    `;
    };

    const addAttachmentToContext = (att) => {
        if (!att) return;
        const list = document.getElementById('ctx-att-list');
        const countEl = document.getElementById('ctx-att-count');
        document.getElementById('ctx-att-empty')?.remove();
        if (!list) return;
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2.5 py-1';
        div.innerHTML = `
            <div class="w-7 h-8 rounded ${att.type === 'pdf' ? 'bg-danger text-white' : 'bg-brand/15 text-brand'} text-[9px] font-bold flex items-center justify-center shrink-0">${att.type === 'pdf' ? 'PDF' : 'IMG'}</div>
            <div class="min-w-0 flex-1">
                <a href="${esc(att.url)}" target="_blank" rel="noopener" class="block text-xs font-medium text-ink truncate hover:text-brand">${esc(att.name)}</a>
                <p class="text-[10px] text-muted">${esc(att.size_label)} · ${esc(att.type.toUpperCase())}</p>
            </div>
            <a href="${esc(att.download_url)}" title="Download" class="p-1 text-muted hover:text-ink">↓</a>
        `;
        list.prepend(div);
        if (countEl) countEl.textContent = String(Number(countEl.textContent || '0') + 1);
    };

    const patchMessage = (m) => {
        if (!m || !m.id) return;
        const row = document.getElementById('msg-' + m.id);
        if (m.is_deleted) {
            msgStore.delete(Number(m.id));
            row?.remove();
            if (m.parent_id) {
                const list = document.getElementById('thread-list-' + m.parent_id);
                const countEl = document.querySelector(`[data-thread-count="${m.parent_id}"]`);
                if (list && countEl) {
                    const n = list.children.length;
                    countEl.textContent = n > 0 ? (n === 1 ? '1 reply' : `${n} replies`) : 'Reply in thread';
                    if (n === 0) countEl.parentElement?.classList.remove('text-brand');
                }
            }
            refreshInbox();
            return;
        }
        msgStore.set(Number(m.id), m);
        if (!row) return;
        const isThreadReply = !!m.parent_id;
        const mine = !isThreadReply && !!m.is_mine;
        const bodySlot = row.querySelector(`[data-bubble-body="${m.id}"]`);
        if (bodySlot) {
            bodySlot.innerHTML = renderBubbleInnerHtml(m, mine, isThreadReply);
        }
        const metaSlot = row.querySelector(`[data-meta-slot="${m.id}"]`);
        if (metaSlot) {
            metaSlot.innerHTML = renderEditHistoryHtml(m) + renderReactionsHtml(m);
        }
        row.setAttribute('data-msg-text', `${m.body || ''} ${m.quoted_text || ''} ${m.attachment?.name || ''}`.toLowerCase());
    };

    const appendMessage = (m, replies = [], opts = {}) => {
        if (!m || !m.id) return null;
        if (document.getElementById('msg-' + m.id)) {
            if (!opts.pending) patchMessage(m);
            return null;
        }
        const isPending = !!opts.pending;
        if (!isPending) {
            msgStore.set(Number(m.id), m);
            if (Number(m.id) > lastId) lastId = Number(m.id);
        }
        document.getElementById('chat-empty-state')?.remove();

        if (m.parent_id) {
            const list = document.getElementById('thread-list-' + m.parent_id);
            const panel = document.getElementById('thread-panel-' + m.parent_id);
            const countEl = document.querySelector(`[data-thread-count="${m.parent_id}"]`);
            if (list) {
                const holder = document.createElement('div');
                holder.innerHTML = renderReplyHtml(m, isPending);
                const node = holder.firstElementChild;
                list.appendChild(node);
                panel?.classList.remove('hidden');
                if (countEl && !isPending) {
                    const n = list.children.length;
                    countEl.textContent = n === 1 ? '1 reply' : `${n} replies`;
                    countEl.parentElement?.classList.add('text-brand');
                }
                if (!isPending && m.attachment) addAttachmentToContext(m.attachment);
                return node;
            }
            return null;
        }

        if (!messagesEl) return null;
        if (!opts.container && m.day_label && m.day_label !== lastDayLabel) {
            lastDayLabel = m.day_label;
            const sep = document.createElement('div');
            sep.className = 'flex items-center justify-center my-2';
            sep.innerHTML = `<span class="px-3 py-0.5 rounded-full bg-subtle text-[10px] font-medium text-muted">${esc(m.day_label)}</span>`;
            messagesEl.appendChild(sep);
        }

        const mine = !!m.is_mine;
        const replyCount = replies.length;
        const wrap = document.createElement('div');
        wrap.id = 'msg-' + m.id;
        wrap.setAttribute('data-message-row', '');
        wrap.setAttribute('data-msg-text', `${m.body || ''} ${m.quoted_text || ''} ${m.attachment?.name || ''}`.toLowerCase());
        wrap.className = `group/msg flex flex-col ${mine ? 'items-end' : 'items-start'} ${isPending ? 'opacity-65' : ''}`;

        wrap.innerHTML = `
            <div class="flex items-center gap-2 mb-1 px-1 text-[11px] text-muted">
                <span class="font-medium text-ink/80">${esc(m.sender_name)}</span>
                <span>·</span>
                <span>${isPending ? 'Sending...' : esc(m.time_label)}</span>
            </div>
            <div class="flex items-end gap-2 max-w-[90%] sm:max-w-[78%] ${mine ? 'flex-row-reverse' : ''}">
                <div class="w-7 h-7 rounded-full ${mine ? 'bg-brand text-white' : 'bg-subtle text-ink border border-line'} text-[10px] font-semibold flex items-center justify-center shrink-0">${esc(getInitials(m.sender_name))}</div>
                <div data-bubble-body="${m.id}" class="rounded-2xl px-4 py-2.5 text-[13px] leading-relaxed shadow-xs space-y-2 ${mine ? 'bg-brand text-white rounded-br-sm' : 'bg-surface border border-line text-ink rounded-bl-sm'}">
                    ${renderBubbleInnerHtml(m, mine, false)}
                </div>
                ${renderActionsBarHtml(m, isPending)}
            </div>
            <div data-meta-slot="${m.id}" class="${mine ? 'mr-9 items-end' : 'ml-9 items-start'} flex flex-col">
                ${isPending ? '' : renderEditHistoryHtml(m) + renderReactionsHtml(m)}
            </div>
            ${isPending ? '' : `
            <div class="mt-1 ${mine ? 'mr-9' : 'ml-9'} flex flex-col ${mine ? 'items-end' : 'items-start'} w-full max-w-[82%] sm:max-w-[68%]">
                <button type="button" data-thread-toggle="${m.id}" class="inline-flex items-center gap-1.5 text-[11px] font-medium ${replyCount > 0 ? 'text-brand' : 'text-muted hover:text-ink'} bg-transparent border-0 cursor-pointer py-0.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v5M3 10l5-5M3 10l5 5"/></svg>
                    <span data-thread-count="${m.id}">${replyCount > 0 ? (replyCount === 1 ? '1 reply' : `${replyCount} replies`) : 'Reply in thread'}</span>
                </button>
                <div id="thread-panel-${m.id}" class="${replyCount > 0 ? '' : 'hidden'} w-full mt-1.5 pl-3 border-l-2 border-brand/30 space-y-2">
                    <div id="thread-list-${m.id}" class="space-y-2">${replies.map((r) => renderReplyHtml(r, false)).join('')}</div>
                    <form data-thread-form="${m.id}" class="flex items-center gap-1.5 pt-0.5">
                        <input type="text" name="body" placeholder="Reply in thread..." maxlength="4000" class="flex-1 h-8 px-3 rounded-control bg-surface border border-line text-xs text-ink placeholder:text-muted focus:outline-none focus:border-brand">
                        <label class="h-8 w-8 rounded-control border border-line bg-surface hover:bg-subtle flex items-center justify-center text-muted hover:text-ink cursor-pointer shrink-0" title="Attach PDF or photo (max 2 MB)">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <input type="file" name="attachment" accept=".pdf,application/pdf,image/jpeg,image/png,image/webp" class="hidden">
                        </label>
                        <button type="submit" class="h-8 px-3 rounded-control bg-brand hover:bg-brand-700 text-white text-[11px] font-semibold cursor-pointer border-0">Reply</button>
                    </form>
                </div>
            </div>`}
        `;
        if (opts.container) {
            opts.container.appendChild(wrap);
        } else {
            messagesEl.appendChild(wrap);
        }
        if (!isPending && m.attachment && opts.addToContext !== false) addAttachmentToContext(m.attachment);
        if (opts.scroll !== false) scrollBottom();
        return wrap;
    };

    const setOlderBanner = (text) => {
        let banner = document.getElementById('older-loader-banner');
        if (!text) {
            banner?.remove();
            return;
        }
        if (!banner && messagesEl) {
            banner = document.createElement('div');
            banner.id = 'older-loader-banner';
            banner.className = 'text-center py-1 text-[11px] text-muted';
            messagesEl.prepend(banner);
        }
        if (banner) banner.textContent = text;
    };

    const loadOlderMessages = async () => {
        if (!activeChatId || !hasMoreOlder || loadingOlder || !oldestId || !messagesEl) return;
        loadingOlder = true;
        const targetChatId = activeChatId;
        setOlderBanner('Loading older messages...');
        try {
            const res = await fetch(`/chats/${targetChatId}/messages?before=${oldestId}&limit=10`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const json = await res.json();
            if (!json.success || activeChatId !== targetChatId) return;

            const prevHeight = messagesEl.scrollHeight;
            const prevTop = messagesEl.scrollTop;
            const olderMsgs = json.messages || [];
            const olderThreads = json.threads || {};

            hasMoreOlder = !!json.has_more_older;
            if (json.oldest_message_id) oldestId = Number(json.oldest_message_id);

            const frag = document.createDocumentFragment();
            let batchDay = '';
            olderMsgs.forEach((m) => {
                if (m.day_label && m.day_label !== batchDay) {
                    batchDay = m.day_label;
                    const sep = document.createElement('div');
                    sep.className = 'flex items-center justify-center my-2';
                    sep.innerHTML = `<span class="px-3 py-0.5 rounded-full bg-subtle text-[10px] font-medium text-muted">${esc(m.day_label)}</span>`;
                    frag.appendChild(sep);
                }
                appendMessage(m, olderThreads[m.id] || olderThreads[String(m.id)] || [], {
                    container: frag,
                    scroll: false,
                    addToContext: false,
                });
            });

            setOlderBanner(hasMoreOlder ? 'Scroll up for older messages' : '');
            const banner = document.getElementById('older-loader-banner');
            if (banner && banner.nextSibling) {
                messagesEl.insertBefore(frag, banner.nextSibling);
            } else {
                messagesEl.prepend(frag);
            }

            // Preserve exact viewport position so scrolling up feels seamless
            messagesEl.scrollTop = prevTop + (messagesEl.scrollHeight - prevHeight);
        } catch {
            setOlderBanner(hasMoreOlder ? 'Scroll up for older messages' : '');
        } finally {
            loadingOlder = false;
        }
    };

    messagesEl?.addEventListener('scroll', () => {
        if (!messagesEl) return;
        scrollBottomBtn?.classList.toggle('hidden', isNearBottom());
        if (messagesEl.scrollTop < 80 && hasMoreOlder && !loadingOlder) {
            loadOlderMessages();
        }
    }, { passive: true });

    // Quoted Reply bar controls
    const replyBar = document.getElementById('composer-reply-bar');
    const replyUserEl = document.getElementById('composer-reply-user');
    const replyTextEl = document.getElementById('composer-reply-text');
    const clearReply = () => {
        replyToMsg = null;
        replyBar?.classList.add('hidden');
    };
    const setReplyTo = (m) => {
        if (!m || m.is_deleted) return;
        replyToMsg = m;
        if (replyUserEl) replyUserEl.textContent = m.sender_name || 'User';
        if (replyTextEl) replyTextEl.textContent = m.body || (m.attachment ? 'Attachment: ' + m.attachment.name : '');
        replyBar?.classList.remove('hidden');
        document.getElementById('composer-body')?.focus();
    };
    document.getElementById('composer-reply-clear')?.addEventListener('click', clearReply);

    // Inline Edit helper
    const openInlineEdit = (id) => {
        const m = msgStore.get(Number(id));
        const slot = document.querySelector(`[data-bubble-body="${id}"]`);
        if (!m || !slot || m.is_deleted) return;
        slot.innerHTML = `<form data-inline-edit-form="${id}" class="space-y-2 min-w-[220px]">
            <textarea name="body" rows="2" maxlength="4000" required class="w-full rounded-lg px-2.5 py-1.5 text-xs bg-surface text-ink border border-line focus:outline-none focus:border-brand resize-y">${esc(m.body || '')}</textarea>
            <div class="flex items-center justify-end gap-1.5">
                <button type="button" data-cancel-edit="${id}" class="px-2.5 py-1 rounded text-[11px] bg-surface/90 text-ink border border-line cursor-pointer">Cancel</button>
                <button type="submit" class="px-2.5 py-1 rounded text-[11px] bg-ink text-surface font-semibold cursor-pointer border-0">Save</button>
            </div>
        </form>`;
        slot.querySelector('textarea')?.focus();
    };

    // Close open emoji pickers on outside click
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-open-picker]') && !e.target.closest('[id^="rx-picker-"]')) {
            document.querySelectorAll('[id^="rx-picker-"]').forEach((p) => p.classList.add('hidden'));
        }
    });

    // Delegated events inside #chat-messages (lightbox, threads, reactions, reply, edit, delete, history, jump)
    messagesEl?.addEventListener('click', async (e) => {
        const lb = e.target.closest('[data-lightbox-src]');
        if (lb) {
            openLightbox(lb.getAttribute('data-lightbox-src'), lb.getAttribute('data-lightbox-alt'));
            return;
        }
        const jump = e.target.closest('[data-jump-msg]');
        if (jump) {
            const target = document.getElementById('msg-' + jump.getAttribute('data-jump-msg'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.classList.add('ring-2', 'ring-brand/50', 'rounded-xl');
                setTimeout(() => target.classList.remove('ring-2', 'ring-brand/50', 'rounded-xl'), 1400);
            }
            return;
        }
        const openPicker = e.target.closest('[data-open-picker]');
        if (openPicker) {
            const id = openPicker.getAttribute('data-open-picker');
            document.querySelectorAll('[id^="rx-picker-"]').forEach((p) => {
                if (p.id !== 'rx-picker-' + id) p.classList.add('hidden');
            });
            document.getElementById('rx-picker-' + id)?.classList.toggle('hidden');
            return;
        }
        const reactBtn = e.target.closest('[data-react-msg]');
        if (reactBtn && activeChatId) {
            const msgId = reactBtn.getAttribute('data-react-msg');
            const emoji = reactBtn.getAttribute('data-react-emoji');
            document.getElementById('rx-picker-' + msgId)?.classList.add('hidden');
            try {
                const res = await fetch(`/chats/${activeChatId}/messages/${msgId}/react`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                    body: JSON.stringify({ emoji }),
                });
                const json = await res.json();
                if (res.ok && json.success && json.message) patchMessage(json.message);
            } catch {}
            return;
        }
        const replyBtn = e.target.closest('[data-reply-msg]');
        if (replyBtn) {
            setReplyTo(msgStore.get(Number(replyBtn.getAttribute('data-reply-msg'))));
            return;
        }
        const editBtn = e.target.closest('[data-edit-msg]');
        if (editBtn) {
            openInlineEdit(editBtn.getAttribute('data-edit-msg'));
            return;
        }
        const cancelEdit = e.target.closest('[data-cancel-edit]');
        if (cancelEdit) {
            const m = msgStore.get(Number(cancelEdit.getAttribute('data-cancel-edit')));
            if (m) patchMessage(m);
            return;
        }
        const delBtn = e.target.closest('[data-delete-msg]');
        if (delBtn && activeChatId) {
            const msgId = delBtn.getAttribute('data-delete-msg');
            if (!window.confirm('Delete this message?')) return;
            try {
                const res = await fetch(`/chats/${activeChatId}/messages/${msgId}/delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                    body: JSON.stringify({}),
                });
                const json = await res.json();
                if (res.ok && json.success && json.message) patchMessage(json.message);
                else if (window.toast) window.toast.error(json.error || 'Could not delete message.');
            } catch {}
            return;
        }
        const editsToggle = e.target.closest('[data-toggle-edits]');
        if (editsToggle) {
            document.getElementById('edits-box-' + editsToggle.getAttribute('data-toggle-edits'))?.classList.toggle('hidden');
            return;
        }
        const toggle = e.target.closest('[data-thread-toggle]');
        if (toggle) {
            const id = toggle.getAttribute('data-thread-toggle');
            const panel = document.getElementById('thread-panel-' + id);
            if (!panel) return;
            panel.classList.toggle('hidden');
            if (!panel.classList.contains('hidden')) panel.querySelector('input[name="body"]')?.focus();
        }
    });

    messagesEl?.addEventListener('submit', async (e) => {
        const editForm = e.target.closest('[data-inline-edit-form]');
        if (editForm && activeChatId) {
            e.preventDefault();
            const msgId = editForm.getAttribute('data-inline-edit-form');
            const body = (editForm.querySelector('textarea[name="body"]')?.value || '').trim();
            if (!body) return;
            try {
                const res = await fetch(`/chats/${activeChatId}/messages/${msgId}/edit`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                    body: JSON.stringify({ body }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    if (window.toast) window.toast.error(json.error || 'Could not edit message.');
                    return;
                }
                patchMessage(json.message);
            } catch {
                if (window.toast) window.toast.error('Network error while editing message.');
            }
            return;
        }

        const form = e.target.closest('[data-thread-form]');
        if (!form || !activeChatId) return;
        e.preventDefault();
        const parentId = Number(form.getAttribute('data-thread-form'));
        const bodyInput = form.querySelector('input[name="body"]');
        const fileInput = form.querySelector('input[name="attachment"]');
        const file = fileInput?.files?.[0] || null;
        const body = (bodyInput?.value || '').trim();
        if (!body && !file) return;
        if (file && file.size > MAX_BYTES) {
            if (window.toast) window.toast.error('Attachments must be 2 MB or smaller.');
            return;
        }

        if (bodyInput) bodyInput.value = '';
        if (fileInput) fileInput.value = '';

        const tempId = 'tmp-' + (++tempSeq);
        const pendingEl = appendMessage({
            id: tempId,
            parent_id: parentId,
            sender_name: meName,
            body: body || (file ? `Uploading ${file.name}...` : ''),
            attachment: null,
            time_label: 'Sending...',
        }, [], { pending: true });

        const fd = new FormData();
        fd.append('csrf_token', csrfToken);
        fd.append('parent_id', String(parentId));
        if (body) fd.append('body', body);
        if (file) fd.append('attachment', file);

        try {
            const res = await fetch(`/chats/${activeChatId}/messages`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                body: fd,
            });
            const json = await res.json();
            pendingEl?.remove();
            if (!res.ok || !json.success) {
                if (window.toast) window.toast.error(json.error || 'Could not send reply.');
                return;
            }
            appendMessage(json.message);
            bumpInboxPreview(activeChatId, body || ('Attachment: ' + (file?.name || 'file')));
        } catch {
            pendingEl?.remove();
            if (window.toast) window.toast.error('Network error while sending reply.');
        }
    });

    // Render full active chat + right context panel from JSON payload
    const renderActiveChat = (payload) => {
        if (!payload || !payload.chat) {
            noSelectionEl?.classList.remove('hidden');
            activeShellEl?.classList.add('hidden');
            ctxDrawer?.classList.add('hidden');
            return;
        }

        activeChatId = Number(payload.chat.id);
        lastId = Number(payload.last_message_id || 0);
        oldestId = Number(payload.oldest_message_id || 0);
        hasMoreOlder = !!payload.has_more_older;
        loadingOlder = false;
        syncAt = payload.sync_at || syncAt;
        lastDayLabel = '';
        msgStore.clear();
        clearReply();
        if (convSearchEl) convSearchEl.value = '';

        noSelectionEl?.classList.add('hidden');
        activeShellEl?.classList.remove('hidden');
        ctxDrawer?.classList.remove('hidden');
        ctxDrawer?.classList.add('xl:flex');

        const other = payload.other_user || { name: 'User', email: '', role: 'Student' };
        const courses = payload.shared_courses || [];
        const init = getInitials(other.name);

        document.getElementById('chat-header-avatar').textContent = init;
        document.getElementById('chat-header-name').textContent = other.name;
        document.getElementById('chat-header-sub').textContent = other.role + (courses.length ? ' · ' + courses.map((c) => c.title).join(', ') : '');

        document.getElementById('ctx-avatar').textContent = init;
        document.getElementById('ctx-name').textContent = other.name;
        document.getElementById('ctx-email').textContent = other.email || '';
        document.getElementById('ctx-badges').innerHTML = `<span class="px-2 py-0.5 rounded-full bg-subtle text-[10px] font-semibold text-muted">${esc(other.role)}</span>`
            + courses.map((sc) => `<a href="/courses/${sc.id}" class="px-2 py-0.5 rounded-full bg-brand/10 text-brand text-[10px] font-medium hover:bg-brand/20 truncate max-w-[180px]">${esc(sc.title)}</a>`).join('');

        // Messages
        messagesEl.innerHTML = '';
        const msgs = payload.messages || [];
        const threads = payload.threads || {};
        if (!msgs.length) {
            messagesEl.innerHTML = `<div id="chat-empty-state" class="py-12 text-center"><p class="text-xs text-muted">Start the conversation below. You can send text, PDFs (up to 2 MB), or photos.</p></div>`;
        } else {
            if (hasMoreOlder) setOlderBanner('Scroll up for older messages');
            msgs.forEach((m) => appendMessage(m, threads[m.id] || threads[String(m.id)] || [], { scroll: false, addToContext: false }));
            scrollBottom();
        }

        // Right Pane: Attachments
        const atts = payload.attachments || [];
        document.getElementById('ctx-att-count').textContent = String(atts.length);
        document.getElementById('ctx-att-list').innerHTML = atts.length
            ? atts.map((am) => {
                const att = am.attachment;
                return `<div class="flex items-center gap-2.5 py-1">
                    <div class="w-7 h-8 rounded ${att.type === 'pdf' ? 'bg-danger text-white' : 'bg-brand/15 text-brand'} text-[9px] font-bold flex items-center justify-center shrink-0">${att.type === 'pdf' ? 'PDF' : 'IMG'}</div>
                    <div class="min-w-0 flex-1">
                        <a href="${esc(att.url)}" target="_blank" rel="noopener" class="block text-xs font-medium text-ink truncate hover:text-brand">${esc(att.name)}</a>
                        <p class="text-[10px] text-muted">${esc(att.size_label)} · ${esc(att.type.toUpperCase())}</p>
                    </div>
                    <a href="${esc(att.download_url)}" title="Download" class="p-1 text-muted hover:text-ink">↓</a>
                </div>`;
            }).join('')
            : `<p id="ctx-att-empty" class="text-[11px] text-muted">No attachments shared yet.</p>`;

        // Right Pane: Assignments
        const asgs = payload.assignments || [];
        document.getElementById('ctx-asg-count').textContent = String(asgs.length);
        document.getElementById('ctx-asg-list').innerHTML = asgs.length
            ? asgs.map((a) => {
                const tone = a.badge_tone === 'success' ? 'bg-success/15 text-success' : (a.badge_tone === 'brand' ? 'bg-brand/15 text-brand' : 'bg-subtle text-muted');
                return `<a href="${esc(a.url)}" class="flex items-center justify-between gap-2 p-2 rounded-lg hover:bg-subtle transition-colors">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-ink truncate">${esc(a.title)}</p>
                        <p class="text-[10px] text-muted truncate">${esc(a.course_title)}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 ${tone}">${esc(a.badge)}</span>
                </a>`;
            }).join('')
            : `<p class="text-[11px] text-muted">No published assignments in shared courses.</p>`;

        // Right Pane: Quizzes
        const qzs = payload.quizzes || [];
        document.getElementById('ctx-quiz-count').textContent = String(qzs.length);
        document.getElementById('ctx-quiz-list').innerHTML = qzs.length
            ? qzs.map((q) => {
                const tone = q.badge_tone === 'success' ? 'bg-success/15 text-success' : (q.badge_tone === 'brand' ? 'bg-brand/15 text-brand' : (q.badge_tone === 'warning' ? 'bg-warning/20 text-warning' : 'bg-subtle text-muted'));
                return `<a href="${esc(q.url)}" class="flex items-center justify-between gap-2 p-2 rounded-lg hover:bg-subtle transition-colors">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-ink truncate">${esc(q.title)}</p>
                        <p class="text-[10px] text-muted truncate">${esc(q.course_title)}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 ${tone}">${esc(q.badge)}</span>
                </a>`;
            }).join('')
            : `<p class="text-[11px] text-muted">No published quizzes in shared courses.</p>`;
    };

    // AJAX Chat Switcher (zero page reload)
    const openChat = async (id, pushHistory = true) => {
        if (!id) return;
        activeChatId = Number(id);
        inboxData = inboxData.map((c) => Number(c.id) === activeChatId ? { ...c, unread: 0 } : c);
        renderInbox();
        showMobileChat();

        if (pushHistory && window.location.pathname !== `/chats/${activeChatId}`) {
            history.pushState({ chatId: activeChatId }, '', `/chats/${activeChatId}`);
        }

        if (activeAbort) activeAbort.abort();
        activeAbort = new AbortController();

        if (messagesEl) {
            messagesEl.innerHTML = `<div class="py-12 text-center text-xs text-muted">Loading conversation...</div>`;
        }

        try {
            const res = await fetch(`/chats/${activeChatId}`, {
                headers: { 'Accept': 'application/json' },
                signal: activeAbort.signal,
            });
            if (!res.ok) return;
            const json = await res.json();
            if (json.success) {
                renderActiveChat(json);
                document.getElementById('composer-body')?.focus();
            }
        } catch (err) {
            if (err.name !== 'AbortError' && window.toast) {
                window.toast.error('Could not load conversation.');
            }
        }
    };

    window.addEventListener('popstate', (e) => {
        const id = e.state?.chatId || Number((window.location.pathname.match(/^\/chats\/(\d+)/) || [])[1] || 0);
        if (id > 0) openChat(id, false);
    });

    // Search in conversation
    convSearchEl?.addEventListener('input', (e) => {
        const q = (e.target.value || '').trim().toLowerCase();
        document.querySelectorAll('[data-message-row]').forEach((row) => {
            const hay = row.getAttribute('data-msg-text') || '';
            row.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    });

    // "+ New" Contact Modal (AJAX start)
    const newModal = document.getElementById('new-chat-modal');
    document.getElementById('new-chat-open')?.addEventListener('click', () => newModal?.classList.remove('hidden'));
    document.getElementById('new-chat-close')?.addEventListener('click', () => newModal?.classList.add('hidden'));
    newModal?.addEventListener('click', (e) => { if (e.target === newModal) newModal.classList.add('hidden'); });
    document.querySelectorAll('[data-start-chat-user]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const userId = Number(btn.getAttribute('data-start-chat-user'));
            newModal?.classList.add('hidden');
            try {
                const res = await fetch('/chats/start', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                    body: JSON.stringify({ user_id: userId, csrf_token: csrfToken }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    if (window.toast) window.toast.error(json.error || 'Could not start chat.');
                    return;
                }
                await refreshInbox();
                openChat(json.chat_id, true);
            } catch {
                if (window.toast) window.toast.error('Network error starting chat.');
            }
        });
    });

    // Main Composer File Picker (PDF / Photo, <= 2 MB)
    const pdfInput = document.getElementById('composer-pdf-input');
    const photoInput = document.getElementById('composer-photo-input');
    const fileChip = document.getElementById('composer-file-chip');
    const fileNameEl = document.getElementById('composer-file-name');

    const clearSelectedFile = () => {
        selectedFile = null;
        if (pdfInput) pdfInput.value = '';
        if (photoInput) photoInput.value = '';
        fileChip?.classList.add('hidden');
    };

    const pickFile = (file) => {
        if (!file) return;
        if (file.size > MAX_BYTES) {
            if (window.toast) window.toast.error('File must be 2 MB or smaller.');
            clearSelectedFile();
            return;
        }
        selectedFile = file;
        if (fileNameEl) fileNameEl.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
        fileChip?.classList.remove('hidden');
    };

    document.getElementById('attach-pdf-btn')?.addEventListener('click', () => pdfInput?.click());
    document.getElementById('attach-photo-btn')?.addEventListener('click', () => photoInput?.click());
    pdfInput?.addEventListener('change', () => pickFile(pdfInput.files?.[0]));
    photoInput?.addEventListener('change', () => pickFile(photoInput.files?.[0]));
    document.getElementById('composer-file-clear')?.addEventListener('click', clearSelectedFile);

    // Main Composer Submit (Optimistic Instant AJAX)
    const composer = document.getElementById('chat-composer');
    const bodyInput = document.getElementById('composer-body');

    composer?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeChatId) return;
        const body = (bodyInput?.value || '').trim();
        const file = selectedFile;
        const replySnap = replyToMsg;
        if (!body && !file) return;

        bodyInput.value = '';
        clearSelectedFile();
        clearReply();

        const targetChatId = activeChatId;
        const tempId = 'tmp-' + (++tempSeq);
        const pendingEl = appendMessage({
            id: tempId,
            parent_id: null,
            sender_name: meName,
            is_mine: true,
            reply_to: replySnap ? { id: replySnap.id, sender_name: replySnap.sender_name, body: replySnap.body || '', attachment_name: replySnap.attachment?.name || null } : null,
            body: body || (file ? `Uploading ${file.name}...` : ''),
            attachment: null,
            day_label: 'Today',
            time_label: 'Sending...',
        }, [], { pending: true });

        const fd = new FormData();
        fd.append('csrf_token', csrfToken);
        if (body) fd.append('body', body);
        if (file) fd.append('attachment', file);
        if (replySnap?.id) fd.append('reply_to_id', String(replySnap.id));

        try {
            const res = await fetch(`/chats/${targetChatId}/messages`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
                body: fd,
            });
            const json = await res.json();
            pendingEl?.remove();
            if (!res.ok || !json.success) {
                if (window.toast) window.toast.error(json.error || 'Could not send message.');
                return;
            }
            if (activeChatId === targetChatId) {
                appendMessage(json.message);
            }
            bumpInboxPreview(targetChatId, body || ('Attachment: ' + (file?.name || 'file')));
        } catch {
            pendingEl?.remove();
            if (window.toast) window.toast.error('Network error while sending message.');
        } finally {
            bodyInput?.focus();
        }
    });

    // Live polling: active chat (1.5s, new + edited/deleted/reacted) + inbox list (3s)
    const pollActive = async () => {
        if (!activeChatId || document.hidden) return;
        const targetId = activeChatId;
        const qs = `after=${lastId}` + (syncAt ? `&since=${encodeURIComponent(syncAt)}` : '');
        try {
            const res = await fetch(`/chats/${targetId}/messages?${qs}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const json = await res.json();
            if (!json.success || activeChatId !== targetId) return;
            if (json.sync_at) syncAt = json.sync_at;
            if (Array.isArray(json.updated) && json.updated.length) {
                json.updated.forEach(patchMessage);
            }
            if (Array.isArray(json.messages) && json.messages.length) {
                const stick = isNearBottom();
                json.messages.forEach((m) => appendMessage(m, [], { scroll: stick }));
                if (!stick) scrollBottomBtn?.classList.remove('hidden');
                const last = json.messages[json.messages.length - 1];
                bumpInboxPreview(targetId, last.body || ('Attachment: ' + (last.attachment?.name || 'file')), last.time_label);
            }
        } catch {}
    };

    setInterval(pollActive, 1500);
    setInterval(() => { if (!document.hidden) refreshInbox(); }, 3000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            pollActive();
            refreshInbox();
        }
    });

    // Boot initial UI immediately from SSR data (zero initial spinner!)
    renderInbox();
    if (initialPayload) {
        renderActiveChat(initialPayload);
        if (window.location.pathname.startsWith('/chats/')) showMobileChat();
    }
})();
</script>
</body>
</html>
