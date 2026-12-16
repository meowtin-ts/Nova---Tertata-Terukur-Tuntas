import { readPageConfig } from '../../modules/state.js';

export function initMomShowPage(pageEl) {
    const container = document.querySelector('#momShowPageBody [data-nova-mom-detail]');
    if (!container || container.dataset.novaPageInit === 'true') return;
    container.dataset.novaPageInit = 'true';

    let data = {};
    if (pageEl?.dataset?.momJson) {
        try {
            data = JSON.parse(pageEl.dataset.momJson);
        } catch (_) {}
    } else {
        data = readPageConfig(pageEl);
    }

    if (window.NovaUI?.renderMomDetail) {
        window.NovaUI.renderMomDetail(container, data);
    }
}
