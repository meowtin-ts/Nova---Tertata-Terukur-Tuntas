@extends('layouts.app')

@section('action')
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if (auth()->user()->role === 'manager')
            <button type="button" class="btn btn-light-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalSendReportToAdmin">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
                <span data-i18n="report.send_to_admin">Kirim Report ke Admin</span>
            </button>
        @endif
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
            <span data-i18n="report.export_pdf">Export PDF</span>
        </button>
    </div>
@endsection

@section('content')
    @php
        $reportFilters = [
            [
                'type' => 'select',
                'id' => 'filterReportStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status Project',
                'placeholderI18n' => 'report.all_project_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => request('status', ''),
                'options' => [
                    ['value' => 'planning', 'label' => 'Perencanaan', 'i18n' => 'report.planning'],
                    ['value' => 'running', 'label' => 'Berjalan', 'i18n' => 'report.running'],
                    ['value' => 'completed', 'label' => 'Selesai', 'i18n' => 'report.completed'],
                    ['value' => 'cancelled', 'label' => 'Dibatalkan', 'i18n' => 'report.cancelled'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterReportProject',
                'name' => 'project_id',
                'placeholder' => 'Semua Project',
                'placeholderI18n' => 'report.all_project',
                'searchPlaceholder' => 'Cari project...',
                'value' => (string) request('project_id', ''),
                'options' => $projects->map(fn ($p) => [
                    'value' => (string) $p->id,
                    'label' => $p->project_name,
                ])->values()->all(),
            ],
            [
                'type' => 'select',
                'id' => 'filterReportClient',
                'name' => 'client_id',
                'placeholder' => 'Semua Client',
                'placeholderI18n' => 'report.all_client',
                'searchPlaceholder' => 'Cari client...',
                'value' => (string) request('client_id', ''),
                'options' => $clients->map(fn ($c) => [
                    'value' => (string) $c->id,
                    'label' => $c->client_name,
                ])->values()->all(),
            ],
            [
                'type' => 'date-range',
                'id' => 'filterReportDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => request('date_range', ''),
            ],
        ];
    @endphp

    {{-- =========================
    SEARCH, FILTER & SORTING TOOLBAR
    ========================= --}}
    <div class="card mb-5">
        <div class="card-body">
            <x-ui.filter-bar
                search-id="reportSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari project, klien, topik MoM, lokasi..."
                search-placeholder-i18n="report.search_placeholder"
                sort-id="reportSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="reportResetBtn"
                :filters="$reportFilters"
                class="mb-0"
            />
        </div>
    </div>

    {{-- =========================
    SUMMARY SECTION
    ========================= --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="fs-8 fw-medium" style="color: var(--nova-text-on-dark-muted);" data-i18n="report.total_project">Total Project</span>
                    <h2 class="fw-bold mt-2 mb-0 text-white">{{ $stats['total'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.planning">Perencanaan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['planning'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.running">Berjalan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['running'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.completed">Selesai</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['completed'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.cancelled">Dibatalkan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900">{{ $stats['cancelled'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card nova-card-glass h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.mom_month">MoM Bulan Ini</span>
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
            <h3 class="card-title fw-bold" data-i18n="report.project_progress">Progres Project</h3>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table id="projectTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="report.col_project_name">Nama Project</th>
                            <th data-i18n="report.col_progress">Progres</th>
                            <th data-i18n="report.col_status">Status</th>
                            <th data-i18n="report.col_deadline">Tenggat</th>
                            <th data-i18n="report.col_pic">PIC</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="projectTable" />
        </div>
    </div>

    {{-- =========================
    MOM FOLLOW UP
    ========================= --}}
    <div class="card mb-5">
        <div class="card-header border-0 pb-0">
            <h3 class="card-title fw-bold" data-i18n="report.mom_followup">Tindak Lanjut MoM</h3>
        </div>

        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="nova-stat-chip nova-stat-chip--dark text-start px-4 py-4">
                        <span class="fs-8" style="color: var(--nova-text-on-dark-muted);" data-i18n="report.total_task">Total Tugas</span>
                        <div class="nova-stat-chip__num text-white">{{ $stats['total_task'] }}</div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="nova-stat-chip nova-stat-chip--muted text-start px-4 py-4">
                        <span class="text-muted fs-8" data-i18n="report.dev_task">Tugas Developer</span>
                        <div class="nova-stat-chip__num">{{ $stats['developer'] }}</div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="nova-stat-chip nova-stat-chip--muted text-start px-4 py-4">
                        <span class="text-muted fs-8" data-i18n="report.client_task">Tugas Klien</span>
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
            <h3 class="card-title fw-bold" data-i18n="report.team_performance">Performa Tim</h3>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table id="MomTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="report.col_project">Project</th>
                            <th data-i18n="report.col_topic">Topik</th>
                            <th data-i18n="report.col_date">Tanggal</th>
                            <th data-i18n="report.col_time">Waktu</th>
                            <th data-i18n="report.col_location">Lokasi</th>
                            <th class="text-end" data-i18n="report.col_action">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <x-ui.floating-pagination table-id="MomTable" />
        </div>
    </div>
@endsection

@push('modals')
    {{-- MODAL DETAIL MoM (READ-ONLY) --}}
    <div class="modal fade" id="modalDetailMom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-3 fw-bold" data-i18n="mom.detail">Detail Minutes of Meeting</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body py-6">
                    @include('pages.minutes-of-meeting.partials.detail-content')
                </div>

                <div class="modal-footer border-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.back">Kembali</button>
                    <a href="#" id="reportMomModalEditBtn" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        <span data-i18n="common.edit">Edit</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()->role === 'manager')
        <div class="modal fade" id="modalSendReportToAdmin" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="formSendReportToAdmin" action="{{ route('manager-report.send') }}" method="POST">
                        @csrf
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" data-i18n="report.send_to_admin">Kirim Report ke Admin</h5>
                            <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-4">
                            <div class="p-3 rounded-3 border fs-8" style="background: var(--nova-surface-muted); border-color: var(--nova-border-subtle) !important;">
                                <div class="fw-semibold mb-1" data-i18n="report.summary_label">Ringkasan Laporan Saat Ini:</div>
                                <div class="text-muted">
                                    {{ $stats['total'] }} Project • {{ $stats['running'] }} Berjalan • {{ $stats['completed'] }} Selesai • {{ $stats['total_mom'] }} MoM Bulan Ini
                                </div>
                            </div>

                            <div>
                                <label class="form-label fw-semibold required" for="reportTargetAdmin" data-i18n="report.target_admin">Admin Tujuan</label>
                                <select id="reportTargetAdmin" name="admin_id" data-nova-select data-allow-clear="false" class="form-select form-select-solid" required>
                                    <option value="all">Semua Admin</option>
                                    @foreach ($admins as $adm)
                                        <option value="{{ $adm->id }}">{{ $adm->name }} ({{ $adm->email }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="form-label fw-semibold" for="reportSendNote" data-i18n="report.send_note">Catatan Laporan</label>
                                <textarea id="reportSendNote" name="note" rows="3" maxlength="500" class="form-control form-control-solid" placeholder="Tambahkan catatan atau highlight progres untuk Admin..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                            <button type="submit" class="btn btn-primary" data-i18n="report.send_btn">Kirim Report</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endpush

@push('scripts')
<div class="d-none" data-nova-page="manager-report-index"></div>
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['manager-report-index'] = function() {
        if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
            console.warn('NovaUI dependencies not ready');
            return;
        }
        const momTableEl = document.getElementById('MomTable');
        if (!momTableEl || momTableEl.dataset.novaPageInit === 'true') return;
        momTableEl.dataset.novaPageInit = 'true';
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
                url: "{{ route('project.datatable') }}",
                data: function(d) {
                    d.search_query = state.search;
                    d.status = state.status;
                    d.project_id = state.project_id;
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
                        const raw = data || row.status || 'planning';
                        const color = {
                            'planning': 'primary',
                            'running': 'info',
                            'completed': 'success',
                            'cancelled': 'danger'
                        }[raw] || 'secondary';
                        const label = window.NovaI18n ? window.NovaI18n.t('report.' + raw) : raw;
                        return `<span class="badge badge-light-${color}">${label}</span>`;
                    }
                },
                {
                    data: 'end_date',
                    name: 'end_date',
                    render: function(data) {
                        if (!data) return '-';
                        const date = new Date(data);
                        const locale = document.documentElement.lang === 'ja' ? 'ja-JP' : 'id-ID';
                        return date.toLocaleDateString(locale, {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });
                    }
                },
                { data: 'pic', name: 'pic_internal', defaultContent: '-' }
            ]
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
                        const locale = document.documentElement.lang === 'ja' ? 'ja-JP' : 'id-ID';
                        return isNaN(d.getTime()) ? data : d.toLocaleDateString(locale, { day: '2-digit', month: 'short', year: 'numeric' });
                    }
                },
                { data: 'meeting_time', name: 'meeting_time' },
                { data: 'location', name: 'location', defaultContent: '-' },
                { data: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            drawCallback: function() {
                if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('MomTable'));
                $('[data-bs-toggle="tooltip"]').tooltip();
            }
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
        $('#MomTable').on('click', '.btn-detail-mom', function() {
            let id = $(this).data('id');
            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
            }

            $.ajax({
                url: `{{ url('minutes-of-meeting') }}/${id}`,
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            })
                .done(function(res) {
                    const data = res.data || {};
                    const modalEl = document.getElementById('modalDetailMom');
                    const detailContainer = modalEl?.querySelector('[data-nova-mom-detail]');
                    if (detailContainer && window.NovaUI?.renderMomDetail) {
                        window.NovaUI.renderMomDetail(detailContainer, data);
                    }
                    const editBtn = document.getElementById('reportMomModalEditBtn');
                    if (editBtn) {
                        editBtn.setAttribute('href', data.edit_url || `{{ url('minutes-of-meeting') }}/${id}/edit`);
                    }
                    if (modalEl) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                })
                .fail(function(xhr) {
                    NovaUI.alert({
                        title: 'Gagal Memuat Detail',
                        description: NovaUI.extractErrorMessage(xhr, 'Gagal mengambil detail Minutes of Meeting.'),
                        variant: 'danger'
                    });
                });
        });

        // Delete MoM from Team Performance table
        $('#MomTable').on('click', '.btn-delete', async function() {
            let id = $(this).data('id');
            const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);
            if (!id) {
                mandalaToast(t('mom.id_missing'), 'error');
                return;
            }

            await NovaUI.confirm({
                title: t('mom.delete_title'),
                description: t('mom.delete_desc'),
                confirmText: t('common.confirm_delete'),
                cancelText: t('common.cancel'),
                variant: 'danger',
                onConfirm: () => new Promise((resolve, reject) => {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";
                    $.ajax({
                        url: `{{ url('minutes-of-meeting') }}/${id}`,
                        method: 'DELETE',
                        data: { _token: csrfToken },
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    })
                    .done(function(res) {
                        NovaUI.reloadDataTableAfterDelete(momTable);
                        mandalaToast(res.message ?? 'MoM berhasil dihapus', 'success');
                        resolve(res);
                    })
                    .fail(function(xhr) {
                        const msg = NovaUI.extractErrorMessage(xhr, 'Gagal menghapus MoM');
                        mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
                })
            });
        });

        const sendReportForm = document.getElementById('formSendReportToAdmin');
        sendReportForm?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitBtn = sendReportForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
                const res = await fetch(sendReportForm.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}",
                    },
                    body: JSON.stringify({
                        admin_id: document.getElementById('reportTargetAdmin')?.value || 'all',
                        note: document.getElementById('reportSendNote')?.value || '',
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.status) {
                    sendReportForm.reset();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSendReportToAdmin')).hide();
                    mandalaToast(data.message || 'Report berhasil dikirim ke Admin.', 'success');
                } else {
                    mandalaToast(data.message || 'Gagal mengirim report ke Admin.', 'error');
                }
            } catch (_) {
                mandalaToast('Gagal mengirim report ke Admin.', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    };
</script>
@endpush
