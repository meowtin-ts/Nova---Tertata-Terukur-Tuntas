export const NovaToast = {
    DEFAULT_DURATION: 4000,

    normalizeType(type) {
        const raw = String(type || 'info').toLowerCase();
        if (raw === 'success') return 'success';
        if (raw === 'error' || raw === 'danger') return 'error';
        if (raw === 'warning' || raw === 'warn') return 'warning';
        return 'info';
    },

    getIconSvg(type) {
        if (type === 'success') {
            return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
        }
        if (type === 'error') {
            return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
        }
        if (type === 'warning') {
            return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
        }
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>';
    },

    ensureRegion() {
        let region = document.getElementById('novaToastRegion');
        if (!region) {
            region = document.createElement('div');
            region.id = 'novaToastRegion';
            region.className = 'nova-toast-region';
            region.setAttribute('role', 'region');
            region.setAttribute('aria-live', 'polite');
            region.setAttribute('aria-label', window.NovaI18n?.t?.('common.toast_region') || 'Notifikasi');
            document.body.appendChild(region);
        } else if (region.parentNode !== document.body) {
            document.body.appendChild(region);
        }
        return region;
    },

    show(message, type = 'success', duration = NovaToast.DEFAULT_DURATION) {
        if (!message || !document.body) return null;
        const variant = this.normalizeType(type);
        const region = this.ensureRegion();
        const closeLabel = (typeof window.NovaI18n !== 'undefined' && window.NovaI18n.t('common.close_toast')) || 'Tutup notifikasi';

        const toast = document.createElement('div');
        toast.className = `nova-toast nova-toast--${variant}`;
        toast.setAttribute('role', variant === 'error' || variant === 'warning' ? 'alert' : 'status');
        toast.setAttribute('tabindex', '0');

        const iconEl = document.createElement('span');
        iconEl.className = 'nova-toast__icon';
        iconEl.setAttribute('aria-hidden', 'true');
        iconEl.innerHTML = this.getIconSvg(variant);

        const msgEl = document.createElement('div');
        msgEl.className = 'nova-toast__message';
        msgEl.textContent = String(message);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'nova-toast__close';
        closeBtn.setAttribute('aria-label', closeLabel);
        closeBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

        const progressEl = document.createElement('div');
        progressEl.className = 'nova-toast__progress';

        toast.appendChild(iconEl);
        toast.appendChild(msgEl);
        toast.appendChild(closeBtn);
        toast.appendChild(progressEl);
        region.appendChild(toast);

        let closed = false;
        let remaining = Math.max(1000, Number(duration) || this.DEFAULT_DURATION);
        let timerId = null;
        let startedAt = 0;
        let isHovered = false;
        let isFocused = false;

        const removeToast = () => {
            if (closed) return;
            closed = true;
            if (timerId) {
                clearTimeout(timerId);
                timerId = null;
            }
            toast.classList.remove('is-visible');
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 200);
        };

        const pauseTimer = () => {
            if (closed || !timerId) return;
            clearTimeout(timerId);
            timerId = null;
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
            progressEl.style.transition = 'none';
            progressEl.style.transform = `scaleX(${Math.max(0, Math.min(1, remaining / duration))})`;
        };

        const startTimer = () => {
            if (closed || timerId || isHovered || isFocused) return;
            if (remaining <= 0) {
                removeToast();
                return;
            }
            startedAt = Date.now();
            progressEl.style.transition = `transform ${remaining}ms linear`;
            requestAnimationFrame(() => {
                if (!closed && !isHovered && !isFocused) {
                    progressEl.style.transform = 'scaleX(0)';
                }
            });
            timerId = setTimeout(removeToast, remaining);
        };

        closeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            removeToast();
        });

        toast.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                removeToast();
            }
        });

        toast.addEventListener('mouseenter', () => {
            isHovered = true;
            pauseTimer();
        });

        toast.addEventListener('mouseleave', () => {
            isHovered = false;
            startTimer();
        });

        toast.addEventListener('focusin', () => {
            isFocused = true;
            pauseTimer();
        });

        toast.addEventListener('focusout', (e) => {
            if (!toast.contains(e.relatedTarget)) {
                isFocused = false;
                startTimer();
            }
        });

        requestAnimationFrame(() => {
            toast.classList.add('is-visible');
            startTimer();
        });

        return toast;
    },
};

window.mandalaToast = function (message, type = 'success') {
    return NovaToast.show(message, type);
};
