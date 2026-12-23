@extends('layouts.app')

@section('action')
    <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal" data-bs-target="#modalCreateTicket">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"/><path d="M5 12h14"/>
        </svg>
        <span data-i18n="ticket.add">Buat Tiket</span>
    </button>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <x-ui.batik-hero
        title="Pusat Bantuan Tim"
        subtitle="Laporkan masalah atau ajukan permintaan. Tim akan menindaklanjuti tiket Anda sampai selesai."
        title-i18n="ticket.hero_title"
        subtitle-i18n="ticket.hero_subtitle"
    />

    <div class="row g-4">
        <div class="col-6 col-xl-3">
            <div class="nova-stat-card">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-search-list" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="nova-stat-card__value">{{ $stats['total'] }}</span>
                    <span class="nova-stat-card__label" data-i18n="ticket.stat_total">Semua Tiket</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="nova-stat-card">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-time" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="nova-stat-card__value">{{ $stats['open'] }}</span>
                    <span class="nova-stat-card__label" data-i18n="ticket.stat_open">Terbuka</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="nova-stat-card">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-notepad" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="nova-stat-card__value">{{ $stats['in_progress'] }}</span>
                    <span class="nova-stat-card__label" data-i18n="ticket.stat_in_progress">Diproses</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="nova-stat-card">
                <span class="nova-stat-card__icon"><i class="ki-outline ki-check-square" aria-hidden="true"></i></span>
                <div class="d-flex flex-column">
                    <span class="nova-stat-card__value">{{ $stats['resolved'] }}</span>
                    <span class="nova-stat-card__label" data-i18n="ticket.stat_resolved">Selesai</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="ticket.title">Daftar Tiket</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="ticket.subtitle">
                    Pantau status laporan masalah dan permintaan Anda di satu tempat.
                </p>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="ticketSearch"
                :search-value="$searchValue"
                search-placeholder="Cari kode, judul, pembuat..."
                search-placeholder-i18n="ticket.search_placeholder"
                sort-id="ticketSortBtn"
                :sort-dir="$sortDir"
                reset-id="ticketResetBtn"
                :filters="$ticketFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="ticketTable">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th class="w-10px" data-i18n="common.no">No</th>
                            <th data-i18n="ticket.col_ticket">Tiket</th>
                            <th data-i18n="ticket.col_creator">Pembuat</th>
                            <th data-i18n="ticket.col_assignee">Penanggung Jawab</th>
                            <th data-i18n="ticket.col_priority">Prioritas</th>
                            <th data-i18n="ticket.col_status">Status</th>
                            <th class="text-end min-w-100px" data-i18n="common.actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="ticketTable" />
        </div>
    </div>
</div>
@endsection

@push('modals')
    @include('pages.ticket.modals.create-ticket-modal')
    @include('pages.ticket.modals.detail-ticket-modal')
@endpush

@push('scripts')
    @include('pages.ticket.scripts.script')
    <div
        class="d-none"
        data-nova-page="ticket-index"
        data-nova-config="{{ $ticketConfigJson }}"
    ></div>
@endpush
