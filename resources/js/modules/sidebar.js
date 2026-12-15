import { NovaI18n } from './i18n.js';
import { initialDocumentBody, registerI18nSyncHook } from './state.js';

/* =========================================================
   0.4 SIDEBAR EXPAND / COLLAPSE & FLOATING TOOLTIP PORTAL
   ========================================================= */
export const NovaSidebar = {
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

registerI18nSyncHook(() => NovaSidebar.syncUI());

