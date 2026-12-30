<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-index'] = function (pageEl) {
    const tableEl = document.getElementById('tableProject');
    if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
    tableEl.dataset.novaPageInit = 'true';

    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const datatableUrl = config.datatableUrl || '/project/datatable';
    const baseUrl = config.baseUrl || '/project';
    const documentDownloadBaseUrl = config.documentDownloadBaseUrl || '/project/document/download';
    const taskBaseUrl = config.taskBaseUrl || '/project-task';
    const progressBaseUrl = config.progressBaseUrl || '/project-progress';
    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

    const state = {
        search: NovaUI.queryParams.get('search', $('#projectSearch').val() || ''),
        status: NovaUI.queryParams.get('status', $('#filterProjectStatus').val() || ''),
        phase: NovaUI.queryParams.get('phase', $('#filterProjectPhase').val() || ''),
        client_id: NovaUI.queryParams.get('client_id', $('#filterProjectClient').val() || ''),
        date_range: NovaUI.queryParams.get('date_range', $('#filterProjectDateRange').val() || ''),
        sort: NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
    };

    $('#projectSearch').val(state.search);
    $('#filterProjectStatus').val(state.status).trigger('change');
    $('#filterProjectPhase').val(state.phase).trigger('change');
    $('#filterProjectClient').val(state.client_id).trigger('change');
    if (state.date_range) {
        $('#filterProjectDateRange').val(state.date_range);
        NovaUI.initDatePicker(document.getElementById('filterProjectDateRange'));
    }

    const table = $('#tableProject').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        searching: false,
        order: [],
        language: NovaUI.datatableLanguage('Project tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
        ajax: {
            url: datatableUrl,
            data: (d) => {
                d.search_query = state.search;
                d.status = state.status;
                d.phase = state.phase;
                d.client_id = state.client_id;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
            error: (xhr) => {
                if (xhr && xhr.status === 401) return;
                const toastMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed'));
                const detailMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed_desc'));
                NovaUI.renderDataTableError(tableEl, {
                    message: detailMsg,
                    onRetry: () => $('#tableProject').DataTable().ajax.reload(),
                });
                window.mandalaToast(toastMsg, 'error');
            },
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'project_name' },
            { data: 'client' },
            { data: 'status', orderable: false, searchable: false },
            { data: 'phase' },
            { data: 'created_by' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('tableProject'));
            $('[data-bs-toggle="tooltip"]').tooltip();
        },
    });

    function syncAndReload() {
        NovaUI.queryParams.set({
            search: state.search,
            status: state.status,
            phase: state.phase,
            client_id: state.client_id,
            date_range: state.date_range,
            sort: state.sort === 'asc' ? '' : state.sort,
        });
        table.ajax.reload();
    }

    NovaUI.bindSearchInput('#projectSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = NovaUI.bindSortButton('#projectSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        table.order([]);
        syncAndReload();
    });

    $('#filterProjectStatus').on('change', function () {
        state.status = $(this).val();
        syncAndReload();
    });

    $('#filterProjectPhase').on('change', function () {
        state.phase = $(this).val();
        syncAndReload();
    });

    $('#filterProjectClient').on('change', function () {
        state.client_id = $(this).val();
        syncAndReload();
    });

    $('#filterProjectDateRange').on('change', function () {
        state.date_range = $(this).val();
        syncAndReload();
    });

    $('#projectResetBtn').on('click', () => {
        state.search = '';
        state.status = '';
        state.phase = '';
        state.client_id = '';
        state.date_range = '';
        state.sort = 'asc';

        $('#projectSearch').val('');
        document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#filterProjectStatus').val('').trigger('change');
        $('#filterProjectPhase').val('').trigger('change');
        $('#filterProjectClient').val('').trigger('change');

        const dateEl = document.getElementById('filterProjectDateRange');
        if (dateEl) {
            dateEl.value = '';
            NovaUI.initDatePicker(dateEl);
        }

        sortCtrl?.setDir('asc');
        table.order([]);
        NovaUI.queryParams.clear(['search', 'status', 'phase', 'client_id', 'date_range', 'sort']);
        table.ajax.reload();
    });

    $('#tableProject').on('click', '.btn-delete', async function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast(t('project.id_missing'), 'error');
            return;
        }

        await NovaUI.confirm({
            title: t('project.delete_title'),
            description: t('project.delete_desc'),
            confirmText: t('project.delete_confirm'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                $.ajax({
                    url: `${baseUrl}/${id}`,
                    type: 'DELETE',
                    data: { _token: (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '') },
                    headers: { Accept: 'application/json' },
                    success: (res) => {
                        NovaUI.reloadDataTableAfterDelete(table);
                        window.mandalaToast(res.message ?? t('project.deleted_toast'), 'success');
                        resolve(res);
                    },
                    error: (xhr) => {
                        const msg = NovaUI.extractErrorMessage(xhr, t('project.delete_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    },
                });
            }),
        });
    });

    $('#tableProject').on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        if (!id) return;
        const editUrl = `${baseUrl}/${id}/edit`;
        if (window.Turbo?.visit) {
            window.Turbo.visit(editUrl);
        } else {
            window.location.href = editUrl;
        }
    });

    $('#tableProject').on('click', '.btn-show', function () {
        const id = $(this).data('id');
        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        if (!id) {
            window.mandalaToast(t('project.id_missing') || 'ID project tidak ditemukan', 'error');
            return;
        }

        $.get(`${baseUrl}/${id}`)
            .done((res) => {
                const data = res.project || {};
                const tasks = res.tasks || [];

                const statusMap = {
                    planning: { label: t('project.status_planning') || 'Perencanaan', cls: 'badge-light-primary' },
                    running: { label: t('project.status_running') || 'Berjalan', cls: 'badge-light-info' },
                    completed: { label: t('project.status_completed') || 'Selesai', cls: 'badge-light-success' },
                    cancelled: { label: t('project.status_cancelled') || 'Dibatalkan', cls: 'badge-light-danger' },
                };
                const phaseMap = {
                    pra: t('project.phase_pra') || 'Pra Proyek',
                    pelaksanaan: t('project.phase_pelaksanaan') || 'Pelaksanaan',
                    pasca: t('project.phase_pasca') || 'Pasca Proyek',
                };
                const statusMeta = statusMap[data.status] || { label: data.status || '-', cls: 'badge-light' };

                $('#show_project_code').text(data.project_code || '-');
                $('#show_project_name').text(data.project_name || '-');
                $('#show_client_name').text(data.client?.client_name ?? '-');
                $('#show_status').attr('class', `badge ${statusMeta.cls}`).text(statusMeta.label);
                $('#show_phase').text(phaseMap[data.phase] || data.phase || '-');
                $('#show_priority').text(data.priority || 'medium');
                $('#show_start_date').text(data.start_date ? window.moment(data.start_date).format('DD MMM YYYY') : '-');
                $('#show_end_date').text(data.end_date ? window.moment(data.end_date).format('DD MMM YYYY') : '-');

                const pct = Math.max(0, Math.min(100, parseInt(data.progress ?? 0, 10) || 0));
                $('#show_progress_text').text(`${pct}%`);
                $('#show_progress_bar').css('width', `${pct}%`).attr('aria-valuenow', pct);

                const descText = String(data.description || '').trim();
                $('#show_description').html(
                    descText ? escapeHtml(descText).replace(/\r?\n/g, '<br>') : '<span class="text-muted">-</span>'
                );

                $('#showProjectPageLink').attr('href', `${baseUrl}/${data.id}`);

                const docList = document.getElementById('show_document_list');
                if (data.documents && data.documents.length > 0) {
                    docList.innerHTML = `<div class="d-flex flex-column gap-2">${data.documents.map((doc) => {
                        const docDesc = String(doc.description || '').trim();
                        return `
                            <div>
                                <a href="${documentDownloadBaseUrl}/${doc.id}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="nova-detail-file-link">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    <span class="text-truncate flex-grow-1">${escapeHtml(doc.name || 'Dokumen')}</span>
                                    <span class="badge badge-light">${escapeHtml(t('mom.open_download') || 'Unduh')}</span>
                                </a>
                                ${docDesc ? `<div class="nova-detail-file-meta px-1">${escapeHtml(docDesc)}</div>` : ''}
                            </div>
                        `;
                    }).join('')}</div>`;
                } else {
                    docList.innerHTML = `<span class="text-muted">${escapeHtml(t('project.no_documents') || 'Tidak ada dokumen')}</span>`;
                }

                const taskList = document.getElementById('show_task_list');
                if (tasks && tasks.length > 0) {
                    taskList.innerHTML = `<ul class="nova-detail-task-list">${tasks.map((task) => {
                        const taskMeta = statusMap[task.status] || { label: task.status || '-', cls: 'badge-light' };
                        const formattedDeadline = task.deadline ? window.moment(task.deadline).format('DD MMM YYYY') : '-';
                        const picName = Array.isArray(task.assignees) && task.assignees.length > 0
                            ? task.assignees.map((u) => u.name).join(', ')
                            : (task.user ? task.user.name : '-');
                        const updaterName = task.updater ? ` • Update: ${task.updater.name}` : '';
                        const noteHtml = task.note ? `<div class="fs-8 text-muted w-100">${escapeHtml(task.note)}</div>` : '';
                        return `
                            <li class="nova-detail-task-item">
                                <div class="nova-detail-task-item__main">
                                    <span class="badge ${taskMeta.cls}">${escapeHtml(taskMeta.label)}</span>
                                    <span class="fw-semibold">${escapeHtml(task.nama || '-')}</span>
                                    <span class="badge badge-light-primary">${escapeHtml(picName)}</span>
                                    ${noteHtml}
                                </div>
                                <div class="nova-detail-task-item__meta">${escapeHtml(formattedDeadline)}${escapeHtml(updaterName)}</div>
                            </li>
                        `;
                    }).join('')}</ul>`;
                } else {
                    taskList.innerHTML = `<span class="text-muted">${escapeHtml(t('project.no_tasks') || 'Tidak ada tugas')}</span>`;
                }

                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowProject')).show();
            })
            .fail(() => {
                window.mandalaToast(t('project.load_error') || 'Gagal mengambil detail project', 'error');
            });
    });

    $('#tableProject').on('focus', '.update-task-status', function () {
        $(this).data('prev', $(this).val());
    });

    function updateProjectProgress(taskId) {
        return $.ajax({
            url: `${progressBaseUrl}/${taskId}`,
            type: 'PUT',
            data: { _token: (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '') },
            error: () => {
                window.mandalaToast(t('project.progress_sync_error'), 'error');
            },
        });
    }

    $('#tableProject').on('change', '.update-task-status', async function () {
        const selectEl = $(this);
        const taskId = selectEl.data('id');
        const statusValue = selectEl.val();
        const prevValue = selectEl.data('prev') ?? '';
        const csrfToken = (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

        const sendUpdate = () => new Promise((resolve, reject) => {
            $.ajax({
                url: `${taskBaseUrl}/${taskId}`,
                type: 'PUT',
                data: {
                    _token: csrfToken,
                    status: statusValue,
                },
                headers: { Accept: 'application/json' },
                success: (res) => {
                    selectEl.data('prev', statusValue);
                    window.mandalaToast(res.message ?? t('project.task_status_updated'), 'success');
                    updateProjectProgress(taskId).always(() => {
                        table.ajax.reload(null, false);
                    });
                    resolve(res);
                },
                error: (xhr) => {
                    selectEl.val(prevValue);
                    const msg = NovaUI.extractErrorMessage(xhr, t('project.task_status_error'));
                    window.mandalaToast(msg, 'error');
                    const err = new Error(msg);
                    err.handled = true;
                    reject(err);
                },
            });
        });

        if (statusValue === 'completed') {
            const ok = await NovaUI.confirm({
                title: t('project.complete_task_title'),
                description: t('project.complete_task_desc'),
                confirmText: t('project.complete_task_confirm'),
                cancelText: t('common.cancel'),
                variant: 'warning',
                onConfirm: sendUpdate,
            });
            if (!ok) {
                selectEl.val(prevValue);
            }
            return;
        }

        try {
            await sendUpdate();
        } catch (_) {}
    });

    if (config.hasErrors) {
        NovaUI.alert({
            title: t('common.validation_error_title'),
            description: t('common.validation_error_desc'),
            variant: 'danger',
        });
    }
};
</script>
