@extends('base')

@section('action')
<a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">Add MoM</a>
@endsection

@section('content')
<div class="card mb-5">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">

            <!-- Date Range -->
            <input class="form-control form-control-solid w-300px"
                placeholder="20/07/2025 - 31/12/2025"/>

            <!-- Filter pekerjaan -->
            <select class="form-select form-select-solid w-300px">
                <option>Filter berdasarkan pekerjaan</option>
                <option>BOQ A.1</option>
                <option>BOQ A.2</option>
            </select>

            <div class="ms-auto d-flex gap-2">
                <button class="btn btn-warning btn-sm">
                    <i class="ki-solid ki-arrows-circle fs-4"></i>
                    Muat Ulang
                </button>
            </div>
        </div>

        <!-- Category Pills -->
        <div class="d-flex flex-wrap gap-2">
            <span class="badge badge-light-primary">Notulensi Rapat</span>
            <span class="badge badge-light-success">Berita Acara</span>
            <span class="badge badge-light-info">Surat</span>
            <span class="badge badge-light-warning">Dokumen Lain</span>
            <span class="badge badge-light-dark">Semua</span>
        </div>

    </div>
</div>

<div class="card">
    <div class="card-body overflow-auto">

        <div class="d-flex gap-6" style="min-width: max-content">

            @foreach ($item as $mom)

            <div class="w-350px">

                <h4 class="text-gray-700 mb-5 text-center">
                    October 2025
                </h4>

                <div class="timeline">

                    <!-- ITEM -->
                    <div class="timeline-item">

                        <div class="timeline-line"></div>

                        <div class="timeline-icon symbol symbol-circle symbol-35px">
                            <div class="symbol-label bg-light-info">
                                <i class="ki-duotone ki-message-text fs-4 text-info"></i>
                            </div>
                        </div>

                        <div class="timeline-content mb-6 mt-n1">

                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="fw-bold fs-6">{{$mom->meeting_date}}</div>

                                    <span class="badge badge-light mb-3">
                                        {{$mom->project->project_name}}
                                    </span>

                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span>{{$mom->project->status}}</span>
                                        <span class="fw-semibold">{{$mom->meeting_time}}</span>
                                    </div>

                                    <div class="text-muted fs-7 mb-3">
                                        {{$mom->topic}}
                                    </div>

                                    <hr>

                                    <div class="d-flex flex-column gap-2">
                                        <a href="#" class="btn btn-light-danger btn-sm d-flex align-items-center justify-content-start">
                                            <i class="ki-solid ki-file fs-4 me-2"></i>
                                            Surat_Konfirmasi.pdf
                                        </a>

                                        <a href="{{ route('minutes-of-meeting.index', $mom->id) }}" 
                                        class="btn btn-light-primary btn-sm d-flex align-items-center justify-content-start">
                                            <i class="ki-solid ki-eye fs-4 me-2"></i>
                                            Detail
                                        </a>

                                        <button type="button" 
                                                class="btn btn-light-success btn-sm d-flex align-items-center justify-content-start btn-edit" 
                                                data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-pencil fs-4 me-2"></i>
                                            Edit
                                        </button>

                                        <button type="button" 
                                                class="btn btn-light-danger btn-sm d-flex align-items-center justify-content-start btn-delete" 
                                                data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-trash fs-4 me-2"></i>
                                            Delete
                                        </button>
                                    </div>


                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- END ITEM -->

                </div>
            </div>
            @endforeach
            <!-- END BULAN -->
        </div>
    </div>
</div>

{{-- =======================
        MODAL EDIT MoM
    ======================== --}}
    <div class="modal fade" id="modalEditMoM" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formEditMoM" method="POST" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Edit MoM</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary"
                         data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-4">
                            <label class="required form-label">Hari / Tanggal</label>
                            <input type="datetime-local"
                                   id="edit_meeting_datetime"
                                   name="meeting_datetime"
                                   class="form-control form-control-solid">
                        </div>

                        <div class="col-md-4">
                            <label class="required form-label">Tempat</label>
                            <input type="text"
                                   id="edit_location"
                                   name="location"
                                   class="form-control form-control-solid">
                        </div>

                        <div class="col-md-4">
                            <label class="required form-label">Topik Pembahasan</label>
                            <input type="text"
                                   id="edit_topic"
                                   name="topic"
                                   class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="required form-label">Pekerjaan</label>
                            <select id="edit_project_id"
                                    name="project_id"
                                    class="form-select form-select-solid"
                                    required>
                                <option value="">-- Pilih Project --</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">
                                        {{ $project->project_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}"></script>

<script>
/* =======================
   GLOBAL CONFIG
======================= */
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
    }
});

window.mandalaToast = function (message, type = 'success') {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: type,
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
};

let table;

/* =======================
   DOCUMENT READY
======================= */
$(document).ready(function () {

    table = $('#tablemoms').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('minutes-of-meeting.datatable') }}",
        order: [[1, 'desc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'project_name' },
            { data: 'meeting_date' },
            { data: 'meeting_time' },
            { data: 'location', defaultContent: '-' },
            { data: 'topic', defaultContent: '-' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' }
        ]
    });


   /* =======================
   EDIT
======================= */
$(document).on('click', '.btn-edit', function () {
    const id = $(this).data('id');

    $.get(`{{ url('minutes-of-meeting') }}/${id}/edit`)
        .done(res => {
            const d = res.data;

            $('#edit_id').val(d.id);
            $('#edit_meeting_datetime').val(
                `${d.meeting_date}T${d.meeting_time.substring(0,5)}`
            );
            $('#edit_location').val(d.location);
            $('#edit_topic').val(d.topic);
            $('#edit_project_id').val(d.project_id);

            $('#formEditMoM').attr(
                'action',
                `{{ url('minutes-of-meeting') }}/${id}`
            );

            $('#modalEditMoM').modal('show');
        })
        .fail(() => mandalaToast('Gagal mengambil data MoM', 'error'));
});

/* =======================
   SUBMIT EDIT
======================= */
$('#formEditMoM').on('submit', function (e) {
    e.preventDefault();

    $.post($(this).attr('action'), $(this).serialize())
        .done(res => {
            $('#modalEditMoM').modal('hide');
            mandalaToast(res.message);
            location.reload(); // 🔥 refresh timeline
        })
        .fail(() => mandalaToast('Gagal update MoM', 'error'));
});

/* =======================
   DELETE
======================= */
$(document).on('click', '.btn-delete', function () {
    const id = $(this).data('id');

    Swal.fire({
        title: 'Are you sure?',
        text: 'Data MoM yang dihapus tidak bisa dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then(result => {
        if (result.isConfirmed) {
            $.ajax({
                url: `{{ url('minutes-of-meeting') }}/${id}`,
                type: 'DELETE',
                data: { _token: '{{ csrf_token() }}' }
            }).done(res => {
                mandalaToast(res.message);
                location.reload();
            });
        }
    });
});

</script>
@endpush
