@extends('layouts.app')

@section('action')
    <a href="{{ route('activity-logs.export') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-nova-export-link="{{ route('activity-logs.export') }}" data-turbo="false">
        <span data-i18n="common.export">Export</span>
    </a>
    <span class="badge badge-light-primary px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
        <i class="ki-outline ki-lock fs-5" aria-hidden="true"></i>
        <span data-i18n="activity_log.append_only_badge">Append-only</span>
    </span>
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="activity_log.title">Activity Log</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="activity_log.subtitle">
                    Riwayat aktivitas sistem, perubahan data, penghapusan, dan file secara terpadu (WIB)
                </p>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="activityLogSearch"
                :search-value="$searchValue"
                search-placeholder="Cari pelaku, objek, keterangan, atau IP..."
                search-placeholder-i18n="activity_log.search_placeholder"
                sort-id="activityLogSortBtn"
                :sort-dir="$sortDir"
                reset-id="activityLogResetBtn"
                :filters="$activityFilters"
            />

            <div class="table-responsive">
                <table id="activityLogTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="activity_log.col_time">Waktu</th>
                            <th data-i18n="activity_log.col_user">Pengguna</th>
                            <th data-i18n="activity_log.col_action">Aksi</th>
                            <th data-i18n="activity_log.col_subject">Objek</th>
                            <th data-i18n="activity_log.col_description">Keterangan</th>
                            <th class="text-center" data-i18n="common.actions">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <x-ui.floating-pagination table-id="activityLogTable" />
        </div>
    </div>
@endsection

@push('modals')
    @include('pages.activity-log.modals.detail-activity-log-modal')
@endpush

@push('scripts')
    @include('pages.activity-log.scripts.script')

    <div
        class="d-none"
        data-nova-page="activity-log-index"
        data-nova-config="{{ $activityLogConfigJson }}"
    ></div>
@endpush
