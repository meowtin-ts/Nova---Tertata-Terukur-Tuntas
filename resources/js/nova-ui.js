import * as Turbo from '@hotwired/turbo';
import { Calendar, time, months } from 'vanilla-calendar-pro';
import idMessages from './i18n/id.json';
import jaMessages from './i18n/ja.json';

window.Turbo = Turbo;
window.VanillaCalendarPro = { Calendar, time, months };

const NovaToast = {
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
            region.setAttribute('aria-label', NovaI18n?.t?.('common.toast_region') || 'Notifikasi');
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
        const closeLabel = (typeof NovaI18n !== 'undefined' && NovaI18n.t('common.close_toast')) || 'Tutup notifikasi';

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

const ID_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const JA_MONTHS_SHORT = ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'];

const datePickerInstances = new WeakMap();
const activeCalendars = new Map();
const selectInstances = new WeakMap();
const activeSelectElements = new Set();
const paginationBindings = new Map();
const activeCKEditors = new Set();
const initialDocumentBody = document.body;

/* =========================================================
   0. I18N (id / ja) & THEME MANAGER (light / dark)
   ========================================================= */
const I18N_MESSAGES = {
    id: idMessages,
    ja: jaMessages,
};

function getNestedValue(obj, path) {
    if (!obj || !path) return undefined;
    return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), obj);
}

