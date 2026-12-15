import { NovaI18n } from './i18n.js';
import { escapeHtml } from './mom-detail.js';
import { paginationBindings, registerI18nSyncHook } from './state.js';

/* =========================================================
   1. DEBOUNCE & URL QUERY PARAMS
   ========================================================= */
export function debounce(fn, delay = 300) {
    let timer = null;
    return function (...args) {
        const ctx = this;
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(ctx, args), delay);
    };
}

export const queryParams = {
    getAll() {
        const params = new URLSearchParams(window.location.search);
        const result = {};
        params.forEach((value, key) => {
            result[key] = value;
        });
        return result;
    },
    get(key, fallback = '') {
        const params = new URLSearchParams(window.location.search);
        return params.get(key) ?? fallback;
    },
    set(updates = {}) {
        const url = new URL(window.location.href);
        Object.entries(updates).forEach(([key, value]) => {
            if (value === null || value === undefined || value === '') {
                url.searchParams.delete(key);
            } else {
                url.searchParams.set(key, String(value));
            }
        });
        window.history.replaceState({}, '', url.toString());
    },
    clear(keys = []) {
        const url = new URL(window.location.href);
        if (keys.length === 0) {
            url.search = '';
        } else {
            keys.forEach((k) => url.searchParams.delete(k));
        }
        window.history.replaceState({}, '', url.toString());
    },
};

/* =========================================================
   6. SORT BUTTON, SEARCH INPUT & DATATABLE LANGUAGE
   ========================================================= */
export function updateSortButtonUI(btn, dir) {
    const normalized = dir === 'desc' ? 'desc' : 'asc';
    btn.dataset.sortDir = normalized;
    btn.setAttribute('aria-pressed', normalized === 'desc' ? 'true' : 'false');
    const labelEl = btn.querySelector('[data-nova-sort-label]');
    if (labelEl) {
        labelEl.textContent = NovaI18n.t(normalized === 'asc' ? 'common.sort_asc' : 'common.sort_desc');
    }
    const iconEl = btn.querySelector('[data-nova-sort-icon]');
    if (iconEl) {
        iconEl.innerHTML =
            normalized === 'asc'
                ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5h10"/><path d="M11 9h7"/><path d="M11 13h4"/><path d="M3 17l3 3 3-3"/><path d="M6 18V4"/></svg>'
                : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5h4"/><path d="M11 9h7"/><path d="M11 13h10"/><path d="M3 7l3-3 3 3"/><path d="M6 6v14"/></svg>';
    }
}

export function bindSortButton(btnOrSelector, initialDir = 'asc', onChange) {
    const btn = typeof btnOrSelector === 'string' ? document.querySelector(btnOrSelector) : btnOrSelector;
    if (!btn) return null;

    updateSortButtonUI(btn, initialDir);
    btn.addEventListener('click', () => {
        const next = btn.dataset.sortDir === 'asc' ? 'desc' : 'asc';
        updateSortButtonUI(btn, next);
        if (typeof onChange === 'function') onChange(next);
    });

    return {
        getDir: () => btn.dataset.sortDir || 'asc',
        setDir: (dir) => updateSortButtonUI(btn, dir),
    };
}

export function bindSearchInput(inputOrSelector, onSearch, delay = 300) {
    const input = typeof inputOrSelector === 'string' ? document.querySelector(inputOrSelector) : inputOrSelector;
    if (!input) return;

    const wrap = input.closest('.nova-search-box');
    const clearBtn = wrap ? wrap.querySelector('[data-nova-search-clear]') : null;

    const syncClear = () => {
        if (clearBtn) {
            clearBtn.classList.toggle('d-none', !input.value);
        }
    };

    const debounced = debounce((val) => {
        if (typeof onSearch === 'function') onSearch(val.trim());
    }, delay);

    input.addEventListener('input', () => {
        syncClear();
        debounced(input.value);
    });

    clearBtn?.addEventListener('click', () => {
        input.value = '';
        syncClear();
        if (typeof onSearch === 'function') onSearch('');
        input.focus();
    });

    syncClear();
}

