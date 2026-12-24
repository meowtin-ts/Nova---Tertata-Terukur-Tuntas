@extends('layouts.app')

@section('action')
    <a href="{{ route('minutes-of-meeting.export') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-nova-export-link="{{ route('minutes-of-meeting.export') }}" data-turbo="false">
        <span data-i18n="common.export">Export</span>
    </a>
    @can('manage-mom')
        <button type="button" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalImportMom">
            <span data-i18n="common.import">Import</span>
        </button>
    @endcan
    @can('view-mom-leave')
        <button type="button" class="btn btn-light-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-mom-open-leave>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="16" x2="15" y2="16"/>
            </svg>
            <span data-i18n="nav.mom_leave">Izin MoM</span>
        </button>
    @endcan
    <a href="{{ route('minutes-of-meeting.create') }}"
        class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"/><path d="M5 12h14"/>
        </svg>
        <span data-i18n="mom.add">Tambah MoM</span>
    </a>
@endsection

@section('content')
    <div class="card mb-5">
        <div class="card-body pb-4">
            <x-ui.filter-bar
                search-id="momSearch"
                :search-value="$searchValue"
                search-placeholder="Cari topik, project, lokasi, peserta..."
                search-placeholder-i18n="mom.search_placeholder"
                sort-id="momSortBtn"
                :sort-dir="$sortDir"
                reset-id="momResetBtn"
                :filters="$momFilters"
                class="mb-4"
            />

            {{-- CATEGORY CHIPS --}}
            <div class="d-flex flex-wrap align-items-center gap-2" id="momCategoryChips">
                <span class="text-muted fs-8 fw-semibold me-1" data-i18n="mom.category">Kategori:</span>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'notulensi' ? 'badge-light-dark' : 'badge-light-primary' }}" data-mom-category="notulensi" data-i18n="mom.cat_minutes">Notulensi Rapat</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'berita_acara' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="berita_acara" data-i18n="mom.cat_ba">Berita Acara</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'surat' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="surat" data-i18n="mom.cat_letter">Surat</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'lainnya' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="lainnya" data-i18n="mom.cat_other">Dokumen Lain</button>
                @can('view-mom-leave')
                    <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'izin_mom' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="izin_mom" data-i18n="mom.cat_leave">Izin Tidak Mengikuti MoM</button>
                @endcan
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'all' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="all" data-i18n="mom.cat_all">Semua</button>
            </div>
        </div>
    </div>

    {{-- TIMELINE --}}
    <div class="card position-relative" id="momTimelineCard">
        <div id="momLoadingOverlay" class="d-none position-absolute top-0 start-0 w-100 h-100 nova-loading-overlay nova-loading-overlay--rounded d-flex align-items-center justify-content-center">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <span class="spinner-border spinner-border-sm text-primary"></span>
                <span data-i18n="mom.loading">Memuat Minutes of Meeting...</span>
            </div>
        </div>

        <div id="momTimelineContainer" class="card-body overflow-auto">
            @include('pages.minutes-of-meeting.partials.timeline', ['items' => $timelineItems])
        </div>

        <x-ui.floating-pagination table-id="momGrid" :paginator="$items" />
    </div>

    {{-- IZIN TIDAK MENGIKUTI MoM (kategori sendiri) --}}
    @can('view-mom-leave')
    <div class="card nova-datatable-card {{ $activeCategory === 'izin_mom' ? '' : 'd-none' }}" id="momLeavePanel">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="mom_leave.title">Daftar Izin Tidak Mengikuti MoM</h3>
            </div>
            <div class="card-toolbar">
                <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
                    data-bs-toggle="modal" data-bs-target="#modalCreateLeave">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14"/><path d="M5 12h14"/>
                    </svg>
                    <span data-i18n="mom_leave.add">Ajukan Izin</span>
                </button>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="leaveSearch"
                search-value=""
                search-placeholder="Cari pemohon, meeting, alasan..."
                search-placeholder-i18n="mom_leave.search_placeholder"
                sort-id="leaveSortBtn"
                :sort-dir="'desc'"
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
    @endcan
@endsection

@push('modals')
    @include('pages.minutes-of-meeting.modals.show-mom-modal')
    @can('view-mom-leave')
        @include('pages.mom-leave.modals.create-leave-modal')
        @include('pages.mom-leave.modals.review-leave-modal')
    @endcan
    @can('manage-mom')
        <x-ui.import-modal
            id="modalImportMom"
            :action="route('minutes-of-meeting.import')"
            title="Import MoM dari CSV"
            :columns="['project_name', 'topic', 'category', 'meeting_date', 'meeting_time', 'location', 'discussion_result', 'note']"
            :template-url="route('minutes-of-meeting.export', ['template' => 1])"
        />
    @endcan
@endpush

@push('scripts')
    @include('pages.minutes-of-meeting.scripts.script')
    @can('view-mom-leave')
        <div class="d-none" data-nova-mom-leave-config data-nova-config="{{ $momLeaveConfigJson }}"></div>
        @include('pages.minutes-of-meeting.scripts.mom-leave')
    @endcan
    @include('pages.minutes-of-meeting.scripts.index')
@endpush