const NovaI18n = {
    getLang() {
        try {
            const saved = localStorage.getItem('nova_lang');
            if (saved === 'ja' || saved === 'id') return saved;
        } catch (_) {}
        const docLang = document.documentElement.getAttribute('lang');
        return docLang === 'ja' ? 'ja' : 'id';
    },

    t(key, params = {}) {
        const lang = NovaI18n.getLang();
        let text =
            getNestedValue(I18N_MESSAGES[lang], key) ??
            getNestedValue(I18N_MESSAGES.id, key) ??
            key;

        if (typeof text === 'string' && params && typeof params === 'object') {
            Object.entries(params).forEach(([k, v]) => {
                text = text.replace(new RegExp(`\\{${k}\\}`, 'g'), String(v ?? ''));
            });
        }
        return text;
    },

    apply(root = document) {
        const lang = this.getLang();
        document.documentElement.setAttribute('lang', lang);

        root.querySelectorAll('[data-i18n]').forEach((el) => {
            const key = el.getAttribute('data-i18n');
            if (!key) return;
            let params = {};
            const rawParams = el.getAttribute('data-i18n-params');
            if (rawParams) {
                try {
                    params = JSON.parse(rawParams);
                } catch (_) {}
            }
            el.textContent = this.t(key, params);
        });

        root.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
            const key = el.getAttribute('data-i18n-placeholder');
            if (!key) return;
            const translated = this.t(key);
            if (el.tagName === 'INPUT' && el.hasAttribute('data-nova-datepicker')) {
                el.dataset.placeholder = translated;
                datePickerInstances.get(el)?.refreshLocale();
            } else {
                el.setAttribute('placeholder', translated);
                if (el.hasAttribute('aria-label')) {
                    el.setAttribute('aria-label', translated);
                }
            }
        });

        root.querySelectorAll('[data-i18n-aria]').forEach((el) => {
            const key = el.getAttribute('data-i18n-aria');
            if (key) el.setAttribute('aria-label', this.t(key));
        });

        root.querySelectorAll('[data-i18n-title]').forEach((el) => {
            const key = el.getAttribute('data-i18n-title');
            if (!key) return;
            const val = this.t(key);
            el.setAttribute('title', val);
            if (el.hasAttribute('data-bs-original-title')) {
                el.setAttribute('data-bs-original-title', val);
            }
        });

        // Refresh custom searchable selects
        root.querySelectorAll('select[data-nova-select]').forEach((sel) => {
            const pKey = sel.getAttribute('data-placeholder-i18n');
            if (pKey) sel.dataset.placeholder = this.t(pKey);
            const spKey = sel.getAttribute('data-search-placeholder-i18n');
            if (spKey) sel.dataset.searchPlaceholder = this.t(spKey);
            sel.dataset.emptyText = this.t('common.not_found');
            selectInstances.get(sel)?.refreshLocale();
        });

        // Refresh sort buttons
        root.querySelectorAll('.nova-sort-btn').forEach((btn) => {
            updateSortButtonUI(btn, btn.dataset.sortDir || 'asc');
        });

        // Refresh floating pagination text
        paginationBindings.forEach((binding) => binding.render());

        // Refresh language switcher state
        this.syncControls();

        // Refresh sidebar tooltips/aria & music button aria-label
        NovaSidebar.syncUI();
        NovaMusicPlayer.syncUI();
    },

    setLang(lang) {
        const normalized = lang === 'ja' ? 'ja' : 'id';
        try {
            localStorage.setItem('nova_lang', normalized);
        } catch (_) {}
        this.apply(document);
        window.dispatchEvent(new CustomEvent('nova:lang-change', { detail: { lang: normalized } }));
    },

    syncControls() {
        const lang = this.getLang();
        document.querySelectorAll('[data-nova-set-lang]').forEach((btn) => {
            const active = btn.getAttribute('data-nova-set-lang') === lang;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    },
};

const NovaTheme = {
    getTheme() {
        try {
            const saved = localStorage.getItem('nova_theme');
            if (saved === 'dark' || saved === 'light') return saved;
        } catch (_) {}
        const attr = document.documentElement.getAttribute('data-theme');
        if (attr === 'dark' || attr === 'light') return attr;
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    },

    apply(theme) {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalized);
        document.documentElement.setAttribute('data-bs-theme', normalized);
        this.syncControls();

        // Sync calendar theme
        activeCalendars.forEach(({ calendar }) => {
            try {
                if (calendar && calendar.context?.isInit && !calendar.context?.isDestroyed) {
                    calendar.set({ selectedTheme: normalized });
                }
            } catch (_) {}
        });
    },

    setTheme(theme) {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        try {
            localStorage.setItem('nova_theme', normalized);
        } catch (_) {}
        this.apply(normalized);
        window.dispatchEvent(new CustomEvent('nova:theme-change', { detail: { theme: normalized } }));
    },

    syncControls() {
        const theme = this.getTheme();
        document.querySelectorAll('[data-nova-set-theme]').forEach((btn) => {
            const active = btn.getAttribute('data-nova-set-theme') === theme;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        const themeToggle = document.getElementById('novaThemeToggle');
        if (themeToggle) {
            const lightIcon = themeToggle.querySelector('.nova-theme-icon--light');
            const darkIcon = themeToggle.querySelector('.nova-theme-icon--dark');
            if (theme === 'dark') {
                lightIcon?.classList.add('d-none');
                darkIcon?.classList.remove('d-none');
            } else {
                lightIcon?.classList.remove('d-none');
                darkIcon?.classList.add('d-none');
            }
            themeToggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        }
    },
};

/* =========================================================
   0.4 SIDEBAR EXPAND / COLLAPSE & FLOATING TOOLTIP PORTAL
   ========================================================= */
const NovaSidebar = {
    tooltipEl: null,
    activeTarget: null,
    initialized: false,

    isDesktop() {
        return window.innerWidth >= 992;
    },

    isCollapsed() {
        if (!this.isDesktop()) return false;
        try {
            return localStorage.getItem('nova_sidebar_collapsed') === 'true';
        } catch (_) {
            return document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
        }
    },

    apply(collapsed) {
        const val = collapsed ? 'true' : 'false';
        document.documentElement.setAttribute('data-sidebar-collapsed', val);
        this.syncUI();
        if (!collapsed) this.hideTooltip();
    },

    setCollapsed(collapsed) {
        const next = Boolean(collapsed);
        try {
            localStorage.setItem('nova_sidebar_collapsed', next ? 'true' : 'false');
        } catch (_) {}
        this.apply(next);
    },

    toggle() {
        this.setCollapsed(!this.isCollapsed());
    },

    ensureTooltipEl() {
        if (this.tooltipEl && document.body.contains(this.tooltipEl)) {
            return this.tooltipEl;
        }
        const el = document.createElement('div');
        el.id = 'novaSidebarTooltip';
        el.className = 'nova-sidebar-tooltip';
        el.setAttribute('role', 'tooltip');
        el.setAttribute('aria-hidden', 'true');
        document.body.appendChild(el);
        this.tooltipEl = el;
        return el;
    },

    resolveItemLabel(el) {
        if (!el) return '';
        if (el.id === 'novaSidebarToggle') {
            return NovaI18n.t(this.isCollapsed() ? 'nav.expand_sidebar' : 'nav.collapse_sidebar');
        }
        const i18nKey = el.getAttribute('data-nova-sidebar-i18n');
        if (i18nKey) return NovaI18n.t(i18nKey);
        const span = el.querySelector('[data-i18n]');
        if (span) {
            const key = span.getAttribute('data-i18n');
            if (key) return NovaI18n.t(key);
            return span.textContent.trim();
        }
        return el.getAttribute('aria-label') || el.textContent.trim();
    },

    showTooltip(target) {
        if (!target || !this.isCollapsed()) return;
        const label = this.resolveItemLabel(target);
        if (!label) return;

        const tooltip = this.ensureTooltipEl();
        this.activeTarget = target;
        tooltip.textContent = label;
        tooltip.setAttribute('aria-hidden', 'false');

        const rect = target.getBoundingClientRect();
        tooltip.style.left = `${Math.round(rect.right + 12)}px`;
        tooltip.style.top = `${Math.round(rect.top + rect.height / 2)}px`;
        tooltip.classList.add('is-visible');
    },

    hideTooltip() {
        this.activeTarget = null;
        if (!this.tooltipEl) return;
        this.tooltipEl.classList.remove('is-visible');
        this.tooltipEl.setAttribute('aria-hidden', 'true');
    },

    syncUI() {
        const sidebar = document.getElementById('kt_app_sidebar');
        if (!sidebar) return;

        const collapsed = this.isCollapsed();
        const toggleBtn = document.getElementById('novaSidebarToggle');
        if (toggleBtn) {
            const label = NovaI18n.t(collapsed ? 'nav.expand_sidebar' : 'nav.collapse_sidebar');
            toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggleBtn.setAttribute('aria-label', label);
        }

        sidebar.querySelectorAll('.nova-nav-link').forEach((link) => {
            const label = this.resolveItemLabel(link);
            if (label) {
                link.setAttribute('aria-label', label);
            }
        });

        if (this.activeTarget && collapsed) {
            this.showTooltip(this.activeTarget);
        } else if (!collapsed) {
            this.hideTooltip();
        }
    },

    syncActiveLinks() {
        const sidebar = document.getElementById('kt_app_sidebar');
        if (!sidebar) return;

        // The server decides which page owns the menu entry (another user's
        // profile belongs to User Management), so trust its reference URL and
        // fall back to the address bar only when it is missing. The sidebar is
        // `data-turbo-permanent`, so its own attribute can be left over from the
        // previous page; the shell <main> is replaced on every Turbo visit and
        // carries the fresh value, so it wins and updates the sidebar cache.
        const mainEl = document.querySelector('.nova-shell-main');
        const serverActiveUrl = mainEl?.getAttribute('data-nova-active-url') || '';
        if (serverActiveUrl) {
            sidebar.setAttribute('data-nova-active-url', serverActiveUrl);
        }

        let currentPath = '';
        try {
            const ref = serverActiveUrl || sidebar.getAttribute('data-nova-active-url') || window.location.href;
            currentPath = new URL(ref, window.location.origin).pathname.replace(/\/+$/, '') || '/';
        } catch (_) {
            currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
        }

        // Longest matching prefix wins, so `/profile/12` activates /profile only
        // and never a shorter, unrelated menu entry.
        const links = Array.from(sidebar.querySelectorAll('.nova-nav-link[href]')).filter((link) => {
            const rawHref = link.getAttribute('href') || '';
            return rawHref && !rawHref.startsWith('#') && !rawHref.endsWith('/logout');
        });

        const resolved = links.map((link) => {
            let linkPath = '/';
            try {
                linkPath = new URL(link.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            } catch (_) {
                linkPath = null;
            }
            const matches = linkPath !== null && (linkPath === '/'
                ? currentPath === '/'
                : (currentPath === linkPath || currentPath.startsWith(linkPath + '/')));
            return { link, linkPath, matches };
        });

        const bestLen = resolved.reduce((max, item) => (
            item.matches && item.linkPath !== null && item.linkPath.length > max ? item.linkPath.length : max
        ), -1);

        resolved.forEach(({ link, linkPath, matches }) => {
            const isActive = matches && linkPath !== null && linkPath.length === bestLen;

            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    },

    syncProfileSnapshot() {
        const sidebar = document.getElementById('kt_app_sidebar');
        const mainEl = document.querySelector('.nova-shell-main');
        if (!sidebar || !mainEl) return;

        const nextName = mainEl.dataset.novaUserName;
        const nextPhoto = mainEl.dataset.novaUserPhoto;
        if (nextName) {
            const nameEl = sidebar.querySelector('.nova-sidebar-profile__name');
            if (nameEl && nameEl.textContent !== nextName) {
                nameEl.textContent = nextName;
            }
        }
        if (nextPhoto) {
            const avatarEl = sidebar.querySelector('.nova-sidebar-profile__avatar');
            if (avatarEl && avatarEl.getAttribute('src') !== nextPhoto) {
                avatarEl.setAttribute('src', nextPhoto);
            }
        }
        const nextPhotoStyle = mainEl.dataset.novaUserPhotoStyle;
        if (nextPhotoStyle !== undefined) {
            const avatarEl = sidebar.querySelector('.nova-sidebar-profile__avatar');
            if (avatarEl) {
                avatarEl.setAttribute('style', nextPhotoStyle);
            }
        }
    },

    init() {
        const sidebar = document.getElementById('kt_app_sidebar');
        if (!sidebar) return;

        this.apply(this.isCollapsed());
        this.syncActiveLinks();
        this.syncProfileSnapshot();

        // KTDrawer binds delegated listeners onto the initial document.body;
        // re-bind mobile toggle after Turbo replaces <body>.
        if (document.body !== initialDocumentBody) {
            const mobileToggle = document.getElementById('kt_app_sidebar_mobile_toggle');
            if (mobileToggle && mobileToggle.dataset.novaDrawerBound !== 'true') {
                mobileToggle.dataset.novaDrawerBound = 'true';
                mobileToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (window.KTDrawer) {
                        const inst = window.KTDrawer.getInstance(sidebar) || new window.KTDrawer(sidebar);
                        inst?.toggle();
                    }
                });
            }
        }

        if (this.initialized) return;
        this.initialized = true;

        const toggleBtn = document.getElementById('novaSidebarToggle');
        toggleBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.toggle();
        });

        const getTipTarget = (node) => node?.closest?.('#kt_app_sidebar .nova-nav-link, #novaSidebarToggle');

        sidebar.addEventListener('mouseover', (e) => {
            const target = getTipTarget(e.target);
            if (target && (!e.relatedTarget || !target.contains(e.relatedTarget))) {
                this.showTooltip(target);
            }
        });

        sidebar.addEventListener('mouseout', (e) => {
            const target = getTipTarget(e.target);
            if (target && (!e.relatedTarget || !target.contains(e.relatedTarget))) {
                if (this.activeTarget === target) this.hideTooltip();
            }
        });

        sidebar.addEventListener('focusin', (e) => {
            const target = getTipTarget(e.target);
            if (target) this.showTooltip(target);
        });

        sidebar.addEventListener('focusout', (e) => {
            const target = getTipTarget(e.target);
            if (target && (!e.relatedTarget || !target.contains(e.relatedTarget))) {
                if (this.activeTarget === target) this.hideTooltip();
            }
        });

        sidebar.querySelector('.nova-sidebar-scroll')?.addEventListener('scroll', () => {
            this.hideTooltip();
        });

        window.addEventListener('resize', () => {
            if (!this.isDesktop()) {
                this.hideTooltip();
            } else {
                this.syncUI();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.hideTooltip();
        });
    },
};

/* =========================================================
   0.5 BACKGROUND MUSIC PLAYER (Global Singleton + Cross-Page Sync)
   ========================================================= */
const NovaMusicPlayer = {
    audio: null,
    btn: null,
    playlist: [],
    trackIndex: 0,
    enabled: false,
    pendingGestureResume: false,
    gestureCleanupFn: null,
    hasRestoredInitialTime: false,
    pendingSeekTime: null,
    initialized: false,
    _playRequestId: 0,
    _isPlayPending: false,
    _handlingError: false,
    failedPaths: new Set(),

    getStorageBool(key, fallback = false) {
        try {
            const val = localStorage.getItem(key);
            if (val === null) return fallback;
            return val === 'true';
        } catch (_) {
            return fallback;
        }
    },

    getStorageNum(key, fallback = 0) {
        try {
            const n = parseFloat(localStorage.getItem(key));
            return Number.isFinite(n) ? n : fallback;
        } catch (_) {
            return fallback;
        }
    },

    getStorageStr(key, fallback = '') {
        try {
            return localStorage.getItem(key) ?? fallback;
        } catch (_) {
            return fallback;
        }
    },

    clearSavedTrackStorage() {
        try {
            localStorage.removeItem('nova_music_track_src');
            localStorage.removeItem('nova_music_time');
        } catch (_) {}
    },

    normalizeTrackPath(src) {
        if (!src) return '';
        try {
            return new URL(src, window.location.origin).pathname;
        } catch (_) {
            return String(src);
        }
    },

    isTrackInPlaylist(src, list = this.playlist) {
        if (!src || !Array.isArray(list) || list.length === 0) return false;
        const targetPath = this.normalizeTrackPath(src);
        return list.some((item) => this.normalizeTrackPath(item) === targetPath);
    },

    resolveTrackIndex(savedSrc, savedIdx) {
        if (savedSrc) {
            const exactIdx = this.playlist.indexOf(savedSrc);
            if (exactIdx >= 0) return exactIdx;
            const savedPath = this.normalizeTrackPath(savedSrc);
            const pathIdx = this.playlist.findIndex((item) => this.normalizeTrackPath(item) === savedPath);
            if (pathIdx >= 0) return pathIdx;
        }
        return savedIdx >= 0 && savedIdx < this.playlist.length ? savedIdx : 0;
    },

    findNextValidTrackIndex(startIndex = 0) {
        if (!Array.isArray(this.playlist) || this.playlist.length === 0) return -1;
        for (let offset = 0; offset < this.playlist.length; offset++) {
            const idx = (startIndex + offset) % this.playlist.length;
            const path = this.normalizeTrackPath(this.playlist[idx]);
            if (path && !this.failedPaths.has(path)) {
                return idx;
            }
        }
        return -1;
    },

    saveCurrentTimeOnly() {
        try {
            if (this.audio && this.hasRestoredInitialTime && this.pendingSeekTime === null && !this.audio.seeking) {
                localStorage.setItem('nova_music_time', String(this.audio.currentTime || 0));
            }
        } catch (_) {}
    },

    saveState({ saveTime = true } = {}) {
        try {
            localStorage.setItem('nova_music_enabled', this.enabled ? 'true' : 'false');
            localStorage.setItem('nova_music_track_index', String(this.trackIndex));
            if (this.playlist[this.trackIndex]) {
                localStorage.setItem('nova_music_track_src', this.playlist[this.trackIndex]);
            } else {
                localStorage.removeItem('nova_music_track_src');
            }
            if (this.audio) {
                localStorage.setItem('nova_music_volume', String(this.audio.volume));
                if (saveTime) {
                    this.saveCurrentTimeOnly();
                }
            }
        } catch (_) {}
    },

    clearPendingGestureResume() {
        this.pendingGestureResume = false;
        if (typeof this.gestureCleanupFn === 'function') {
            this.gestureCleanupFn();
            this.gestureCleanupFn = null;
        }
    },

    stopAndClearSource({ clearSavedTrack = false, disable = true } = {}) {
        this._playRequestId++;
        this._isPlayPending = false;
        this.clearPendingGestureResume();
        if (disable) {
            this.enabled = false;
        }
        if (this.audio) {
            this.audio.pause();
            if (this.audio.getAttribute('src')) {
                this.audio.removeAttribute('src');
                this.audio.load();
            }
        }
        if (clearSavedTrack) {
            this.clearSavedTrackStorage();
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
        }
        this.saveState({ saveTime: false });
        this.syncUI();
    },

    ensureSourceLoaded() {
        if (!this.audio || this.playlist.length === 0) return;
        const audio = this.audio;
        const targetSrc = this.playlist[this.trackIndex];
        if (!targetSrc) return;
        const currentPath = this.normalizeTrackPath(audio.getAttribute('src') || audio.currentSrc || audio.src);
        const targetPath = this.normalizeTrackPath(targetSrc);
        if (audio.preload === 'none') {
            audio.preload = 'metadata';
        }
        if (!currentPath || currentPath !== targetPath) {
            audio.src = targetSrc;
            audio.load();
        }
    },

    scheduleDeferredLoad(cb) {
        const runIdle = () => {
            if (typeof window.requestIdleCallback === 'function') {
                window.requestIdleCallback(() => cb(), { timeout: 500 });
            } else {
                setTimeout(cb, 60);
            }
        };

        if (document.readyState === 'complete') {
            runIdle();
        } else {
            window.addEventListener('load', runIdle, { once: true });
        }
    },

    isActuallyPlaying() {
        return Boolean(this.audio && !this.audio.paused && !this.audio.ended);
    },

    isTimeSeekable(audio, target) {
        if (!audio.seekable || audio.seekable.length === 0) return false;
        for (let i = 0; i < audio.seekable.length; i++) {
            if (target >= audio.seekable.start(i) && target <= audio.seekable.end(i) + 0.25) {
                return true;
            }
        }
        return false;
    },

    seekToSavedTime(audio, savedTime) {
        const wanted = this.pendingSeekTime !== null ? this.pendingSeekTime : savedTime;
        if (this.hasRestoredInitialTime && this.pendingSeekTime === null) return true;
        if (!Number.isFinite(wanted) || wanted <= 0) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }
        if (!Number.isFinite(audio.duration) || audio.duration <= 0) {
            return false;
        }

        const target = Math.min(wanted, Math.max(0, audio.duration - 0.5));
        if (target <= 0) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        if (Math.abs((audio.currentTime || 0) - target) <= 1.25 && !audio.seeking) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        if (audio.seekable && audio.seekable.length > 0 && !this.isTimeSeekable(audio, target)) {
            return false;
        }

        try {
            audio.currentTime = target;
        } catch (_) {
            return false;
        }

        if (Math.abs((audio.currentTime || 0) - target) <= 1.5 && !audio.seeking) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        return false;
    },

    playCurrentTrack({ savedTime = 0 } = {}) {
        if (!this.audio || this.playlist.length === 0) return;
        const audio = this.audio;
        const token = ++this._playRequestId;
        this._isPlayPending = true;

        this.ensureSourceLoaded();
        if (savedTime > 0) {
            this.pendingSeekTime = savedTime;
            this.hasRestoredInitialTime = false;
            this.seekToSavedTime(audio, savedTime);
        } else {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
        }

        const playPromise = audio.play();
        if (playPromise && typeof playPromise.then === 'function') {
            playPromise
                .then(() => {
                    if (token !== this._playRequestId || !this.enabled) {
                        this._isPlayPending = false;
                        audio.pause();
                        this.syncUI();
                        return;
                    }
                    this._isPlayPending = false;
                    if (this.pendingSeekTime !== null) {
                        this.seekToSavedTime(audio, this.pendingSeekTime);
                    }
                    this.saveState({ saveTime: true });
                    this.syncUI();
                })
                .catch((err) => {
                    this._isPlayPending = false;
                    if (token !== this._playRequestId || !this.enabled) {
                        this.syncUI();
                        return;
                    }
                    if (audio.error || err?.name === 'NotSupportedError') {
                        this.handleAudioError();
                        return;
                    }
                    this.armFirstInteractionResume();
                    this.syncUI();
                });
        } else {
            this._isPlayPending = false;
        }
    },

    handleAudioError() {
        if (this._handlingError || !this.audio) return;
        const rawSrc = this.audio.getAttribute('src') || this.audio.currentSrc || '';
        if (!rawSrc) return;

        this._handlingError = true;
        try {
            const failedPath = this.normalizeTrackPath(rawSrc);
            if (failedPath) {
                this.failedPaths.add(failedPath);
            }

            this.clearSavedTrackStorage();
            this.audio.pause();
            this.audio.removeAttribute('src');
            this.audio.load();
            this._isPlayPending = false;

            const nextIdx = this.findNextValidTrackIndex(this.trackIndex + 1);
            if (nextIdx >= 0 && this.enabled) {
                this.trackIndex = nextIdx;
                this.pendingSeekTime = null;
                this.hasRestoredInitialTime = true;
                this.saveState({ saveTime: false });
                this.playCurrentTrack({ savedTime: 0 });
                return;
            }

            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
        } finally {
            this._handlingError = false;
        }
    },

    applySavedStateFromStorage({ autoplayIfEnabled = true } = {}) {
        if (!this.audio) return;
        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            return;
        }
        const audio = this.audio;

        this.enabled = this.getStorageBool('nova_music_enabled', false);
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        const savedIdx = Math.floor(this.getStorageNum('nova_music_track_index', 0));
        const savedTrackStillExists = savedSrc ? this.isTrackInPlaylist(savedSrc) : false;

        if (savedSrc && !savedTrackStillExists) {
            this.clearSavedTrackStorage();
        }

        this.trackIndex = savedTrackStillExists ? this.resolveTrackIndex(savedSrc, savedIdx) : this.resolveTrackIndex('', savedIdx);

        const savedTime = savedTrackStillExists ? Math.max(0, this.getStorageNum('nova_music_time', 0)) : 0;
        const savedVol = Math.min(1, Math.max(0, this.getStorageNum('nova_music_volume', 0.45)));

        this.pendingSeekTime = savedTime > 0 ? savedTime : null;
        this.hasRestoredInitialTime = savedTime <= 0;
        audio.volume = savedVol;

        if (!this.enabled) {
            this.syncUI();
            return;
        }

        this.ensureSourceLoaded();

        const attemptSeekAndPlay = () => {
            if (!this.enabled) {
                this.syncUI();
                return;
            }
            if (this.pendingSeekTime !== null) {
                this.seekToSavedTime(audio, this.pendingSeekTime);
            }
            if (!autoplayIfEnabled) {
                this.syncUI();
                return;
            }
            if (!audio.paused && !audio.ended) {
                this.syncUI();
                return;
            }
            this.playCurrentTrack({ savedTime: this.pendingSeekTime || 0 });
        };

        if (audio.readyState >= 1) {
            attemptSeekAndPlay();
        } else {
            audio.addEventListener('loadedmetadata', attemptSeekAndPlay, { once: true });
        }

        this.syncUI();
    },

    bindGlobalToggleOnce() {
        if (document.documentElement.dataset.novaMusicDocBound === 'true') return;
        document.documentElement.dataset.novaMusicDocBound = 'true';

        document.addEventListener('click', (e) => {
            const btn = e.target?.closest?.('#novaMusicToggle');
            if (!btn || btn.disabled) return;
            e.preventDefault();
            this.btn = btn;
            this.toggle();
        });
    },

    ensureSingleAudioElement() {
        const audioEls = Array.from(document.querySelectorAll('#novaGlobalAudio'));
        let primary = window.__novaMusicAudio && document.body.contains(window.__novaMusicAudio)
            ? window.__novaMusicAudio
            : audioEls[0] || null;

        audioEls.forEach((el) => {
            if (el !== primary) {
                el.pause();
                el.removeAttribute('src');
                el.remove();
            }
        });

        return primary;
    },

    setPlaylist(urls) {
        const nextList = Array.isArray(urls) ? urls.filter(Boolean) : [];
        const previousSrc = this.audio?.getAttribute('src') || this.audio?.currentSrc || '';
        const wasPlaying = this.isActuallyPlaying();

        this.playlist = nextList;
        this.failedPaths.clear();

        if (this.btn) {
            this.btn.dataset.playlist = JSON.stringify(nextList);
            this.btn.disabled = nextList.length === 0;
        }

        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        if (savedSrc && !this.isTrackInPlaylist(savedSrc, nextList)) {
            this.clearSavedTrackStorage();
        }

        if (nextList.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            try {
                localStorage.setItem('nova_music_playlist_sync', String(Date.now()));
            } catch (_) {}
            return;
        }

        if (previousSrc && !this.isTrackInPlaylist(previousSrc, nextList)) {
            this.trackIndex = 0;
            this.clearSavedTrackStorage();
            if (wasPlaying || this.enabled) {
                this.audio?.pause();
                this.audio?.removeAttribute('src');
                this.audio?.load();
                this.playCurrentTrack({ savedTime: 0 });
            } else {
                this.stopAndClearSource({ clearSavedTrack: true, disable: false });
            }
        } else if (this.trackIndex >= nextList.length) {
            this.trackIndex = 0;
        }

        try {
            localStorage.setItem('nova_music_playlist_sync', String(Date.now()));
        } catch (_) {}
        this.syncUI();
    },

    tryResumeIfEnabled() {
        if (!this.audio || this.playlist.length === 0) return;
        this.enabled = this.getStorageBool('nova_music_enabled', false);
        if (!this.enabled) {
            this.syncUI();
            return;
        }
        if (this.isActuallyPlaying() || this.pendingGestureResume) {
            this.syncUI();
            return;
        }
        this._resumedBySplash = true;
        this.applySavedStateFromStorage({ autoplayIfEnabled: true });
    },

    init() {
        this.btn = document.getElementById('novaMusicToggle');
        const audio = this.ensureSingleAudioElement();
        if (!this.btn || !audio) return;

        this.audio = audio;
        window.__novaMusicAudio = audio;
        this.bindGlobalToggleOnce();

        let parsed = [];
        try {
            const raw = JSON.parse(this.btn.dataset.playlist || '[]');
            if (Array.isArray(raw)) {
                parsed = raw.filter(Boolean);
            }
        } catch (_) {}

        this.playlist = parsed;
        this.btn.disabled = this.playlist.length === 0;

        // Clear stale localStorage track or stop active audio if its track was deleted
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        if (savedSrc && !this.isTrackInPlaylist(savedSrc)) {
            this.clearSavedTrackStorage();
        }

        const currentAudioSrc = audio.getAttribute('src') || audio.currentSrc || '';
        if (currentAudioSrc && !this.isTrackInPlaylist(currentAudioSrc)) {
            this.stopAndClearSource({
                clearSavedTrack: true,
                disable: this.playlist.length === 0,
            });
        }

        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            return;
        }

        if (this.initialized && audio.dataset.novaAudioInit === 'true') {
            this.syncUI();
            return;
        }

        this.initialized = true;
        audio.dataset.novaAudioInit = 'true';
        audio.preload = 'none';

        const tryPendingSeek = () => {
            if (this.pendingSeekTime !== null) {
                this.seekToSavedTime(audio, this.pendingSeekTime);
            }
        };

        audio.addEventListener('loadedmetadata', tryPendingSeek);
        audio.addEventListener('canplay', tryPendingSeek);
        audio.addEventListener('canplaythrough', tryPendingSeek);
        audio.addEventListener('progress', tryPendingSeek);

        audio.addEventListener('seeked', () => {
            if (this.pendingSeekTime !== null && Number.isFinite(audio.duration) && audio.duration > 0) {
                const target = Math.min(this.pendingSeekTime, Math.max(0, audio.duration - 0.5));
                if (Math.abs((audio.currentTime || 0) - target) <= 1.5) {
                    this.pendingSeekTime = null;
                    this.hasRestoredInitialTime = true;
                }
            }
        });

        audio.addEventListener('play', () => this.syncUI());
        audio.addEventListener('playing', () => {
            this._isPlayPending = false;
            tryPendingSeek();
            this.syncUI();
        });
        audio.addEventListener('pause', () => {
            this._isPlayPending = false;
            this.saveState({ saveTime: true });
            this.syncUI();
        });
        audio.addEventListener('emptied', () => this.syncUI());
        audio.addEventListener('error', () => this.handleAudioError());
        audio.addEventListener('volumechange', () => this.saveState({ saveTime: false }));

        audio.addEventListener('ended', () => {
            if (this.playlist.length === 0) {
                this.stopAndClearSource({ clearSavedTrack: true, disable: true });
                return;
            }
            const nextIdx = this.findNextValidTrackIndex(this.trackIndex + 1);
            if (nextIdx < 0) {
                this.stopAndClearSource({ clearSavedTrack: true, disable: true });
                return;
            }
            this.trackIndex = nextIdx;
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            audio.preload = 'metadata';
            audio.src = this.playlist[this.trackIndex];
            audio.currentTime = 0;
            this.saveState({ saveTime: true });
            if (this.enabled) {
                this.playCurrentTrack({ savedTime: 0 });
            }
            this.syncUI();
        });

        // Persist currentTime periodically (~2.5s) instead of on every 250ms timeupdate tick
        let lastSave = 0;
        audio.addEventListener('timeupdate', () => {
            if (this.pendingSeekTime !== null || !this.hasRestoredInitialTime || audio.seeking) return;
            const now = Date.now();
            if (now - lastSave >= 2500) {
                lastSave = now;
                this.saveCurrentTimeOnly();
            }
        });

        const persistOnLeave = () => {
            if (!this.enabled && audio.paused && !audio.currentSrc) return;
            const canSaveTime =
                this.hasRestoredInitialTime &&
                this.pendingSeekTime === null &&
                !audio.seeking &&
                (!audio.paused || (audio.currentTime || 0) > 0);
            this.saveState({ saveTime: canSaveTime });
        };
        window.addEventListener('pagehide', persistOnLeave);
        window.addEventListener('beforeunload', persistOnLeave);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                persistOnLeave();
            }
        });

        // Handle browser Back/Forward bfcache restoration without reloading DOM
        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                this.applySavedStateFromStorage({ autoplayIfEnabled: true });
            }
        });

        window.addEventListener('storage', (e) => {
            if (e.key === 'nova_music_enabled') {
                const remoteEnabled = e.newValue === 'true';
                if (!remoteEnabled) {
                    this._playRequestId++;
                    this._isPlayPending = false;
                    this.clearPendingGestureResume();
                    this.enabled = false;
                    audio.pause();
                } else {
                    this.enabled = true;
                    if (this.playlist.length > 0 && audio.paused) {
                        this.applySavedStateFromStorage({ autoplayIfEnabled: true });
                    }
                }
                this.syncUI();
            } else if (e.key === 'nova_music_track_src') {
                if (!e.newValue) {
                    this.clearSavedTrackStorage();
                    if (this.isActuallyPlaying()) {
                        audio.pause();
                        audio.removeAttribute('src');
                        audio.load();
                    }
                    this.trackIndex = 0;
                } else if (this.isTrackInPlaylist(e.newValue)) {
                    const nextIdx = this.resolveTrackIndex(e.newValue, 0);
                    if (nextIdx !== this.trackIndex) {
                        this.trackIndex = nextIdx;
                        if (this.enabled && !audio.paused) {
                            this.playCurrentTrack({ savedTime: 0 });
                        }
                    }
                }
                this.syncUI();
            } else if (e.key === 'nova_music_volume' && e.newValue !== null) {
                const vol = parseFloat(e.newValue);
                if (Number.isFinite(vol) && Math.abs(audio.volume - vol) > 0.01) {
                    audio.volume = Math.min(1, Math.max(0, vol));
                }
            }
        });

        this.enabled = this.getStorageBool('nova_music_enabled', false);
        this.syncUI();

        if (this.enabled && !this.isActuallyPlaying()) {
            this.scheduleDeferredLoad(() => {
                if (!this._resumedBySplash && !this.isActuallyPlaying() && !this.pendingGestureResume) {
                    this.applySavedStateFromStorage({ autoplayIfEnabled: true });
                }
            });
        }
    },

    armFirstInteractionResume() {
        if (this.pendingGestureResume || !this.enabled) return;
        this.pendingGestureResume = true;

        const resume = (e) => {
            if (e?.target?.closest?.('#novaMusicToggle')) {
                this.clearPendingGestureResume();
                return;
            }
            this.clearPendingGestureResume();
            if (!this.enabled || !this.audio || this.playlist.length === 0) return;

            const savedTime = Math.max(0, this.getStorageNum('nova_music_time', 0));
            this.playCurrentTrack({ savedTime });
        };

        this.gestureCleanupFn = () => {
            document.removeEventListener('pointerdown', resume, true);
            document.removeEventListener('keydown', resume, true);
            document.removeEventListener('touchstart', resume, true);
        };

        document.addEventListener('pointerdown', resume, true);
        document.addEventListener('keydown', resume, true);
        document.addEventListener('touchstart', resume, true);
    },

    toggle() {
        if (!this.audio) return;
        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
            return;
        }

        if (this.isActuallyPlaying() || this._isPlayPending) {
            this._playRequestId++;
            this._isPlayPending = false;
            this.enabled = false;
            this.clearPendingGestureResume();
            this.audio.pause();
            this.saveState({ saveTime: true });
            this.syncUI();
            return;
        }

        this.enabled = true;
        this.clearPendingGestureResume();
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        const savedIdx = Math.floor(this.getStorageNum('nova_music_track_index', 0));
        const savedExists = savedSrc ? this.isTrackInPlaylist(savedSrc) : false;
        if (savedSrc && !savedExists) {
            this.clearSavedTrackStorage();
        }
        const preferredIdx = savedExists ? this.resolveTrackIndex(savedSrc, savedIdx) : 0;
        const validIdx = this.findNextValidTrackIndex(preferredIdx);
        if (validIdx < 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
            return;
        }

        this.trackIndex = validIdx;
        const savedVol = Math.min(1, Math.max(0, this.getStorageNum('nova_music_volume', 0.45)));
        this.audio.volume = savedVol;
        const savedTime = savedExists ? Math.max(0, this.getStorageNum('nova_music_time', 0)) : 0;

        this.saveState({ saveTime: false });
        this.playCurrentTrack({ savedTime });
        this.syncUI();
    },

    syncUI() {
        const btn = this.btn || document.getElementById('novaMusicToggle');
        if (!btn) return;
        this.btn = btn;
        const isPlaying = this.isActuallyPlaying();
        btn.classList.toggle('is-playing', isPlaying);
        btn.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
        const label = NovaI18n.t(isPlaying ? 'header.music_on' : 'header.music_off');
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);

        const offIcon = btn.querySelector('.nova-music-icon--off');
        const onIcon = btn.querySelector('.nova-music-icon--on');
        if (offIcon) offIcon.classList.toggle('d-none', isPlaying);
        if (onIcon) onIcon.classList.toggle('d-none', !isPlaying);
    },
};

