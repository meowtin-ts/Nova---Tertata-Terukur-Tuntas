<<<<<<<< HEAD:resources/views/pages/manager-report/scripts/script.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['manager-report-index'] = function (pageEl) {
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';

export function initManagerReportPage(pageEl) {
>>>>>>>> origin/main:resources/js/pages/manager-report/index.js
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }
    const momTableEl = document.getElementById('MomTable');
    if (!momTableEl || momTableEl.dataset.novaPageInit === 'true') return;
    momTableEl.dataset.novaPageInit = 'true';

    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const projectDatatableUrl = config.projectDatatableUrl || '/project/datatable';
    const momDatatableUrl = config.momDatatableUrl || '/minutes-of-meeting/datatable';
    const momBaseUrl = config.momBaseUrl || '/minutes-of-meeting';
    const projectStatusBaseUrl = config.projectStatusBaseUrl || '/manager-report/projects';
    const $ = window.jQuery;
    const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);

    const state = {
        search: NovaUI.queryParams.get('search', $('#reportSearch').val() || ''),
        status: NovaUI.queryParams.get('status', $('#filterReportStatus').val() || ''),
        project_id: NovaUI.queryParams.get('project_id', $('#filterReportProject').val() || ''),
        client_id: NovaUI.queryParams.get('client_id', $('#filterReportClient').val() || ''),
        date_range: NovaUI.queryParams.get('date_range', $('#filterReportDateRange').val() || ''),
        sort: NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
    };

    $('#reportSearch').val(state.search);
    $('#filterReportStatus').val(state.status).trigger('change');
    $('#filterReportProject').val(state.project_id).trigger('change');
    $('#filterReportClient').val(state.client_id).trigger('change');
    if (state.date_range) {
        $('#filterReportDateRange').val(state.date_range);
        NovaUI.initDatePicker(document.getElementById('filterReportDateRange'));
    }

    const projectTable = $('#projectTable').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        order: [],
        language: NovaUI.datatableLanguage('Data project tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
        ajax: {
            url: projectDatatableUrl,
            data: (d) => {
                d.search_query = state.search;
                d.status = state.status;
                d.project_id = state.project_id;
                d.client_id = state.client_id;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
        },
        columns: [
            { data: 'project_name', name: 'project_name' },
            {
                data: 'progress',
                render: (data) => {
                    const pct = data ?? 0;
                    return `
                        <div class="d-flex align-items-center w-100px w-sm-150px flex-column mt-3">
                            <div class="d-flex justify-content-between w-100 mt-auto mb-2">
                                <span class="fw-semibold fs-7 text-gray-400">${pct}%</span>
                            </div>
                            <div class="h-5px mx-3 w-100 bg-light-success rounded">
                                <div class="bg-success rounded h-5px" role="progressbar" style="width: ${pct}%;"></div>
                            </div>
                        </div>`;
                },
            },
            {
                data: 'status_raw',
                orderable: false,
                searchable: false,
                render: (data, type, row) => {
                    const raw = data || row.status || 'planning';
                    const color = {
                        planning: 'primary',
                        running: 'info',
                        completed: 'success',
                        cancelled: 'danger',
                    }[raw] || 'secondary';
                    const label = window.NovaI18n ? window.NovaI18n.t(`report.${raw}`) : raw;
                    return `<span class="badge badge-light-${color}">${label}</span>`;
                },
            },
            {
                data: 'end_date',
                name: 'end_date',
                render: (data) => {
                    if (!data) return '-';
                    const date = new Date(data);
                    const locale = document.documentElement.lang === 'ja' ? 'ja-JP' : 'id-ID';
                    return date.toLocaleDateString(locale, {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    });
                },
            },
            { data: 'pic', name: 'pic_internal', defaultContent: '-' },
        ],
    });

    const momTable = $('#MomTable').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        order: [],
        language: NovaUI.datatableLanguage('Data MoM tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
        ajax: {
            url: momDatatableUrl,
            data: (d) => {
                d.search_query = state.search;
                d.project_id = state.project_id;
                d.client_id = state.client_id;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
        },
        columns: [
            { data: 'project_name', name: 'project_name' },
            { data: 'topic', name: 'topic' },
            {
                data: 'meeting_date',
                name: 'meeting_date',
                render: (data) => {
                    if (!data) return '-';
                    const d = new Date(data);
                    const locale = document.documentElement.lang === 'ja' ? 'ja-JP' : 'id-ID';
                    return Number.isNaN(d.getTime()) ? data : d.toLocaleDateString(locale, { day: '2-digit', month: 'short', year: 'numeric' });
                },
            },
            { data: 'meeting_time', name: 'meeting_time' },
            { data: 'location', name: 'location', defaultContent: '-' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('MomTable'));
            $('[data-bs-toggle="tooltip"]').tooltip();
        },
    });

    function syncAndReload() {
        NovaUI.queryParams.set({
            search: state.search,
            status: state.status,
            project_id: state.project_id,
            client_id: state.client_id,
            date_range: state.date_range,
            sort: state.sort === 'asc' ? '' : state.sort,
        });
        projectTable.ajax.reload();
        momTable.ajax.reload();
    }

    NovaUI.bindSearchInput('#reportSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = NovaUI.bindSortButton('#reportSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        projectTable.order([]);
        momTable.order([]);
        syncAndReload();
    });

    $('#filterReportStatus').on('change', function () {
        state.status = $(this).val();
        syncAndReload();
    });

    $('#filterReportProject').on('change', function () {
        state.project_id = $(this).val();
        syncAndReload();
    });

    $('#filterReportClient').on('change', function () {
        state.client_id = $(this).val();
        syncAndReload();
    });

    $('#filterReportDateRange').on('change', function () {
        state.date_range = $(this).val();
        syncAndReload();
    });

    $('#reportResetBtn').on('click', () => {
        state.search = '';
        state.status = '';
        state.project_id = '';
        state.client_id = '';
        state.date_range = '';
        state.sort = 'asc';

        $('#reportSearch').val('');
        document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#filterReportStatus').val('').trigger('change');
        $('#filterReportProject').val('').trigger('change');
        $('#filterReportClient').val('').trigger('change');

        const dateEl = document.getElementById('filterReportDateRange');
        if (dateEl) {
            dateEl.value = '';
            NovaUI.initDatePicker(dateEl);
        }

        sortCtrl?.setDir('asc');
        projectTable.order([]);
        momTable.order([]);
        NovaUI.queryParams.clear(['search', 'status', 'project_id', 'client_id', 'date_range', 'sort']);
        projectTable.ajax.reload();
        momTable.ajax.reload();
    });

    $('#MomTable').on('click', '.btn-detail-mom', function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast('ID MoM tidak ditemukan', 'error');
            return;
        }

        $.ajax({
            url: `${momBaseUrl}/${id}`,
            method: 'GET',
            headers: { Accept: 'application/json' },
        })
            .done((res) => {
                const data = res.data || {};
                const modalEl = document.getElementById('modalDetailMom');
                const detailContainer = modalEl?.querySelector('[data-nova-mom-detail]');
                if (detailContainer && window.NovaUI?.renderMomDetail) {
                    window.NovaUI.renderMomDetail(detailContainer, data);
                }
                const editBtn = document.getElementById('reportMomModalEditBtn');
                if (editBtn) {
                    editBtn.setAttribute('href', data.edit_url || `${momBaseUrl}/${id}/edit`);
                }
                if (modalEl) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            })
            .fail((xhr) => {
                NovaUI.alert({
                    title: 'Gagal Memuat Detail',
                    description: NovaUI.extractErrorMessage(xhr, 'Gagal mengambil detail Minutes of Meeting.'),
                    variant: 'danger',
                });
            });
    });

    $('#MomTable').on('click', '.btn-delete', async function () {
        const id = $(this).data('id');
        const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);
        if (!id) {
            window.mandalaToast(t('mom.id_missing'), 'error');
            return;
        }

        await NovaUI.confirm({
            title: t('mom.delete_title'),
            description: t('mom.delete_desc'),
            confirmText: t('common.confirm_delete'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                const csrfToken = (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                $.ajax({
                    url: `${momBaseUrl}/${id}`,
                    method: 'DELETE',
                    timeout: 10000,
                    data: { _token: csrfToken },
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .done((res) => {
                        NovaUI.reloadDataTableAfterDelete(momTable);
                        window.mandalaToast(res.message ?? 'MoM berhasil dihapus', 'success');
                        resolve(res);
                    })
                    .fail((xhr) => {
                        const msg = NovaUI.extractErrorMessage(xhr, 'Gagal menghapus MoM');
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
            }),
        });
    });

    const kanbanBoard = document.getElementById('managerKanbanBoard');

    function syncKanbanBoardUI(projectId, nextStatus) {
        if (!kanbanBoard) return;
        const card = kanbanBoard.querySelector(`.js-report-kanban-card[data-project-id="${CSS.escape(String(projectId))}"]`);
        const targetBody = kanbanBoard.querySelector(`.nova-kanban-col[data-kanban-col="${CSS.escape(String(nextStatus))}"] .js-report-kanban-body`);
        if (card && targetBody) {
            targetBody.querySelector('.js-report-kanban-empty')?.remove();
            targetBody.prepend(card);
            card.dataset.projectStatus = nextStatus;
            const select = card.querySelector('.js-report-kanban-status');
            if (select) select.value = nextStatus;
            const completeBtn = card.querySelector('.js-report-complete-btn');
            if (completeBtn) {
                completeBtn.classList.toggle('d-none', nextStatus === 'completed');
            }
        }

        kanbanBoard.querySelectorAll('.nova-kanban-col').forEach((col) => {
            const body = col.querySelector('.js-report-kanban-body');
            const cards = body ? body.querySelectorAll('.js-report-kanban-card') : [];
            const countBadge = col.querySelector('.js-report-kanban-count');
            if (countBadge) countBadge.textContent = String(cards.length);
            if (body && cards.length === 0 && !body.querySelector('.js-report-kanban-empty')) {
                const empty = document.createElement('div');
                empty.className = 'text-muted fs-9 text-center py-4 js-report-kanban-empty';
                empty.textContent = 'Kosong';
                body.appendChild(empty);
            }
        });
    }

    function syncReportStatsUI(stats) {
        if (!stats || typeof stats !== 'object') return;
        ['total', 'planning', 'running', 'completed', 'cancelled'].forEach((key) => {
            const el = document.querySelector(`[data-report-stat="${key}"]`);
            if (el && stats[key] !== undefined) {
                el.textContent = String(stats[key]);
            }
        });
    }

    async function sendProjectStatusUpdate(projectId, nextStatus, force = false) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 15000);
        try {
            const res = await fetch(`${projectStatusBaseUrl}/${projectId}/status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ status: nextStatus, force }),
                signal: controller.signal,
            });
            const data = await res.json().catch(() => ({}));
            return { ok: res.ok, statusCode: res.status, data };
        } finally {
            clearTimeout(timer);
        }
    }

    async function handleKanbanStatusChange(card, nextStatus) {
        if (!card || !nextStatus || card.dataset.busy === 'true') return;
        const projectId = card.dataset.projectId;
        const prevStatus = card.dataset.projectStatus || 'planning';
        const progress = Math.max(0, minMax(parseInt(card.dataset.projectProgress || '0', 10) || 0, 0, 100));
        const projectName = card.dataset.projectName || 'Project';
        const selectEl = card.querySelector('.js-report-kanban-status');

        if (nextStatus === prevStatus) return;

        let force = false;
        if (nextStatus === 'completed' && progress < 100) {
            const confirmMsg = t('report.confirm_incomplete_desc', { name: projectName, progress })
                || `Progres "${projectName}" masih ${progress}% (di bawah 100%). Yakin tetap melanjutkan penyelesaian ke Kanban Selesai?`;
            const confirmed = await NovaUI.confirm({
                title: t('report.confirm_incomplete_title') || 'Progres Belum 100%',
                description: confirmMsg,
                confirmText: t('report.confirm_incomplete_btn') || 'Ya, Tandai Selesai',
                cancelText: t('common.cancel') || 'Batal',
                variant: 'warning',
            });
            if (!confirmed) {
                if (selectEl) selectEl.value = prevStatus;
                return;
            }
            force = true;
        }

        card.dataset.busy = 'true';
        if (selectEl) selectEl.disabled = true;

        try {
            let result = await sendProjectStatusUpdate(projectId, nextStatus, force);

            if (!result.ok && result.statusCode === 422 && result.data?.requires_confirmation) {
                const serverPct = result.data.progress ?? progress;
                const confirmed = await NovaUI.confirm({
                    title: t('report.confirm_incomplete_title') || 'Progres Belum 100%',
                    description: result.data.message || `Progres masih ${serverPct}% (di bawah 100%). Lanjutkan penyelesaian?`,
                    confirmText: t('report.confirm_incomplete_btn') || 'Ya, Tandai Selesai',
                    cancelText: t('common.cancel') || 'Batal',
                    variant: 'warning',
                });
                if (!confirmed) {
                    if (selectEl) selectEl.value = prevStatus;
                    return;
                }
                result = await sendProjectStatusUpdate(projectId, nextStatus, true);
            }

            if (!result.ok || !result.data?.status) {
                if (selectEl) selectEl.value = prevStatus;
                window.mandalaToast(result.data?.message || t('report.status_update_error') || 'Gagal memperbarui status project.', 'error');
                return;
            }

            syncKanbanBoardUI(projectId, result.data.project_status || nextStatus);
            syncReportStatsUI(result.data.stats);
            projectTable.ajax.reload(null, false);
            window.mandalaToast(result.data.message || 'Status project diperbarui.', 'success');
        } catch (_) {
            if (selectEl) selectEl.value = prevStatus;
            window.mandalaToast(t('report.status_update_error') || 'Gagal memperbarui status project.', 'error');
        } finally {
            card.dataset.busy = 'false';
            if (selectEl) selectEl.disabled = false;
        }
    }

    function minMax(val, min, max) {
        return Math.min(max, Math.max(min, val));
    }

    kanbanBoard?.addEventListener('change', (e) => {
        const selectEl = e.target.closest('.js-report-kanban-status');
        if (!selectEl) return;
        const card = selectEl.closest('.js-report-kanban-card');
        handleKanbanStatusChange(card, selectEl.value);
    });

    kanbanBoard?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-report-complete-btn');
        if (!btn) return;
        const card = btn.closest('.js-report-kanban-card');
        handleKanbanStatusChange(card, 'completed');
    });

    const sendReportForm = document.getElementById('formSendReportToAdmin');
    sendReportForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = sendReportForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await fetch(sendReportForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''),
                },
                body: JSON.stringify({
                    admin_id: document.getElementById('reportTargetAdmin')?.value || 'all',
                    note: document.getElementById('reportSendNote')?.value || '',
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status) {
                sendReportForm.reset();
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSendReportToAdmin')).hide();
                window.mandalaToast(data.message || 'Report berhasil dikirim ke Admin.', 'success');
            } else {
                window.mandalaToast(data.message || 'Gagal mengirim report ke Admin.', 'error');
            }
        } catch (_) {
            window.mandalaToast('Gagal mengirim report ke Admin.', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
};
</script>
