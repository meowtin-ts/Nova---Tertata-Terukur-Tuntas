import { NovaI18n } from './i18n.js';

/* =========================================================
   7.5 READ-ONLY MoM DETAIL RENDERER (MoM & Manager Report)
   ========================================================= */
export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function sanitizeRichHtml(raw) {
    if (!raw || typeof raw !== 'string') return '';
    const template = document.createElement('template');
    template.innerHTML = raw;
    const allowedTags = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'UL', 'OL', 'LI', 'H1', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'A']);

    const walk = (node) => {
        const children = Array.from(node.childNodes);
        children.forEach((child) => {
            if (child.nodeType === Node.ELEMENT_NODE) {
                if (!allowedTags.has(child.tagName)) {
                    const textNode = document.createTextNode(child.textContent || '');
                    node.replaceChild(textNode, child);
                    return;
                }
                Array.from(child.attributes).forEach((attr) => {
                    if (child.tagName === 'A' && attr.name === 'href') {
                        const href = attr.value.trim();
                        if (!/^https?:\/\/|^\//i.test(href)) {
                            child.removeAttribute('href');
                        } else {
                            child.setAttribute('target', '_blank');
                            child.setAttribute('rel', 'noopener noreferrer');
                        }
                    } else {
                        child.removeAttribute(attr.name);
                    }
                });
                walk(child);
            }
        });
    };

    walk(template.content);
    return template.innerHTML.trim();
}