/* =========================================================
   0.6 POST-LOGIN SPLASH SCREEN
   ========================================================= */
const NovaLoginSplash = {
    timers: [],
    isClosing: false,
    keyDownHandler: null,

    clearTimers() {
        while (this.timers.length > 0) {
            clearTimeout(this.timers.pop());
        }
        if (this.keyDownHandler) {
            document.removeEventListener('keydown', this.keyDownHandler);
            this.keyDownHandler = null;
        }
    },

    schedule(fn, ms) {
        const id = setTimeout(fn, ms);
        this.timers.push(id);
        return id;
    },

    dismiss(splashEl) {
        if (!splashEl || this.isClosing) return;
        this.isClosing = true;
        this.clearTimers();
        splashEl.classList.add('is-leaving');
        const removeDelay = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 160 : 420;
        this.schedule(() => {
            splashEl.remove();
            this.isClosing = false;
        }, removeDelay);
    },

    init() {
        const splashEl = document.getElementById('novaLoginSplash');
        if (!splashEl || splashEl.dataset.novaSplashInit === 'true') return;
        splashEl.dataset.novaSplashInit = 'true';
        this.isClosing = false;
        this.clearTimers();

        // Resume/start music immediately during splash if previously enabled
        NovaMusicPlayer.tryResumeIfEnabled();

        const greetingEl = document.getElementById('novaSplashGreeting');
        const personalEl = document.getElementById('novaSplashPersonal');
        const skipBtn = document.getElementById('novaSplashSkip');
        const barFill = document.getElementById('novaSplashBarFill');
        const userName = (splashEl.dataset.userName || 'User').trim();
        const lang = NovaI18n.getLang();
        const reducedMotion = Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches);

        const baseGreetings = lang === 'ja'
            ? ['ようこそ', 'Selamat datang', 'Welcome', '환영합니다', '欢迎']
            : ['Welcome', 'Selamat datang', 'ようこそ', '환영합니다', '欢迎'];

        const personalGreeting = NovaI18n.t('splash.welcome_user', { name: userName });
        if (personalEl) {
            personalEl.textContent = personalGreeting;
        }

        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                this.dismiss(splashEl);
            }
        };
        this.keyDownHandler = onKeyDown;
        document.addEventListener('keydown', onKeyDown);

        skipBtn?.addEventListener('click', () => {
            this.dismiss(splashEl);
        });

        if (reducedMotion) {
            if (greetingEl) {
                greetingEl.textContent = '';
                greetingEl.classList.remove('is-visible');
            }
            personalEl?.classList.add('is-visible');
            if (barFill) barFill.style.transform = 'scaleX(1)';
            this.schedule(() => {
                document.removeEventListener('keydown', onKeyDown);
                this.dismiss(splashEl);
            }, 1600);
            return;
        }

        if (barFill) {
            requestAnimationFrame(() => {
                barFill.classList.add('is-running');
            });
        }

        const stepMs = 290;
        if (greetingEl) {
            greetingEl.textContent = baseGreetings[0];
            greetingEl.classList.add('is-visible');

            baseGreetings.slice(1).forEach((word, idx) => {
                const startAt = (idx + 1) * stepMs;
                this.schedule(() => {
                    greetingEl.classList.remove('is-visible');
                    greetingEl.classList.add('is-exiting');
                    this.schedule(() => {
                        greetingEl.textContent = word;
                        greetingEl.classList.remove('is-exiting');
                        void greetingEl.offsetWidth;
                        greetingEl.classList.add('is-visible');
                    }, 110);
                }, startAt);
            });
        }

        const personalStart = baseGreetings.length * stepMs + 60;
        this.schedule(() => {
            if (greetingEl) {
                greetingEl.classList.remove('is-visible');
                greetingEl.classList.add('is-exiting');
            }
            this.schedule(() => {
                personalEl?.classList.add('is-visible');
            }, 130);
        }, personalStart);

        this.schedule(() => {
            document.removeEventListener('keydown', onKeyDown);
            this.dismiss(splashEl);
        }, personalStart + 1250);
    },
};

function formatIsoToDisplay(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return '';
    const match = isoDate.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!match) return isoDate;
    const year = match[1];
    const monthIdx = parseInt(match[2], 10) - 1;
    const day = match[3];
    const lang = NovaI18n.getLang();
    if (lang === 'ja') {
        return `${year}/${match[2]}/${day}`;
    }
    return `${day} ${ID_MONTHS_SHORT[monthIdx] || match[2]} ${year}`;
}

function formatDateValueForDisplay(rawValue, { mode = 'single', enableTime = false } = {}) {
    if (!rawValue) return '';
    const trimmed = String(rawValue).trim();

    if (mode === 'range') {
        const parts = trimmed.split(/\s+to\s+/i);
        if (parts.length === 2) {
            return `${formatIsoToDisplay(parts[0])} - ${formatIsoToDisplay(parts[1])}`;
        }
        return formatIsoToDisplay(trimmed);
    }

    if (enableTime) {
        const match = trimmed.match(/^(\d{4}-\d{2}-\d{2})[T\s](\d{2}:\d{2})(?::\d{2})?$/);
        if (match) {
            return `${formatIsoToDisplay(match[1])}, ${match[2]}`;
        }
    }

    const dateOnly = trimmed.match(/^(\d{4}-\d{2}-\d{2})/);
    if (dateOnly) {
        return formatIsoToDisplay(dateOnly[1]);
    }

    return trimmed;
}

function parseInitialDateState(rawValue, { mode = 'single', enableTime = false } = {}) {
    const state = {
        selectedDates: [],
        selectedMonth: undefined,
        selectedYear: undefined,
        selectedTime: undefined,
    };

    if (!rawValue) return state;
    const trimmed = String(rawValue).trim();

    if (mode === 'range') {
        const parts = trimmed.split(/\s+to\s+/i).map((s) => s.trim()).filter(Boolean);
        if (parts.length === 2 && /^\d{4}-\d{2}-\d{2}$/.test(parts[0]) && /^\d{4}-\d{2}-\d{2}$/.test(parts[1])) {
            state.selectedDates = [`${parts[0]}:${parts[1]}`];
            const [y, m] = parts[0].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
        } else if (parts.length === 1 && /^\d{4}-\d{2}-\d{2}$/.test(parts[0])) {
            state.selectedDates = [parts[0]];
            const [y, m] = parts[0].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
        }
        return state;
    }

    if (enableTime) {
        const match = trimmed.match(/^(\d{4}-\d{2}-\d{2})(?:[T\s](\d{2}:\d{2}))?/);
        if (match) {
            state.selectedDates = [match[1]];
            const [y, m] = match[1].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
            if (match[2]) {
                state.selectedTime = match[2];
            }
        }
        return state;
    }

    const dateMatch = trimmed.match(/^(\d{4}-\d{2}-\d{2})/);
    if (dateMatch) {
        state.selectedDates = [dateMatch[1]];
        const [y, m] = dateMatch[1].split('-').map(Number);
        state.selectedYear = y;
        state.selectedMonth = m - 1;
    }

    return state;
}

/* =========================================================
   1. DEBOUNCE & URL QUERY PARAMS
   ========================================================= */
function debounce(fn, delay = 300) {
    let timer = null;
    return function (...args) {
        const ctx = this;
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(ctx, args), delay);
    };
}

