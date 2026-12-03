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
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="project.detail">Detail Project</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body">
                    <div class="row h-100">
                        <div class="col-lg-7 border-end">
                            <div class="pe-5" style="max-height: 600px; overflow-y: auto; overflow-x: hidden;">
                                <div class="row g-5">
                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_project_code" data-i18n="project.field_code">Kode Project</label>
                                        <input id="show_project_code" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_project_name" data-i18n="project.field_name">Nama Project</label>
                                        <input id="show_project_name" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_client_name" data-i18n="project.field_client">Client</label>
                                        <input id="show_client_name" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_status" data-i18n="project.field_status">Status</label>
                                        <input id="show_status" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_phase" data-i18n="project.field_phase">Phase</label>
                                        <input id="show_phase" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold" for="show_priority" data-i18n="project.field_priority">Prioritas</label>
                                        <input id="show_priority" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="fw-semibold" for="show_description" data-i18n="project.field_description">Deskripsi</label>
                                        <textarea id="show_description" rows="5" class="form-control form-control-solid view-field" readonly></textarea>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="fw-semibold" data-i18n="project.field_documents">Dokumen Project</label>
                                        <div class="my-3" id="show_document_list"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5 ps-lg-5">
                            <label class="fw-bold fs-5 mb-5 d-block" data-i18n="project.field_tasks">Daftar Tugas</label>
                            <div class="pe-3" style="max-height: 555px; overflow-y: auto;">
                                <div class="accordion" id="accordionPanelsStayOpenExample">
                                    <div class="accordion-item">
                                        <div id="show_task_list" class="gap-5"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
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
                let id = $(this).data('id');

                if (!id) {
                    mandalaToast('ID project tidak ditemukan', 'error');
                    return;
                }

                $.get(`{{ url('project') }}/${id}`)
                    .done(function(res) {
                        let data = res.project;
                        let tasks = res.tasks;

                        const statusMap = {
                            planning: 'Perencanaan',
                            running: 'Berjalan',
                            completed: 'Selesai',
                            cancelled: 'Dibatalkan'
                        };

                        $('#show_project_code').val(data.project_code);
                        $('#show_project_name').val(data.project_name);
                        $('#show_client_name').val(data.client?.client_name ?? '-');
                        $('#show_status').val(statusMap[data.status] ?? data.status);
                        $('#show_phase').val(data.phase);
                        $('#show_priority').val(data.priority);
                        $('#show_description').val(data.description ?? '-');
                        $('#show_document_list').empty();

                        if (data.documents && data.documents.length > 0) {
                            data.documents.forEach(function(doc) {
                                $('#show_document_list').append(`
                                    <div class="d-flex flex-column mb-3">
                                        <div class="d-flex align-items-center mb-2 gap-2">
                                            <a href="{{ url('project/document/download') }}/${doc.id}" target="_blank" data-turbo="false" class="fw-bold d-inline-flex align-items-center gap-2">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                <span>${doc.name}</span>
                                            </a>
                                        </div>
                                        <textarea rows="3" class="form-control form-control-solid view-field" readonly>${doc.description ?? '-'}</textarea>
                                    </div>
                                `);
                            });
                        } else {
                            $('#show_document_list').append(
                                '<div class="text-muted text-center py-3 view-text">' + (window.NovaI18n ? window.NovaI18n.t('project.no_documents') : 'Tidak ada dokumen') + '</div>'
                            );
                        }

                        $('#show_task_list').empty();

                        if (tasks && tasks.length > 0) {
                            tasks.forEach(function(task, index) {
                                let collapseId = 'collapse-task-' + index;
                                let color = 'primary';
                                if (task.status === 'completed') color = 'success';
                                else if (task.status === 'running') color = 'warning';
                                else if (task.status === 'planning') color = 'info';
                                else if (task.status === 'cancelled' || task.status === 'canceled') color = 'danger';

                                const formattedDeadline = task.deadline ? moment(task.deadline).format('DD MMMM YYYY') : '-';

                                $('#show_task_list').append(`
                                    <div class="accordion accordion-icon-toggle mb-3">
                                        <div class="accordion-item">
                                            <h2 class="accordion-header" id="${collapseId}_header">
                                                <button class="accordion-button fs-6 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}">
                                                    <div class="d-flex justify-content-between w-100 me-3">
                                                        <span class="fw-bold">${task.nama ?? 'No Name'}</span>
                                                        <span class="badge badge-light-${color}">${formattedDeadline}</span>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="${collapseId}" class="accordion-collapse collapse" aria-labelledby="${collapseId}_header">
                                                <div class="accordion-body text-gray-600 view-text">
                                                    <div class="fw-semibold mb-2">
                                                        Ditugaskan ke: <span class="badge badge-light-primary">${task.user ? task.user.name : '-'}</span>
                                                    </div>
                                                    <div class="fw-semibold mb-2">Notes:</div>
                                                    <div class="mb-4">${task.note ?? '<i class="text-muted">No description available</i>'}</div>
                                                    <div class="fw-semibold mb-4 text-${color}">
                                                        <strong>Status saat ini : </strong>${task.status}
                                                    </div>
                                                    <div class="fw-semibold mb-3 text-muted">
                                                        <small>Terakhir diupdate oleh: ${task.updater ? task.updater.name : '-'}</small>
                                                    </div>
                                                    <div>
                                                        <label class="form-label fw-semibold fs-7">Status Task</label>
                                                        <input type="text" class="form-control form-control-solid view-field text-capitalize" value="${task.status ?? '-'}" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `);
                            });
                        } else {
                            $('#show_task_list').html(`
                                <div class="text-center text-muted p-5 view-text">
                                    <p class="fs-6 fw-semibold mb-0">${window.NovaI18n ? window.NovaI18n.t('project.no_tasks') : 'Tidak ada tugas'}</p>
                                </div>
                            `);
                        }

                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowProject')).show();
                    })
                    .fail(function() {
                        mandalaToast(t('project.load_error'), 'error');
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
