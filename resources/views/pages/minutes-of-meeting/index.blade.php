@extends('base')

@section('action')
    <a href="{{ route('minutes-of-meeting.create') }}"
        class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
        Add MoM
    </a>
@endsection

@section('content')

{{-- FILTER CARD --}}
<div class="card mb-5">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">

            <form
                id="filterForm"
                method="GET"
                action="{{ route('minutes-of-meeting.index') }}"
                class="d-flex flex-wrap gap-3 align-items-center"
            >
                {{-- FILTER TANGGAL dengan Flatpickr --}}
                <div class="w-300px">
                    <input
                        type="text"
                        id="dateRangePicker"
                        name="date_range"
                        class="form-control form-control-solid"
                        placeholder="Pilih rentang tanggal"
                        value="{{ request('date_range') }}"
                        readonly
                    >
                </div>

                {{-- FILTER PROJECT --}}
                <div class="w-300px">
                    <select
                        name="project_id"
                        class="form-select form-select-solid"
                        onchange="this.form.submit()"
                    >
                        <option value="">Filter berdasarkan pekerjaan</option>

                        @foreach ($projects as $project)
                            <option
                                value="{{ $project->id }}"
                                @selected(request('project_id') == $project->id)
                            >
                                {{ $project->project_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="ms-auto">
                <a href="{{ route('minutes-of-meeting.index') }}"
                    class="btn btn-warning btn-sm">
                    <i class="ki-solid ki-arrows-circle fs-4"></i>
                    Muat Ulang
                </a>
            </div>

        </div>

        {{-- LEGEND --}}
        <div class="d-flex flex-wrap gap-2">
            <span class="badge badge-light-primary">Notulensi Rapat</span>
            <span class="badge badge-light-success">Berita Acara</span>
            <span class="badge badge-light-info">Surat</span>
            <span class="badge badge-light-warning">Dokumen Lain</span>
            <span class="badge badge-light-dark">Semua</span>
        </div>

    </div>
</div>

{{-- TIMELINE --}}
<div class="card">
    <div class="card-body overflow-auto">

        <div class="d-flex gap-6" style="min-width: max-content">

            @forelse ($items as $month => $moms)

                {{-- COLUMN PER BULAN --}}
                <div class="w-350px">

                    <h4 class="text-gray-700 mb-5 text-center">
                        {{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}
                    </h4>

                    <div class="timeline">

                        @foreach ($moms as $mom)

                            <div class="timeline-item">

                                <div class="timeline-line"></div>

                                {{-- ICON --}}
                                <div class="timeline-icon symbol symbol-circle symbol-35px">
                                    <div class="symbol-label p-0 overflow-hidden">
                                        <img
                                            src="{{ auth()->user()->photo
                                                ? asset('storage/' . auth()->user()->photo)
                                                : asset('media/avatars/blank.png') }}"
                                            alt="Avatar"
                                            class="w-100 h-100 object-fit-cover"
                                        >
                                    </div>
                                </div>

                                {{-- CONTENT --}}
                                <div class="timeline-content mb-6 mt-n1">
                                    <div class="card shadow-sm">
                                        <div class="card-body">

                                            <div class="fw-bold fs-6">
                                                {{ \Carbon\Carbon::parse($mom->meeting_date)->format('d M Y') }}
                                            </div>

                                            <span class="badge badge-light mb-3">
                                                {{ $mom->project->project_name ?? '-' }}
                                            </span>

                                            <div class="d-flex justify-content-between fs-7 mb-2">
                                                <span>{{ $mom->project->status ?? 'Active' }}</span>
                                                <span class="fw-semibold">
                                                    {{ \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') }} WIB
                                                </span>
                                            </div>

                                            <div class="text-muted fs-7 mb-3">
                                                {{ $mom->topic }}
                                            </div>

                                            <hr>

                                            {{-- ACTION --}}
                                            <div class="d-flex flex-column gap-2">

                                                <a href="{{ route('mom.pdf', $mom->id) }}"
                                                    class="btn btn-light-danger btn-sm d-flex align-items-center">
                                                    <i class="ki-solid ki-file fs-4 me-2"></i>
                                                    Surat Konfirmasi.pdf
                                                </a>

                                                <button
                                                    type="button"
                                                    class="btn btn-light-primary btn-sm d-flex align-items-center btn-show"
                                                    data-id="{{ $mom->id }}">
                                                    <i class="ki-solid ki-eye fs-4 me-2"></i>
                                                    Detail
                                                </button>

                                                <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}"
                                                    class="btn btn-light-success btn-sm d-flex align-items-center">
                                                    <i class="ki-solid ki-pencil fs-4 me-2"></i>
                                                    Edit
                                                </a>

                                                <button
                                                    type="button"
                                                    class="btn btn-light-danger btn-sm d-flex align-items-center btn-delete"
                                                    data-id="{{ $mom->id }}">
                                                    <i class="ki-solid ki-trash fs-4 me-2"></i>
                                                    Delete
                                                </button>

                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>

                        @endforeach

                    </div>
                </div>

            @empty
                {{-- EMPTY STATE --}}
                <div class="w-100">
                    <div class="text-center py-15">
                        <i class="ki-solid ki-calendar-remove fs-3x text-muted mb-4"></i>

                        <h4 class="text-gray-700 mb-2">
                            Belum ada Minutes of Meeting
                        </h4>

                        <div class="text-muted fs-7 mb-4">
                            Data MoM belum tersedia atau tidak sesuai dengan filter
                        </div>

                        <a href="{{ route('minutes-of-meeting.create') }}"
                            class="btn btn-primary btn-sm">
                            <i class="ki-solid ki-plus fs-5 me-1"></i>
                            Buat MoM Baru
                        </a>
                    </div>
                </div>
            @endforelse

        </div>
    </div>
</div>

{{-- MODAL SHOW MoM --}}
<div class="modal fade" id="modalShowMom" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold">Detail Minutes of Meeting</h5>
                <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>

            <div class="modal-body py-10">
                <input type="hidden" id="show_id">

                <div class="row g-7">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Project</label>
                        <input type="text" id="show_project_name" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Topik Pembahasan</label>
                        <input type="text" id="show_topic" class="form-control form-control-solid" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Tanggal</label>
                        <input type="text" id="show_meeting_date" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Waktu</label>
                        <input type="text" id="show_meeting_time" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Lokasi</label>
                        <input type="text" id="show_location" class="form-control form-control-solid" readonly>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-gray-700">Peserta</label>
                        <textarea id="show_participants" class="form-control form-control-solid" rows="2" readonly></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-gray-700">Hasil Pembahasan</label>
                        <textarea id="show_discussion_result" class="form-control form-control-solid" rows="4" readonly></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Tindak Lanjut Klien</label>
                        <textarea id="show_client_tasks" class="form-control form-control-solid border-light-primary" rows="4" readonly></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Tindak Lanjut Developer</label>
                        <textarea id="show_developer_tasks" class="form-control form-control-solid border-light-success" rows="4" readonly></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Note Lampiran</label>
                        <textarea id="show_note" class="form-control form-control-solid" rows="2" readonly></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">File</label>
                        <input type="text" id="show_attachments" class="form-control form-control-solid mb-3" readonly>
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