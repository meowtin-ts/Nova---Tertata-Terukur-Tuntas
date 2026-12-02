@extends('base')

@section('action')
    <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" onclick="window.print()">
        <i class="ki-solid ki-file fs-5"></i>
        <span>Export PDF</span>
    </button>
@endsection

@section('content')

    {{-- =========================
    SEARCH, FILTER & SORTING TOOLBAR
    ========================= --}}
    <div class="card mb-5">
        <div class="card-body">
            <x-ui.filter-bar
                search-id="reportSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari project, klien, topik MoM, lokasi..."
                sort-id="reportSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="reportResetBtn"
                class="mb-0"
            >
                <x-slot:filters>
                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterReportStatus"
                            placeholder="Semua Status Project"
                            search-placeholder="Cari status..."
                            size="sm"
                        >
                            <option value="">Semua Status Project</option>
                            <option value="planning" @selected(request('status') === 'planning')>Planning</option>
                            <option value="running" @selected(request('status') === 'running')>Running</option>
                            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterReportProject"
                            placeholder="Semua Project"
                            search-placeholder="Cari project..."
                            size="sm"
                        >
                            <option value="">Semua Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) request('project_id') === (string) $project->id)>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterReportClient"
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
                            id="filterReportDateRange"
                            mode="range"
                            size="sm"
                            :value="request('date_range', '')"
                            placeholder="Rentang tanggal..."
                        />
                    </div>
                </x-slot:filters>
            </x-ui.filter-bar>
        </div>
    </div>

    {{-- =========================
    SUMMARY SECTION
    ========================= --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="fs-8 fw-medium" style="color: var(--nova-text-on-dark-muted);">Total Project</span>
                    <h2 class="fw-bold mt-2 mb-0 text-white">{{ $stats['total'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium">Planning</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['planning'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium">Running</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['running'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium">Completed</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['completed'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium">Cancelled</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['cancelled'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card nova-card-glass h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium">MoM This Month</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['total_mom'] }}</h2>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================
    PROJECT PROGRESS TABLE
    ========================= --}}
    <div class="card nova-datatable-card mb-5">
        <div class="card-header">
            <h3 class="card-title fw-bold">Project Progress</h3>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table id="projectTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th>Project Name</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Deadline</th>
                            <th>PIC</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- =========================
    MOM FOLLOW UP
    ========================= --}}
    <div class="card mb-5">
        <div class="card-header border-0 pb-0">
            <h3 class="card-title fw-bold">MoM Follow Up</h3>
        </div>

        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="nova-stat-chip text-start px-4 py-4" style="background: var(--nova-surface-dark); color: #fff;">
                        <span class="fs-8" style="color: var(--nova-text-on-dark-muted);">Total Task</span>
                        <div class="nova-stat-chip__num text-white">{{ $stats['total_task'] }}</div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="nova-stat-chip text-start px-4 py-4" style="background: var(--nova-surface-muted);">
                        <span class="text-muted fs-8">Developer Task</span>
                        <div class="nova-stat-chip__num">{{ $stats['developer'] }}</div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="nova-stat-chip text-start px-4 py-4" style="background: var(--nova-surface-muted);">
                        <span class="text-muted fs-8">Client Task</span>
                        <div class="nova-stat-chip__num">{{ $stats['client'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================
    TEAM PERFORMANCE
    ========================= --}}
    <div class="card nova-datatable-card">
        <div class="card-header">
            <h3 class="card-title fw-bold">Team Performance</h3>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table id="MomTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th>Project</th>
                            <th>Topik</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Lokasi</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL DETAIL MoM (READ-ONLY) --}}
    <div class="modal fade" id="modalDetailMom" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Minutes of Meeting</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>

                <div class="modal-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="fw-bold">Project</label>
                            <input type="text" id="detail_project_name" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-bold">Topik</label>
                            <input type="text" id="detail_topic" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold">Tanggal</label>
                            <input type="text" id="detail_meeting_date" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold">Waktu</label>
                            <input type="text" id="detail_meeting_time" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold">Lokasi</label>
                            <input type="text" id="detail_location" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-12">
                            <label class="fw-bold">Peserta</label>
                            <textarea id="detail_participants" class="form-control form-control-solid view-field" rows="2" readonly></textarea>
                        </div>
                        <div class="col-12">
                            <label class="fw-bold">Hasil Pembahasan</label>
                            <textarea id="detail_discussion_result" class="form-control form-control-solid view-field" rows="4" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-bold">Tindak Lanjut Klien</label>
                            <textarea id="detail_client_tasks" class="form-control form-control-solid view-field" rows="4" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-bold">Tindak Lanjut Developer</label>
                            <textarea id="detail_developer_tasks" class="form-control form-control-solid view-field" rows="4" readonly></textarea>
                        </div>
                        <div class="col-12">
                            <label class="fw-bold">Note</label>
                            <textarea id="detail_note" class="form-control form-control-solid view-field" rows="2" readonly></textarea>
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
    $(document).ready(function() {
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
            processing: true,
            serverSide: true,
            responsive: true,
            searching: false,
            order: [],
            language: NovaUI.datatableLanguage('Data project tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
            ajax: {
                url: "{{ route('project.datatable') }}",
                data: function(d) {
                    d.search_query = state.search;
                    d.status = state.status;
                    d.client_id = state.client_id;
                    d.date_range = state.date_range;
                    d.sort_dir = state.sort;
                }
            },
            columns: [
                { data: 'project_name', name: 'project_name' },
                {
                    data: 'progress',
                    render: function(data) {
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
                    }
                },
                {
                    data: 'status_raw',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        const raw = data || row.status || '';
                        if (String(raw).includes('<span')) return raw;
                        const color = {
                            'planning': 'primary',
                            'running': 'info',
                            'completed': 'success',
                            'cancelled': 'danger'
                        }[raw] || 'secondary';
                        return `<span class="badge badge-light-${color} text-capitalize">${raw || '-'}</span>`;
                    }
                },
                {
                    data: 'end_date',
                    name: 'end_date',
                    render: function(data) {
                        if (!data) return '-';
                        const date = new Date(data);
                        return date.toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });
                    }
                },
                { data: 'client', name: 'pic_name', defaultContent: '-' }
            ]
        });

        const momTable = $('#MomTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            searching: false,
            order: [],
            language: NovaUI.datatableLanguage('Data MoM tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
            ajax: {
                url: "{{ route('minutes-of-meeting.datatable') }}",
                data: function(d) {
                    d.search_query = state.search;
                    d.project_id = state.project_id;
                    d.client_id = state.client_id;
                    d.date_range = state.date_range;
                    d.sort_dir = state.sort;
                }
            },
            columns: [
                { data: 'project_name', name: 'project_name' },
                { data: 'topic', name: 'topic' },
                {
                    data: 'meeting_date',
                    name: 'meeting_date',
                    render: function(data) {
                        if (!data) return '-';
                        const d = new Date(data);
                        return isNaN(d.getTime()) ? data : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    }
                },
                { data: 'meeting_time', name: 'meeting_time' },
                { data: 'location', name: 'location', defaultContent: '-' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data) {
                        return `
                            <button type="button" class="btn btn-sm btn-light-primary btn-detail-mom" data-id="${data}">
                                <i class="ki-solid ki-eye fs-5"></i> Detail
                            </button>
                        `;
                    }
                }
            ]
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

        NovaUI.bindSearchInput('#reportSearch', function(val) {
            state.search = val;
            syncAndReload();
        }, 300);

        const sortCtrl = NovaUI.bindSortButton('#reportSortBtn', state.sort, function(nextDir) {
            state.sort = nextDir;
            projectTable.order([]);
            momTable.order([]);
            syncAndReload();
        });

        $('#filterReportStatus').on('change', function() {
            state.status = $(this).val();
            syncAndReload();
        });

        $('#filterReportProject').on('change', function() {
            state.project_id = $(this).val();
            syncAndReload();
        });

        $('#filterReportClient').on('change', function() {
            state.client_id = $(this).val();
            syncAndReload();
        });

        $('#filterReportDateRange').on('change', function() {
            state.date_range = $(this).val();
            syncAndReload();
        });

        $('#reportResetBtn').on('click', function() {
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

        // Detail MoM
        $(document).on('click', '.btn-detail-mom', function() {
            let id = $(this).data('id');

            $.get(`{{ url('minutes-of-meeting') }}/${id}`)
                .done(function(res) {
                    let data = res.data;

                    $('#detail_project_name').val(data.project_name || '-');
                    $('#detail_topic').val(data.topic || '-');
                    $('#detail_meeting_date').val(data.meeting_date || '-');
                    $('#detail_meeting_time').val(data.meeting_time || '-');
                    $('#detail_location').val(data.location || '-');
                    $('#detail_participants').val(data.participants || '-');
                    $('#detail_discussion_result').val(data.discussion_result || '-');
                    $('#detail_note').val(data.note || '-');

                    try {
                        let cTasks = typeof data.client_tasks === 'string' ? JSON.parse(data.client_tasks) : data.client_tasks;
                        if (Array.isArray(cTasks) && cTasks.length > 0) {
                            let clientText = cTasks.map(item => `• ${item.task || '-'} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#detail_client_tasks').val(clientText);
                        } else {
                            $('#detail_client_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#detail_client_tasks').val(data.client_tasks || '-'); }

                    try {
                        let dTasks = typeof data.developer_tasks === 'string' ? JSON.parse(data.developer_tasks) : data.developer_tasks;
                        if (Array.isArray(dTasks) && dTasks.length > 0) {
                            let devText = dTasks.map(item => `• [${item.case_code || 'N/A'}] ${item.task || '-'} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#detail_developer_tasks').val(devText);
                        } else {
                            $('#detail_developer_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#detail_developer_tasks').val(data.developer_tasks || '-'); }

                    $('#modalDetailMom').modal('show');
                })
                .fail(function() {
                    NovaUI.alert({
                        title: 'Gagal Memuat Detail',
                        description: 'Gagal mengambil detail Minutes of Meeting.',
                        variant: 'danger'
                    });
                });
        });
    });
</script>
@endpush
