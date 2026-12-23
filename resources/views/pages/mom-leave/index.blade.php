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
        subtitle="Berhalangan hadir di meeting? Ajukan izin di sini agar manager tahu dan bisa menyetujuinya."
        title-i18n="mom_leave.hero_title"
        subtitle-i18n="mom_leave.hero_subtitle"
    />

    <div class="row g-4">
        <div class="col-md-4">
            <div class="nova-stat-card h-100">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-calendar-remove" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="fw-bold fs-6" data-i18n="mom_leave.step_1_title">Pilih Meeting</span>
                    <span class="nova-stat-card__label" data-i18n="mom_leave.step_1_desc">Pilih MoM atau isi tanggal meeting.</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="nova-stat-card h-100">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-notepad" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="fw-bold fs-6" data-i18n="mom_leave.step_2_title">Tulis Alasan</span>
                    <span class="nova-stat-card__label" data-i18n="mom_leave.step_2_desc">Jelaskan kenapa Anda tidak bisa hadir.</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="nova-stat-card h-100">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-check-square" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="fw-bold fs-6" data-i18n="mom_leave.step_3_title">Tunggu Persetujuan</span>
                    <span class="nova-stat-card__label" data-i18n="mom_leave.step_3_desc">Manager akan menyetujui atau menolak.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="mom_leave.title">Daftar Izin Tidak Mengikuti MoM</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="mom_leave.subtitle">
                    Riwayat pengajuan izin Anda beserta status persetujuan manager.
                </p>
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
