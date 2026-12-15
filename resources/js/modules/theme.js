import { activeCalendars } from './state.js';

export const NovaTheme = {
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

export function initThemeToggle() {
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

