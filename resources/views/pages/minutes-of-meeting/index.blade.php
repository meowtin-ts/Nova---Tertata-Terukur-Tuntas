@extends('base')

@section('action')
    <a href="{{ route('minutes-of-meeting.create') }}"
        class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
        <i class="ki-duotone ki-plus fs-4 me-1"></i>
        Add MoM
    </a>
@endsection

@section('content')
    <div class="card mb-5">
        <div class="card-body pb-4">
            <x-ui.filter-bar
                search-id="momSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari topik, project, lokasi, peserta..."
                sort-id="momSortBtn"
                :sort-dir="$sortDir ?? request('sort', 'asc')"
                reset-id="momResetBtn"
                class="mb-4"
            >
                <x-slot:filters>
                    <div class="nova-filter-item">
                        <x-ui.date-picker
                            id="momDateRangePicker"
                            name="date_range"
                            mode="range"
                            size="sm"
                            :value="request('date_range', '')"
                            placeholder="Pilih rentang tanggal..."
                        />
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="momProjectFilter"
                            name="project_id"
                            placeholder="Semua Pekerjaan"
                            search-placeholder="Cari project..."
                            size="sm"
                        >
                            <option value="">Semua Pekerjaan</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) request('project_id') === (string) $project->id)>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </x-ui.searchable-select>
                    </div>
                </x-slot:filters>
            </x-ui.filter-bar>

            {{-- LEGEND --}}
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted fs-8 fw-semibold me-1">Kategori:</span>
                <span class="badge badge-light-primary px-3 py-2">Notulensi Rapat</span>
                <span class="badge badge-light px-3 py-2">Berita Acara</span>
                <span class="badge badge-light px-3 py-2">Surat</span>
                <span class="badge badge-light px-3 py-2">Dokumen Lain</span>
                <span class="badge badge-light-dark px-3 py-2">Semua</span>
            </div>
        </div>
    </div>

    {{-- TIMELINE --}}
    <div class="card position-relative">
        <div id="momLoadingOverlay" class="d-none position-absolute top-0 start-0 w-100 h-100 bg-white bg-opacity-75 d-flex align-items-center justify-content-center" style="z-index: 10; border-radius: inherit;">
            <div class="d-flex align-items-center gap-2 text-gray-700 fw-semibold">
                <span class="spinner-border spinner-border-sm text-primary"></span>
                <span>Memuat Minutes of Meeting...</span>
            </div>
        </div>

        <div id="momTimelineContainer" class="card-body overflow-auto">
            @include('pages.minutes-of-meeting.partials.timeline', ['items' => $items])
        </div>
    </div>

    {{-- MODAL SHOW MoM (READ-ONLY) --}}
    <div class="modal fade" id="modalShowMom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-3 fw-bold">Detail Minutes of Meeting</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                    </button>
                </div>

                <div class="modal-body py-10">
                    <input type="hidden" id="show_id">

                    <div class="row g-7">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">Project</label>
                            <input type="text" id="show_project_name" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">Topik Pembahasan</label>
                            <input type="text" id="show_topic" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-gray-700">Tanggal</label>
                            <input type="text" id="show_meeting_date" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-gray-700">Waktu</label>
                            <input type="text" id="show_meeting_time" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-gray-700">Lokasi</label>
                            <input type="text" id="show_location" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-gray-700">Peserta</label>
                            <textarea id="show_participants" class="form-control form-control-solid view-field" rows="2" readonly></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-gray-700">Hasil Pembahasan</label>
                            <textarea id="show_discussion_result" class="form-control form-control-solid view-field" rows="4" readonly></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">Tindak Lanjut Klien</label>
                            <textarea id="show_client_tasks" class="form-control form-control-solid view-field border-light-primary" rows="4" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">Tindak Lanjut Developer</label>
                            <textarea id="show_developer_tasks" class="form-control form-control-solid view-field border-light-success" rows="4" readonly></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">Note Lampiran</label>
                            <textarea id="show_note" class="form-control form-control-solid view-field" rows="2" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-gray-700">File</label>
                            <input type="text" id="show_attachments" class="form-control form-control-solid view-field mb-3" readonly>
                            <div id="attachment_link_container"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('pages.minutes-of-meeting.scripts.script')
@endpush
