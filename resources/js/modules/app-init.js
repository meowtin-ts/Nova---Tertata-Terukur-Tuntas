import { NovaI18n } from './i18n.js';
import { NovaTheme, initThemeToggle } from './theme.js';
import { NovaSidebar } from './sidebar.js';
import { NovaMusicPlayer, initMusicDndPanel } from './music-player.js';
import { NovaLoginSplash } from './login-splash.js';
import { confirm, alert } from './confirm-dialog.js';
import { renderMomDetail, escapeHtml } from './mom-detail.js';
import {
    debounce,
    queryParams,
    bindSortButton,
    updateSortButtonUI,
    bindSearchInput,
    datatableLanguage,
    renderDataTableError,
    bindDataTablePagination,
    extractErrorMessage,
} from './datatable.js';
import {
    initSearchableSelect,
    initDatePicker,
    destroyDatePicker,
    ensureCalendarCleanupObserver,
    closeAllSelects,
    initRepeaterObserver,
    syncRepeaterDeleteButtons,
    reloadDataTableAfterDelete,
    validateFormVisibly,
    clearServerValidationErrors,
    applyServerValidationErrors,
    closeModalSafely,
    initMediaPositioner,
    openMediaCropper,
    setFormSubmitLoading,
    initDirtyFormGuard,
    loadCKEditor,
    registerCKEditor,
    destroyCKEditors,
} from './form-controls.js';
import { initNotifications } from './notifications.js';
import {
    datePickerInstances,
    activeCalendars,
    selectInstances,
    activeSelectElements,
    paginationBindings,
    uiFlags,
} from './state.js';

/* =========================================================
   8. GLOBAL INIT, LEGAL MODAL, THEME/LANG & CLEANUP OBSERVER
   ========================================================= */
let legalModalInitialized = false;
function initLegalModal() {
    if (legalModalInitialized) return;
    legalModalInitialized = true;
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-nova-legal]');
        if (!trigger) return;
        e.preventDefault();

        const kind = trigger.getAttribute('data-nova-legal');
        const modalEl = document.getElementById('novaLegalModal');
        if (!modalEl || typeof bootstrap === 'undefined') return;

        const titleEl = document.getElementById('novaLegalModalTitle');
        const bodyEl = document.getElementById('novaLegalModalBody');
        if (kind === 'privacy') {
            if (titleEl) titleEl.textContent = NovaI18n.t('footer.privacy_title');
            if (bodyEl) bodyEl.textContent = NovaI18n.t('footer.privacy_body');
        } else {
            if (titleEl) titleEl.textContent = NovaI18n.t('footer.terms_title');
            if (bodyEl) bodyEl.textContent = NovaI18n.t('footer.terms_body');
        }
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
}

let prefControlsInitialized = false;
function initPreferenceControls() {
    if (prefControlsInitialized) return;
    prefControlsInitialized = true;
    document.addEventListener('click', (e) => {
        const themeBtn = e.target.closest('[data-nova-set-theme]');
        if (themeBtn) {
            NovaTheme.setTheme(themeBtn.getAttribute('data-nova-set-theme'));
            return;
        }
        const langBtn = e.target.closest('[data-nova-set-lang]');
        if (langBtn) {
            NovaI18n.setLang(langBtn.getAttribute('data-nova-set-lang'));
        }
    });
}

function guardInit(label, fn) {
    try {
        fn();
    } catch (err) {
        // Never let one broken initialiser leave the rest of the page (sidebar
        // active state included) out of sync.
        console.error(`[Nova] ${label} failed`, err);
    }
}