export function formatLocalizedDate(dateStr, includeTime = false, timeStr = '') {
    if (!dateStr) return '-';
    const raw = String(dateStr).trim();
    const datePartMatch = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
    let parsedDate = null;
    if (datePartMatch) {
        parsedDate = new Date(Number(datePartMatch[1]), Number(datePartMatch[2]) - 1, Number(datePartMatch[3]));
    } else {
        const d = new Date(raw);
        if (!Number.isNaN(d.getTime())) parsedDate = d;
    }
    if (!parsedDate || Number.isNaN(parsedDate.getTime())) return raw || '-';

    const locale = NovaI18n.getLang() === 'ja' ? 'ja-JP' : 'id-ID';
    const dateFormatted = parsedDate.toLocaleDateString(locale, {
        weekday: includeTime ? 'long' : undefined,
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

    if (includeTime && timeStr) {
        const hhmm = String(timeStr).trim().slice(0, 5);
        if (hhmm) {
            return `${dateFormatted} • ${hhmm}`;
        }
    }
    return dateFormatted;
}

export function parseJsonArraySafe(raw) {
    if (Array.isArray(raw)) return raw;
    if (typeof raw !== 'string') return [];
    let current = raw.trim();
    if (!current || current === '[]') return [];
    for (let i = 0; i < 2; i++) {
        try {
            const parsed = JSON.parse(current);
            if (Array.isArray(parsed)) return parsed;
            if (typeof parsed === 'string') {
                current = parsed;
                continue;
            }
            return parsed ? [parsed] : [];
        } catch (_) {
            break;
        }
    }
    return [];
}

export function renderRichOrLinesHtml(raw) {
    if (!raw || String(raw).trim() === '') {
        return '<span class="text-muted">-</span>';
    }
    let text = String(raw).trim();
    text = text.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    if (/<[a-z][\s\S]*>/i.test(text)) {
        const safe = sanitizeRichHtml(text);
        return safe || '<span class="text-muted">-</span>';
    }
    const lines = text.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
    if (lines.length === 0) return '<span class="text-muted">-</span>';
    if (lines.length === 1) return `<p class="mb-0">${escapeHtml(lines[0])}</p>`;
    return lines.map((line) => `<p class="mb-1">${escapeHtml(line)}</p>`).join('');
}

export function renderParticipantsHtml(raw) {
    if (!raw || (Array.isArray(raw) && raw.length === 0) || String(raw).trim() === '') {
        return '<span class="text-muted">-</span>';
    }
    if (Array.isArray(raw)) {
        const items = raw.map((x) => String(x || '').trim()).filter(Boolean);
        if (items.length === 0) return '<span class="text-muted">-</span>';
        return `<ul class="nova-detail-list">${items.map((p) => `<li>${escapeHtml(p)}</li>`).join('')}</ul>`;
    }
    let text = String(raw).trim();
    text = text.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    if (/<(ul|ol|li|p)\b/i.test(text)) {
        const safe = sanitizeRichHtml(text);
        return safe || '<span class="text-muted">-</span>';
    }
    const items = text.split(/[\r\n]+/).map((s) => s.trim()).filter(Boolean);
    if (items.length === 0) return '<span class="text-muted">-</span>';
    return `<ul class="nova-detail-list">${items.map((p) => `<li>${escapeHtml(p)}</li>`).join('')}</ul>`;
}

export function renderTaskListHtml(raw, isDev = false) {
    const items = parseJsonArraySafe(raw).filter((item) => item && (item.task || item.deadline || item.case_code));
    if (items.length === 0) {
        return '<span class="text-muted">-</span>';
    }
    return `<ul class="nova-detail-task-list">${items.map((item) => {
        const taskText = item.task ? escapeHtml(item.task) : '-';
        const dlText = item.deadline ? formatLocalizedDate(item.deadline, false) : '-';
        const codeBadge = isDev && item.case_code
            ? `<span class="badge badge-light-dark me-2">${escapeHtml(item.case_code)}</span>`
            : '';
        return `<li class="nova-detail-task-item">
            <div class="nova-detail-task-item__main">${codeBadge}<span>${taskText}</span></div>
            <div class="nova-detail-task-item__meta">${escapeHtml(dlText)}</div>
        </li>`;
    }).join('')}</ul>`;
}

export function renderAttachmentsHtml(raw, fileBaseUrl) {
    let files = parseJsonArraySafe(raw);
    if (files.length === 0 && typeof raw === 'string' && raw.trim() !== '') {
        files = [raw.trim()];
    }
    files = files.map((f) => String(f || '').trim()).filter(Boolean);
    if (files.length === 0) {
        return '<span class="text-muted">-</span>';
    }
    const base = (fileBaseUrl || '/minutes-of-meeting/file').replace(/\/+$/, '');
    return `<div class="d-flex flex-column gap-2">${files.map((filename) => {
        const cleanName = filename.split('/').pop();
        const url = `${base}/${encodeURIComponent(cleanName)}`;
        const displayName = cleanName.replace(/^\d+_/, '');
        return `<a href="${url}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="nova-detail-file-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
            <span class="text-truncate flex-grow-1">${escapeHtml(displayName || cleanName)}</span>
            <span class="badge badge-light">${escapeHtml(NovaI18n.t('mom.open_download'))}</span>
        </a>`;
    }).join('')}</div>`;
}

export function renderMomDetail(containerEl, data) {
    if (!containerEl || !data) return;
    containerEl._novaMomData = data;

    const setField = (name, val) => {
        const el = containerEl.querySelector(`[data-mom-field="${name}"]`);
        if (el) el.textContent = val && String(val).trim() !== '' ? String(val) : '-';
    };

    const setHtml = (name, html) => {
        const el = containerEl.querySelector(`[data-mom-field="${name}"]`);
        if (el) el.innerHTML = html;
    };

    setField('meeting_datetime', formatLocalizedDate(data.meeting_date_iso || data.meeting_date, true, data.meeting_time));
    setField('location', data.location);
    setField('topic', data.topic);
    setField('project_name', data.project_name);
    setField('client_name', data.client_name);

    setHtml('participants', renderParticipantsHtml(data.participants));
    setHtml('discussion_result', renderRichOrLinesHtml(data.discussion_result));
    setHtml('note', renderRichOrLinesHtml(data.note));
    setHtml('attachments', renderAttachmentsHtml(data.attachments, data.file_base_url));
    setHtml('client_tasks', renderTaskListHtml(data.client_tasks, false));
    setHtml('developer_tasks', renderTaskListHtml(data.developer_tasks, true));
}