export function datatableLanguage(emptyTitle, emptyDesc) {
    const resolvedTitle = emptyTitle || NovaI18n.t('common.not_found');
    const resolvedDesc = emptyDesc || NovaI18n.t('common.not_found_desc');
    return {
        processing: `<div class="d-flex align-items-center justify-content-center gap-2 py-3"><span class="spinner-border spinner-border-sm text-primary"></span><span>${NovaI18n.t('common.loading')}</span></div>`,
        emptyTable: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1" data-i18n="common.not_found">${resolvedTitle}</div><div class="fs-7 text-muted" data-i18n="common.not_found_desc">${resolvedDesc}</div></div>`,
        zeroRecords: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1" data-i18n="common.not_found">${resolvedTitle}</div><div class="fs-7 text-muted" data-i18n="common.not_found_desc">${resolvedDesc}</div></div>`,
    };
}

export function renderDataTableError(tableOrSelector, options = {}) {
    const tableEl = typeof tableOrSelector === 'string'
        ? document.querySelector(tableOrSelector)
        : tableOrSelector;
    if (!tableEl) return;

    const jq = window.jQuery;
    const dtApi = jq && jq.fn?.DataTable && jq.fn.DataTable.isDataTable(tableEl)
        ? jq(tableEl).DataTable()
        : null;

    if (dtApi) {
        try {
            dtApi.processing(false);
        } catch (_) {}
        bindDataTablePagination(dtApi, tableEl);
    }

    const wrapperEl = tableEl.closest('.dataTables_wrapper') || tableEl.closest('.dt-container');
    wrapperEl?.querySelectorAll('.dt-processing, .dataTables_processing').forEach((el) => {
        el.style.display = 'none';
    });

    const tbody = tableEl.querySelector('tbody') || tableEl.appendChild(document.createElement('tbody'));
    const colCount = Math.max(1, tableEl.querySelectorAll('thead th').length);
    const titleText = NovaI18n.t('common.load_failed');
    const defaultDesc = NovaI18n.t('common.load_failed_desc');
    const descText = options.message ? String(options.message) : defaultDesc;
    const descI18nAttr = descText === defaultDesc ? ' data-i18n="common.load_failed_desc"' : '';
    const retryText = NovaI18n.t('common.retry');

    tbody.innerHTML = `
        <tr class="nova-dt-error-row">
            <td colspan="${colCount}" class="text-center border-0">
                <div class="nova-empty-state">
                    <div class="nova-empty-state__icon nova-empty-state__icon--error" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <div class="fw-bold text-gray-800 fs-6 mb-1" data-i18n="common.load_failed">${escapeHtml(titleText)}</div>
                    <div class="fs-7 text-muted mb-4"${descI18nAttr}>${escapeHtml(descText)}</div>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold nova-dt-retry-btn" data-i18n="common.retry">${escapeHtml(retryText)}</button>
                </div>
            </td>
        </tr>
    `;

    const retryBtn = tbody.querySelector('.nova-dt-retry-btn');
    retryBtn?.addEventListener('click', () => {
        if (typeof options.onRetry === 'function') {
            options.onRetry();
        } else if (dtApi) {
            dtApi.ajax.reload();
        }
    });
}

/* =========================================================
   6.5 FLOATING PILL PAGINATION FOR DATATABLES
   ========================================================= */
export function buildPageRange(currentPage, totalPages) {
    if (totalPages <= 7) {
        return Array.from({ length: totalPages }, (_, i) => i);
    }
    const pages = new Set([0, totalPages - 1, currentPage]);
    if (currentPage - 1 > 0) pages.add(currentPage - 1);
    if (currentPage + 1 < totalPages - 1) pages.add(currentPage + 1);

    const sorted = Array.from(pages).sort((a, b) => a - b);
    const result = [];
    for (let i = 0; i < sorted.length; i++) {
        if (i > 0 && sorted[i] - sorted[i - 1] > 1) {
            result.push('ellipsis');
        }
        result.push(sorted[i]);
    }
    return result;
}