function initAll(root = document) {
    root.querySelectorAll('select[data-nova-select]').forEach((el) => initSearchableSelect(el));
    root.querySelectorAll('input[data-nova-datepicker]').forEach((el) => initDatePicker(el));
    root.querySelectorAll('[data-nova-repeater]').forEach((el) => initRepeaterObserver(el));
    root.querySelectorAll('[data-nova-music-dnd]').forEach((el) => initMusicDndPanel(el));
    root.querySelectorAll('form').forEach((form) => {
        if (form.dataset.novaResetBound === 'true') return;
        form.dataset.novaResetBound = 'true';
        form.addEventListener('reset', () => {
            setTimeout(() => {
                form.querySelectorAll('select[data-nova-select]').forEach((sel) => {
                    selectInstances.get(sel)?.syncFromNative();
                });
                form.querySelectorAll('input[data-nova-datepicker]').forEach((inp) => {
                    datePickerInstances.get(inp)?.syncFromInput();
                });
            }, 0);
        });
    });
}

// Safety net: keep all Bootstrap modals directly under <body> so backdrop-filter never traps them
document.addEventListener('show.bs.modal', (e) => {
    const modalEl = e.target;
    if (modalEl && modalEl.classList?.contains('modal') && modalEl.parentElement !== document.body) {
        document.body.appendChild(modalEl);
    }
});

let globalHooksBound = false;

function cleanupBeforeTurboCache() {
    uiFlags.standaloneDialogActive = false;
    NovaSidebar.hideTooltip();
    closeAllSelects();

    // Close open modals and clear backdrops so cached DOM is never frozen with modal-open
    document.querySelectorAll('.modal').forEach((modalEl) => {
        try {
            const inst = typeof bootstrap !== 'undefined' ? bootstrap.Modal.getInstance(modalEl) : null;
            if (inst) {
                modalEl.dataset.novaForceClose = 'true';
                inst.hide();
                inst.dispose();
            }
        } catch (_) {}
        modalEl.classList.remove('show');
        modalEl.removeAttribute('aria-modal');
        modalEl.style.display = '';
    });
    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');

    // Dispose tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        try {
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Tooltip.getInstance(el)?.dispose();
            }
        } catch (_) {}
    });
    document.querySelectorAll('.tooltip').forEach((t) => t.remove());

    // Destroy active CKEditor instances and synchronously clear editor DOM before Turbo snapshot
    destroyCKEditors();
    document.querySelectorAll('.ck.ck-editor').forEach((el) => el.remove());
    document.querySelectorAll('.my-editor').forEach((el) => {
        el.classList.remove('ck-initialized');
        if (el.style.display === 'none') {
            el.style.display = '';
        }
    });

    // Destroy DataTables cleanly before caching so Back/Forward restores raw table markup
    if (window.jQuery && window.jQuery.fn?.DataTable) {
        try {
            window.jQuery.fn.DataTable.tables({ api: true }).destroy(false);
        } catch (_) {}
    }

    // Destroy custom select and datepicker wrappers
    Array.from(activeSelectElements).forEach((sel) => {
        selectInstances.get(sel)?.destroy();
    });
    Array.from(activeCalendars.values()).forEach(({ inputEl }) => {
        destroyDatePicker(inputEl);
    });

    paginationBindings.clear();

    // Reset per-page init markers so restoration visits re-initialize cleanly
    document.querySelectorAll('[data-nova-page-init]').forEach((el) => el.removeAttribute('data-nova-page-init'));
    document.querySelectorAll('[data-nova-dirty-bound]').forEach((el) => el.removeAttribute('data-nova-dirty-bound'));
    document.querySelectorAll('[data-nova-reset-bound]').forEach((el) => el.removeAttribute('data-nova-reset-bound'));
    document.querySelectorAll('[data-nova-pagination-bound]').forEach((el) => el.removeAttribute('data-nova-pagination-bound'));
    document.querySelectorAll('[data-nova-repeater-observed]').forEach((el) => el.removeAttribute('data-nova-repeater-observed'));
    document.querySelectorAll('[data-nova-flash-toast]').forEach((el) => el.remove());

    NovaLoginSplash.clearTimers();
    document.getElementById('novaLoginSplash')?.remove();
}