const queryParams = {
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
   2. UI ALERT DIALOG (replaces browser alert() / confirm())
   ========================================================= */
let dialogQueue = Promise.resolve();
let standaloneDialogActive = false;

function showDialog({
    title = NovaI18n.t('common.confirm_title'),
    description = NovaI18n.t('common.confirm_desc'),
    confirmText = NovaI18n.t('common.confirm_yes'),
    cancelText = NovaI18n.t('common.cancel'),
    variant = 'primary',
    isAlert = false,
    onConfirm = null,
} = {}) {
    const hasOpenUnderlying = Boolean(document.querySelector('.modal.show:not(#novaAlertDialog)'));
    const dialogEl = document.getElementById('novaAlertDialog');
    if (!hasOpenUnderlying && (standaloneDialogActive || dialogEl?.classList.contains('show'))) {
        return Promise.resolve(false);
    }
    if (!hasOpenUnderlying) {
        standaloneDialogActive = true;
    }

    const run = () =>
        new Promise((resolve) => {
            const modalEl = document.getElementById('novaAlertDialog');
            if (!modalEl || typeof bootstrap === 'undefined') {
                if (!hasOpenUnderlying) standaloneDialogActive = false;
                resolve(false);
                return;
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
            const hasUnderlyingModal = Boolean(document.querySelector('.modal.show:not(#novaAlertDialog)'));

            // Dispose previous instance so `focus` option reflects stacked state cleanly
            const prevInst = bootstrap.Modal.getInstance(modalEl);
            if (prevInst && !modalEl.classList.contains('show')) {
                prevInst.dispose();
            }

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl, {
                backdrop: 'static',
                keyboard: true,
                focus: !hasUnderlyingModal,
            });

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

            const cleanup = () => {
                confirmBtn?.removeEventListener('click', handleConfirm);
                cancelBtn?.removeEventListener('click', handleCancel);
                modalEl.removeEventListener('hide.bs.modal', handlePreventHideWhileBusy);
                modalEl.removeEventListener('shown.bs.modal', handleShown);
                modalEl.removeEventListener('hidden.bs.modal', handleHidden);
            };

            const finish = (value) => {
                if (settled) return;
                settled = true;
                if (!hasOpenUnderlying) standaloneDialogActive = false;
                cleanup();
                resolve(value);
            };

            const handlePreventHideWhileBusy = (e) => {
                if (isBusy) {
                    e.preventDefault();
                }
            };

            const handleShown = () => {
                // Raise stacked backdrop above underlying modal
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1070';
                }
                (variant === 'danger' ? cancelBtn : confirmBtn)?.focus();
            };

            const handleConfirm = async () => {
                if (isBusy || settled) return;

                if (typeof onConfirm !== 'function') {
                    finish(true);
                    modal.hide();
                    return;
                }

                setBusy(true);
                let result = false;
                try {
                    const ret = await onConfirm();
                    result = ret !== false;
                } catch (err) {
                    result = false;
                    if (!err?.handled && typeof window.mandalaToast === 'function') {
                        window.mandalaToast(err?.message || NovaI18n.t('common.request_failed'), 'error');
                    }
                } finally {
                    setBusy(false);
                }

                finish(result);
                if (document.body.contains(modalEl)) {
                    modal.hide();
                }
            };

            const handleCancel = () => {
                if (isBusy || settled) return;
                finish(false);
                modal.hide();
            };

            const handleHidden = () => {
                if (document.querySelector('.modal.show:not(#novaAlertDialog)')) {
                    document.body.classList.add('modal-open');
                } else {
                    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('padding-right');
                }
                finish(false);
            };

            confirmBtn?.addEventListener('click', handleConfirm);
            cancelBtn?.addEventListener('click', handleCancel);
            modalEl.addEventListener('hide.bs.modal', handlePreventHideWhileBusy);
            modalEl.addEventListener('shown.bs.modal', handleShown, { once: true });
            modalEl.addEventListener('hidden.bs.modal', handleHidden);

            modal.show();
        });

    dialogQueue = dialogQueue.then(run, run);
    return dialogQueue;
}

function confirm(options = {}) {
    return showDialog({ ...options, isAlert: false });
}

function alert(options = {}) {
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

/* =========================================================
   3. SEARCHABLE DROPDOWN ([data-nova-select])
   ========================================================= */
let openSelectInstance = null;

function closeAllSelects(except = null) {
    if (openSelectInstance && openSelectInstance !== except) {
        openSelectInstance.close();
    }
}

function initSearchableSelect(selectEl) {
    if (!selectEl || selectEl.tagName !== 'SELECT') return null;

    if (selectInstances.has(selectEl)) {
        const existing = selectInstances.get(selectEl);
        existing.syncFromNative();
        return existing;
    }

    if (selectEl.previousElementSibling?.classList?.contains('nova-select-legacy-cleanup')) {
        selectEl.previousElementSibling.remove();
    }
    const nextEl = selectEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-select')) {
        nextEl.remove();
    }

    selectEl.classList.add('nova-select-native');
    selectEl.tabIndex = -1;

    const getPlaceholder = () => {
        const pKey = selectEl.getAttribute('data-placeholder-i18n');
        return (pKey ? NovaI18n.t(pKey) : null) || selectEl.dataset.placeholder || NovaI18n.t('common.select_placeholder');
    };
    const isSmall = selectEl.classList.contains('form-select-sm') || selectEl.dataset.size === 'sm';
    const allowClear = selectEl.dataset.allowClear !== 'false';

    const wrapper = document.createElement('div');
    wrapper.className = `nova-select${isSmall ? ' nova-select--sm' : ''}`;
    if (selectEl.classList.contains('is-invalid')) {
        wrapper.classList.add('is-invalid');
    }

    const listboxId = `nova-listbox-${Math.random().toString(36).slice(2, 9)}`;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'nova-select__trigger';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', listboxId);

    const labelSpan = document.createElement('span');
    labelSpan.className = 'nova-select__label';

    const controls = document.createElement('span');
    controls.className = 'nova-select__controls';

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'nova-select__clear d-none';
    clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_selection'));
    clearBtn.innerHTML = '&times;';

    const caretSpan = document.createElement('span');
    caretSpan.className = 'nova-select__caret';
    caretSpan.innerHTML =
        '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

    controls.appendChild(clearBtn);
    controls.appendChild(caretSpan);
    trigger.appendChild(labelSpan);
    trigger.appendChild(controls);

    const dropdown = document.createElement('div');
    dropdown.className = 'nova-select__dropdown';

    const searchWrap = document.createElement('div');
    searchWrap.className = 'nova-select__search-wrap';

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'nova-select__search';
    searchInput.placeholder = selectEl.dataset.searchPlaceholder || NovaI18n.t('common.search_option');
    searchInput.setAttribute('aria-label', NovaI18n.t('common.search_option'));
    searchWrap.appendChild(searchInput);

    const listEl = document.createElement('ul');
    listEl.id = listboxId;
    listEl.className = 'nova-select__list';
    listEl.setAttribute('role', 'listbox');

    const emptyEl = document.createElement('div');
    emptyEl.className = 'nova-select__empty d-none';
    emptyEl.textContent = selectEl.dataset.emptyText || NovaI18n.t('common.not_found');

    dropdown.appendChild(searchWrap);
    dropdown.appendChild(listEl);
    dropdown.appendChild(emptyEl);

    wrapper.appendChild(trigger);
    wrapper.appendChild(dropdown);

    selectEl.insertAdjacentElement('afterend', wrapper);

    let filteredOptions = [];
    let highlightedIndex = -1;
    let isOpen = false;

    const getOptionLabel = (opt) => {
        const i18nKey = opt.getAttribute('data-i18n');
        return i18nKey ? NovaI18n.t(i18nKey) : opt.textContent.trim();
    };

    const getNativeOptions = () =>
        Array.from(selectEl.options).map((opt) => ({
            value: opt.value,
            text: getOptionLabel(opt),
            disabled: opt.disabled,
        }));

    const renderOptions = (term = '') => {
        const query = term.trim().toLowerCase();
        const allOptions = getNativeOptions().filter((o) => o.value !== '');
        filteredOptions = allOptions.filter((o) => o.text.toLowerCase().includes(query));

        listEl.innerHTML = '';
        if (filteredOptions.length === 0) {
            emptyEl.classList.remove('d-none');
            highlightedIndex = -1;
            return;
        }

        emptyEl.classList.add('d-none');
        const selectedValues = selectEl.multiple 
            ? Array.from(selectEl.selectedOptions).map(o => o.value)
            : [selectEl.value];
        highlightedIndex = -1;

        filteredOptions.forEach((opt, idx) => {
            const li = document.createElement('li');
            li.className = 'nova-select__option';
            li.setAttribute('role', 'option');
            li.dataset.value = opt.value;
            li.dataset.index = String(idx);
            const selected = selectedValues.includes(opt.value);
            li.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected && !selectEl.multiple) highlightedIndex = idx;

            const textNode = document.createElement('span');
            textNode.textContent = opt.text;
            li.appendChild(textNode);

            if (selected) {
                const check = document.createElement('span');
                check.innerHTML = '&#10003;';
                li.appendChild(check);
            }

            if (opt.disabled) {
                li.style.opacity = '0.5';
                li.style.pointerEvents = 'none';
            }

            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                selectValue(opt.value);
            });

            listEl.appendChild(li);
        });

        updateHighlight();
    };

    const updateHighlight = () => {
        const items = listEl.querySelectorAll('.nova-select__option');
        items.forEach((item, idx) => {
            if (idx === highlightedIndex) {
                item.setAttribute('data-highlighted', 'true');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.removeAttribute('data-highlighted');
            }
        });
    };

    const syncFromNative = () => {
        if (selectEl.multiple) {
            // Multi-select: show all selected options
            const selectedOptions = Array.from(selectEl.selectedOptions);
            if (selectedOptions.length > 0) {
                const labels = selectedOptions.map(opt => getOptionLabel(opt)).join(', ');
                labelSpan.textContent = labels;
                labelSpan.classList.remove('nova-select__label--placeholder');
            } else {
                labelSpan.textContent = getPlaceholder();
                labelSpan.classList.add('nova-select__label--placeholder');
            }
            clearBtn.classList.toggle('d-none', !(allowClear && selectedOptions.length > 0 && !selectEl.disabled));
        } else {
            // Single select
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const hasValue = Boolean(selectEl.value);
            if (hasValue && selectedOption) {
                labelSpan.textContent = getOptionLabel(selectedOption);
                labelSpan.classList.remove('nova-select__label--placeholder');
            } else {
                const emptyOpt = Array.from(selectEl.options).find((o) => o.value === '');
                labelSpan.textContent = emptyOpt ? getOptionLabel(emptyOpt) : getPlaceholder();
                labelSpan.classList.add('nova-select__label--placeholder');
            }
            clearBtn.classList.toggle('d-none', !(allowClear && hasValue && !selectEl.disabled));
        }
        
        trigger.disabled = selectEl.disabled;
        wrapper.classList.toggle('is-invalid', selectEl.classList.contains('is-invalid'));
    };

    const refreshLocale = () => {
        clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_selection'));
        const spKey = selectEl.getAttribute('data-search-placeholder-i18n');
        searchInput.placeholder = (spKey ? NovaI18n.t(spKey) : null) || NovaI18n.t('common.search_option');
        searchInput.setAttribute('aria-label', NovaI18n.t('common.search_option'));
        emptyEl.textContent = NovaI18n.t('common.not_found');
        syncFromNative();
        if (isOpen) renderOptions(searchInput.value);
    };

    const selectValue = (value) => {
        if (selectEl.multiple) {
            // Multi-select: toggle selected property directly
            const option = Array.from(selectEl.options).find(o => o.value === value);
            if (option) {
                option.selected = !option.selected;
            }
            renderOptions(searchInput.value);
            searchInput.focus();
        } else {
            // Single select: close after selection
            const changed = selectEl.value !== value;
            selectEl.value = value;
            syncFromNative();
            close();
            if (changed) {
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.jQuery) {
                    window.jQuery(selectEl).trigger('change');
                }
            }
            trigger.focus();
            return;
        }
        
        // For multi-select, trigger change and sync
        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        if (window.jQuery) {
            window.jQuery(selectEl).trigger('change');
        }
        syncFromNative();
    };

    const open = () => {
        if (selectEl.disabled || isOpen) return;
        closeAllSelects(instance);
        isOpen = true;
        openSelectInstance = instance;
        wrapper.classList.add('nova-select--open');
        trigger.setAttribute('aria-expanded', 'true');
        searchInput.value = '';
        renderOptions('');
        requestAnimationFrame(() => {
            searchInput.focus();
        });
    };

    const close = () => {
        if (!isOpen) return;
        isOpen = false;
        if (openSelectInstance === instance) openSelectInstance = null;
        wrapper.classList.remove('nova-select--open');
        trigger.setAttribute('aria-expanded', 'false');
    };

    trigger.addEventListener('click', (e) => {
        if (e.target.closest('.nova-select__clear')) return;
        if (isOpen) close();
        else open();
    });

    trigger.addEventListener('keydown', (e) => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
            e.preventDefault();
            open();
        }
    });

    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        selectValue('');
    });

    searchInput.addEventListener('input', () => {
        renderOptions(searchInput.value);
    });

    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = (highlightedIndex + 1) % filteredOptions.length;
                updateHighlight();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = (highlightedIndex - 1 + filteredOptions.length) % filteredOptions.length;
                updateHighlight();
            }
        } else if (e.key === 'Home') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = 0;
                updateHighlight();
            }
        } else if (e.key === 'End') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = filteredOptions.length - 1;
                updateHighlight();
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightedIndex >= 0 && filteredOptions[highlightedIndex]) {
                selectValue(filteredOptions[highlightedIndex].value);
            } else if (filteredOptions.length === 1) {
                selectValue(filteredOptions[0].value);
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            close();
            trigger.focus();
        } else if (e.key === 'Tab') {
            close();
        }
    });

    selectEl.addEventListener('change', syncFromNative);

    const onDocMouseDown = (e) => {
        if (!wrapper.contains(e.target)) {
            close();
        }
    };
    document.addEventListener('mousedown', onDocMouseDown);

    const instance = {
        wrapper,
        open,
        close,
        syncFromNative,
        refreshLocale,
        destroy() {
            document.removeEventListener('mousedown', onDocMouseDown);
            selectEl.removeEventListener('change', syncFromNative);
            wrapper.remove();
            selectEl.classList.remove('nova-select-native');
            selectInstances.delete(selectEl);
            activeSelectElements.delete(selectEl);
        },
    };

    selectInstances.set(selectEl, instance);
    activeSelectElements.add(selectEl);
    syncFromNative();
    return instance;
}

/* =========================================================
   4. VANILLA CALENDAR PRO DATEPICKER ([data-nova-datepicker])
   ========================================================= */
function destroyDatePicker(inputEl) {
    const inst = datePickerInstances.get(inputEl);
    if (!inst) return;
    try {
        if (inst.calendar && !inst.calendar.context?.isDestroyed) {
            inst.calendar.destroy();
        }
    } catch (_) {}
    activeCalendars.delete(inst.wrapper);
    datePickerInstances.delete(inputEl);
    if (inst.wrapper && inst.wrapper.parentNode) {
        inst.wrapper.remove();
    }
    inputEl.classList.remove('nova-datepicker-native');
}

