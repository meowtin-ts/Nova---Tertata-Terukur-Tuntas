@extends('layouts.app')

@section('action')
    <a href="{{ route('minutes-of-meeting.create') }}"
        class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"/><path d="M5 12h14"/>
        </svg>
        <span data-i18n="mom.add">Tambah MoM</span>
    </a>
@endsection

@section('content')
    @php
        $momFilters = [
            [
                'type' => 'date-range',
                'id' => 'momDateRangePicker',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => request('date_range', ''),
            ],
            [
                'type' => 'select',
                'id' => 'momProjectFilter',
                'name' => 'project_id',
                'placeholder' => 'Semua Pekerjaan',
                'placeholderI18n' => 'mom.all_projects',
                'searchPlaceholder' => 'Cari project...',
                'value' => (string) request('project_id', ''),
                'options' => $projects->map(fn ($p) => [
                    'value' => (string) $p->id,
                    'label' => $p->project_name,
                ])->values()->all(),
            ],
        ];
    @endphp

    <div class="card mb-5">
        <div class="card-body pb-4">
            <x-ui.filter-bar
                search-id="momSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari topik, project, lokasi, peserta..."
                search-placeholder-i18n="mom.search_placeholder"
                sort-id="momSortBtn"
                :sort-dir="$sortDir ?? request('sort', 'asc')"
                reset-id="momResetBtn"
                :filters="$momFilters"
                class="mb-4"
            />

            {{-- CATEGORY CHIPS --}}
            <div class="d-flex flex-wrap align-items-center gap-2" id="momCategoryChips">
                <span class="text-muted fs-8 fw-semibold me-1" data-i18n="mom.category">Kategori:</span>
                @php $activeCat = request('category', 'all'); @endphp
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCat === 'notulensi' ? 'badge-light-dark' : 'badge-light-primary' }}" data-mom-category="notulensi" data-i18n="mom.cat_minutes">Notulensi Rapat</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCat === 'berita_acara' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="berita_acara" data-i18n="mom.cat_ba">Berita Acara</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCat === 'surat' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="surat" data-i18n="mom.cat_letter">Surat</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCat === 'lainnya' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="lainnya" data-i18n="mom.cat_other">Dokumen Lain</button>
                <button type="button" class="btn btn-sm badge px-3 py-2 border-0 {{ $activeCat === 'all' ? 'badge-light-dark' : 'badge-light' }}" data-mom-category="all" data-i18n="mom.cat_all">Semua</button>
            </div>
        </div>
    </div>

    {{-- TIMELINE --}}
    <div class="card position-relative">
        <div id="momLoadingOverlay" class="d-none position-absolute top-0 start-0 w-100 h-100 nova-loading-overlay d-flex align-items-center justify-content-center" style="z-index: 10; border-radius: inherit;">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <span class="spinner-border spinner-border-sm text-primary"></span>
                <span data-i18n="mom.loading">Memuat Minutes of Meeting...</span>
            </div>
        </div>

        <div id="momTimelineContainer" class="card-body overflow-auto">
            @include('pages.minutes-of-meeting.partials.timeline', ['items' => $items->items()])
        </div>

        <x-ui.floating-pagination table-id="momGrid" :paginator="$items" />
    </div>
@endsection

@push('modals')
    {{-- MODAL SHOW MoM (READ-ONLY) --}}
    <div class="modal fade" id="modalShowMom" tabindex="-1" aria-hidden="true">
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
                    <a href="#" id="momModalEditBtn" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        <span data-i18n="common.edit">Edit</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    @include('pages.minutes-of-meeting.scripts.script')
@endpush