document.addEventListener('turbo:before-visit', () => {
    NovaSidebar.hideTooltip();
    closeAllSelects();
    NovaMusicPlayer.saveCurrentTimeOnly();

    const sidebar = document.getElementById('kt_app_sidebar');
    if (sidebar && window.KTDrawer) {
        try {
            window.KTDrawer.getInstance(sidebar)?.hide();
        } catch (_) {}
    }
});

document.addEventListener('turbo:before-cache', cleanupBeforeTurboCache);

document.addEventListener('turbo:before-render', () => {
    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
});

document.addEventListener('turbo:render', () => {
    NovaTheme.apply(NovaTheme.getTheme());
    NovaI18n.syncControls();
    // The sidebar is rendered with data-turbo-permanent, so it survives a visit
    // and must be re-synced from the new URL on every render (incl. back/forward).
    NovaSidebar.syncActiveLinks();
});

let logoutConfirmOpen = false;
function initLogoutConfirmation() {
    if (document.documentElement.dataset.novaLogoutBound === 'true') return;
    document.documentElement.dataset.novaLogoutBound = 'true';

    const askAndLogout = async (targetForm) => {
        if (logoutConfirmOpen || !targetForm) return;
        logoutConfirmOpen = true;
        try {
            const ok = await confirm({
                title: NovaI18n.t('nav.logout'),
                description: NovaI18n.t('nav.logout_confirm_desc') || 'Yakin ingin keluar?',
                confirmText: NovaI18n.t('nav.logout') || 'Keluar',
                cancelText: NovaI18n.t('common.cancel') || 'Batal',
                variant: 'danger',
            });
            if (ok) {
                targetForm.dataset.novaLogoutConfirmed = 'true';
                targetForm.submit();
            }
        } finally {
            logoutConfirmOpen = false;
        }
    };

    document.addEventListener('click', (e) => {
        const trigger = e.target?.closest?.('[data-nova-logout-trigger], a[href$="/logout"]');
        if (!trigger) return;

        e.preventDefault();
        e.stopPropagation();

        const formId = trigger.getAttribute('data-nova-logout-form');
        const targetForm = (formId && document.getElementById(formId))
            || trigger.closest('form')
            || document.getElementById('logout-form');

        askAndLogout(targetForm);
    }, true);

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const action = form.getAttribute('action') || '';
        if (!action.endsWith('/logout')) return;
        if (form.dataset.novaLogoutConfirmed === 'true') return;

        e.preventDefault();
        e.stopPropagation();
        askAndLogout(form);
    }, true);
}

