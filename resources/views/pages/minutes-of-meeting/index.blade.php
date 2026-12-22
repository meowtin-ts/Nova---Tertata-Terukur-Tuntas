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
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCategory === 'all' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="all" data-i18n="mom.cat_all">Semua</button>
            </div>
        </div>
    </div>

    {{-- TIMELINE --}}
    <div class="card position-relative">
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
@endsection

@push('modals')
    @include('pages.minutes-of-meeting.modals.show-mom-modal')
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
    @include('pages.minutes-of-meeting.scripts.index')
@endpush
