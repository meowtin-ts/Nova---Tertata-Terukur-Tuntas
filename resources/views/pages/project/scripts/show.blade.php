<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-show'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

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

    /* ---------- Anggota Project ---------- */
    const membersBaseUrl = config.membersBaseUrl || '/project/members';
    const addMemberForm = document.getElementById('formAddMember');
    const editMemberForm = document.getElementById('formEditMember');
    let editingMemberId = null;

    const clearMemberErrors = (form) => {
        if (!form) return;
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; });
    };

    const showMemberErrors = (form, xhr) => {
        if (!form) return;
        const errors = xhr?.responseJSON?.errors || {};
        Object.keys(errors).forEach((field) => {
            const input = form.querySelector(`[name="${field}"]`);
            const feedback = form.querySelector(`[data-error-for="${field}"]`);
            if (input) input.classList.add('is-invalid');
            if (feedback) feedback.textContent = Array.isArray(errors[field]) ? errors[field][0] : String(errors[field]);
        });
    };

    const memberToast = (msg, type) => {
        if (window.mandalaToast) window.mandalaToast(msg, type);
    };

    if (addMemberForm) {
        addMemberForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearMemberErrors(addMemberForm);
            const btn = document.getElementById('btnSubmitAddMember');
            btn?.setAttribute('disabled', 'disabled');

            fetch(addMemberForm.getAttribute('action'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: new FormData(addMemberForm),
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok, status: res.status, data, responseJSON: data };
                })
                .then(({ ok, status, data }) => {
                    if (!ok) {
                        if (status === 422) showMemberErrors(addMemberForm, { responseJSON: data });
                        memberToast(data.message || 'Gagal menambahkan anggota.', 'error');
                        return;
                    }
                    window.bootstrap.Modal.getInstance(document.getElementById('modalAddMember'))?.hide();
                    memberToast(data.message || 'Anggota project berhasil ditambahkan.', 'success');
                    window.location.reload();
                })
                .catch(() => memberToast('Gagal menambahkan anggota.', 'error'))
                .finally(() => btn?.removeAttribute('disabled'));
        });
    }

    document.querySelectorAll('.js-member-edit').forEach((btn) => {
        if (btn.dataset.bound === 'true') return;
        btn.dataset.bound = 'true';
        btn.addEventListener('click', function () {
            editingMemberId = this.dataset.id;
            const nameEl = document.getElementById('editMemberName');
            if (nameEl) nameEl.textContent = this.dataset.name || '-';
            const roleEl = document.getElementById('editMemberRole');
            if (roleEl) roleEl.value = this.dataset.role || 'developer';
            clearMemberErrors(editMemberForm);
            const modalEl = document.getElementById('modalEditMember');
            if (modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });

    if (editMemberForm) {
        editMemberForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!editingMemberId) return;
            clearMemberErrors(editMemberForm);
            const btn = document.getElementById('btnSubmitEditMember');
            btn?.setAttribute('disabled', 'disabled');
            const formData = new FormData(editMemberForm);
            formData.append('_method', 'PUT');

            fetch(`${membersBaseUrl}/${editingMemberId}`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: formData,
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok, status: res.status, data };
                })
                .then(({ ok, status, data }) => {
                    if (!ok) {
                        if (status === 422) showMemberErrors(editMemberForm, { responseJSON: data });
                        memberToast(data.message || 'Gagal memperbarui role anggota.', 'error');
                        return;
                    }
                    window.bootstrap.Modal.getInstance(document.getElementById('modalEditMember'))?.hide();
                    memberToast(data.message || 'Role anggota project berhasil diperbarui.', 'success');
                    window.location.reload();
                })
                .catch(() => memberToast('Gagal memperbarui role anggota.', 'error'))
                .finally(() => btn?.removeAttribute('disabled'));
        });
    }

    document.querySelectorAll('.js-member-delete').forEach((btn) => {
        if (btn.dataset.bound === 'true') return;
        btn.dataset.bound = 'true';
        btn.addEventListener('click', async function () {
            const id = this.dataset.id;
            const name = this.dataset.name || 'anggota';
            if (!id || !window.NovaUI?.confirm) return;

            const confirmed = await window.NovaUI.confirm({
                title: 'Hapus Anggota Project?',
                description: `${name} akan dikeluarkan dari project ini.`,
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                variant: 'danger',
            });
            if (!confirmed) return;

            fetch(`${membersBaseUrl}/${id}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok, data };
                })
                .then(({ ok, data }) => {
                    if (!ok) {
                        memberToast(data.message || 'Gagal menghapus anggota.', 'error');
                        return;
                    }
                    memberToast(data.message || 'Anggota project berhasil dihapus.', 'success');
                    window.location.reload();
                })
                .catch(() => memberToast('Gagal menghapus anggota.', 'error'));
        });
    });
}
</script>
