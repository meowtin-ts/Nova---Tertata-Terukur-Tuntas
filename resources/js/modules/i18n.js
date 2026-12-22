import idMessages from '../i18n/id.json';
import enMessages from '../i18n/en.json';
import suMessages from '../i18n/su.json';
import {
    datePickerInstances,
    selectInstances,
    paginationBindings,
    runI18nSyncHooks,
} from './state.js';

const SUPPORTED_LANGS = ['id', 'en', 'su'];

const I18N_MESSAGES = {
    id: idMessages,
    en: enMessages,
    su: suMessages,
};

export const I18N_LOCALES = {
    id: 'id-ID',
    en: 'en-US',
    su: 'su-ID',
};

function getNestedValue(obj, path) {
    if (!obj || !path) return undefined;
    return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), obj);
}

export const NovaI18n = {
    getLang() {
        try {
            const saved = localStorage.getItem('nova_lang');
            if (SUPPORTED_LANGS.includes(saved)) return saved;
        } catch (_) {}
        const docLang = document.documentElement.getAttribute('lang');
        return SUPPORTED_LANGS.includes(docLang) ? docLang : 'id';
    },

    getLocale() {
        return I18N_LOCALES[NovaI18n.getLang()] || 'id-ID';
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

        runI18nSyncHooks();
        this.syncControls();
    },

    setLang(lang) {
        const normalized = SUPPORTED_LANGS.includes(lang) ? lang : 'id';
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
