import { getCsrfToken, readPageConfig } from '../modules/state.js';

export function initProjectShowPage(pageEl) {
    const config = readPageConfig(pageEl);
    const csrf = getCsrfToken();
    const taskBaseUrl = config.taskBaseUrl || '/project-task';
    const progressBaseUrl = config.progressBaseUrl || '/project-progress';

    const listView = document.getElementById('projectTasksListView');
    const kanbanView = document.getElementById('projectTasksKanbanView');
    document.querySelectorAll('.js-task-view-btn').forEach((btn) => {
        if (btn.dataset.bound === 'true') return;
        btn.dataset.bound = 'true';
        btn.addEventListener('click', function () {
            const isKanban = this.dataset.view === 'kanban';
            document.querySelectorAll('.js-task-view-btn').forEach((b) => {
                b.classList.toggle('btn-primary', b === this);
                b.classList.toggle('btn-light', b !== this);
            });
            listView?.classList.toggle('d-none', isKanban);
            kanbanView?.classList.toggle('d-none', !isKanban);
        });
    });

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
                                const match = String(pRes.message || '').match(/(\d+)%/);
                                if (match) {
                                    const bar = document.getElementById('projectShowProgressBar');
                                    if (bar) {
                                        bar.style.width = `${match[1]}%`;
                                        bar.setAttribute('aria-valuenow', match[1]);
                                        bar.textContent = `${match[1]}%`;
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
