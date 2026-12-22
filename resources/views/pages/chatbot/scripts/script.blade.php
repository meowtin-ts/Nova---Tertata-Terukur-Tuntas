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
    const attachmentInput = document.getElementById('novaChatAttachment');
    const dbFileBtn = document.getElementById('novaChatDbFileBtn');
    const attachmentInfo = document.getElementById('novaChatAttachmentInfo');
    const attachmentList = document.getElementById('novaChatAttachmentList');
    const pageContextEl = document.getElementById('novaChatPageContext');
    const MAX_ATTACHMENT_BYTES = 20 * 1024 * 1024;
    const MAX_ATTACHMENTS = 5;
    const ALLOWED_ATTACHMENT_EXTS = [
        '.pdf', '.docx', '.xlsx', '.pptx', '.odt', '.ods', '.odp', '.rtf',
        '.txt', '.text', '.csv', '.tsv', '.md', '.markdown', '.json', '.xml',
        '.yaml', '.yml', '.html', '.htm', '.log', '.ini', '.conf', '.sql',
        '.php', '.js', '.jsx', '.ts', '.tsx', '.vue', '.py', '.java', '.c',
        '.h', '.cpp', '.cs', '.go', '.rs', '.rb', '.sh', '.bat', '.ps1',
        '.css', '.scss',
    ];
    let attachmentFiles = [];

    const askUrl = initState.askUrl || '/support/chatbot/ask';
    const clearUrl = initState.clearUrl || initState.clearHistoryUrl || '/support/chatbot/history';
    const conversationsBaseUrl = initState.conversationsBaseUrl || initState.conversationBaseUrl || '/support/chatbot/conversations';

    let activeConversationId = initState.activeConversationId || null;
    let conversations = Array.isArray(initState.conversations) ? initState.conversations : [];
    let messages = Array.isArray(initState.messages)
        ? initState.messages
        : (Array.isArray(initState.activeMessages) ? initState.activeMessages : []);

    function resolvePageContext() {
        const configured = initState.pageContext || {};
        let path = configured.path || '';
        if (!path) {
            const marker = document.querySelector('[data-nova-page]')?.getAttribute('data-nova-page') || '';
            if (marker && marker !== 'chatbot-index') {
                path = window.location.pathname;
            } else {
                try {
                    const stored = sessionStorage.getItem('nova_last_page_path') || '';
                    if (stored && !/^\/support\/chatbot(\/|$)/.test(stored)) path = stored;
                } catch (_) {}
            }
        }
        return {
            path,
            label: configured.label || '',
            module: configured.module || '',
        };
    }

    const pageContext = resolvePageContext();
    if (pageContextEl && pageContext.path) {
        pageContextEl.textContent = `Konteks halaman: ${pageContext.label || pageContext.path}`;
        pageContextEl.classList.remove('d-none');
    }

    function hideAttachmentError() {
        if (!attachmentInfo) return;
        attachmentInfo.textContent = '';
        attachmentInfo.hidden = true;
    }

    function refreshAttachmentInfo() {
        hideAttachmentError();
        if (!attachmentList) return;
        if (attachmentFiles.length === 0) {
            attachmentList.innerHTML = '';
            attachmentList.classList.add('d-none');
            return;
        }
        attachmentList.innerHTML = attachmentFiles.map((file, index) => `
            <span class="nova-chat-attachment-chip">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                </svg>
                <span class="nova-chat-attachment-chip__name">${escapeHtml(file.name)}</span>
                <span class="nova-chat-attachment-chip__size">${Math.max(1, Math.round(file.size / 1024))} KB</span>
                <button type="button" class="nova-chat-attachment-chip__del" data-attachment-index="${index}" aria-label="Hapus ${escapeHtml(file.name)}">&times;</button>
            </span>
        `).join('');
        attachmentList.classList.remove('d-none');
    }

    function showAttachmentError(message) {
        attachmentFiles = [];
        if (attachmentInput) attachmentInput.value = '';
        refreshAttachmentInfo();
        if (!attachmentInfo) return;
        attachmentInfo.textContent = message;
        attachmentInfo.hidden = false;
    }

    function clearAttachment() {
        attachmentFiles = [];
        if (attachmentInput) attachmentInput.value = '';
        refreshAttachmentInfo();
    }

    // --- Database File Picker ---
    let dbFilePickerOpen = false;
    let dbFilePickerEl = null;

    function closeDbFilePicker() {
        if (dbFilePickerEl) {
            dbFilePickerEl.remove();
            dbFilePickerEl = null;
        }
        dbFilePickerOpen = false;
    }

    async function openDbFilePicker() {
        if (dbFilePickerOpen) {
            closeDbFilePicker();
            return;
        }
        dbFilePickerOpen = true;

        // Create picker element
        const picker = document.createElement('div');
        picker.className = 'nova-chat-db-file-picker card p-2 position-absolute shadow-lg';
        picker.style.cssText = 'z-index: 1050; max-height: 300px; overflow-y: auto; min-width: 280px;';
        picker.innerHTML = '<div class="text-muted small text-center py-3">Memuat berkas...</div>';
        dbFilePickerEl = picker;

        // Position picker near the button
        if (dbFileBtn) {
            dbFileBtn.parentNode.style.position = 'relative';
            dbFileBtn.parentNode.appendChild(picker);
            picker.style.bottom = '45px';
            picker.style.left = '0';
        }

        // Fetch available files
        try {
            const res = await fetch('/api/v1/projects/documents', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await res.json();
            if (!res.ok || !data.status || !Array.isArray(data.data)) {
                picker.innerHTML = '<div class="text-muted small text-center py-3">Gagal memuat berkas.</div>';
                return;
            }
            if (data.data.length === 0) {
                picker.innerHTML = '<div class="text-muted small text-center py-3">Belum ada berkas tersedia.</div>';
                return;
            }
            picker.innerHTML = data.data.map((doc) => `
                <button type="button" class="btn btn-light btn-sm d-flex align-items-center gap-2 w-100 text-start mb-1 nova-chat-db-file-item" data-doc-id="${doc.id}" data-doc-name="${escapeHtml(doc.name)}" data-doc-url="${doc.download_url}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                    </svg>
                    <span class="text-truncate">${escapeHtml(doc.name)}</span>
                    <span class="text-muted small ms-auto">${escapeHtml(doc.project_name || '')}</span>
                </button>
            `).join('');

            picker.querySelectorAll('.nova-chat-db-file-item').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const docId = btn.dataset.docId;
                    const docName = btn.dataset.docName;
                    const docUrl = btn.dataset.docUrl;
                    closeDbFilePicker();

                    try {
                        const res = await fetch(docUrl, { credentials: 'same-origin' });
                        if (!res.ok) throw new Error('Gagal mengunduh berkas');
                        const blob = await res.blob();
                        const file = new File([blob], docName, { type: blob.type || 'application/octet-stream' });

                        if (attachmentFiles.length >= MAX_ATTACHMENTS) {
                            showAttachmentError(`Maksimal ${MAX_ATTACHMENTS} berkas dalam satu pesan.`);
                            return;
                        }
                        attachmentFiles.push(file);
                        try {
                            const transfer = new DataTransfer();
                            attachmentFiles.forEach((f) => transfer.items.add(f));
                            if (attachmentInput) attachmentInput.files = transfer.files;
                        } catch (_) {}
                        refreshAttachmentInfo();
                    } catch (err) {
                        showAttachmentError('Gagal memuat berkas dari database.');
                    }
                });
            });
        } catch (_) {
            picker.innerHTML = '<div class="text-muted small text-center py-3">Gagal memuat berkas.</div>';
        }
    }

    dbFileBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        openDbFilePicker();
    });

    document.addEventListener('click', (e) => {
        if (dbFilePickerOpen && !e.target.closest('.nova-chat-db-file-picker') && !e.target.closest('#novaChatDbFileBtn')) {
            closeDbFilePicker();
        }
    });

    attachmentList?.addEventListener('click', (e) => {
        const delBtn = e.target.closest('[data-attachment-index]');
        if (!delBtn) return;
        const index = Number(delBtn.dataset.attachmentIndex);
        attachmentFiles = attachmentFiles.filter((_, i) => i !== index);
        try {
            const transfer = new DataTransfer();
            attachmentFiles.forEach((file) => transfer.items.add(file));
            if (attachmentInput) attachmentInput.files = transfer.files;
        } catch (_) {
            if (attachmentInput) attachmentInput.value = '';
        }
        refreshAttachmentInfo();
    });

    attachmentInput?.addEventListener('change', () => {
        const files = Array.from(attachmentInput.files || []);
        if (files.length === 0) {
            clearAttachment();
            return;
        }
        if (files.length > MAX_ATTACHMENTS) {
            showAttachmentError(`Maksimal ${MAX_ATTACHMENTS} berkas dalam satu pesan.`);
            return;
        }
        const unsupported = files.find((file) => !ALLOWED_ATTACHMENT_EXTS.some((ext) => file.name.toLowerCase().endsWith(ext)));
        if (unsupported) {
            showAttachmentError(`Tipe berkas "${unsupported.name}" belum didukung.`);
            return;
        }
        const tooLarge = files.find((file) => file.size > MAX_ATTACHMENT_BYTES);
        if (tooLarge) {
            showAttachmentError(`Ukuran berkas "${tooLarge.name}" melebihi 20 MB.`);
            return;
        }
        attachmentFiles = files;
        refreshAttachmentInfo();
    });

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

        const sentAttachments = attachmentFiles.slice();
        const attachmentLabel = sentAttachments.length > 0
            ? `\n\n[Dokumen: ${sentAttachments.map((file) => file.name).join(', ')}]`
            : '';
        appendBubble('user', `${clean}${attachmentLabel}`);
        input.value = '';
        clearAttachment();
        input.disabled = true;
        sendBtn.disabled = true;

        const typingEl = appendBubble('assistant', sentAttachments.length > 0 ? 'Membaca dokumen dan menyusun jawaban...' : 'Sedang memproses jawaban...');
        typingEl.classList.add('is-typing');

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 70000);

        try {
            const formData = new FormData();
            formData.append('message', clean);
            if (activeConversationId) formData.append('conversation_id', String(activeConversationId));
            formData.append('history', JSON.stringify(messages.slice(-10).map((m) => ({ role: m.role, text: m.text }))));
            formData.append('page_context', JSON.stringify(pageContext));
            sentAttachments.forEach((file) => formData.append('attachments[]', file));

            const res = await fetch(askUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
                signal: controller.signal,
            });

            let data = null;
            try {
                data = await res.json();
            } catch (_) {
                data = null;
            }
            typingEl.remove();

            if (!res.ok || !data) {
                appendBubble('assistant', data?.message || 'Permintaan gagal diproses. Coba kirim ulang atau periksa ukuran dokumen.');
                return;
            }

            const reply = data.reply || 'Maaf, tidak ada respons dari asisten.';
            appendBubble('assistant', reply);

            const docErrors = Array.isArray(data.meta?.document_errors) ? data.meta.document_errors : [];
            if (docErrors.length > 0) {
                const note = docErrors.map((e) => `${e.name || 'Dokumen'}: ${e.error || 'gagal dibaca'}`).join('; ');
                appendBubble('assistant', `Catatan dokumen: ${note}`);
            }

            messages.push({ role: 'user', text: clean });
            messages.push({ role: 'assistant', text: reply });
            if (data.conversation) {
                upsertConversation(data.conversation);
            }
        } catch (err) {
            typingEl.remove();
            if (err?.name === 'AbortError') {
                appendBubble('assistant', 'Permintaan memakan waktu terlalu lama. Coba kirim ulang atau gunakan dokumen yang lebih kecil.');
            } else {
                appendBubble('assistant', 'Terjadi gangguan jaringan saat menghubungi server Chatbot.');
            }
        } finally {
            clearTimeout(timer);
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