export function bindDataTablePagination(dtApi, tableEl) {
    if (!dtApi || !tableEl || !tableEl.id) return null;
    const footerEl = document.querySelector(`[data-nova-pagination-for="${tableEl.id}"]`);
    if (!footerEl) return null;

    // Hide native DataTables bottom controls cleanly
    const wrapperEl = tableEl.closest('.dataTables_wrapper') || tableEl.closest('.dt-container');
    if (wrapperEl) {
        wrapperEl.classList.add('nova-dt-has-floating-pagination');
    }

    const lengthSelect = footerEl.querySelector('[data-nova-page-length]');
    const infoEl = footerEl.querySelector('[data-nova-page-info]');
    const prevBtn = footerEl.querySelector('[data-nova-page-prev]');
    const nextBtn = footerEl.querySelector('[data-nova-page-next]');
    const numbersEl = footerEl.querySelector('[data-nova-page-numbers]');
    const navEl = footerEl.querySelector('.nova-floating-pagination');

    const render = () => {
        const info = dtApi.page.info();
        const total = info.recordsDisplay ?? 0;
        const from = total === 0 ? 0 : info.start + 1;
        const to = total === 0 ? 0 : info.end;
        const totalPages = Math.max(1, info.pages || 1);
        const currentPage = info.page || 0;

        if (lengthSelect && String(lengthSelect.value) !== String(info.length)) {
            lengthSelect.value = String(info.length);
        }

        if (infoEl) {
            infoEl.textContent =
                total === 0
                    ? NovaI18n.t('common.showing_empty')
                    : NovaI18n.t('common.showing_records', { from, to, total });
        }

        if (prevBtn) {
            prevBtn.disabled = currentPage <= 0 || total === 0;
        }
        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages - 1 || total === 0;
        }

        if (navEl) {
            navEl.classList.toggle('is-single', totalPages <= 1 && total === 0);
        }

        if (numbersEl) {
            numbersEl.innerHTML = '';
            const items = buildPageRange(currentPage, totalPages);
            items.forEach((item) => {
                if (item === 'ellipsis') {
                    const span = document.createElement('span');
                    span.className = 'nova-page-ellipsis';
                    span.textContent = '…';
                    span.setAttribute('aria-hidden', 'true');
                    numbersEl.appendChild(span);
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `nova-page-btn${item === currentPage ? ' is-active' : ''}`;
                btn.textContent = String(item + 1);
                btn.setAttribute('aria-label', NovaI18n.t('common.page_number', { page: item + 1 }));
                if (item === currentPage) {
                    btn.setAttribute('aria-current', 'page');
                }
                btn.addEventListener('click', () => {
                    if (item !== currentPage) {
                        dtApi.page(item).draw('page');
                    }
                });
                numbersEl.appendChild(btn);
            });
        }
    };

    if (footerEl.dataset.novaPaginationBound !== 'true') {
        footerEl.dataset.novaPaginationBound = 'true';

        lengthSelect?.addEventListener('change', () => {
            const len = parseInt(lengthSelect.value, 10) || 10;
            dtApi.page.len(len).draw();
        });

        prevBtn?.addEventListener('click', () => {
            const info = dtApi.page.info();
            if (info.page > 0) dtApi.page('previous').draw('page');
        });

        nextBtn?.addEventListener('click', () => {
            const info = dtApi.page.info();
            if (info.page < info.pages - 1) dtApi.page('next').draw('page');
        });

        if (window.jQuery) {
            window.jQuery(tableEl)
                .off('.novaPagination')
                .on('draw.dt.novaPagination length.dt.novaPagination page.dt.novaPagination', render);
        }
    }

    const binding = { render };
    paginationBindings.set(tableEl.id, binding);
    render();
    return binding;
}

/* =========================================================
   7. DIRTY FORM GUARD, VALIDATION & DATA TABLE HELPERS
   ========================================================= */
export function extractErrorMessage(xhr, fallback = NovaI18n.t('common.request_failed')) {
    if (!xhr) return fallback;
    const json = xhr.responseJSON;
    if (json?.errors && typeof json.errors === 'object') {
        const firstGroup = Object.values(json.errors)[0];
        if (Array.isArray(firstGroup) && firstGroup[0]) return firstGroup[0];
        if (typeof firstGroup === 'string') return firstGroup;
    }
    if (json?.message) return json.message;
    if (xhr.status === 419) return NovaI18n.t('common.session_expired_csrf');
    if (xhr.status === 403) return NovaI18n.t('common.forbidden_action');
    return fallback;
}

registerI18nSyncHook(() => {
    document.querySelectorAll('.nova-sort-btn').forEach((btn) => {
        updateSortButtonUI(btn, btn.dataset.sortDir || 'asc');
    });
    paginationBindings.forEach((binding) => binding.render());
});

