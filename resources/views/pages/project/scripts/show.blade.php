<<<<<<<< HEAD:resources/views/pages/project/scripts/show.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-show'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';
>>>>>>>> origin/main:resources/js/pages/project/show.js

    const config = readPageConfig(pageEl);
    const csrf = getCsrfToken();
    const taskBaseUrl = config.taskBaseUrl || '/project-task';
    const progressBaseUrl = config.progressBaseUrl || '/project-progress';

    const listView = document.getElementById('projectTasksListView');
    const kanbanView = document.getElementById('projectTasksKanbanView');
    const setActiveTaskView = (viewName) => {
        const isKanban = viewName === 'kanban';
        document.querySelectorAll('.js-task-view-btn').forEach((b) => {
            const active = b.dataset.view === viewName;
            b.classList.toggle('btn-primary', active);
            b.classList.toggle('btn-light', !active);
        });
        listView?.classList.toggle('d-none', isKanban);
        kanbanView?.classList.toggle('d-none', !isKanban);
    };

    document.querySelectorAll('.js-task-view-btn').forEach((btn) => {
        if (btn.dataset.bound === 'true') return;
        btn.dataset.bound = 'true';
        btn.addEventListener('click', function () {
            setActiveTaskView(this.dataset.view || 'list');
        });
    });

    if (new URLSearchParams(window.location.search).get('view') === 'kanban') {
        setActiveTaskView('kanban');
    }

    function syncKanbanCard(taskId, status) {
        if (!kanbanView) return;
        const card = kanbanView.querySelector(`.nova-kanban-card[data-task-id="${CSS.escape(String(taskId))}"]`);
        const targetColBody = kanbanView.querySelector(`.nova-kanban-col[data-kanban-col="${CSS.escape(String(status))}"] .js-kanban-col-body`);
        if (card && targetColBody) {
            targetColBody.querySelector('.js-kanban-empty')?.remove();
            targetColBody.appendChild(card);
            const titleEl = card.querySelector('.js-kanban-card-title');
            titleEl?.classList.toggle('text-decoration-line-through', status === 'completed');
            titleEl?.classList.toggle('text-muted', status === 'completed');
        }
        kanbanView.querySelectorAll('.nova-kanban-col').forEach((col) => {
            const body = col.querySelector('.js-kanban-col-body');
            const cards = body ? body.querySelectorAll('.nova-kanban-card') : [];
            const countEl = col.querySelector('.js-kanban-col-count');
            if (countEl) countEl.textContent = String(cards.length);
            if (body && cards.length === 0 && !body.querySelector('.js-kanban-empty')) {
                const empty = document.createElement('div');
                empty.className = 'text-muted fs-9 text-center py-4 js-kanban-empty';
                empty.textContent = 'Kosong';
                body.appendChild(empty);
            }
        });
    }

    document.querySelectorAll('.js-show-task-status').forEach((sel) => {
        if (sel.dataset.bound === 'true') return;
        sel.dataset.bound = 'true';
        sel.addEventListener('change', function () {
            const taskId = this.dataset.taskId;
            const status = this.value;
            fetch(`${taskBaseUrl}/${taskId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ status }),
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res.status) {
                        syncKanbanCard(taskId, status);
                        window.mandalaToast(res.message || 'Status task diperbarui', 'success');
                        return fetch(`${progressBaseUrl}/${taskId}`, {
                            method: 'PUT',
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        })
                            .then((r) => r.json())
                            .then((pRes) => {
                                const nextPct = typeof pRes.progress === 'number'
                                    ? pRes.progress
                                    : (() => {
                                        const m = String(pRes.message || '').match(/(\d+)%/);
                                        return m ? parseInt(m[1], 10) : null;
                                    })();
                                if (nextPct !== null && !Number.isNaN(nextPct)) {
                                    const bar = document.getElementById('projectShowProgressBar');
                                    if (bar) {
                                        bar.style.width = `${nextPct}%`;
                                        bar.setAttribute('aria-valuenow', String(nextPct));
                                        bar.textContent = `${nextPct}%`;
                                    }
                                }
                                if (pRes.project_status) {
                                    const badge = document.getElementById('projectShowStatusBadge');
                                    if (badge) {
                                        const colorMap = {
                                            planning: 'primary',
                                            running: 'info',
                                            completed: 'success',
                                            cancelled: 'danger',
                                        };
                                        badge.className = `badge badge-light-${colorMap[pRes.project_status] || 'secondary'}`;
                                        badge.setAttribute('data-i18n', `project.status_${pRes.project_status}`);
                                        badge.textContent = window.NovaI18n?.t(`project.status_${pRes.project_status}`) || pRes.project_status;
                                    }
                                }
                            });
                    }
                    return null;
                })
                .catch(() => window.mandalaToast('Gagal memperbarui status task', 'error'));
        });
    });
}
</script>
