<<<<<<<< HEAD:resources/views/pages/minutes-of-meeting/scripts/show.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['mom-show'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
========
import { readPageConfig } from '../../modules/state.js';
>>>>>>>> origin/main:resources/js/pages/minutes-of-meeting/show.js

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
</script>
