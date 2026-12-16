<<<<<<<< HEAD:resources/views/pages/client/scripts/script.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['client-index'] = function (pageEl) {
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';

export function initClientPage(pageEl) {
>>>>>>>> origin/main:resources/js/pages/client/index.js
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }
    const tableEl = document.getElementById('clientTable');
    if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
    tableEl.dataset.novaPageInit = 'true';

    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const datatableUrl = config.datatableUrl || '/client/datatable';
    const baseUrl = config.baseUrl || '/client';
    const projectBaseUrl = config.projectBaseUrl || '/project';
    const $ = window.jQuery;

    const state = {
        search: NovaUI.queryParams.get('search', $('#clientSearch').val() || ''),
        client_type: NovaUI.queryParams.get('client_type', $('#filterClientType').val() || ''),
        status: NovaUI.queryParams.get('status', $('#filterClientStatus').val() || ''),
        date_range: NovaUI.queryParams.get('date_range', $('#filterClientDateRange').val() || ''),
        sort: NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
    };

    $('#clientSearch').val(state.search);
    $('#filterClientType').val(state.client_type).trigger('change');
    $('#filterClientStatus').val(state.status).trigger('change');
    if (state.date_range) {
        $('#filterClientDateRange').val(state.date_range);
        NovaUI.initDatePicker(document.getElementById('filterClientDateRange'));
    }

    const table = $('#clientTable').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        order: [],
        language: NovaUI.datatableLanguage('Client tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
        ajax: {
            url: datatableUrl,
            type: 'GET',
            data: (d) => {
                d.search_query = state.search;
                d.client_type = state.client_type;
                d.status = state.status;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'client_code' },
            { data: 'client_name' },
            { data: 'pic_name', defaultContent: '-' },
            { data: 'email', defaultContent: '-' },
            { data: 'phone', defaultContent: '-' },
            { data: 'address', defaultContent: '-' },
            { data: 'status', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('clientTable'));
            $('[data-bs-toggle="tooltip"]').tooltip();
        },
    });

    function syncAndReload() {
        NovaUI.queryParams.set({
            search: state.search,
            client_type: state.client_type,
            status: state.status,
            date_range: state.date_range,
            sort: state.sort === 'asc' ? '' : state.sort,
        });
        table.ajax.reload();
    }

    NovaUI.bindSearchInput('#clientSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = NovaUI.bindSortButton('#clientSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        table.order([]);
        syncAndReload();
    });

    $('#filterClientType').on('change', function () {
        state.client_type = $(this).val();
        syncAndReload();
    });

    $('#filterClientStatus').on('change', function () {
        state.status = $(this).val();
        syncAndReload();
    });

    $('#filterClientDateRange').on('change', function () {
        state.date_range = $(this).val();
        syncAndReload();
    });

    $('#clientResetBtn').on('click', () => {
        state.search = '';
        state.client_type = '';
        state.status = '';
        state.date_range = '';
        state.sort = 'asc';

        $('#clientSearch').val('');
        document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#filterClientType').val('').trigger('change');
        $('#filterClientStatus').val('').trigger('change');

        const dateEl = document.getElementById('filterClientDateRange');
        if (dateEl) {
            dateEl.value = '';
            NovaUI.initDatePicker(dateEl);
        }

        sortCtrl?.setDir('asc');
        table.order([]);
        NovaUI.queryParams.clear(['search', 'client_type', 'status', 'date_range', 'sort']);
        table.ajax.reload();
    });

    const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderClientProjects(projects) {
        const listEl = document.getElementById('show_client_projects_list');
        const extraEl = document.getElementById('show_client_projects_extra');
        const countEl = document.getElementById('show_client_projects_count');
        const toggleBtn = document.getElementById('show_client_projects_toggle');
        const toggleLabel = document.getElementById('show_client_projects_toggle_label');
        const dropdownWrap = document.getElementById('show_client_projects_dropdown_wrap');
        const selectEl = document.getElementById('show_client_projects_select');
        if (!listEl || !extraEl) return;

        const items = Array.isArray(projects) ? projects : [];
        if (countEl) countEl.textContent = String(items.length);

        const statusMap = {
            planning: { label: t('project.status_planning') || 'Perencanaan', cls: 'badge-light-primary' },
            running: { label: t('project.status_running') || 'Berjalan', cls: 'badge-light-info' },
            completed: { label: t('project.status_completed') || 'Selesai', cls: 'badge-light-success' },
            cancelled: { label: t('project.status_cancelled') || 'Dibatalkan', cls: 'badge-light-danger' },
        };

        const renderRows = (rows) => `<ul class="nova-detail-task-list">${rows.map((proj) => {
            const meta = statusMap[proj.status] || { label: proj.status || '-', cls: 'badge-light' };
            const pct = Math.max(0, Math.min(100, parseInt(proj.progress ?? 0, 10) || 0));
            return `
                <li class="nova-detail-task-item">
                    <a href="${projectBaseUrl}/${proj.id}" class="nova-detail-task-item__main text-decoration-none text-reset flex-grow-1">
                        <span class="badge ${meta.cls}">${escapeHtml(meta.label)}</span>
                        <span class="fw-semibold">${escapeHtml(proj.project_name || '-')}</span>
                        <span class="fs-8 text-muted">(${escapeHtml(proj.project_code || '-')})</span>
                    </a>
                    <div class="nova-detail-task-item__meta">${pct}%</div>
                </li>
            `;
        }).join('')}</ul>`;

        extraEl.classList.add('d-none');
        extraEl.innerHTML = '';

        if (items.length === 0) {
            listEl.innerHTML = `<span class="text-muted">${escapeHtml(t('client.no_projects') || 'Belum ada project untuk client ini.')}</span>`;
            toggleBtn?.classList.add('d-none');
            dropdownWrap?.classList.add('d-none');
            return;
        }

        const previewCount = 3;
        const previewItems = items.slice(0, previewCount);
        const remainingItems = items.slice(previewCount);

        listEl.innerHTML = renderRows(previewItems);

        if (remainingItems.length > 0) {
            extraEl.innerHTML = renderRows(remainingItems);
            if (toggleBtn && toggleLabel) {
                toggleBtn.classList.remove('d-none');
                toggleBtn.setAttribute('aria-expanded', 'false');
                toggleLabel.textContent = `${t('client.show_all_projects') || 'Lihat Semua'} (${items.length})`;
                toggleBtn.onclick = () => {
                    const expanded = !extraEl.classList.contains('d-none');
                    extraEl.classList.toggle('d-none', expanded);
                    toggleBtn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    toggleLabel.textContent = expanded
                        ? `${t('client.show_all_projects') || 'Lihat Semua'} (${items.length})`
                        : (t('client.collapse_projects') || 'Ciutkan');
                };
            }

            if (dropdownWrap && selectEl) {
                dropdownWrap.classList.remove('d-none');
                selectEl.innerHTML = `<option value="">${escapeHtml(t('client.select_project_jump') || '-- Pilih / Cari Project --')}</option>`
                    + items.map((proj) => {
                        const pct = Math.max(0, Math.min(100, parseInt(proj.progress ?? 0, 10) || 0));
                        return `<option value="${proj.id}">${escapeHtml(proj.project_code || '')} — ${escapeHtml(proj.project_name || '')} (${pct}%)</option>`;
                    }).join('');
                selectEl.value = '';
                selectEl.setAttribute('data-nova-select', '');
                selectEl.setAttribute('data-search-placeholder', t('client.search_project') || 'Cari project...');
                window.NovaUI.initSearchableSelect(selectEl);
                selectEl.onchange = () => {
                    const targetId = selectEl.value;
                    if (!targetId) return;
                    const targetUrl = `${projectBaseUrl}/${targetId}`;
                    window.NovaUI.closeModalSafely('#modalShowClient');
                    if (window.Turbo?.visit) {
                        window.Turbo.visit(targetUrl);
                    } else {
                        window.location.href = targetUrl;
                    }
                };
            }
        } else {
            toggleBtn?.classList.add('d-none');
            dropdownWrap?.classList.add('d-none');
        }
    }

    const addGuard = NovaUI.initDirtyFormGuard('#formAddClient', {
        modalSelector: '#modalAddClient',
        confirmSave: true,
        saveTitleKey: 'client.save_title',
        saveDescriptionKey: 'client.save_desc',
        saveConfirmTextKey: 'common.confirm_save',
        onConfirmedSubmit: (form) => {
            NovaUI.clearServerValidationErrors(form);
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: $(form).attr('action'),
                    method: 'POST',
                    data: $(form).serialize(),
                    headers: { Accept: 'application/json' },
                })
                    .done((res) => {
                        form.reset();
                        $(form).find('select').val('').trigger('change');
                        NovaUI.clearServerValidationErrors(form);
                        NovaUI.closeModalSafely('#modalAddClient', addGuard);
                        table.ajax.reload(null, false);
                        window.mandalaToast(res.message ?? t('client.saved_toast'), 'success');
                        resolve(res);
                    })
                    .fail((xhr) => {
                        NovaUI.applyServerValidationErrors(form, xhr);
                        const msg = NovaUI.extractErrorMessage(xhr, t('client.save_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
            });
        },
    });

    document.getElementById('modalAddClient')?.addEventListener('show.bs.modal', () => {
        NovaUI.clearServerValidationErrors(document.getElementById('formAddClient'));
    });

    const editGuard = NovaUI.initDirtyFormGuard('#formEditClient', {
        modalSelector: '#modalEditClient',
        confirmSave: true,
        saveTitleKey: 'client.update_title',
        saveDescriptionKey: 'client.update_desc',
        saveConfirmTextKey: 'common.confirm_update',
        onConfirmedSubmit: (form) => {
            NovaUI.clearServerValidationErrors(form);
            return new Promise((resolve, reject) => {
                const id = $('#edit_id').val();
                if (!id) {
                    const err = new Error(t('client.id_missing'));
                    window.mandalaToast(err.message, 'error');
                    err.handled = true;
                    reject(err);
                    return;
                }

                $.ajax({
                    url: `${baseUrl}/${id}`,
                    method: 'PUT',
                    data: $(form).serialize(),
                    headers: { Accept: 'application/json' },
                })
                    .done((res) => {
                        NovaUI.clearServerValidationErrors(form);
                        NovaUI.closeModalSafely('#modalEditClient', editGuard);
                        table.ajax.reload(null, false);
                        window.mandalaToast(res.message ?? t('client.updated_toast'), 'success');
                        resolve(res);
                    })
                    .fail((xhr) => {
                        NovaUI.applyServerValidationErrors(form, xhr);
                        const msg = NovaUI.extractErrorMessage(xhr, t('client.update_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
            });
        },
    });

    $('#clientTable').on('click', '.btn-show', function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast(t('client.id_missing'), 'error');
            return;
        }

        $.get(`${baseUrl}/${id}`)
            .done((res) => {
                const data = res.data || {};
                const isActive = (data.status || 'active') === 'active';
                $('#show_id').val(data.id);
                $('#show_client_code').text(data.client_code || '-');
                $('#show_client_name').text(data.client_name || '-');
                $('#show_client_type').text(data.client_type || '-');
                $('#show_pic_name').text(data.pic_name || '-');
                $('#show_email').text(data.email || '-');
                $('#show_phone').text(data.phone || '-');
                $('#show_status')
                    .attr('class', `badge text-capitalize ${isActive ? 'badge-light-success' : 'badge-light-danger'}`)
                    .text(data.status || 'active');
                $('#show_address').text(data.address || '-');
                renderClientProjects(data.projects || []);

                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowClient')).show();
            })
            .fail(() => {
                window.mandalaToast(t('client.load_error'), 'error');
            });
    });

    $('#clientTable').on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast(t('client.id_missing'), 'error');
            return;
        }

        $.get(`${baseUrl}/${id}/edit`)
            .done((res) => {
                const data = res.data;
                NovaUI.clearServerValidationErrors(document.getElementById('formEditClient'));

                $('#edit_id').val(data.id);
                $('#edit_client_name').val(data.client_name);
                $('#edit_client_type').val(data.client_type || '').trigger('change');
                $('#edit_pic_name').val(data.pic_name);
                $('#edit_email').val(data.email);
                $('#edit_phone').val(data.phone);
                $('#edit_address').val(data.address);
                $('#edit_status').val(data.status || 'active').trigger('change');

                editGuard?.resetDirty();
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditClient')).show();
            })
            .fail(() => {
                window.mandalaToast(t('client.load_error'), 'error');
            });
    });

    $('#clientTable').on('click', '.btn-delete', async function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast(t('client.id_missing'), 'error');
            return;
        }

        await NovaUI.confirm({
            title: t('client.delete_title'),
            description: t('client.delete_desc'),
            confirmText: t('common.confirm_delete'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                $.ajax({
                    url: `${baseUrl}/${id}`,
                    method: 'DELETE',
                    timeout: 10000,
                    data: { _token: csrfToken },
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .done((res) => {
                        NovaUI.reloadDataTableAfterDelete(table);
                        window.mandalaToast(res.message ?? t('client.deleted_toast'), 'success');
                        resolve(res);
                    })
                    .fail((xhr) => {
                        const msg = NovaUI.extractErrorMessage(xhr, t('client.delete_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
            }),
        });
    });
};

</script>