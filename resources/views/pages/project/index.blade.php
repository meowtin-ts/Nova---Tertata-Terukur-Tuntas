@extends('layouts.app')

@section('action')
    @if (auth()->user()->role !== 'staff')
        <a href="{{ route('project.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
            <i class="ki-duotone ki-plus fs-4 me-1"></i>
            Add Project
        </a>
    @endif
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">List Project</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="projectSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari nama, kode, klien, status..."
                sort-id="projectSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="projectResetBtn"
            >
                <x-slot:filters>
                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterProjectStatus"
                            placeholder="Semua Status"
                            search-placeholder="Cari status..."
                            size="sm"
                        >
                            <option value="">Semua Status</option>
                            <option value="planning" @selected(request('status') === 'planning')>Perencanaan</option>
                            <option value="running" @selected(request('status') === 'running')>Berjalan</option>
                            <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterProjectPhase"
                            placeholder="Semua Phase"
                            search-placeholder="Cari phase..."
                            size="sm"
                        >
                            <option value="">Semua Phase</option>
                            <option value="pra" @selected(request('phase') === 'pra')>Pra Proyek</option>
                            <option value="pelaksanaan" @selected(request('phase') === 'pelaksanaan')>Pelaksanaan</option>
                            <option value="pasca" @selected(request('phase') === 'pasca')>Pasca Proyek</option>
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterProjectClient"
                            placeholder="Semua Client"
                            search-placeholder="Cari client..."
                            size="sm"
                        >
                            <option value="">Semua Client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected((string) request('client_id') === (string) $client->id)>
                                    {{ $client->client_name }}
                                </option>
                            @endforeach
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.date-picker
                            id="filterProjectDateRange"
                            mode="range"
                            size="sm"
                            :value="request('date_range', '')"
                            placeholder="Rentang tanggal..."
                        />
                    </div>
                </x-slot:filters>
            </x-ui.filter-bar>

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableProject">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px">No</th>
                            <th>Project Name</th>
                            <th>Client</th>
                            <th>Status</th>
                            <th>Phase</th>
                            <th>Created By</th>
                            <th class="text-end min-w-100px">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL SHOW PROJECT (READ-ONLY) --}}
    <div class="modal fade" id="modalShowProject" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Detail Project</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>

                <div class="modal-body">
                    <div class="row h-100">

                        <div class="col-lg-7 border-end">
                            <div class="pe-5" style="max-height: 600px; overflow-y: auto; overflow-x: hidden;">
                                <div class="row g-5">
                                    <div class="col-md-6">
                                        <label class="fw-semibold">Project Code</label>
                                        <input id="show_project_code" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold">Project Name</label>
                                        <input id="show_project_name" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold">Client</label>
                                        <input id="show_client_name" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold">Status</label>
                                        <input id="show_status" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold">Phase</label>
                                        <input id="show_phase" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="fw-semibold">Priority</label>
                                        <input id="show_priority" class="form-control form-control-solid view-field" readonly>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="fw-semibold">Description</label>
                                        <textarea id="show_description" rows="5" class="form-control form-control-solid view-field" readonly></textarea>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="fw-semibold">Project Documents</label>
                                        <div class="my-3" id="show_document_list"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5 ps-lg-5">
                            <label class="fw-bold fs-5 mb-5 d-block">Project Tasks</label>
                            <div class="pe-3" style="max-height: 555px; overflow-y: auto;">
                                <div class="accordion" id="accordionPanelsStayOpenExample" style="border: 1px solid #fff;">
                                    <div class="accordion-item">
                                        <div id="show_task_list" class="gap-5"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.mandalaToast = function(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast'
                }
            });
        };

        $(function() {
            @if (session('success'))
                mandalaToast("{{ session('success') }}", 'success');
            @endif

            @if (session('error'))
                mandalaToast("{{ session('error') }}", 'error');
            @endif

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
                ]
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

            // DELETE
            $('#tableProject').on('click', '.btn-delete', async function() {
                let id = $(this).data('id');

                const confirmed = await NovaUI.confirm({
                    title: 'Hapus Project?',
                    description: 'Project yang dihapus tidak dapat dikembalikan.',
                    confirmText: 'Ya, Hapus',
                    cancelText: 'Batal',
                    variant: 'danger'
                });

                if (!confirmed) return;

                $.ajax({
                    url: "{{ url('project') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(res) {
                        table.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'Project berhasil dihapus');
                    },
                    error: function() {
                        mandalaToast('Gagal menghapus project', 'error');
                    }
                });
            });

            // EDIT
            $('#tableProject').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                window.location.href = "{{ url('project') }}/" + id + "/edit";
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
                                        <div class='d-flex'>
                                            <i class="ki-solid ki-file-down fs-2 text-primary me-2"></i>
                                            <a href="{{ url('project/document/download') }}/${doc.id}" class="text-primary fw-bold d-flex mb-2">
                                                ${doc.name}
                                            </a>
                                        </div>
                                        <textarea rows="3" class="form-control form-control-solid view-field" readonly>${doc.description ?? '-'}</textarea>
                                    </div>
                                `);
                            });
                        } else {
                            $('#show_document_list').append(
                                '<div class="text-muted text-center py-3 view-text">Tidak ada document</div>'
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
                                    <p class="fs-6 fw-semibold mb-0">Tidak ada tugas untuk anda</p>
                                </div>
                            `);
                        }

                        $('#modalShowProject').modal('show');
                    })
                    .fail(function() {
                        mandalaToast('Gagal mengambil detail project', 'error');
                    });
            });
        });

        $(document).on('change', '.update-task-status', async function() {
            let selectEl = $(this);
            let taskId = selectEl.data('id');
            let statusValue = selectEl.val();

            if (statusValue === 'completed') {
                const confirmed = await NovaUI.confirm({
                    title: 'Selesaikan Task?',
                    description: 'Task yang diselesaikan tidak dapat dikembalikan.',
                    confirmText: 'Ya, Selesaikan',
                    cancelText: 'Batal',
                    variant: 'warning'
                });
                if (!confirmed) return;
            }

            $.ajax({
                url: "{{ url('project-task') }}/" + taskId,
                type: 'PUT',
                data: {
                    _token: "{{ csrf_token() }}",
                    status: statusValue
                },
                success: function(res) {
                    mandalaToast(res.message, 'success');
                    updateProjectProgress(taskId);
                    $('#tableProject').DataTable().ajax.reload(null, false);
                },
                error: function() {
                    mandalaToast('Gagal update status', 'error');
                }
            });
        });

        function updateProjectProgress(taskId) {
            $.ajax({
                url: "{{ url('project-progress') }}/" + taskId,
                type: 'PUT',
                data: { _token: "{{ csrf_token() }}" },
                success: function() {
                    // Progress synced
                },
                error: function() {
                    mandalaToast('Gagal sinkronisasi progres project', 'error');
                }
            });
        }
    </script>

    @if ($errors->any())
        <script>
            $(document).ready(function() {
                NovaUI.alert({
                    title: 'Validasi Gagal',
                    description: 'Mohon periksa kembali rincian input Anda.',
                    variant: 'danger'
                });
            });
        </script>
    @endif
@endpush
