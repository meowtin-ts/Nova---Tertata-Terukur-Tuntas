@extends('layouts.app')

@section('action')
    <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal" data-bs-target="#modalCreateLeave">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"/><path d="M5 12h14"/>
        </svg>
        <span data-i18n="mom_leave.add">Ajukan Izin</span>
    </button>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <x-ui.batik-hero
        title="Izin Tidak Mengikuti MoM"
        title-i18n="mom_leave.hero_title"
    />

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="mom_leave.title">Daftar Izin Tidak Mengikuti MoM</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="leaveSearch"
                :search-value="$searchValue"
                search-placeholder="Cari pemohon, meeting, alasan..."
                search-placeholder-i18n="mom_leave.search_placeholder"
                sort-id="leaveSortBtn"
                :sort-dir="$sortDir"
                reset-id="leaveResetBtn"
                :filters="$leaveFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="momLeaveTable">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th class="w-10px" data-i18n="common.no">No</th>
                            <th data-i18n="mom_leave.col_requester">Pemohon</th>
                            <th data-i18n="mom_leave.col_meeting">Meeting</th>
                            <th data-i18n="mom_leave.col_date">Tanggal</th>
                            <th data-i18n="mom_leave.col_reason">Alasan</th>
                            <th data-i18n="mom_leave.col_status">Status</th>
                            <th class="text-end min-w-100px" data-i18n="common.actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="momLeaveTable" />
        </div>
    </div>
</div>
@endsection

@push('modals')
    @include('pages.mom-leave.modals.create-leave-modal')
    @include('pages.mom-leave.modals.review-leave-modal')
@endpush

@push('scripts')
    @include('pages.mom-leave.scripts.script')
    <div
        class="d-none"
        data-nova-page="mom-leave-index"
        data-nova-config="{{ $momLeaveConfigJson }}"
    ></div>
@endpush
