@extends('layouts.app')

@section('action')
    <button type="button" id="novaChatClearBtn" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        </svg>
        <span data-i18n="chatbot.clear">Bersihkan Chat</span>
    </button>
@endsection

@section('content')
@php
    $initConversations = $conversations->map(fn ($c) => [
        'id' => $c->id,
        'title' => $c->title,
        'messages_count' => (int) ($c->messages_count ?? 0),
        'updated_human' => $c->updated_at?->diffForHumans() ?? '',
    ])->values();

    $initMessages = $activeMessages->map(fn ($m) => [
        'id' => $m->id,
        'role' => $m->role,
        'text' => $m->content,
    ])->values();
@endphp

<div class="row g-4">
    {{-- RIWAYAT CHAT PER AKUN (DATABASE) --}}
    <div class="col-lg-4 col-xl-3 order-2 order-lg-1 nova-chat-history-col" id="novaChatHistoryCol">
        <div class="card nova-chat-history-card h-100" id="novaChatHistoryCard">
            <div class="card-header border-0 pt-5 pb-3 d-flex align-items-center justify-content-between gap-2">
                <div class="nova-chat-history-heading">
                    <h4 class="fw-bold mb-0 fs-6" data-i18n="chatbot.history_title">Riwayat Chat</h4>
                    <div class="text-muted fs-9" data-i18n="chatbot.history_sub">Tersimpan per akun Anda</div>
                </div>
                <div class="nova-chat-history-actions d-flex align-items-center gap-2">
                    <button type="button" id="novaChatNewBtn" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14"/><path d="M5 12h14"/>
                        </svg>
                        <span class="nova-chat-history-new-label" data-i18n="chatbot.new_chat">Chat Baru</span>
                    </button>
                    <button
                        type="button"
                        id="novaChatHistoryToggle"
                        class="nova-chat-history-toggle d-none d-lg-inline-flex"
                        aria-expanded="true"
                        aria-controls="novaChatHistoryList"
                        aria-label="Ciutkan riwayat chat"
                        title="Ciutkan riwayat chat"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 18 9 12 15 6" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="card-body pt-0 d-flex flex-column gap-2 nova-chat-history-list" id="novaChatHistoryList">
                @forelse ($initConversations as $conv)
                    @php $isActive = $activeConversation && $activeConversation->id === $conv['id']; @endphp
                    <div class="nova-chat-history-item {{ $isActive ? 'is-active' : '' }}" data-conversation-id="{{ $conv['id'] }}">
                        <button type="button" class="nova-chat-history-item__btn js-select-conversation" data-conversation-id="{{ $conv['id'] }}" title="{{ $conv['title'] }}">
                            <span class="nova-chat-history-item__badge" aria-hidden="true">{{ mb_strtoupper(mb_substr($conv['title'] ?: 'P', 0, 1)) }}</span>
                            <span class="nova-chat-history-item__title text-truncate">{{ $conv['title'] }}</span>
                            <span class="nova-chat-history-item__meta">{{ $conv['messages_count'] }} pesan &bull; {{ $conv['updated_human'] }}</span>
                        </button>
                        <button type="button" class="nova-chat-history-item__del js-delete-conversation" data-conversation-id="{{ $conv['id'] }}" aria-label="Hapus riwayat chat">&times;</button>
                    </div>
                @empty
                    <div class="text-center text-muted fs-8 py-5" id="novaChatHistoryEmpty" data-i18n="chatbot.history_empty">
                        Belum ada riwayat percakapan tersimpan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- WORKSPACE UTAMA CHATBOT --}}
    <div class="col-lg-8 col-xl-9 order-1 order-lg-2 nova-chat-main-col">
        <div class="card nova-chat-shell">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                         style="width: 42px; height: 42px; background: var(--nova-primary); color: #fff;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0 fs-5" data-i18n="chatbot.title">Nova AI Assistant</h3>
                        <div class="text-muted fs-8">
                            <span class="d-inline-block rounded-circle me-1" style="width:7px;height:7px;background:#1f8b4c;"></span>
                            <span data-i18n="chatbot.subtitle">Siap membantu pertanyaan proyek, MoM & operasional Nova</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nova-chat-messages" id="novaChatMessages" role="log" aria-live="polite">
                @if ($initMessages->isEmpty())
                    <div class="nova-chat-bubble nova-chat-bubble--assistant">
                        <div class="fw-semibold mb-1">Halo, {{ $user->name }}!</div>
                        <div>Saya asisten AI Nova Support. Tanyakan apa saja tentang analisis risiko, komunikasi klien, checklist serah terima proyek, atau penyusunan dokumen operasional.</div>
                    </div>
                @endif
            </div>

            <form id="novaChatForm" class="nova-chat-composer">
                @csrf
                <div class="d-flex align-items-end gap-2">
                    <textarea
                        id="novaChatInput"
                        rows="2"
                        class="form-control form-control-solid"
                        placeholder="Ketik pertanyaan Anda di sini... (Enter untuk kirim, Shift+Enter baris baru)"
                        data-i18n-placeholder="chatbot.input_placeholder"
                        style="resize: none;"
                        required
                    ></textarea>
                    <button type="submit" id="novaChatSendBtn" class="btn btn-primary h-45px px-5 flex-shrink-0 d-inline-flex align-items-center gap-2">
                        <span data-i18n="chatbot.send">Kirim</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $chatbotInitPayload = [
        'userName' => $user->name,
        'activeConversationId' => $activeConversation?->id,
        'conversations' => $conversations->map(fn ($c) => [
            'id' => $c->id,
            'title' => $c->title,
            'messages_count' => (int) ($c->messages_count ?? 0),
            'updated_human' => $c->updated_at?->diffForHumans() ?? '',
        ])->values(),
        'messages' => $activeMessages->map(fn ($m) => [
            'id' => $m->id,
            'role' => $m->role,
            'text' => $m->content,
        ])->values(),
    ];
