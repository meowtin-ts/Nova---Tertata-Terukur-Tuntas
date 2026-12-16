import * as Turbo from '@hotwired/turbo';
import { Calendar, time, months } from 'vanilla-calendar-pro';

window.Turbo = Turbo;
window.VanillaCalendarPro = { Calendar, time, months };

try {
    if (window.top !== window.self) {
        window.top.location.replace(window.self.location.href);
    }
} catch (_) {}

const baseMeta = document.querySelector('meta[name="app-base-url"]');
if (baseMeta && !window.hostUrl) {
    window.hostUrl = baseMeta.getAttribute('content') || '/';
}

window.KTApp = window.KTApp || {};
window.KTApp.init = window.KTApp.init || function () {};

try {
    const savedTheme = localStorage.getItem('nova_theme');
    const theme = (savedTheme === 'dark' || savedTheme === 'light')
        ? savedTheme
        : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.setAttribute('data-bs-theme', theme);

    const savedLang = localStorage.getItem('nova_lang');
    const lang = (savedLang === 'ja' || savedLang === 'id') ? savedLang : 'id';
    document.documentElement.setAttribute('lang', lang);

    const sidebarCollapsed = localStorage.getItem('nova_sidebar_collapsed') === 'true';
    document.documentElement.setAttribute('data-sidebar-collapsed', sidebarCollapsed ? 'true' : 'false');
} catch (_) {}