function initDatePicker(inputEl) {
    if (!inputEl || inputEl.tagName !== 'INPUT') return null;

    if (datePickerInstances.has(inputEl)) {
        const existing = datePickerInstances.get(inputEl);
        existing.syncFromInput();
        return existing;
    }

    const nextEl = inputEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-datepicker')) {
        nextEl.remove();
    }

    const mode = inputEl.dataset.mode === 'range' ? 'range' : 'single';
    const enableTime = inputEl.dataset.enableTime === 'true';
    const getPlaceholder = () => {
        const pKey = inputEl.getAttribute('data-placeholder-i18n');
        if (pKey) return NovaI18n.t(pKey);
        return (
            inputEl.dataset.placeholder ||
            inputEl.getAttribute('placeholder') ||
            NovaI18n.t(
                mode === 'range'
                    ? 'common.date_range_placeholder'
                    : enableTime
                      ? 'common.datetime_placeholder'
                      : 'common.date_placeholder'
            )
        );
    };
    const isSmall = inputEl.classList.contains('form-control-sm') || inputEl.dataset.size === 'sm';

    inputEl.classList.add('nova-datepicker-native');

    const wrapper = document.createElement('div');
    wrapper.className = 'nova-datepicker';

    const iconWrap = document.createElement('span');
    iconWrap.className = 'nova-datepicker__icon';
    iconWrap.innerHTML =
        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';

    const displayInput = document.createElement('input');
    displayInput.type = 'text';
    displayInput.readOnly = true;
    displayInput.autocomplete = 'off';
    displayInput.className = `form-control form-control-solid nova-datepicker__input${isSmall ? ' form-control-sm' : ''}`;
    displayInput.placeholder = getPlaceholder();
    displayInput.setAttribute('aria-label', inputEl.dataset.label || getPlaceholder());
    if (inputEl.disabled) displayInput.disabled = true;

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'nova-datepicker__clear d-none';
    clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_date'));
    clearBtn.innerHTML = '&times;';

    wrapper.appendChild(iconWrap);
    wrapper.appendChild(displayInput);
    wrapper.appendChild(clearBtn);
    inputEl.insertAdjacentElement('afterend', wrapper);

    const parsed = parseInitialDateState(inputEl.value, { mode, enableTime });
    const extensions = [];
    if (enableTime) extensions.push(time);
    if (mode === 'range') extensions.push(months);

    const commitValue = (isoVal) => {
        const changed = inputEl.value !== isoVal;
        inputEl.value = isoVal;
        displayInput.value = formatDateValueForDisplay(isoVal, { mode, enableTime });
        clearBtn.classList.toggle('d-none', !isoVal || inputEl.disabled);
        if (changed) {
            inputEl.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) {
                window.jQuery(inputEl).trigger('change');
            }
        }
    };

    const calendarOptions = {
        inputMode: true,
        positionToInput: 'auto',
        selectedTheme: NovaTheme.getTheme(),
        locale: NovaI18n.getLang() === 'ja' ? 'ja-JP' : 'id-ID',
        extensions,
        type: mode === 'range' ? 'multiple' : 'default',
        displayMonthsCount: mode === 'range' ? 2 : 1,
        selectionDatesMode: mode === 'range' ? 'multiple-ranged' : 'single',
        selectedDates: parsed.selectedDates,
        ...(parsed.selectedMonth !== undefined ? { selectedMonth: parsed.selectedMonth } : {}),
        ...(parsed.selectedYear !== undefined ? { selectedYear: parsed.selectedYear } : {}),
        ...(enableTime
            ? {
                  selectionTimeMode: 24,
                  selectedTime: parsed.selectedTime || '09:00',
              }
            : {}),
        onClickDate(self) {
            const dates = self.context.selectedDates || [];
            if (mode === 'range') {
                if (dates.length === 0) {
                    commitValue('');
                } else if (dates.length === 1) {
                    displayInput.value = `${formatIsoToDisplay(dates[0])} - ...`;
                } else {
                    const sorted = [...dates].sort();
                    const rangeVal = `${sorted[0]} to ${sorted[sorted.length - 1]}`;
                    commitValue(rangeVal);
                    self.hide();
                }
                return;
            }

            if (dates.length === 0) {
                commitValue('');
                return;
            }

            const picked = dates[0];
            if (enableTime) {
                const selectedTime = self.context.selectedTime || '09:00';
                commitValue(`${picked}T${selectedTime}`);
            } else {
                commitValue(picked);
                self.hide();
            }
        },
        onChangeTime(self) {
            if (!enableTime) return;
            const dates = self.context.selectedDates || [];
            const activeDate = dates[0] || inputEl.value?.slice(0, 10);
            if (activeDate && self.context.selectedTime) {
                commitValue(`${activeDate}T${self.context.selectedTime}`);
            }
        },
    };

    if (inputEl.dataset.minDate) calendarOptions.dateMin = inputEl.dataset.minDate;
    if (inputEl.dataset.maxDate) calendarOptions.dateMax = inputEl.dataset.maxDate;

    const calendar = new Calendar(displayInput, calendarOptions);
    calendar.init();

    const syncFromInput = () => {
        const val = inputEl.value || '';
        displayInput.value = formatDateValueForDisplay(val, { mode, enableTime });
        clearBtn.classList.toggle('d-none', !val || inputEl.disabled);
        const nextParsed = parseInitialDateState(val, { mode, enableTime });
        if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
            calendar.set(
                {
                    selectedDates: nextParsed.selectedDates,
                    ...(nextParsed.selectedMonth !== undefined ? { selectedMonth: nextParsed.selectedMonth } : {}),
                    ...(nextParsed.selectedYear !== undefined ? { selectedYear: nextParsed.selectedYear } : {}),
                    ...(enableTime && nextParsed.selectedTime ? { selectedTime: nextParsed.selectedTime } : {}),
                },
                { dates: nextParsed.selectedDates.length === 0 }
            );
        }
    };

    const refreshLocale = () => {
        const ph = getPlaceholder();
        displayInput.placeholder = ph;
        displayInput.setAttribute('aria-label', inputEl.dataset.label || ph);
        clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_date'));
        displayInput.value = formatDateValueForDisplay(inputEl.value || '', { mode, enableTime });
        try {
            if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
                calendar.set({ locale: NovaI18n.getLang() === 'ja' ? 'ja-JP' : 'id-ID' });
            }
        } catch (_) {}
    };

    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
            calendar.set({ selectedDates: [] }, { dates: true });
            calendar.hide();
        }
        commitValue('');
    });

    displayInput.value = formatDateValueForDisplay(inputEl.value, { mode, enableTime });
    clearBtn.classList.toggle('d-none', !inputEl.value || inputEl.disabled);

    const inst = {
        calendar,
        wrapper,
        displayInput,
        syncFromInput,
        refreshLocale,
        destroy: () => destroyDatePicker(inputEl),
    };

    datePickerInstances.set(inputEl, inst);
    activeCalendars.set(wrapper, { inputEl, calendar });
    ensureCalendarCleanupObserver();
    return inst;
}

/* =========================================================
   5. REPEATER DELETE BUTTON VISIBILITY (1 row = hidden, >1 = shown)
   ========================================================= */
function syncRepeaterDeleteButtons(repeaterEl) {
    if (!repeaterEl) return;
    const listEl = repeaterEl.querySelector('[data-repeater-list]') || repeaterEl;
    const items = Array.from(listEl.children).filter((child) => child.hasAttribute('data-repeater-item'));
    const hideDelete = items.length <= 1;

    items.forEach((item) => {
        const delBtns = item.querySelectorAll('[data-repeater-delete]');
        delBtns.forEach((btn) => {
            btn.classList.toggle('d-none', hideDelete);
            btn.setAttribute('aria-hidden', hideDelete ? 'true' : 'false');
        });
    });
}

function initRepeaterObserver(repeaterEl) {
    if (!repeaterEl || repeaterEl.dataset.novaRepeaterObserved === 'true') {
        syncRepeaterDeleteButtons(repeaterEl);
        return;
    }
    repeaterEl.dataset.novaRepeaterObserved = 'true';
    const listEl = repeaterEl.querySelector('[data-repeater-list]') || repeaterEl;
    const observer = new MutationObserver(() => {
        syncRepeaterDeleteButtons(repeaterEl);
    });
    observer.observe(listEl, { childList: true });
    syncRepeaterDeleteButtons(repeaterEl);
}

/* =========================================================
   6. SORT BUTTON, SEARCH INPUT & DATATABLE LANGUAGE
   ========================================================= */
