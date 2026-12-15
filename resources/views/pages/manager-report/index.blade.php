@extends('layouts.app')

@section('action')
    <div class="d-flex flex-wrap align-items-center gap-2">
        @can('send-manager-report')
            <button type="button" class="btn btn-light-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalSendReportToAdmin">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
                <span data-i18n="report.send_to_admin">Kirim Report ke Admin</span>
            </button>
        @endcan
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-nova-print>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
            <span data-i18n="report.export_pdf">Export PDF</span>
        </button>
    </div>
@endsection

@section('content')
    {{-- =========================
    SEARCH, FILTER & SORTING TOOLBAR
    ========================= --}}
    <div class="card mb-5">
        <div class="card-body">
            <x-ui.filter-bar
                search-id="reportSearch"
                :search-value="$searchValue"
                search-placeholder="Cari project, klien, topik MoM, lokasi..."
                search-placeholder-i18n="report.search_placeholder"
                sort-id="reportSortBtn"
                :sort-dir="$sortDir"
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
                    <span class="fs-8 fw-medium nova-text-on-dark-muted" data-i18n="report.total_project">Total Project</span>
                    <h2 class="fw-bold mt-2 mb-0 text-white" data-report-stat="total">{{ $stats['total'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.planning">Perencanaan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900" data-report-stat="planning">{{ $stats['planning'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.running">Berjalan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900" data-report-stat="running">{{ $stats['running'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.completed">Selesai</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900" data-report-stat="completed">{{ $stats['completed'] }}</h2>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted fs-8 fw-medium" data-i18n="report.cancelled">Dibatalkan</span>
                    <h2 class="fw-bold mt-2 mb-0 text-gray-900" data-report-stat="cancelled">{{ $stats['cancelled'] }}</h2>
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
    KANBAN WORKFLOW & PENYELESAIAN PROJECT
    ========================= --}}
    <div class="card mb-5">
        <div class="card-header border-0 pt-6">
            <div>
                <h3 class="card-title fw-bold mb-1" data-i18n="report.kanban_title">Alur Kanban &amp; Penyelesaian Project</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="report.kanban_subtitle">Terhubung langsung dengan Target Proyek Dashboard. Project dengan progres 100% siap masuk kolom Selesai (Done); progres di bawah 100% memerlukan konfirmasi.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="nova-kanban-grid" id="managerKanbanBoard">
                @foreach ($kanbanColumns as $colKey => $colMeta)
                    <div class="nova-kanban-col" data-kanban-col="{{ $colKey }}">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="fw-bold fs-7" data-i18n="report.{{ $colKey }}">{{ $colMeta['label'] }}</span>
                            <span class="badge {{ $colMeta['badge'] }} js-report-kanban-count">{{ $colMeta['count'] }}</span>
                        </div>
                        <div class="js-report-kanban-body">
                            @forelse ($colMeta['projects'] as $kProj)
                                <div class="nova-kanban-card js-report-kanban-card"
                                     data-project-id="{{ $kProj->id }}"
                                     data-project-status="{{ $colKey }}"
                                     data-project-progress="{{ $kProj->display_progress ?? 0 }}"
                                     data-project-name="{{ $kProj->project_name }}">
                                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                        <a href="{{ route('project.show', ['id' => $kProj->id, 'view' => 'kanban']) }}" class="fw-bold fs-7 text-decoration-none text-reset text-truncate">
                                            {{ $kProj->project_name }}
                                        </a>
                                        <span class="badge badge-light fs-9 flex-shrink-0">{{ $kProj->display_progress ?? 0 }}%</span>
                                    </div>
                                    <div class="text-muted fs-9 mb-2">
                                        {{ $kProj->project_code }} &bull; {{ $kProj->client?->client_name ?? '-' }}
                                    </div>
                                    <div class="progress h-5px mb-2">
                                        <div class="progress-bar {{ ($kProj->display_progress ?? 0) === 100 ? 'bg-success' : 'bg-primary' }}" role="progressbar" style="width: {{ $kProj->display_progress ?? 0 }}%" aria-valuenow="{{ $kProj->display_progress ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2 fs-9 text-muted">
                                        <span>{{ (int) ($kProj->completed_tasks_count ?? 0) }}/{{ (int) ($kProj->total_tasks_count ?? 0) }} tugas</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <select class="form-select form-select-sm form-select-solid js-report-kanban-status flex-grow-1"
                                                data-project-id="{{ $kProj->id }}"
                                                aria-label="Ubah status {{ $kProj->project_name }}">
                                            <option value="planning" {{ $colKey === 'planning' ? 'selected' : '' }}>Perencanaan</option>
                                            <option value="running" {{ $colKey === 'running' ? 'selected' : '' }}>Berjalan</option>
                                            <option value="completed" {{ $colKey === 'completed' ? 'selected' : '' }}>Selesai (Done)</option>
                                            <option value="cancelled" {{ $colKey === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                                        </select>
                                        <button type="button"
                                                class="btn btn-sm btn-light-success px-2 py-1 fs-9 fw-semibold flex-shrink-0 js-report-complete-btn {{ $colKey === 'completed' ? 'd-none' : '' }}"
                                                data-project-id="{{ $kProj->id }}"
                                                data-i18n="report.mark_completed">
                                            Selesai
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted fs-9 text-center py-4 js-report-kanban-empty">Kosong</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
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
                        <span class="fs-8 nova-text-on-dark-muted" data-i18n="report.total_task">Total Tugas</span>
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

    @can('send-manager-report')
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
                            <div class="p-3 rounded-3 border fs-8 nova-report-note-box">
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
    @endcan
@endpush

@push('scripts')
<div
    class="d-none"
    data-nova-page="manager-report-index"
    data-nova-config="{{ json_encode([
        'projectDatatableUrl' => route('project.datatable'),
        'momDatatableUrl' => route('minutes-of-meeting.datatable'),
        'momBaseUrl' => url('minutes-of-meeting'),
        'projectStatusBaseUrl' => url('manager-report/projects'),
    ]) }}"
></div>
@endpush
