<<<<<<<< HEAD:resources/views/pages/profile/scripts/index.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['profile-index'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';
>>>>>>>> origin/main:resources/js/pages/profile/index.js

    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const config = readPageConfig(pageEl);
    const preferencesUrl = config.preferencesUrl || '/settings/preferences';

    document.querySelectorAll('[data-nova-set-theme]').forEach((btn) => {
        if (btn.dataset.novaProfileThemeBound === 'true') return;
        btn.dataset.novaProfileThemeBound = 'true';
        btn.addEventListener('click', () => {
            if (!document.querySelector('[data-nova-page="profile-index"]')) return;
            fetch(preferencesUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ theme: btn.getAttribute('data-nova-set-theme') }),
            }).catch(() => {});
        });
    });

    document.querySelectorAll('[data-nova-set-lang]').forEach((btn) => {
        if (btn.dataset.novaProfileLangBound === 'true') return;
        btn.dataset.novaProfileLangBound = 'true';
        btn.addEventListener('click', () => {
            if (!document.querySelector('[data-nova-page="profile-index"]')) return;
            fetch(preferencesUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ language: btn.getAttribute('data-nova-set-lang') }),
            }).catch(() => {});
        });
    });
}
</script>