function updateSortButtonUI(btn, dir) {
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

function bindSortButton(btnOrSelector, initialDir = 'asc', onChange) {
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

function bindSearchInput(inputOrSelector, onSearch, delay = 300) {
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

function datatableLanguage(emptyTitle, emptyDesc) {
    const resolvedTitle = emptyTitle || NovaI18n.t('common.not_found');
    const resolvedDesc = emptyDesc || NovaI18n.t('common.not_found_desc');
    return {
        processing: `<div class="d-flex align-items-center justify-content-center gap-2 py-3"><span class="spinner-border spinner-border-sm text-primary"></span><span>${NovaI18n.t('common.loading')}</span></div>`,
        emptyTable: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1" data-i18n="common.not_found">${resolvedTitle}</div><div class="fs-7 text-muted" data-i18n="common.not_found_desc">${resolvedDesc}</div></div>`,
        zeroRecords: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1" data-i18n="common.not_found">${resolvedTitle}</div><div class="fs-7 text-muted" data-i18n="common.not_found_desc">${resolvedDesc}</div></div>`,
    };
}

function renderDataTableError(tableOrSelector, options = {}) {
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
function buildPageRange(currentPage, totalPages) {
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

function bindDataTablePagination(dtApi, tableEl) {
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
function extractErrorMessage(xhr, fallback = NovaI18n.t('common.request_failed')) {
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

function reloadDataTableAfterDelete(dtApi) {
    if (!dtApi) return;
    dtApi.ajax.reload(() => {
        const info = dtApi.page.info();
        if (info && info.page > 0 && info.recordsDisplay > 0) {
            const maxPage = Math.max(0, (info.pages || 1) - 1);
            if (info.page > maxPage || dtApi.rows({ page: 'current' }).count() === 0) {
                dtApi.page(maxPage).draw('page');
            }
        }
    }, false);
}

function validateFormVisibly(form) {
    if (!form) return true;
    let firstInvalidTarget = null;

    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

    const controls = Array.from(form.querySelectorAll('input, select, textarea'));
    for (const field of controls) {
        if (field.disabled || field.type === 'hidden') continue;

        const isNovaSelect = field.tagName === 'SELECT' && field.hasAttribute('data-nova-select');
        const isNovaDate = field.tagName === 'INPUT' && field.hasAttribute('data-nova-datepicker');

        if (!isNovaSelect && !isNovaDate && field.offsetParent === null) continue;

        if (!field.checkValidity()) {
            field.classList.add('is-invalid');
            if (isNovaSelect) {
                const wrap = field.nextElementSibling;
                if (wrap?.classList?.contains('nova-select')) {
                    wrap.classList.add('is-invalid');
                    if (!firstInvalidTarget) firstInvalidTarget = wrap.querySelector('.nova-select__trigger') || wrap;
                }
            } else if (isNovaDate) {
                const wrap = field.nextElementSibling;
                const disp = wrap?.querySelector?.('.nova-datepicker__input');
                if (disp) {
                    disp.classList.add('is-invalid');
                    if (!firstInvalidTarget) firstInvalidTarget = disp;
                }
            } else if (!firstInvalidTarget) {
                firstInvalidTarget = field;
            }
        }
    }

    if (firstInvalidTarget) {
        firstInvalidTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
            try { firstInvalidTarget.focus(); } catch (_) {}
        }, 120);
        if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(NovaI18n.t('common.validation_failed'), 'error');
        }
        return false;
    }

    return true;
}

function clearServerValidationErrors(form) {
    if (!form) return;
    form.querySelectorAll('[data-nova-server-error]').forEach((el) => el.remove());
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
}

function applyServerValidationErrors(form, xhr) {
    if (!form) return;
    clearServerValidationErrors(form);
    const errors = xhr?.responseJSON?.errors;
    if (!errors || typeof errors !== 'object') return;

    let firstTarget = null;

    Object.entries(errors).forEach(([fieldName, messages]) => {
        const msg = Array.isArray(messages) ? messages[0] : String(messages || '');
        if (!msg) return;

        const escaped = typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(fieldName) : fieldName;
        const field =
            form.querySelector(`[name="${escaped}"]`) ||
            form.querySelector(`[name="${escaped}[]"]`);
        if (!field) return;

        field.classList.add('is-invalid');
        let anchor = field;
        let focusTarget = field;

        if (field.tagName === 'SELECT' && field.hasAttribute('data-nova-select')) {
            const wrap = field.nextElementSibling;
            if (wrap?.classList?.contains('nova-select')) {
                wrap.classList.add('is-invalid');
                anchor = wrap;
                focusTarget = wrap.querySelector('.nova-select__trigger') || wrap;
            }
        } else if (field.tagName === 'INPUT' && field.hasAttribute('data-nova-datepicker')) {
            const wrap = field.nextElementSibling;
            const disp = wrap?.querySelector?.('.nova-datepicker__input');
            if (disp) {
                disp.classList.add('is-invalid');
                anchor = wrap;
                focusTarget = disp;
            }
        }

        const fb = document.createElement('div');
        fb.className = 'invalid-feedback d-block';
        fb.setAttribute('data-nova-server-error', fieldName);
        fb.textContent = msg;
        anchor.insertAdjacentElement('afterend', fb);

        const clearOnEdit = () => {
            field.classList.remove('is-invalid');
            if (anchor !== field) {
                anchor.classList.remove('is-invalid');
                anchor.querySelector?.('.nova-datepicker__input')?.classList.remove('is-invalid');
            }
            fb.remove();
        };
        field.addEventListener('input', clearOnEdit, { once: true });
        field.addEventListener('change', clearOnEdit, { once: true });

        if (!firstTarget) firstTarget = focusTarget;
    });

    if (firstTarget) {
        try {
            firstTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstTarget.focus();
        } catch (_) {}
    }
}

function closeModalSafely(modalOrSelector, guardApi = null) {
    const modalEl = typeof modalOrSelector === 'string'
        ? document.querySelector(modalOrSelector)
        : modalOrSelector;
    if (!modalEl) return;

    guardApi?.setSubmitting(false);
    guardApi?.resetDirty();
    modalEl.dataset.novaForceClose = 'true';

    const cleanupBackdrop = () => {
        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    };

    modalEl.addEventListener('hidden.bs.modal', cleanupBackdrop, { once: true });

    if (typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    } else {
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
    }

    setTimeout(cleanupBackdrop, 420);
}

function initMediaPositioner({
    stageEl,
    viewportEl = null,
    imgEl,
    livePreviewImgEl = null,
    posXInput = null,
    posYInput = null,
    zoomInput = null,
    zoomRangeEl = null,
    zoomReadoutEl = null,
    resetBtnEl = null,
    controlsEl = null,
    hintEl = null,
    onChange = null,
}) {
    if (!stageEl || !imgEl) return null;

    const frameEl = viewportEl || stageEl;
    const clamp = (val, min, max) => Math.min(max, Math.max(min, val));
    const parseNum = (val, fallback) => {
        const n = parseFloat(val);
        return Number.isFinite(n) ? n : fallback;
    };

    let state = {
        x: clamp(parseNum(posXInput?.value, 50), 0, 100),
        y: clamp(parseNum(posYInput?.value, 50), 0, 100),
        zoom: clamp(parseNum(zoomInput?.value, 1), 1, 3),
    };

    const hasImage = () => Boolean(imgEl.getAttribute('src')) && !imgEl.classList.contains('d-none');

    const getOverflowPixels = (zoom = state.zoom) => {
        const rect = frameEl.getBoundingClientRect();
        const W = Math.max(rect.width, 40);
        const H = Math.max(rect.height, 40);
        const natW = imgEl.naturalWidth || W;
        const natH = imgEl.naturalHeight || H;
        const imgRatio = natW / Math.max(1, natH);
        const boxRatio = W / H;

        let wc = W;
        let hc = H;
        if (imgRatio > boxRatio) {
            hc = H;
            wc = H * imgRatio;
        } else {
            wc = W;
            hc = W / Math.max(0.0001, imgRatio);
        }

        return {
            overflowX: Math.max(0, wc * zoom - W),
            overflowY: Math.max(0, hc * zoom - H),
            W,
            H,
        };
    };

    const applyTransformStyle = (targetImg) => {
        if (!targetImg) return;
        targetImg.style.objectPosition = `${state.x.toFixed(2)}% ${state.y.toFixed(2)}%`;
        targetImg.style.transform = `scale(${state.zoom.toFixed(2)})`;
        targetImg.style.transformOrigin = `${state.x.toFixed(2)}% ${state.y.toFixed(2)}%`;
    };

    const render = () => {
        const active = hasImage();
        stageEl.classList.toggle('is-draggable', active);
        if (controlsEl) controlsEl.classList.toggle('is-disabled', !active);
        if (hintEl) hintEl.classList.toggle('d-none', !active);
        if (zoomRangeEl) zoomRangeEl.disabled = !active;
        if (resetBtnEl) resetBtnEl.disabled = !active;

        applyTransformStyle(imgEl);
        applyTransformStyle(livePreviewImgEl);

        if (posXInput) posXInput.value = state.x.toFixed(2);
        if (posYInput) posYInput.value = state.y.toFixed(2);
        if (zoomInput) zoomInput.value = state.zoom.toFixed(2);
        if (zoomRangeEl && Math.abs(parseFloat(zoomRangeEl.value) - state.zoom) > 0.001) {
            zoomRangeEl.value = state.zoom.toFixed(2);
        }
        if (zoomReadoutEl) {
            zoomReadoutEl.textContent = `${state.zoom.toFixed(2).replace(/\.00$/, '.0')}x`;
        }
    };

    const setValues = ({ x = state.x, y = state.y, zoom = state.zoom }, { dirty = true } = {}) => {
        state = {
            x: clamp(Number(x), 0, 100),
            y: clamp(Number(y), 0, 100),
            zoom: clamp(Number(zoom), 1, 3),
        };
        render();
        if (dirty && typeof onChange === 'function') onChange({ ...state });
    };

    const panByPixels = (dxPx, dyPx, baseState = state) => {
        const { overflowX, overflowY } = getOverflowPixels(baseState.zoom);
        const nextX = overflowX > 0.5 ? baseState.x - (dxPx / overflowX) * 100 : baseState.x;
        const nextY = overflowY > 0.5 ? baseState.y - (dyPx / overflowY) * 100 : baseState.y;
        setValues({ x: nextX, y: nextY, zoom: baseState.zoom }, { dirty: true });
    };

    const activePointers = new Map();
    let dragAnchor = null;
    let pinchAnchor = null;

    const getPinchDistance = () => {
        const pts = Array.from(activePointers.values());
        if (pts.length < 2) return 0;
        return Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
    };

    stageEl.addEventListener('pointerdown', (e) => {
        if (!hasImage() || (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse')) return;
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        try {
            stageEl.setPointerCapture(e.pointerId);
        } catch (_) {}

        if (activePointers.size === 1) {
            dragAnchor = { clientX: e.clientX, clientY: e.clientY, x: state.x, y: state.y, zoom: state.zoom };
            pinchAnchor = null;
            stageEl.classList.add('is-dragging');
        } else if (activePointers.size === 2) {
            dragAnchor = null;
            pinchAnchor = { dist: Math.max(10, getPinchDistance()), zoom: state.zoom };
        }
        e.preventDefault();
    });

    stageEl.addEventListener('pointermove', (e) => {
        if (!activePointers.has(e.pointerId)) return;
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

        if (activePointers.size === 2 && pinchAnchor) {
            const dist = getPinchDistance();
            if (dist > 0) {
                setValues({ zoom: pinchAnchor.zoom * (dist / pinchAnchor.dist) }, { dirty: true });
            }
            return;
        }

        if (activePointers.size === 1 && dragAnchor) {
            const dxPx = e.clientX - dragAnchor.clientX;
            const dyPx = e.clientY - dragAnchor.clientY;
            panByPixels(dxPx, dyPx, dragAnchor);
        }
    });

    const endPointer = (e) => {
        if (!activePointers.has(e.pointerId)) return;
        activePointers.delete(e.pointerId);
        try {
            stageEl.releasePointerCapture(e.pointerId);
        } catch (_) {}

        if (activePointers.size === 1) {
            const [remaining] = activePointers.values();
            dragAnchor = { clientX: remaining.x, clientY: remaining.y, x: state.x, y: state.y, zoom: state.zoom };
            pinchAnchor = null;
        } else if (activePointers.size === 0) {
            dragAnchor = null;
            pinchAnchor = null;
            stageEl.classList.remove('is-dragging');
        }
    };

    stageEl.addEventListener('pointerup', endPointer);
    stageEl.addEventListener('pointercancel', endPointer);

    stageEl.addEventListener('wheel', (e) => {
        if (!hasImage()) return;
        e.preventDefault();
        if (e.ctrlKey || e.metaKey) {
            const zoomDelta = -e.deltaY * 0.0025;
            setValues({ zoom: state.zoom + zoomDelta }, { dirty: true });
            return;
        }
        if (e.shiftKey) {
            const deltaX = (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY) * 0.65;
            panByPixels(-deltaX, 0);
            return;
        }
        panByPixels(-e.deltaX * 0.65, -e.deltaY * 0.65);
    }, { passive: false });

    stageEl.addEventListener('keydown', (e) => {
        if (!hasImage()) return;
        const step = e.shiftKey ? 5 : 2;
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setValues({ x: state.x - step }, { dirty: true });
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setValues({ x: state.x + step }, { dirty: true });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setValues({ y: state.y - step }, { dirty: true });
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setValues({ y: state.y + step }, { dirty: true });
        } else if (e.key === '+' || e.key === '=') {
            e.preventDefault();
            setValues({ zoom: state.zoom + 0.05 }, { dirty: true });
        } else if (e.key === '-' || e.key === '_') {
            e.preventDefault();
            setValues({ zoom: state.zoom - 0.05 }, { dirty: true });
        }
    });

    zoomRangeEl?.addEventListener('input', () => {
        setValues({ zoom: parseNum(zoomRangeEl.value, 1) }, { dirty: true });
    });

    resetBtnEl?.addEventListener('click', () => {
        setValues({ x: 50, y: 50, zoom: 1 }, { dirty: true });
    });

    imgEl.addEventListener('load', render);
    render();

    return {
        refresh: render,
        setState: (next, opts = { dirty: false }) => setValues(next || {}, opts),
        resetToCenter: ({ dirty = false } = {}) => setValues({ x: 50, y: 50, zoom: 1 }, { dirty }),
        getState: () => ({ ...state }),
    };
}

function openMediaCropper({
    mode = 'circle',
    src,
    initialState = { x: 50, y: 50, zoom: 1 },
    aspectRatio = null,
    onApply = null,
    onCancel = null,
} = {}) {
    const modalEl = document.getElementById('novaMediaCropperModal');
    if (!modalEl || !src || typeof bootstrap === 'undefined') return;

    const titleEl = document.getElementById('novaCropperModalTitle');
    const stageEl = document.getElementById('novaCropperStage');
    const viewportEl = document.getElementById('novaCropperViewport');
    const imgEl = document.getElementById('novaCropperImg');
    const liveThumbEl = document.getElementById('novaCropperLiveThumb');
    const liveImgEl = document.getElementById('novaCropperLiveImg');
    const zoomRangeEl = document.getElementById('novaCropperZoomRange');
    const zoomReadoutEl = document.getElementById('novaCropperZoomReadout');
    const resetBtnEl = document.getElementById('novaCropperResetBtn');
    const saveBtnEl = document.getElementById('novaCropperSaveBtn');
    const cancelBtnEl = document.getElementById('novaCropperCancelBtn');

    if (!stageEl || !viewportEl || !imgEl) return;

    const isCircle = mode === 'circle';
    if (titleEl) {
        titleEl.textContent = NovaI18n.t(isCircle ? 'profile.cropper_title_photo' : 'profile.cropper_title_banner');
    }
    stageEl.setAttribute('aria-label', NovaI18n.t(isCircle ? 'profile.cropper_aria_photo' : 'profile.cropper_aria_banner'));

    viewportEl.classList.toggle('nova-cropper-viewport--circle', isCircle);
    viewportEl.classList.toggle('nova-cropper-viewport--banner', !isCircle);
    viewportEl.style.aspectRatio = !isCircle && aspectRatio ? String(aspectRatio) : '';

    if (liveThumbEl) {
        liveThumbEl.classList.toggle('nova-cropper-live-thumb--circle', isCircle);
        liveThumbEl.classList.toggle('nova-cropper-live-thumb--banner', !isCircle);
    }

    imgEl.src = src;
    if (liveImgEl) liveImgEl.src = src;

    if (!modalEl._novaCropperPositioner) {
        modalEl._novaCropperPositioner = initMediaPositioner({
            stageEl,
            viewportEl,
            imgEl,
            livePreviewImgEl: liveImgEl,
            zoomRangeEl,
            zoomReadoutEl,
            resetBtnEl,
        });
    }

    modalEl._novaCropperPositioner.setState({
        x: initialState?.x ?? 50,
        y: initialState?.y ?? 50,
        zoom: initialState?.zoom ?? 1,
    }, { dirty: false });

    let settled = false;
    modalEl._novaCropperHandlers = {
        apply: () => {
            if (settled) return;
            settled = true;
            const nextState = modalEl._novaCropperPositioner.getState();
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            if (typeof onApply === 'function') onApply(nextState);
        },
        cancel: () => {
            if (settled) return;
            settled = true;
            if (typeof onCancel === 'function') onCancel();
        },
    };

    if (modalEl.dataset.novaCropperBound !== 'true') {
        modalEl.dataset.novaCropperBound = 'true';
        saveBtnEl?.addEventListener('click', () => modalEl._novaCropperHandlers?.apply());
        cancelBtnEl?.addEventListener('click', () => {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        });
        modalEl.addEventListener('shown.bs.modal', () => {
            modalEl._novaCropperPositioner?.refresh();
            stageEl.focus();
        });
        modalEl.addEventListener('hidden.bs.modal', () => {
            modalEl._novaCropperHandlers?.cancel();
        });
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

function setFormSubmitLoading(form, loading) {
    if (!form) return;
    const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitBtns.forEach((btn) => {
        btn.disabled = Boolean(loading);
        const label = btn.querySelector('.indicator-label');
        const progress = btn.querySelector('.indicator-progress');
        if (label && progress) {
            label.classList.toggle('d-none', Boolean(loading));
            progress.classList.toggle('d-none', !loading);
        }
    });
}

const modalDirtyRegistry = new WeakMap();

function initDirtyFormGuard(formOrSelector, options = {}) {
    const form = typeof formOrSelector === 'string' ? document.querySelector(formOrSelector) : formOrSelector;
    if (!form) return null;

    if (form.dataset.novaDirtyBound === 'true' && form._novaDirtyApi) {
        return form._novaDirtyApi;
    }
    form.dataset.novaDirtyBound = 'true';

    // Use custom visible validation so hidden custom selects/datepickers never block submit silently
    if (options.confirmSave) {
        form.setAttribute('novalidate', 'novalidate');
    }

    let isDirty = false;
    let isSubmitting = false;
    let isConfirming = false;
    let bypassConfirm = false;

    const markDirty = () => {
        if (!isSubmitting) isDirty = true;
    };

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-repeater-create], [data-repeater-delete]')) {
            markDirty();
        }
    });

    const cancelTargets = options.cancelSelector
        ? document.querySelectorAll(options.cancelSelector)
        : form.querySelectorAll('[data-nova-cancel]');

    cancelTargets.forEach((el) => {
        el.addEventListener('click', async (e) => {
            if (!isDirty || isSubmitting) return;
            e.preventDefault();
            const href = el.getAttribute('href');
            const ok = await confirm({
                title: NovaI18n.t('common.leave_form_title'),
                description: NovaI18n.t('common.leave_form_desc'),
                confirmText: NovaI18n.t('common.leave_form_confirm'),
                cancelText: NovaI18n.t('common.cancel'),
                variant: 'warning',
            });
            if (ok) {
                isDirty = false;
                if (href && href !== '#') {
                    if (window.Turbo?.visit) {
                        window.Turbo.visit(href);
                    } else {
                        window.location.href = href;
                    }
                }
            }
        });
    });

    const api = {
        markDirty,
        resetDirty: () => {
            isDirty = false;
        },
        setSubmitting: (val) => {
            isSubmitting = Boolean(val);
            if (val) isDirty = false;
        },
        isDirty: () => isDirty,
        isSubmitting: () => isSubmitting,
    };
    form._novaDirtyApi = api;

    const modalEl = options.modalSelector ? document.querySelector(options.modalSelector) : form.closest('.modal');
    if (modalEl) {
        modalDirtyRegistry.set(modalEl, api);
        if (modalEl.dataset.novaDirtyModalBound !== 'true') {
            modalEl.dataset.novaDirtyModalBound = 'true';

            modalEl.addEventListener('hide.bs.modal', async (e) => {
                const activeApi = modalDirtyRegistry.get(modalEl);
                if (!activeApi) return;

                if (modalEl.dataset.novaForceClose === 'true') {
                    modalEl.dataset.novaForceClose = '';
                    activeApi.setSubmitting(false);
                    return;
                }
                if (activeApi.isSubmitting() || modalEl.dataset.novaCloseConfirming === 'true') {
                    e.preventDefault();
                    return;
                }
                if (!activeApi.isDirty()) {
                    return;
                }
                e.preventDefault();
                modalEl.dataset.novaCloseConfirming = 'true';
                let ok = false;
                try {
                    ok = await confirm({
                        title: NovaI18n.t('common.close_form_title'),
                        description: NovaI18n.t('common.close_form_desc'),
                        confirmText: NovaI18n.t('common.close_form_confirm'),
                        cancelText: NovaI18n.t('common.cancel'),
                        variant: 'warning',
                    });
                } finally {
                    modalEl.dataset.novaCloseConfirming = '';
                }
                if (ok) {
                    activeApi.resetDirty();
                    modalEl.dataset.novaForceClose = 'true';
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }
            });

            modalEl.addEventListener('shown.bs.modal', () => {
                const activeApi = modalDirtyRegistry.get(modalEl);
                activeApi?.setSubmitting(false);
                activeApi?.resetDirty();
            });
        }
    }

    if (options.confirmSave) {
        form.addEventListener('submit', async (e) => {
            if (bypassConfirm) return;
            e.preventDefault();
            if (isSubmitting || isConfirming) return;

            if (typeof options.beforeConfirm === 'function') {
                options.beforeConfirm(form);
            }

            if (!validateFormVisibly(form)) return;

            isConfirming = true;
            try {
                const resolvedTitle = options.saveTitleKey ? NovaI18n.t(options.saveTitleKey) : (options.saveTitle || NovaI18n.t('common.save_changes_title'));
                const resolvedDesc = options.saveDescriptionKey ? NovaI18n.t(options.saveDescriptionKey) : (options.saveDescription || NovaI18n.t('common.save_changes_desc'));
                const resolvedConfirm = options.saveConfirmTextKey ? NovaI18n.t(options.saveConfirmTextKey) : (options.saveConfirmText || NovaI18n.t('common.confirm_save'));

                await confirm({
                    title: resolvedTitle,
                    description: resolvedDesc,
                    confirmText: resolvedConfirm,
                    cancelText: NovaI18n.t('common.cancel'),
                    variant: options.saveVariant || 'primary',
                    onConfirm: async () => {
                        isSubmitting = true;
                        setFormSubmitLoading(form, true);

                        if (typeof options.onConfirmedSubmit === 'function') {
                            try {
                                const res = await options.onConfirmedSubmit(form, api);
                                isDirty = false;
                                return res;
                            } catch (err) {
                                isSubmitting = false;
                                throw err;
                            } finally {
                                setFormSubmitLoading(form, false);
                            }
                        }

                        isDirty = false;
                        if (typeof form.requestSubmit === 'function' && form.dataset.turbo !== 'false') {
                            bypassConfirm = true;
                            form.requestSubmit();
                            bypassConfirm = false;
                            return await new Promise((resolve) => {
                                let done = false;
                                const finishSubmit = () => {
                                    if (done) return;
                                    done = true;
                                    document.removeEventListener('turbo:before-render', finishSubmit);
                                    document.removeEventListener('turbo:load', finishSubmit);
                                    document.removeEventListener('turbo:fetch-request-error', finishSubmit);
                                    document.removeEventListener('turbo:submit-end', handleSubmitEnd);
                                    const dlg = document.getElementById('novaAlertDialog');
                                    if (dlg && typeof bootstrap !== 'undefined') {
                                        try { bootstrap.Modal.getInstance(dlg)?.hide(); } catch (_) {}
                                    }
                                    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
                                    document.body.classList.remove('modal-open');
                                    document.body.style.removeProperty('overflow');
                                    document.body.style.removeProperty('padding-right');
                                    isSubmitting = false;
                                    setFormSubmitLoading(form, false);
                                    resolve(true);
                                };
                                const handleSubmitEnd = (evt) => {
                                    if (evt.detail && evt.detail.success === false) {
                                        finishSubmit();
                                    }
                                };
                                document.addEventListener('turbo:before-render', finishSubmit, { once: true });
                                document.addEventListener('turbo:load', finishSubmit, { once: true });
                                document.addEventListener('turbo:fetch-request-error', finishSubmit, { once: true });
                                document.addEventListener('turbo:submit-end', handleSubmitEnd);
                                setTimeout(finishSubmit, 15000);
                            });
                        }

                        // Fallback full form submission
                        form.submit();
                        return await new Promise((resolve) => {
                            setTimeout(() => {
                                isSubmitting = false;
                                setFormSubmitLoading(form, false);
                                resolve(true);
                            }, 15000);
                        });
                    },
                });
            } finally {
                isConfirming = false;
            }
        });
    }

    return api;
}

/* =========================================================
   7.5 READ-ONLY MoM DETAIL RENDERER (MoM & Manager Report)
   ========================================================= */
function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function sanitizeRichHtml(raw) {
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

function formatLocalizedDate(dateStr, includeTime = false, timeStr = '') {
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

function parseJsonArraySafe(raw) {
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

function renderRichOrLinesHtml(raw) {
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

function renderParticipantsHtml(raw) {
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

function renderTaskListHtml(raw, isDev = false) {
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

function renderAttachmentsHtml(raw, fileBaseUrl) {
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

function renderMomDetail(containerEl, data) {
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

let ckEditorScriptPromise = null;
function loadCKEditor() {
    if (window.ClassicEditor) return Promise.resolve(window.ClassicEditor);
    if (ckEditorScriptPromise) return ckEditorScriptPromise;

    ckEditorScriptPromise = new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-nova-ckeditor]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.ClassicEditor), { once: true });
            existing.addEventListener('error', (err) => {
                ckEditorScriptPromise = null;
                reject(err);
            }, { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js';
        script.async = true;
        script.dataset.novaCkeditor = 'true';
        script.onload = () => resolve(window.ClassicEditor);
        script.onerror = (err) => {
            ckEditorScriptPromise = null;
            reject(err);
        };
        document.head.appendChild(script);
    });

    return ckEditorScriptPromise;
}

function registerCKEditor(editor) {
    if (editor) activeCKEditors.add(editor);
}

async function destroyCKEditors() {
    const editors = Array.from(activeCKEditors);
    activeCKEditors.clear();
    for (const editor of editors) {
        try {
            editor.updateSourceElement?.();
            await editor.destroy?.();
        } catch (_) {}
    }
    document.querySelectorAll('.my-editor.ck-initialized').forEach((el) => {
        el.classList.remove('ck-initialized');
    });
}

function initMusicDndPanel(rootEl) {
    if (!rootEl || rootEl.dataset.novaMusicDndInit === 'true') return;
    rootEl.dataset.novaMusicDndInit = 'true';

    const input = rootEl.querySelector('[data-music-input]');
    const dropzone = rootEl.querySelector('[data-music-dropzone]');
    const dropzoneLabel = rootEl.querySelector('[data-music-dropzone-label]');
    const container = rootEl.querySelector('[data-music-container]');
    const list = rootEl.querySelector('[data-music-list]');
    const empty = rootEl.querySelector('[data-music-empty]');

    const indexUrl = rootEl.dataset.indexUrl || '/audio-tracks';
    const storeUrl = rootEl.dataset.storeUrl || '/audio-tracks';
    const orderUrl = rootEl.dataset.orderUrl || '/audio-tracks/order';
    const baseUrl = (rootEl.dataset.baseUrl || '/audio-tracks').replace(/\/$/, '');

    const ALLOWED_EXTS = new Set(['mp3', 'wav', 'ogg', 'm4a']);
    const MAX_BYTES = 10 * 1024 * 1024;
    let draggedItem = null;
    let isUploading = false;

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const toast = (msg, type = 'success') => {
        if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(msg, type);
        }
    };

    const isFileDrag = (e) => {
        if (draggedItem) return false;
        const types = Array.from(e.dataTransfer?.types || []);
        return types.includes('Files');
    };

    const syncHeaderMusicPlaylist = (urls) => {
        if (window.NovaMusicPlayer && typeof window.NovaMusicPlayer.setPlaylist === 'function') {
            window.NovaMusicPlayer.setPlaylist(urls);
            return;
        }
        const musicBtn = document.getElementById('novaMusicToggle');
        if (musicBtn) {
            musicBtn.dataset.playlist = JSON.stringify(urls);
            musicBtn.disabled = urls.length === 0;
        }
    };

    const renderTracks = (tracks) => {
        const urls = tracks.map((t) => t.url).filter(Boolean);
        syncHeaderMusicPlaylist(urls);

        if (tracks.length === 0) {
            empty?.classList.remove('d-none');
            list?.classList.add('d-none');
            if (list) list.innerHTML = '';
            return;
        }

        empty?.classList.add('d-none');
        list?.classList.remove('d-none');
        if (list) {
            list.innerHTML = tracks.map((t, idx) => `
                <li class="nova-playlist-item" draggable="true" data-id="${t.id}" data-order="${idx}" data-url="${escapeHtml(t.url || '')}">
                    <span class="nova-playlist-drag" aria-hidden="true">⋮⋮</span>
                    <span class="nova-playlist-title text-truncate">${escapeHtml(t.title || 'Untitled')}</span>
                    <button type="button" class="btn btn-sm btn-light me-2 btn-rename-track" data-id="${t.id}" data-title="${escapeHtml(t.title || '')}" data-i18n="common.edit">Edit</button>
                    <button type="button" class="nova-playlist-delete" data-id="${t.id}" aria-label="Hapus lagu">×</button>
                </li>
            `).join('');
            NovaI18n.apply(list);
        }
    };

    const refreshPlaylist = () => {
        return fetch(indexUrl, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .then((res) => {
                renderTracks(res.tracks || []);
            })
            .catch(() => {});
    };

    const saveOrder = () => {
        if (!list) return;
        const items = Array.from(list.querySelectorAll('.nova-playlist-item'));
        const ordered = items.map((el, idx) => {
            el.dataset.order = String(idx);
            return {
                id: parseInt(el.dataset.id, 10),
                order: idx,
            };
        });

        fetch(orderUrl, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ tracks: ordered }),
        })
            .then((r) => r.json())
            .then((res) => {
                if (res.status) {
                    const urls = items.map((el) => el.dataset.url).filter(Boolean);
                    if (urls.length > 0) syncHeaderMusicPlaylist(urls);
                    toast(NovaI18n.t('profile.playlist_order_saved') || 'Urutan playlist disimpan.', 'success');
                } else {
                    toast('Gagal menyimpan urutan playlist', 'error');
                }
            })
            .catch(() => toast('Gagal menyimpan urutan playlist', 'error'));
    };

    const isValidAudioFile = (file) => {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const mimeOk = typeof file.type === 'string' && file.type.startsWith('audio/');
        return ALLOWED_EXTS.has(ext) || mimeOk;
    };

    const uploadFiles = async (rawFiles) => {
        if (isUploading) return;
        const files = Array.from(rawFiles || []);
        if (files.length === 0) return;

        const validFiles = [];
        for (const file of files) {
            if (!isValidAudioFile(file)) {
                toast(NovaI18n.t('profile.dropzone_invalid_type') || `Format file "${file.name}" tidak didukung (gunakan MP3, WAV, OGG, M4A).`, 'error');
                continue;
            }
            if (file.size > MAX_BYTES) {
                toast(NovaI18n.t('profile.dropzone_too_large') || `File "${file.name}" terlalu besar (maksimal 10 MB).`, 'error');
                continue;
            }
            validFiles.push(file);
        }

        if (validFiles.length === 0) {
            if (input) input.value = '';
            return;
        }

        isUploading = true;
        dropzone?.classList.add('is-uploading');

        let uploadedCount = 0;
        let lastError = '';

        try {
            for (let i = 0; i < validFiles.length; i++) {
                const file = validFiles[i];
                if (dropzoneLabel) {
                    const uploadingPrefix = NovaI18n.t('profile.playlist_uploading') || 'Mengupload...';
                    dropzoneLabel.textContent = validFiles.length > 1
                        ? `${uploadingPrefix} (${i + 1}/${validFiles.length})`
                        : uploadingPrefix;
                }

                const fd = new FormData();
                fd.append('audio', file);
                fd.append('title', file.name.replace(/\.[^.]+$/, ''));

                try {
                    const resp = await fetch(storeUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                        body: fd,
                    });
                    const res = await resp.json().catch(() => ({}));
                    if (resp.ok && res.status) {
                        uploadedCount++;
                    } else {
                        lastError = res.message || res.errors?.audio?.[0] || NovaI18n.t('profile.playlist_upload_error') || 'Gagal mengupload lagu';
                    }
                } catch (_) {
                    lastError = NovaI18n.t('profile.playlist_upload_error') || 'Gagal mengupload lagu';
                }
            }

            if (uploadedCount > 0) {
                await refreshPlaylist();
                const msg = uploadedCount === 1
                    ? (NovaI18n.t('profile.playlist_added') || 'Lagu ditambahkan')
                    : `${uploadedCount} ${NovaI18n.t('profile.playlist_added_many') || 'lagu ditambahkan'}`;
                toast(msg, 'success');
            }
            if (lastError && uploadedCount < validFiles.length) {
                toast(lastError, 'error');
            }
        } finally {
            isUploading = false;
            dropzone?.classList.remove('is-uploading');
            if (dropzoneLabel) {
                dropzoneLabel.textContent = NovaI18n.t('profile.dropzone_title') || 'Seret & lepas file musik di sini, atau klik untuk memilih';
            }
            if (input) input.value = '';
        }
    };

    // Click / keyboard open file picker on dropzone
    dropzone?.addEventListener('click', () => input?.click());
    dropzone?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            input?.click();
        }
    });

    input?.addEventListener('change', function () {
        if (this.files?.length) {
            uploadFiles(this.files);
        }
    });

    // Drag & Drop files onto dropzone
    dropzone?.addEventListener('dragenter', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('is-dragover');
    });

    dropzone?.addEventListener('dragover', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
        dropzone.classList.add('is-dragover');
    });

    dropzone?.addEventListener('dragleave', (e) => {
        if (!dropzone.contains(e.relatedTarget)) {
            dropzone.classList.remove('is-dragover');
        }
    });

    dropzone?.addEventListener('drop', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('is-dragover');
        if (e.dataTransfer?.files?.length) {
            uploadFiles(e.dataTransfer.files);
        }
    });

    // Also allow dropping audio files directly onto the playlist container
    container?.addEventListener('dragover', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        container.classList.add('is-file-dragover');
    });

    container?.addEventListener('dragleave', (e) => {
        if (!container.contains(e.relatedTarget)) {
            container.classList.remove('is-file-dragover');
        }
    });

    container?.addEventListener('drop', (e) => {
        container.classList.remove('is-file-dragover');
        if (!draggedItem && e.dataTransfer?.files?.length) {
            e.preventDefault();
            e.stopPropagation();
            uploadFiles(e.dataTransfer.files);
        }
    });

    // Drag & Drop playlist reordering
    list?.addEventListener('dragstart', (e) => {
        const item = e.target.closest('.nova-playlist-item');
        if (!item) return;
        draggedItem = item;
        item.classList.add('dragging');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', item.dataset.id || '');
        }
    });

    list?.addEventListener('dragend', () => {
        draggedItem?.classList.remove('dragging');
        draggedItem = null;
    });

    list?.addEventListener('dragover', (e) => {
        if (!draggedItem) return;
        e.preventDefault();
        const target = e.target.closest('.nova-playlist-item');
        if (!target || draggedItem === target) return;
        const rect = target.getBoundingClientRect();
        const midY = rect.top + rect.height / 2;
        if (e.clientY < midY) {
            list.insertBefore(draggedItem, target);
        } else {
            list.insertBefore(draggedItem, target.nextSibling);
        }
    });

    list?.addEventListener('drop', (e) => {
        if (!draggedItem) return;
        e.preventDefault();
        draggedItem.classList.remove('dragging');
        draggedItem = null;
        saveOrder();
    });

    // Rename & Delete actions
    list?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.nova-playlist-delete');
        if (delBtn) {
            const id = delBtn.dataset.id;
            const ok = await confirm({
                title: NovaI18n.t('profile.playlist_delete_confirm') || 'Hapus lagu ini dari playlist?',
                description: NovaI18n.t('profile.playlist_delete_desc') || 'Lagu yang dihapus akan dihilangkan dari daftar putar Anda.',
                confirmText: NovaI18n.t('common.confirm_delete') || 'Ya, Hapus',
                cancelText: NovaI18n.t('common.cancel') || 'Batal',
                variant: 'danger',
            });
            if (!ok) return;

            fetch(`${baseUrl}/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res.status) {
                        toast(NovaI18n.t('profile.playlist_deleted') || 'Lagu dihapus', 'success');
                        refreshPlaylist();
                    } else {
                        toast(NovaI18n.t('profile.playlist_delete_error') || 'Gagal menghapus lagu.', 'error');
                    }
                })
                .catch(() => toast(NovaI18n.t('profile.playlist_delete_error') || 'Gagal menghapus lagu.', 'error'));
            return;
        }

        const editBtn = e.target.closest('.btn-rename-track');
        if (editBtn) {
            const id = editBtn.dataset.id;
            const currentTitle = editBtn.dataset.title || '';
            const nextTitle = window.prompt(NovaI18n.t('profile.playlist_rename_prompt') || 'Judul Lagu:', currentTitle);
            if (!nextTitle || nextTitle.trim() === '') return;

            fetch(`${baseUrl}/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({ title: nextTitle.trim() }),
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res.status) {
                        toast(NovaI18n.t('profile.playlist_renamed') || 'Judul lagu diperbarui', 'success');
                        refreshPlaylist();
                    }
                })
                .catch(() => {});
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

