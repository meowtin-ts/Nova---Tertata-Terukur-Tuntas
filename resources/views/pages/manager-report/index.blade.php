@extends('layouts.app')

@section('action')
    <div class="d-flex flex-wrap align-items-center gap-2">
        @can('send-manager-report')
            <button type="button" class="btn btn-light-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalSendReportToManager">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
                <span data-i18n="report.send_to_admin">Kirim Laporan ke Manager</span>
            </button>
        @endcan
        <a href="{{ route('manager-report.export') }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
            data-nova-export-link="{{ route('manager-report.export') }}" data-turbo="false">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
            </svg>
            <span data-i18n="common.export">Export</span>
        </a>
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
    @include('pages.manager-report.modals.detail-mom-modal')
    @include('pages.manager-report.modals.send-report-modal')
@endpush

@push('scripts')
@include('pages.manager-report.scripts.script')

<div
    class="d-none"
    data-nova-page="manager-report-index"
    data-nova-config="{{ $managerReportConfigJson }}"></div>
@endpush
