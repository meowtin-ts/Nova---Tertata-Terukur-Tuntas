export const ID_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
export const EN_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
export const SU_MONTHS_SHORT = ['Jan', 'Péb', 'Mar', 'Apr', 'Méi', 'Jun', 'Jul', 'Agu', 'Sép', 'Okt', 'Nop', 'Dés'];

export const datePickerInstances = new WeakMap();
export const activeCalendars = new Map();
export const selectInstances = new WeakMap();
export const activeSelectElements = new Set();
export const paginationBindings = new Map();
export const activeCKEditors = new Set();
export const modalDirtyRegistry = new WeakMap();
export const initialDocumentBody = document.body;

export const uiFlags = {
    standaloneDialogActive: false,
};

const i18nSyncHooks = new Set();

export function registerI18nSyncHook(fn) {
    if (typeof fn === 'function') {
        i18nSyncHooks.add(fn);
    }
}

export function runI18nSyncHooks() {
    i18nSyncHooks.forEach((fn) => {
        try {
            fn();
        } catch (_) {}
    });
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function readPageConfig(el) {
    const raw = el?.dataset?.novaConfig;
    if (!raw) return {};
    try {
        return JSON.parse(raw);
    } catch (_) {
        return {};
    }
}