function cleanupDetachedCalendars() {
    activeCalendars.forEach(({ inputEl, calendar }, wrapper) => {
        if (!document.body.contains(wrapper) || !document.body.contains(inputEl)) {
            try {
                if (calendar && !calendar.context?.isDestroyed) {
                    calendar.destroy();
                }
            } catch (_) {}
            activeCalendars.delete(wrapper);
            datePickerInstances.delete(inputEl);
        }
    });
    if (activeCalendars.size === 0 && cleanupObserverActive) {
        cleanupObserver.disconnect();
        cleanupObserverActive = false;
    }
}

let cleanupScheduled = false;
let cleanupObserverActive = false;
const cleanupObserver = new MutationObserver(() => {
    if (activeCalendars.size === 0 || cleanupScheduled) return;
    cleanupScheduled = true;
    requestAnimationFrame(() => {
        cleanupScheduled = false;
        cleanupDetachedCalendars();
    });
});

function ensureCalendarCleanupObserver() {
    if (cleanupObserverActive || !document.documentElement) return;
    cleanupObserver.observe(document.documentElement, { childList: true, subtree: true });
    cleanupObserverActive = true;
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
    standaloneDialogActive = false;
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

/* =========================================================
   THEME TOGGLE & NOTIFICATIONS
   ========================================================= */
function initThemeToggle() {
    const themeToggle = document.getElementById('novaThemeToggle');
    if (!themeToggle) return;

    NovaTheme.syncControls();
    if (themeToggle.dataset.novaThemeBound === 'true') return;
    themeToggle.dataset.novaThemeBound = 'true';

    themeToggle.addEventListener('click', () => {
        const next = NovaTheme.getTheme() === 'light' ? 'dark' : 'light';
        NovaTheme.setTheme(next);
    });
}

const NovaBrowserNotifications = {
    isSupported() {
        return typeof window !== 'undefined' && 'Notification' in window;
    },

    getPermission() {
        if (!this.isSupported()) return 'unsupported';
        return window.Notification.permission || 'default';
    },

    syncControls() {
        const perm = this.getPermission();
        const statusTextMap = {
            granted: NovaI18n.t('notifications.browser_status_granted') || 'Notifikasi Browser Aktif',
            denied: NovaI18n.t('notifications.browser_status_denied') || 'Diblokir di Browser',
            default: NovaI18n.t('notifications.browser_status_default') || 'Notifikasi Browser Belum Aktif',
            unsupported: NovaI18n.t('notifications.browser_status_unsupported') || 'Browser Tidak Mendukung',
        };
        const badgeClassMap = {
            granted: 'badge-light-success',
            denied: 'badge-light-danger',
            default: 'badge-light-warning',
            unsupported: 'badge-light-dark',
        };

        document.querySelectorAll('[data-browser-notif-status]').forEach((el) => {
            el.textContent = statusTextMap[perm] || statusTextMap.default;
            if (el.classList.contains('badge')) {
                el.classList.remove('badge-light-success', 'badge-light-danger', 'badge-light-warning', 'badge-light-dark');
                el.classList.add(badgeClassMap[perm] || 'badge-light-warning');
            }
        });

        document.querySelectorAll('[data-browser-notif-enable]').forEach((btn) => {
            if (perm === 'granted' || perm === 'unsupported') {
                btn.classList.add('d-none');
            } else {
                btn.classList.remove('d-none');
            }
        });
    },

    async requestPermission() {
        if (!this.isSupported()) {
            window.mandalaToast?.(NovaI18n.t('notifications.browser_unsupported_toast') || 'Browser Anda tidak mendukung Web Notifications.', 'error');
            return 'unsupported';
        }
        if (window.Notification.permission === 'denied') {
            window.mandalaToast?.(NovaI18n.t('notifications.browser_denied_toast') || 'Izin notifikasi diblokir. Aktifkan melalui ikon gembok di address bar browser.', 'warning');
            this.syncControls();
            return 'denied';
        }
        try {
            const result = await window.Notification.requestPermission();
            this.syncControls();
            if (result === 'granted') {
                window.mandalaToast?.(NovaI18n.t('notifications.browser_enabled_toast') || 'Notifikasi browser berhasil diaktifkan!', 'success');
            } else if (result === 'denied') {
                window.mandalaToast?.(NovaI18n.t('notifications.browser_denied_toast') || 'Izin notifikasi browser ditolak.', 'warning');
            }
            return result;
        } catch (_) {
            return this.getPermission();
        }
    },

    show(title, options = {}) {
        if (!this.isSupported() || window.Notification.permission !== 'granted') return null;
        try {
            const notif = new window.Notification(title || 'Nova Notification', {
                body: options.body || '',
                icon: options.icon || '/media/icon.png',
                tag: options.tag || undefined,
            });
            notif.onclick = () => {
                try {
                    window.focus();
                    if (options.url && options.url !== '#') {
                        if (window.Turbo && typeof window.Turbo.visit === 'function') {
                            window.Turbo.visit(options.url);
                        } else {
                            window.location.href = options.url;
                        }
                    }
                    notif.close();
                } catch (_) {}
            };
            return notif;
        } catch (_) {
            return null;
        }
    },

    async sendTest(custom = {}) {
        let perm = this.getPermission();
        if (perm === 'default') {
            perm = await this.requestPermission();
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const res = await fetch('/notifications/test-browser', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(custom),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status) {
                const n = data.notification || {};
                if (perm === 'granted') {
                    this.show(n.title || 'Tes Notifikasi Browser Nova', {
                        body: n.body || '',
                        url: n.url || '/notifications',
                        tag: n.id ? `nova-notif-${n.id}` : undefined,
                    });
                    window.mandalaToast?.(NovaI18n.t('notifications.browser_test_sent') || 'Notifikasi browser & lonceng berhasil dikirim!', 'success');
                } else {
                    window.mandalaToast?.(NovaI18n.t('notifications.browser_test_inapp_only') || 'Notifikasi dikirim ke lonceng kanan atas (aktifkan izin browser untuk popup desktop).', 'info');
                }
                window.NovaNotifications?.refresh?.();
                return data;
            }
            window.mandalaToast?.(data.message || 'Gagal mengirim notifikasi tes.', 'error');
        } catch (_) {
            window.mandalaToast?.('Gagal mengirim notifikasi tes.', 'error');
        }
        return null;
    },
};

let notificationCheckInterval = null;
function initNotifications() {
    const toggle = document.getElementById('novaNotificationToggle');
    const listContainer = document.getElementById('novaNotificationList');
    const badge = toggle?.querySelector('[data-notification-count]');
    const markAllBtn = document.getElementById('novaMarkAllRead');

    NovaBrowserNotifications.syncControls();

    document.querySelectorAll('[data-browser-notif-enable]').forEach((btn) => {
        if (btn.dataset.novaBrowserNotifBound === 'true') return;
        btn.dataset.novaBrowserNotifBound = 'true';
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            NovaBrowserNotifications.requestPermission();
        });
    });

    document.querySelectorAll('[data-browser-notif-test]').forEach((btn) => {
        if (btn.dataset.novaBrowserTestBound === 'true') return;
        btn.dataset.novaBrowserTestBound = 'true';
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            NovaBrowserNotifications.sendTest();
        });
    });

    if (!toggle || !listContainer) return;

    const currentUserId = document.querySelector('meta[name="user-id"]')?.content || 'guest';
    const seenStorageKey = `nova_last_notified_id_${currentUserId}`;

    const resolveActorPhoto = (photo) => {
        if (!photo) return '/media/avatars/blank.png';
        const raw = String(photo);
        if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('/')) {
            return raw;
        }
        return `/user-photo/${encodeURIComponent(raw.split('/').pop())}`;
    };

    const formatTimeAgo = (dateStr) => {
        const date = new Date(dateStr);
        const diffSec = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (diffSec < 60) return NovaI18n.t('time.just_now') || 'Baru saja';
        if (diffSec < 3600) return NovaI18n.t('time.minutes_ago', { count: Math.floor(diffSec / 60) });
        if (diffSec < 86400) return NovaI18n.t('time.hours_ago', { count: Math.floor(diffSec / 3600) });
        return NovaI18n.t('time.days_ago', { count: Math.floor(diffSec / 86400) });
    };

    const updateBadgeCount = (count) => {
        if (!badge) return;
        const nextCount = Math.max(0, Number(count) || 0);
        badge.textContent = nextCount > 99 ? '99+' : String(nextCount);
        badge.style.display = nextCount > 0 ? 'flex' : 'none';
    };

    const dispatchNewBrowserNotifications = (notifications, enabled) => {
        if (!enabled || !Array.isArray(notifications) || notifications.length === 0) return;

        const maxId = notifications.reduce((acc, n) => Math.max(acc, Number(n.id) || 0), 0);
        const storedRaw = localStorage.getItem(seenStorageKey);
        if (storedRaw === null) {
            localStorage.setItem(seenStorageKey, String(maxId));
            return;
        }

        const lastSeenId = parseInt(storedRaw, 10) || 0;
        if (maxId <= lastSeenId) return;

        const freshUnread = notifications
            .filter((n) => !n.read_at && Number(n.id) > lastSeenId)
            .sort((a, b) => Number(a.id) - Number(b.id));

        localStorage.setItem(seenStorageKey, String(maxId));

        if (NovaBrowserNotifications.getPermission() === 'granted') {
            freshUnread.slice(-3).forEach((n) => {
                NovaBrowserNotifications.show(n.title, {
                    body: n.body || '',
                    url: n.url || '/',
                    tag: `nova-notif-${n.id}`,
                });
            });
        }
    };

    const updateNotificationUI = (notifications, unreadCount) => {
        updateBadgeCount(unreadCount);
        if (!Array.isArray(notifications) || notifications.length === 0) {
            listContainer.innerHTML = `<div class="text-center py-5 text-muted">${NovaI18n.t('notifications.empty') || 'Tidak ada notifikasi'}</div>`;
            return;
        }
        const deleteLabel = NovaI18n.t('notifications.delete_item') || 'Hapus notifikasi';
        listContainer.innerHTML = notifications.map((n) => {
            const actorName = escapeHtml(n.actor?.name || 'System');
            const avatarSrc = escapeHtml(resolveActorPhoto(n.actor?.photo));
            const timeAgo = formatTimeAgo(n.created_at);
            const unreadClass = n.read_at ? '' : 'unread';
            const href = n.url ? escapeHtml(n.url) : '#';
            const hasTarget = n.has_target ? 'true' : 'false';
            const targetAvailable = n.target_available ? 'true' : 'false';
            return `<div class="nova-notification-item ${unreadClass}" data-notification-id="${n.id}" data-has-target="${hasTarget}" data-target-available="${targetAvailable}">
                <a href="${href}" class="nova-notification-item__link">
                    <img src="${avatarSrc}" onerror="this.onerror=null;this.src='/media/avatars/blank.png';" alt="${actorName}" class="nova-notification-item__avatar">
                    <div class="nova-notification-item__content">
                        <div class="nova-notification-item__title">${escapeHtml(n.title)}</div>
                        ${n.body ? `<div class="nova-notification-item__body">${escapeHtml(n.body)}</div>` : ''}
                        <div class="nova-notification-item__time">${timeAgo}</div>
                    </div>
                </a>
                <button type="button" class="nova-notification-item__delete" data-notification-delete="${n.id}" aria-label="${escapeHtml(deleteLabel)}" title="${escapeHtml(deleteLabel)}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>`;
        }).join('');

        listContainer.querySelectorAll('.nova-notification-item__link').forEach((link) => {
            link.addEventListener('click', async (e) => {
                e.preventDefault();
                const item = link.closest('.nova-notification-item');
                const id = item?.dataset.notificationId;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                let targetUrl = link.getAttribute('href');
                if (targetUrl === '#') targetUrl = null;
                let hasTarget = item?.dataset.hasTarget === 'true';
                let targetAvailable = item?.dataset.targetAvailable === 'true';

                if (id) {
                    try {
                        const res = await fetch(`/notifications/${id}/read`, {
                            method: 'PUT',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });
                        if (res.ok) {
                            const data = await res.json().catch(() => ({}));
                            item.classList.remove('unread');
                            if (typeof data.unread_count === 'number') {
                                updateBadgeCount(data.unread_count);
                            }
                            if (typeof data.has_target === 'boolean') {
                                hasTarget = data.has_target;
                            }
                            if (typeof data.target_available === 'boolean') {
                                targetAvailable = data.target_available;
                            }
                            targetUrl = data.url || null;
                        }
                    } catch (_) {}
                }

                if (hasTarget && !targetAvailable) {
                    window.mandalaToast?.(NovaI18n.t('notifications.target_unavailable') || 'Data sudah tidak tersedia', 'warning');
                    return;
                }

                if (targetUrl) {
                    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                        bootstrap.Dropdown.getInstance(toggle)?.hide();
                    }
                    if (window.Turbo?.visit) {
                        window.Turbo.visit(targetUrl);
                    } else {
                        window.location.href = targetUrl;
                    }
                }
            });
        });

        listContainer.querySelectorAll('.nova-notification-item__delete').forEach((delBtn) => {
            delBtn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const id = delBtn.dataset.notificationDelete;
                const item = delBtn.closest('.nova-notification-item');
                if (!id || !item || delBtn.disabled) return;
                delBtn.disabled = true;

                try {
                    const res = await fetch(`/notifications/${id}`, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                    });
                    if (!res.ok) {
                        delBtn.disabled = false;
                        window.mandalaToast?.(NovaI18n.t('notifications.delete_failed') || 'Gagal menghapus notifikasi', 'error');
                        return;
                    }
                    const data = await res.json().catch(() => ({}));
                    item.remove();
                    if (typeof data.unread_count === 'number') {
                        updateBadgeCount(data.unread_count);
                    }
                    if (!listContainer.querySelector('.nova-notification-item')) {
                        listContainer.innerHTML = `<div class="text-center py-5 text-muted">${NovaI18n.t('notifications.empty') || 'Tidak ada notifikasi'}</div>`;
                    }
                    window.mandalaToast?.(NovaI18n.t('notifications.deleted_toast') || 'Notifikasi dihapus', 'success');
                } catch (_) {
                    delBtn.disabled = false;
                    window.mandalaToast?.(NovaI18n.t('notifications.delete_failed') || 'Gagal menghapus notifikasi', 'error');
                }
            });
        });
    };

    const fetchNotifications = async () => {
        try {
            const res = await fetch('/notifications/unread', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            const list = data.notifications || [];
            const unreadCount = Number(data.unread_count) || 0;
            updateNotificationUI(list, unreadCount);
            dispatchNewBrowserNotifications(list, data.notifications_enabled !== false);
        } catch (_) {}
    };

    window.NovaNotifications = {
        refresh: fetchNotifications,
        browser: NovaBrowserNotifications,
    };

    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        try {
            bootstrap.Dropdown.getOrCreateInstance(toggle);
        } catch (_) {}
    }

    if (toggle.dataset.novaNotifBound !== 'true') {
        toggle.dataset.novaNotifBound = 'true';
        toggle.addEventListener('show.bs.dropdown', fetchNotifications);
        toggle.addEventListener('click', () => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                try {
                    bootstrap.Dropdown.getOrCreateInstance(toggle);
                } catch (_) {}
            }
            fetchNotifications();
        });
    }

    if (markAllBtn && markAllBtn.dataset.novaMarkAllBound !== 'true') {
        markAllBtn.dataset.novaMarkAllBound = 'true';
        markAllBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            try {
                await fetch('/notifications/read-all', {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                });
                fetchNotifications();
            } catch (_) {}
        });
    }

    fetchNotifications();
    if (notificationCheckInterval) clearInterval(notificationCheckInterval);
    notificationCheckInterval = setInterval(fetchNotifications, 20000);
}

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

    document.querySelectorAll('[data-nova-page]').forEach((el) => {
        const key = el.getAttribute('data-nova-page');
        const handler = window.__novaPageHandlers?.[key];
        if (typeof handler === 'function') {
            handler(el);
        }
    });
}

document.addEventListener('turbo:load', handleNovaPageLoad);
if (document.readyState === 'complete') {
    handleNovaPageLoad();
} else {
    document.addEventListener('DOMContentLoaded', handleNovaPageLoad, { once: true });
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
