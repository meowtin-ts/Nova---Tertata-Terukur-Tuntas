<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['chatbot-index'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const initState = readPageConfig(pageEl);
    const form = document.getElementById('novaChatForm');
    const input = document.getElementById('novaChatInput');
    const messagesEl = document.getElementById('novaChatMessages');
    const sendBtn = document.getElementById('novaChatSendBtn');
    const clearBtn = document.getElementById('novaChatClearBtn');
    const newChatBtn = document.getElementById('novaChatNewBtn');
    const historyListEl = document.getElementById('novaChatHistoryList');
    const historyToggleBtn = document.getElementById('novaChatHistoryToggle');
    const HISTORY_COLLAPSED_STORAGE_KEY = 'nova_chat_history_collapsed';

    const askUrl = initState.askUrl || '/support/chatbot/ask';
    const clearUrl = initState.clearUrl || initState.clearHistoryUrl || '/support/chatbot/history';
    const conversationsBaseUrl = initState.conversationsBaseUrl || initState.conversationBaseUrl || '/support/chatbot/conversations';

    let activeConversationId = initState.activeConversationId || null;
    let conversations = Array.isArray(initState.conversations) ? initState.conversations : [];
    let messages = Array.isArray(initState.messages)
        ? initState.messages
        : (Array.isArray(initState.activeMessages) ? initState.activeMessages : []);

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
        div.className = `nova-chat-bubble ${role === 'user' ? 'nova-chat-bubble--user' : 'nova-chat-bubble--assistant'}`;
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

    historyToggleBtn?.addEventListener('click', (e) => {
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
            const res = await fetch(`${conversationsBaseUrl}/${id}`, {
                headers: { Accept: 'application/json' },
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
        typingEl.classList.add('is-typing');

        try {
            const res = await fetch(askUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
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

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage(input.value);
    });

    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(input.value);
        }
    });

    newChatBtn?.addEventListener('click', () => {
        activeConversationId = null;
        messages = [];
        renderHistoryList();
        renderMessages([]);
        input?.focus();
    });

    historyListEl?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.js-delete-conversation');
        if (delBtn) {
            const id = delBtn.dataset.conversationId;
            if (!id) return;
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 15000);
            try {
                const res = await fetch(`${conversationsBaseUrl}/${id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                    signal: controller.signal,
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
            } catch (_) {
            } finally {
                clearTimeout(timer);
            }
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

    clearBtn?.addEventListener('click', async () => {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 15000);
        try {
            const res = await fetch(clearUrl, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                signal: controller.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.status) return;
            activeConversationId = null;
            conversations = [];
            messages = [];
            renderHistoryList();
            renderMessages([], 'Riwayat chat akun Anda telah dibersihkan. Silakan ajukan pertanyaan baru.');
        } catch (_) {
        } finally {
            clearTimeout(timer);
        }
    });
}
</script>