function handleNovaPageLoad() {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (window.jQuery && csrfMeta) {
        window.jQuery.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfMeta.getAttribute('content'),
            },
        });
    }

    NovaTheme.apply(NovaTheme.getTheme());

    // Sidebar state first: it must follow the new page even if a later init step throws.
    NovaSidebar.init();

    guardInit('initAll', () => initAll(document));
    guardInit('NovaSidebar.init', () => NovaSidebar.init());
    guardInit('NovaI18n', () => NovaI18n.apply(document));
    guardInit('NovaMusicPlayer', () => NovaMusicPlayer.init());
    guardInit('NovaLoginSplash', () => NovaLoginSplash.init());
    guardInit('initThemeToggle', () => initThemeToggle());
    guardInit('initNotifications', () => initNotifications());
    guardInit('initLogoutConfirmation', () => initLogoutConfirmation());
    guardInit('initLegalModal', () => initLegalModal());
    guardInit('initPreferenceControls', () => initPreferenceControls());
    if (activeCalendars.size > 0) {
        guardInit('calendarObserver', () => ensureCalendarCleanupObserver());
    }

    if (!globalHooksBound) {
        globalHooksBound = true;

        // Global 419 CSRF handler: refresh token and retry
        if (window.jQuery) {
            window.jQuery(document).ajaxError(function(event, xhr, settings, thrownError) {
                // Session expired: send the user back to login instead of leaving
                // DataTables showing a raw "Ajax error" warning.
                if (xhr.status === 401 && !settings._authRedirected) {
                    settings._authRedirected = true;
                    const intended = window.location.href;
                    window.location.href = '/login?intended=' + encodeURIComponent(intended);
                    return;
                }
                if (xhr.status === 419 && !settings._csrfRetried) {
                    fetch('/refresh-csrf')
                        .then(res => res.json())
                        .then(data => {
                            if (data.session_expired) {
                                // Session truly expired, redirect to login
                                const intended = window.location.href;
                                window.location.href = data.redirect_url + '?intended=' + encodeURIComponent(intended);
                            } else if (data.csrf_token) {
                                // Just CSRF token refresh
                                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                                if (csrfMeta) csrfMeta.setAttribute('content', data.csrf_token);
                                window.jQuery.ajaxSetup({
                                    headers: { 'X-CSRF-TOKEN': data.csrf_token }
                                });
                                settings._csrfRetried = true;
                                window.jQuery.ajax(settings);
                            }
                        })
                        .catch(() => {
                            // Network error or session truly expired
                            window.location.href = '/login?intended=' + encodeURIComponent(window.location.href);
                        });
                }
            });
        }
        
        // Multi-tab session warning
        const SESSION_KEY = 'nova_active_user_id';
        const currentUserId = document.querySelector('meta[name="user-id"]')?.content;
        
        if (currentUserId) {
            // Check if different user in another tab
            const storedUserId = localStorage.getItem(SESSION_KEY);
            if (storedUserId && storedUserId !== currentUserId) {
                if (typeof window.mandalaToast === 'function') {
                    window.mandalaToast('Peringatan: Akun berbeda terdeteksi di tab lain. Logout untuk menghindari konflik sesi.', 'warning');
                }
            }
            
            // Update storage
            localStorage.setItem(SESSION_KEY, currentUserId);
            
            // Listen for storage changes (other tabs)
            window.addEventListener('storage', (e) => {
                if (e.key === SESSION_KEY && e.newValue && e.newValue !== currentUserId) {
                    if (typeof window.mandalaToast === 'function') {
                        window.mandalaToast('Akun berbeda login di tab lain. Halaman akan dimuat ulang.', 'warning');
                    }
                    setTimeout(() => window.location.reload(), 2000);
                }
            });
        }

        window.addEventListener('nova:lang-change', () => {
            document.querySelectorAll('[data-nova-mom-detail]').forEach((el) => {
                if (el._novaMomData) renderMomDetail(el, el._novaMomData);
            });
        });

        if (window.jQuery) {
            window.jQuery(document).on('preInit.dt init.dt', function (e, settings) {
                const api = new window.jQuery.fn.dataTable.Api(settings);
                bindDataTablePagination(api, settings.nTable);
            });
        }
    }

    if (window.KTScrolltop && typeof window.KTScrolltop.createInstances === 'function') {
        try {
            window.KTScrolltop.createInstances();
        } catch (_) {}
    }

    if (typeof bootstrap !== 'undefined') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            try {
                bootstrap.Tooltip.getOrCreateInstance(el);
            } catch (_) {}
        });
    }

    document.querySelectorAll('[data-nova-flash-toast]').forEach((el) => {
        const msg = el.getAttribute('data-message');
        const type = el.getAttribute('data-type') || 'success';
        if (msg && typeof window.mandalaToast === 'function') {
            window.mandalaToast(msg, type);
        }
        el.remove();
    });

    // Remember the last non-chatbot page so the chatbot can use it as page context.
    try {
        if (!/^\/support\/chatbot(\/|$)/.test(window.location.pathname)) {
            sessionStorage.setItem('nova_last_page_path', window.location.pathname);
        }
    } catch (_) {}

    document.querySelectorAll('[data-nova-page]').forEach((el) => {
        const key = el.getAttribute('data-nova-page');
        const handler = window.__novaPageHandlers?.[key];
        if (typeof handler === 'function') {
            handler(el);
        }
    });
}

