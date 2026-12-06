@extends('layouts.app')

@section('action')
    @if (auth()->user()->role !== 'staff')
        <a href="{{ route('project.create') }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="project.add">Tambah Project</span>
        </a>
    @endif
@endsection

@section('content')
    @php
        $projectFilters = [
            [
                'type' => 'select',
                'id' => 'filterProjectStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'project.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => request('status', ''),
                'options' => [
                    ['value' => 'planning', 'label' => 'Perencanaan', 'i18n' => 'project.status_planning'],
                    ['value' => 'running', 'label' => 'Berjalan', 'i18n' => 'project.status_running'],
                    ['value' => 'completed', 'label' => 'Selesai', 'i18n' => 'project.status_completed'],
                    ['value' => 'cancelled', 'label' => 'Dibatalkan', 'i18n' => 'project.status_cancelled'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterProjectPhase',
                'name' => 'phase',
                'placeholder' => 'Semua Phase',
                'placeholderI18n' => 'project.all_phase',
                'searchPlaceholder' => 'Cari phase...',
                'value' => request('phase', ''),
                'options' => [
                    ['value' => 'pra', 'label' => 'Pra Proyek', 'i18n' => 'project.phase_pra'],
                    ['value' => 'pelaksanaan', 'label' => 'Pelaksanaan', 'i18n' => 'project.phase_pelaksanaan'],
                    ['value' => 'pasca', 'label' => 'Pasca Proyek', 'i18n' => 'project.phase_pasca'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterProjectClient',
                'name' => 'client_id',
                'placeholder' => 'Semua Client',
                'placeholderI18n' => 'project.all_client',
                'searchPlaceholder' => 'Cari client...',
                'value' => (string) request('client_id', ''),
                'options' => $clients->map(fn ($c) => [
                    'value' => (string) $c->id,
                    'label' => $c->client_name,
                ])->values()->all(),
            ],
            [
                'type' => 'date-range',
                'id' => 'filterProjectDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => request('date_range', ''),
            ],
        ];
    @endphp

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="project.title">Daftar Project</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="projectSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari nama, kode, klien, status..."
                search-placeholder-i18n="project.search_placeholder"
                sort-id="projectSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="projectResetBtn"
                :filters="$projectFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableProject">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px" data-i18n="project.col_no">No</th>
                            <th data-i18n="project.col_name">Nama Project</th>
                            <th data-i18n="project.col_client">Client</th>
                            <th data-i18n="project.col_status">Status</th>
                            <th data-i18n="project.col_phase">Phase</th>
                            <th data-i18n="project.col_created_by">Dibuat Oleh</th>
                            <th class="text-end min-w-120px" data-i18n="project.col_action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="tableProject" />
        </div>
    </div>
@endsection

@push('modals')
    {{-- MODAL SHOW PROJECT (READ-ONLY) --}}
    <div class="modal fade" id="modalShowProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-3 fw-bold" data-i18n="project.detail">Detail Project</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body py-6">
                    <div class="nova-detail-stack">
                        {{-- 1. INFORMASI PROJECT --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.info_section">Informasi Project</h6>
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_code">Kode Project</span>
                                        <span class="nova-detail-field__value" id="show_project_code">-</span>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_name">Nama Project</span>
                                        <span class="nova-detail-field__value" id="show_project_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_client">Client</span>
                                        <span class="nova-detail-field__value" id="show_client_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_status">Status</span>
                                        <div><span class="badge badge-light-primary" id="show_status">-</span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_phase">Phase</span>
                                        <div><span class="badge badge-light-dark" id="show_phase">-</span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_priority">Prioritas</span>
                                        <span class="nova-detail-field__value text-capitalize" id="show_priority">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.start_date">Tanggal Mulai</span>
                                        <span class="nova-detail-field__value" id="show_start_date">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.end_date">Tanggal Selesai</span>
                                        <span class="nova-detail-field__value" id="show_end_date">-</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="nova-detail-field">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="nova-detail-field__label" data-i18n="report.col_progress">Progres</span>
                                            <span class="fs-8 fw-bold text-primary" id="show_progress_text">0%</span>
                                        </div>
                                        <div class="progress h-10px mt-1">
                                            <div id="show_progress_bar" class="progress-bar bg-primary" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        {{-- 2. DESKRIPSI --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_description">Deskripsi</h6>
                            <div class="nova-detail-rich" id="show_description">
                                <span class="text-muted">-</span>
                            </div>
                        </section>

                        {{-- 3. DOKUMEN PROJECT --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_documents">Dokumen Project</h6>
                            <div id="show_document_list">
                                <span class="text-muted">-</span>
                            </div>
                        </section>

                        {{-- 4. DAFTAR TUGAS --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_tasks">Daftar Tugas</h6>
                            <div id="show_task_list">
                                <span class="text-muted">-</span>
                            </div>
                        </section>
                    </div>
                </div>

                <div class="modal-footer border-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                    <a href="#" id="showProjectPageLink" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                        <span data-i18n="project.open_workspace">Buka Detail & Kanban</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    <div class="d-none" data-nova-page="project-index"></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['project-index'] = function() {
            const tableEl = document.getElementById('tableProject');
            if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
            tableEl.dataset.novaPageInit = 'true';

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

            let table = $('#tableProject').DataTable({
                bDestroy: true,
                processing: true,
                serverSide: true,
                searching: false,
                order: [],
                language: NovaUI.datatableLanguage('Project tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
                ajax: {
                    url: "{{ route('project.datatable') }}",
                    data: function(d) {
                        d.search_query = state.search;
                        d.status = state.status;
                        d.phase = state.phase;
                        d.client_id = state.client_id;
                        d.date_range = state.date_range;
                        d.sort_dir = state.sort;
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'project_name' },
                    { data: 'client' },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'phase' },
                    { data: 'created_by' },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                drawCallback: function() {
                    if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('tableProject'));
                    $('[data-bs-toggle="tooltip"]').tooltip();
                }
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

            NovaUI.bindSearchInput('#projectSearch', function(val) {
                state.search = val;
                syncAndReload();
            }, 300);

            const sortCtrl = NovaUI.bindSortButton('#projectSortBtn', state.sort, function(nextDir) {
                state.sort = nextDir;
                table.order([]);
                syncAndReload();
            });

            $('#filterProjectStatus').on('change', function() {
                state.status = $(this).val();
                syncAndReload();
            });

            $('#filterProjectPhase').on('change', function() {
                state.phase = $(this).val();
                syncAndReload();
            });

            $('#filterProjectClient').on('change', function() {
                state.client_id = $(this).val();
                syncAndReload();
            });

            $('#filterProjectDateRange').on('change', function() {
                state.date_range = $(this).val();
                syncAndReload();
            });

            $('#projectResetBtn').on('click', function() {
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

            const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

            // DELETE
            $('#tableProject').on('click', '.btn-delete', async function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast(t('project.id_missing'), 'error');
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
                            url: "{{ url('project') }}/" + id,
                            type: 'DELETE',
                            data: { _token: "{{ csrf_token() }}" },
                            headers: { 'Accept': 'application/json' },
                            success: function(res) {
                                NovaUI.reloadDataTableAfterDelete(table);
                                mandalaToast(res.message ?? t('project.deleted_toast'), 'success');
                                resolve(res);
                            },
                            error: function(xhr) {
                                const msg = NovaUI.extractErrorMessage(xhr, t('project.delete_error'));
                                mandalaToast(msg, 'error');
                                const err = new Error(msg);
                                err.handled = true;
                                reject(err);
                            }
                        });
                    })
                });
            });

            // EDIT
            $('#tableProject').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                if (!id) return;
                const editUrl = "{{ url('project') }}/" + id + "/edit";
                if (window.Turbo?.visit) {
                    window.Turbo.visit(editUrl);
                } else {
                    window.location.href = editUrl;
                }
            });

            // SHOW DETAIL
            $('#tableProject').on('click', '.btn-show', function() {
                const id = $(this).data('id');
                const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
                const escapeHtml = (str) => String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

                if (!id) {
                    mandalaToast(t('project.id_missing') || 'ID project tidak ditemukan', 'error');
                    return;
                }

                $.get(`{{ url('project') }}/${id}`)
                    .done(function(res) {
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
                        $('#show_start_date').text(data.start_date ? moment(data.start_date).format('DD MMM YYYY') : '-');
                        $('#show_end_date').text(data.end_date ? moment(data.end_date).format('DD MMM YYYY') : '-');

                        const pct = Math.max(0, Math.min(100, parseInt(data.progress ?? 0, 10) || 0));
                        $('#show_progress_text').text(`${pct}%`);
                        $('#show_progress_bar').css('width', `${pct}%`).attr('aria-valuenow', pct);

                        const descText = String(data.description || '').trim();
                        $('#show_description').html(
                            descText ? escapeHtml(descText).replace(/\r?\n/g, '<br>') : '<span class="text-muted">-</span>'
                        );

                        const showUrl = `{{ url('project') }}/${data.id}`;
                        $('#showProjectPageLink').attr('href', showUrl);

                        const docList = document.getElementById('show_document_list');
                        if (data.documents && data.documents.length > 0) {
                            docList.innerHTML = `<div class="d-flex flex-column gap-2">${data.documents.map((doc) => {
                                const docDesc = String(doc.description || '').trim();
                                return `
                                    <div>
                                        <a href="{{ url('project/document/download') }}/${doc.id}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="nova-detail-file-link">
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
                                const formattedDeadline = task.deadline ? moment(task.deadline).format('DD MMM YYYY') : '-';
                                const picName = task.user ? task.user.name : '-';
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

                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowProject')).show();
                    })
                    .fail(function() {
                        mandalaToast(t('project.load_error') || 'Gagal mengambil detail project', 'error');
                    });
            });
            $('#tableProject').on('focus', '.update-task-status', function() {
                $(this).data('prev', $(this).val());
            });

            $('#tableProject').on('change', '.update-task-status', async function() {
                let selectEl = $(this);
                let taskId = selectEl.data('id');
                let statusValue = selectEl.val();
                let prevValue = selectEl.data('prev') ?? '';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";

                const sendUpdate = () => new Promise((resolve, reject) => {
                    $.ajax({
                        url: "{{ url('project-task') }}/" + taskId,
                        type: 'PUT',
                        data: {
                            _token: csrfToken,
                            status: statusValue
                        },
                        headers: { 'Accept': 'application/json' },
                        success: function(res) {
                            selectEl.data('prev', statusValue);
                            mandalaToast(res.message ?? t('project.task_status_updated'), 'success');
                            updateProjectProgress(taskId).always(function() {
                                table.ajax.reload(null, false);
                            });
                            resolve(res);
                        },
                        error: function(xhr) {
                            selectEl.val(prevValue);
                            const msg = NovaUI.extractErrorMessage(xhr, t('project.task_status_error'));
                            mandalaToast(msg, 'error');
                            const err = new Error(msg);
                            err.handled = true;
                            reject(err);
                        }
                    });
                });

                if (statusValue === 'completed') {
                    const ok = await NovaUI.confirm({
                        title: t('project.complete_task_title'),
                        description: t('project.complete_task_desc'),
                        confirmText: t('project.complete_task_confirm'),
                        cancelText: t('common.cancel'),
                        variant: 'warning',
                        onConfirm: sendUpdate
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

            function updateProjectProgress(taskId) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";
                return $.ajax({
                    url: "{{ url('project-progress') }}/" + taskId,
                    type: 'PUT',
                    data: { _token: csrfToken },
                    error: function() {
                        mandalaToast(t('project.progress_sync_error'), 'error');
                    }
                });
            }

            @if ($errors->any())
                NovaUI.alert({
                    title: t('common.validation_error_title'),
                    description: t('common.validation_error_desc'),
                    variant: 'danger'
                });
            @endif
        };
    </script>
@endpush
