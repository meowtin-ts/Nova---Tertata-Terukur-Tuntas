import { NovaI18n } from './i18n.js';
import { uiFlags } from './state.js';

/* =========================================================
   2. UI ALERT DIALOG (replaces browser alert() / confirm())
   ========================================================= */
let dialogQueue = Promise.resolve();

export function showDialog({
    title = NovaI18n.t('common.confirm_title'),
    description = NovaI18n.t('common.confirm_desc'),
    confirmText = NovaI18n.t('common.confirm_yes'),
    cancelText = NovaI18n.t('common.cancel'),
    variant = 'primary',
    isAlert = false,
    onConfirm = null,
} = {}) {
    const dialogEl = document.getElementById('novaAlertDialog');
    if (uiFlags.standaloneDialogActive && !dialogEl?.classList.contains('show')) {
        uiFlags.standaloneDialogActive = false;
    }

    const hasOpenUnderlying = Boolean(document.querySelector('.modal.show:not(#novaAlertDialog)'));
    if (!hasOpenUnderlying && (uiFlags.standaloneDialogActive || dialogEl?.classList.contains('show'))) {
        return Promise.resolve(false);
    }
    if (!hasOpenUnderlying) {
        uiFlags.standaloneDialogActive = true;
    }

    const run = () =>
        new Promise((resolve) => {
            const modalEl = document.getElementById('novaAlertDialog');
            if (!modalEl || typeof bootstrap === 'undefined') {
                if (!hasOpenUnderlying) uiFlags.standaloneDialogActive = false;
                resolve(false);
                return;
            }

            if (typeof modalEl._novaCancelPendingHide === 'function') {
                modalEl._novaCancelPendingHide();
            }

            const titleEl = modalEl.querySelector('[data-nova-dialog-title]');
            const descEl = modalEl.querySelector('[data-nova-dialog-desc]');
            const iconWrap = modalEl.querySelector('[data-nova-dialog-icon]');
            const cancelBtn = modalEl.querySelector('[data-nova-dialog-cancel]');
            const confirmBtn = modalEl.querySelector('[data-nova-dialog-confirm]');

            if (titleEl) titleEl.textContent = title;
            if (descEl) descEl.textContent = description;

            if (iconWrap) {
                iconWrap.className = `nova-alert-dialog__icon nova-alert-dialog__icon--${variant}`;
                const svgMap = {
                    danger: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                    warning: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
                    primary: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                };
                iconWrap.innerHTML = svgMap[variant] || svgMap.primary;
            }

            if (cancelBtn) {
                cancelBtn.textContent = cancelText;
                cancelBtn.disabled = false;
                cancelBtn.classList.toggle('d-none', Boolean(isAlert));
            }

            if (confirmBtn) {
                confirmBtn.textContent = confirmText;
                confirmBtn.disabled = false;
                confirmBtn.className = 'btn fw-semibold';
                if (variant === 'danger') {
                    confirmBtn.classList.add('btn-danger');
                } else if (variant === 'warning') {
                    confirmBtn.classList.add('btn-warning');
                } else {
                    confirmBtn.classList.add('btn-primary');
                }
            }

            let settled = false;
            let isBusy = false;
            let isModalShown = false;
            let wantsHide = false;
            let hideFallbackTimer = null;
            const hasUnderlyingModal = Boolean(document.querySelector('.modal.show:not(#novaAlertDialog)'));

            const prevInst = bootstrap.Modal.getInstance(modalEl);
            if (prevInst && !modalEl.classList.contains('show')) {
                try { prevInst.dispose(); } catch (_) {}
            }

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl, {
                backdrop: true,
                keyboard: true,
                focus: !hasUnderlyingModal,
            });

            const syncBackdropAndBody = () => {
                const underlyingModals = document.querySelectorAll('.modal.show:not(#novaAlertDialog)');
                if (underlyingModals.length > 0) {
                    const backdrops = Array.from(document.querySelectorAll('.modal-backdrop'));
                    while (backdrops.length > underlyingModals.length) {
                        backdrops.pop()?.remove();
                    }
                    document.body.classList.add('modal-open');
                } else {
                    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('padding-right');
                }
            };

            const setBusy = (busy) => {
                isBusy = busy;
                if (confirmBtn) {
                    confirmBtn.disabled = busy;
                    if (busy) {
                        confirmBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span><span>${NovaI18n.t('common.processing')}</span>`;
                    } else {
                        confirmBtn.textContent = confirmText;
                    }
                }
                if (cancelBtn) cancelBtn.disabled = busy;
            };

            const detachInteractionListeners = () => {
                confirmBtn?.removeEventListener('click', handleConfirm);
                cancelBtn?.removeEventListener('click', handleCancel);
                modalEl.removeEventListener('click', handleBackdropClick);
                modalEl.removeEventListener('hide.bs.modal', handlePreventHideWhileBusy);
            };

            const detachLifecycleListeners = () => {
                if (hideFallbackTimer) {
                    clearTimeout(hideFallbackTimer);
                    hideFallbackTimer = null;
                }
                if (modalEl._novaCancelPendingHide === cancelPendingHide) {
                    modalEl._novaCancelPendingHide = null;
                }
                modalEl.removeEventListener('shown.bs.modal', handleShown);
                modalEl.removeEventListener('hidden.bs.modal', handleHidden);
            };

            const cancelPendingHide = () => {
                if (hideFallbackTimer) {
                    clearTimeout(hideFallbackTimer);
                    hideFallbackTimer = null;
                }
                if (modalEl._novaCancelPendingHide === cancelPendingHide) {
                    modalEl._novaCancelPendingHide = null;
                }
            };

            const finish = (value) => {
                if (settled) return;
                settled = true;
                uiFlags.standaloneDialogActive = false;
                detachInteractionListeners();
                resolve(value);
            };

            const forceCloseModalDom = () => {
                detachLifecycleListeners();
                if (modalEl.classList.contains('show') || document.querySelector('.modal-backdrop')) {
                    try {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) {
                            inst._isTransitioning = false;
                            inst.hide();
                        }
                    } catch (_) {}
                    modalEl.classList.remove('show');
                    modalEl.removeAttribute('aria-modal');
                    modalEl.setAttribute('aria-hidden', 'true');
                    modalEl.style.display = 'none';
                    syncBackdropAndBody();
                }
                if (!settled) {
                    finish(false);
                }
            };

            const requestHide = () => {
                wantsHide = true;
                cancelPendingHide();
                modalEl._novaCancelPendingHide = cancelPendingHide;
                if ((isModalShown || modalEl.classList.contains('show')) && document.body.contains(modalEl)) {
                    try {
                        const inst = bootstrap.Modal.getInstance(modalEl) || modal;
                        if (inst) {
                            inst._isTransitioning = false;
                            inst.hide();
                        }
                    } catch (_) {}
                }
                hideFallbackTimer = setTimeout(forceCloseModalDom, 280);
            };

            const handlePreventHideWhileBusy = (e) => {
                if (isBusy) {
                    e.preventDefault();
                }
            };

            const handleBackdropClick = (e) => {
                if (e.target === modalEl && !isBusy) {
                    requestHide();
                    finish(false);
                }
            };

            const handleShown = () => {
                isModalShown = true;
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1070';
                }
                if (wantsHide) {
                    requestHide();
                    return;
                }
                (variant === 'danger' ? cancelBtn : confirmBtn)?.focus();
            };

            const handleConfirm = async () => {
                if (isBusy || settled) return;

                if (typeof onConfirm !== 'function') {
                    finish(true);
                    requestHide();
                    return;
                }

                setBusy(true);
                let result = false;
                let timedOut = false;
                let watchdogTimer = null;
                try {
                    const ret = await Promise.race([
                        Promise.resolve().then(() => onConfirm()),
                        new Promise((resolve) => {
                            watchdogTimer = setTimeout(() => {
                                timedOut = true;
                                resolve(false);
                            }, 10000);
                        }),
                    ]);
                    result = ret !== false;
                } catch (err) {
                    result = false;
                    if (!err?.handled && typeof window.mandalaToast === 'function') {
                        window.mandalaToast(err?.message || NovaI18n.t('common.request_failed'), 'error');
                    }
                } finally {
                    if (watchdogTimer) clearTimeout(watchdogTimer);
                    setBusy(false);
                }

                if (timedOut) {
                    // Never leave the dialog/backdrop locking the screen when a request hangs.
                    isBusy = false;
                    requestHide();
                    finish(false);
                    if (typeof window.mandalaToast === 'function') {
                        window.mandalaToast(NovaI18n.t('common.request_failed'), 'error');
                    }
                    return;
                }

                requestHide();
                finish(result);
            };

            const handleCancel = () => {
                if (isBusy || settled) return;
                requestHide();
                finish(false);
            };

            const handleHidden = () => {
                detachLifecycleListeners();
                syncBackdropAndBody();
                finish(false);
            };

            confirmBtn?.addEventListener('click', handleConfirm);
            cancelBtn?.addEventListener('click', handleCancel);
            modalEl.addEventListener('click', handleBackdropClick);
            modalEl.addEventListener('hide.bs.modal', handlePreventHideWhileBusy);
            modalEl.addEventListener('shown.bs.modal', handleShown, { once: true });
            modalEl.addEventListener('hidden.bs.modal', handleHidden);

            modal.show();
        });

    dialogQueue = dialogQueue.then(run, run);
    return dialogQueue;
}

export function confirm(options = {}) {
    return showDialog({ ...options, isAlert: false });
}

export function alert(options = {}) {
    if (typeof options === 'string') {
        options = { description: options };
    }
    return showDialog({
        title: options.title || NovaI18n.t('common.confirm_title'),
        description: options.description || '',
        confirmText: options.confirmText || NovaI18n.t('common.understood'),
        variant: options.variant || 'primary',
        isAlert: true,
    }).then(() => undefined);
}