window.NovaI18n = NovaI18n;
window.NovaTheme = NovaTheme;
window.NovaSidebar = NovaSidebar;
window.NovaMusicPlayer = NovaMusicPlayer;

window.NovaUI = {
    debounce,
    queryParams,
    confirm,
    alert,
    initSearchableSelect,
    initDatePicker,
    destroyDatePicker,
    initRepeaterObserver,
    syncRepeaterDeleteButtons,
    bindSortButton,
    updateSortButtonUI,
    bindSearchInput,
    datatableLanguage,
    renderDataTableError,
    bindDataTablePagination,
    reloadDataTableAfterDelete,
    extractErrorMessage,
    validateFormVisibly,
    clearServerValidationErrors,
    applyServerValidationErrors,
    closeModalSafely,
    initMediaPositioner,
    openMediaCropper,
    setFormSubmitLoading,
    renderMomDetail,
    initDirtyFormGuard,
    initMusicDndPanel,
    escapeHtml,
    initAll,
    loadCKEditor,
    registerCKEditor,
    destroyCKEditors,
    i18n: NovaI18n,
    theme: NovaTheme,
    sidebar: NovaSidebar,
};

document.addEventListener('turbo:load', handleNovaPageLoad);
if (document.readyState === 'complete') {
    handleNovaPageLoad();
} else {
    document.addEventListener('DOMContentLoaded', handleNovaPageLoad, { once: true });
}

// Delegated handlers for declarative UI actions (no inline onclick)
if (!document.documentElement.dataset.novaActionHooksBound) {
    document.documentElement.dataset.novaActionHooksBound = 'true';
    document.addEventListener('click', (e) => {
        const printBtn = e.target.closest('[data-nova-print]');
        if (printBtn) {
            e.preventDefault();
            window.print();
            return;
        }
        const exportLink = e.target.closest('[data-nova-export-link]');
        if (exportLink) {
            e.preventDefault();
            const base = exportLink.getAttribute('data-nova-export-link');
            const qs = window.location.search || '';
            window.location.href = base + qs;
            return;
        }
        if (e.target.closest('[data-nova-stop-propagation]')) {
            e.stopPropagation();
        }
    });

    // CSV import form: upload, show a clear result summary, then refresh datatables.
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-nova-import-form]');
        if (!form) return;
        e.preventDefault();

        const resultEl = form.querySelector('[data-import-result]');
        const submitBtn = form.querySelector('button[type="submit"]');
        const fileInput = form.querySelector('input[type="file"]');
        const toast = (msg, type) => {
            if (typeof window.mandalaToast === 'function') window.mandalaToast(msg, type);
        };

        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            toast(NovaI18n.t('common.import_no_file') || 'Pilih file CSV terlebih dahulu.', 'error');
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        if (resultEl) {
            resultEl.hidden = false;
            resultEl.textContent = NovaI18n.t('common.importing') || 'Mengimpor data...';
        }

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || !data.status) {
                const msg = data.message || NovaI18n.t('common.import_failed') || 'Import gagal diproses.';
                if (resultEl) resultEl.textContent = msg;
                toast(msg, 'error');
                return;
            }

            const message = data.message || NovaI18n.t('common.import_success') || 'Import berhasil.';
            if (resultEl) {
                let html = `<div class="fw-semibold text-success">${escapeHtml(message)}</div>`;
                const errs = Array.isArray(data.errors) ? data.errors : [];
                if (errs.length > 0) {
                    html += `<ul class="mt-2 ps-4 text-danger">${errs.slice(0, 10).map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
                }
                resultEl.innerHTML = html;
            }
            toast(message, 'success');
            form.reset();

            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
                window.jQuery.fn.dataTable.tables().forEach((table) => {
                    try {
                        window.jQuery(table).DataTable().ajax.reload(null, false);
                    } catch (_) {}
                });
            }
        } catch (_) {
            const msg = NovaI18n.t('common.import_failed') || 'Import gagal diproses.';
            if (resultEl) resultEl.textContent = msg;
            toast(msg, 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