@endphp
<div class="d-none" data-nova-page="chatbot-index"></div>
<script id="novaChatbotInitData" type="application/json">@json($chatbotInitPayload)</script>
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['chatbot-index'] = function(pageEl) {
    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const form = document.getElementById('novaChatForm');
    const input = document.getElementById('novaChatInput');
    const messagesEl = document.getElementById('novaChatMessages');
    const sendBtn = document.getElementById('novaChatSendBtn');
    const clearBtn = document.getElementById('novaChatClearBtn');
    const newChatBtn = document.getElementById('novaChatNewBtn');
    const historyListEl = document.getElementById('novaChatHistoryList');
    const historyToggleBtn = document.getElementById('novaChatHistoryToggle');
    const HISTORY_COLLAPSED_STORAGE_KEY = 'nova_chat_history_collapsed';
    const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    let initState = { userName: @json($user->name), activeConversationId: null, conversations: [], messages: [] };
    try {
        initState = JSON.parse(document.getElementById('novaChatbotInitData')?.textContent || '{}');
    } catch (_) {}

    let activeConversationId = initState.activeConversationId || null;
    let conversations = Array.isArray(initState.conversations) ? initState.conversations : [];
    let messages = Array.isArray(initState.messages) ? initState.messages : [];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatMarkdownLite(text) {
        return escapeHtml(text)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/`([^`]+)`/g, '<code class="px-1 rounded">$1</code>')
            .replace(/\n/g, '<br>');
    }

    function renderWelcomeBubble(customText) {
        const div = document.createElement('div');
        div.className = 'nova-chat-bubble nova-chat-bubble--assistant';
        if (customText) {
            div.innerHTML = formatMarkdownLite(customText);
        } else {
            div.innerHTML = `<div class="fw-semibold mb-1">Halo, ${escapeHtml(initState.userName || 'Rekan Nova')}!</div><div>Saya asisten AI Nova Support. Tanyakan apa saja tentang analisis risiko, komunikasi klien, checklist serah terima proyek, atau penyusunan dokumen operasional.</div>`;
        }
        messagesEl.appendChild(div);
    }

    function appendBubble(role, text) {
        const div = document.createElement('div');
        div.className = 'nova-chat-bubble ' + (role === 'user' ? 'nova-chat-bubble--user' : 'nova-chat-bubble--assistant');
        div.innerHTML = formatMarkdownLite(text);
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return div;
    }

    function renderMessages(list, customEmptyText = '') {
        if (!messagesEl) return;
        messagesEl.innerHTML = '';
        if (!Array.isArray(list) || list.length === 0) {
            renderWelcomeBubble(customEmptyText);
            return;
        }
        list.forEach((item) => appendBubble(item.role, item.text));
    }

    function isHistoryCollapsed() {
        try {
            return localStorage.getItem(HISTORY_COLLAPSED_STORAGE_KEY) === 'true';
        } catch (_) {
            return document.documentElement.getAttribute('data-chat-history-collapsed') === 'true';
        }
    }

    function applyHistoryCollapsed(collapsed) {
        const isCollapsed = Boolean(collapsed);
        document.documentElement.setAttribute('data-chat-history-collapsed', isCollapsed ? 'true' : 'false');
        if (historyToggleBtn) {
            const fallback = isCollapsed ? 'Perluas riwayat chat' : 'Ciutkan riwayat chat';
            const label = window.NovaI18n?.t(isCollapsed ? 'chatbot.expand_history' : 'chatbot.collapse_history') || fallback;
            historyToggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            historyToggleBtn.setAttribute('aria-label', label);
            historyToggleBtn.setAttribute('title', label);
        }
    }

    function setHistoryCollapsed(collapsed) {
        try {
            localStorage.setItem(HISTORY_COLLAPSED_STORAGE_KEY, collapsed ? 'true' : 'false');
        } catch (_) {}
        applyHistoryCollapsed(collapsed);
    }

    applyHistoryCollapsed(isHistoryCollapsed());

    historyToggleBtn?.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        setHistoryCollapsed(!isHistoryCollapsed());
    });

    function renderHistoryList() {
        if (!historyListEl) return;
        if (!Array.isArray(conversations) || conversations.length === 0) {
            historyListEl.innerHTML = `<div class="text-center text-muted fs-8 py-5" id="novaChatHistoryEmpty">${escapeHtml(window.NovaI18n?.t('chatbot.history_empty') || 'Belum ada riwayat percakapan tersimpan.')}</div>`;
            return;
        }

        historyListEl.innerHTML = conversations.map((conv) => {
            const isActive = Number(conv.id) === Number(activeConversationId);
            return `
                <div class="nova-chat-history-item ${isActive ? 'is-active' : ''}" data-conversation-id="${conv.id}">
                    <button type="button" class="nova-chat-history-item__btn js-select-conversation" data-conversation-id="${conv.id}" title="${escapeHtml(conv.title || 'Percakapan Baru')}">
                        <span class="nova-chat-history-item__badge" aria-hidden="true">${escapeHtml((conv.title || 'P').trim().charAt(0).toUpperCase())}</span>
                        <span class="nova-chat-history-item__title text-truncate">${escapeHtml(conv.title || 'Percakapan Baru')}</span>
                        <span class="nova-chat-history-item__meta">${Number(conv.messages_count || 0)} pesan &bull; ${escapeHtml(conv.updated_human || '')}</span>
                    </button>
                    <button type="button" class="nova-chat-history-item__del js-delete-conversation" data-conversation-id="${conv.id}" aria-label="Hapus riwayat chat">&times;</button>
                </div>
            `;
        }).join('');
    }

    function upsertConversation(conv) {
        if (!conv || !conv.id) return;
        conversations = conversations.filter((c) => Number(c.id) !== Number(conv.id));
        conversations.unshift(conv);
        activeConversationId = conv.id;
        renderHistoryList();
    }

    if (messages.length > 0) {
        renderMessages(messages);
    }

    async function loadConversation(id) {
        if (!id) return;
        try {
            const res = await fetch(`{{ url('/support/chatbot/conversations') }}/${id}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok || !data.status) return;
            activeConversationId = data.conversation?.id || id;
            messages = Array.isArray(data.messages) ? data.messages : [];
            renderHistoryList();
            renderMessages(messages);
        } catch (_) {}
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean) return;

        if (messages.length === 0) {
            messagesEl.innerHTML = '';
        }

        appendBubble('user', clean);
        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;

        const typingEl = appendBubble('assistant', 'Sedang memproses jawaban...');
        typingEl.style.opacity = '0.75';

        try {
            const res = await fetch("{{ route('chatbot.ask') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
                body: JSON.stringify({
                    message: clean,
                    conversation_id: activeConversationId,
                    history: messages.slice(-10).map((m) => ({ role: m.role, text: m.text })),
                }),
            });

            const data = await res.json();
            typingEl.remove();

            const reply = data.reply || 'Maaf, tidak ada respons dari asisten.';
            appendBubble('assistant', reply);

            messages.push({ role: 'user', text: clean });
            messages.push({ role: 'assistant', text: reply });
            if (data.conversation) {
                upsertConversation(data.conversation);
            }
        } catch (_) {
            typingEl.remove();
            appendBubble('assistant', 'Terjadi gangguan jaringan saat menghubungi server Chatbot.');
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    form?.addEventListener('submit', function(e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    input?.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(input.value);
        }
    });

    newChatBtn?.addEventListener('click', function() {
        activeConversationId = null;
        messages = [];
        renderHistoryList();
        renderMessages([]);
        input?.focus();
    });

    historyListEl?.addEventListener('click', async function(e) {
        const delBtn = e.target.closest('.js-delete-conversation');
        if (delBtn) {
            const id = delBtn.dataset.conversationId;
            if (!id) return;
            try {
                const res = await fetch(`{{ url('/support/chatbot/conversations') }}/${id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
                });
                const data = await res.json();
                if (!res.ok || !data.status) return;
                conversations = conversations.filter((c) => Number(c.id) !== Number(id));
                if (Number(activeConversationId) === Number(id)) {
                    activeConversationId = conversations[0]?.id || null;
                    if (activeConversationId) {
                        await loadConversation(activeConversationId);
                        return;
                    }
                    messages = [];
                    renderMessages([]);
                }
                renderHistoryList();
            } catch (_) {}
            return;
        }

        const selectBtn = e.target.closest('.js-select-conversation');
        if (selectBtn) {
            const id = selectBtn.dataset.conversationId;
            if (id && Number(id) !== Number(activeConversationId)) {
                loadConversation(id);
            }
        }
    });

    clearBtn?.addEventListener('click', async function() {
        try {
            const res = await fetch("{{ route('chatbot.history.clear') }}", {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            });
            const data = await res.json();
            if (!res.ok || !data.status) return;
            activeConversationId = null;
            conversations = [];
            messages = [];
            renderHistoryList();
            renderMessages([], 'Riwayat chat akun Anda telah dibersihkan. Silakan ajukan pertanyaan baru.');
        } catch (_) {}
    });
};
</script>
@endpush
