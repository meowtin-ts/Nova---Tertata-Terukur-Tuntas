@extends('base')

@push('styles')
    <link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet">
@endpush

@section('action')
    <a href="{{ route('minutes-of-meeting.create') }}"
       class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
        <i class="ki-duotone ki-plus fs-4 me-1"></i>
        Add MoM
    </a>
@endsection

@section('content')
    {{-- =======================
        TABLE LIST
    ======================== --}}
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">List Minutes of Meeting</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table id="tablemoms"
                       class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px">No</th>
                            <th>Project</th>
                            <th>Meeting Date</th>
                            <th>Meeting Time</th>
                            <th>Location</th>
                            <th>Topic</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- =======================
        MODAL SHOW MoM
    ======================== --}}
    <div class="modal fade" id="modalShowMoM" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" id="formShowMoM">
                <div class="modal-header">
                    <h5 class="modal-title">Detail MoM</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary"
                         data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="show_id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="fw-semibold">Project</label>
                            <input id="show_project_name"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Meeting Date</label>
                            <input id="show_meeting_date"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Meeting Time</label>
                            <input id="show_meeting_time"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Location</label>
                            <input id="show_location"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Topic</label>
                            <input id="show_topic"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-12">
                            <label>Participants</label>
                            <textarea id="show_participants"
                                      class="form-control form-control-solid"
                                      disabled></textarea>
                        </div>

                        <div class="col-md-12">
                            <label>Hasil Pembahasan dan Kesepakatan</label>
                            <textarea id="show_discussion_result"
                                      class="form-control form-control-solid"
                                      disabled></textarea>
                        </div>

                        <div class="col-md-12">
                            <label>Note</label>
                            <textarea id="show_note"
                                      class="form-control form-control-solid"
                                      disabled></textarea>
                        </div>

                        <div class="col-md-12">
                            <label>Hal yang Harus Ditindaklanjuti Klien</label>
                            <input id="show_client_tasks"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>

                        <div class="col-md-12">
                            <label>Hal yang Harus Ditindaklanjuti Konsultan / Developer</label>
                            <input id="show_developer_tasks"
                                   class="form-control form-control-solid"
                                   disabled>
                        </div>
                    </div>
                </div>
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

    /* SHOW */
    $('#tablemoms').on('click', '.btn-show', function () {
        const id = $(this).data('id');

        $.get(`{{ url('minutes-of-meeting') }}/${id}`)
            .done(res => {
                const d = res.data;
                $('#show_project_name').val(d.project_name);
                $('#show_meeting_date').val(d.meeting_date);
                $('#show_meeting_time').val(d.meeting_time);
                $('#show_location').val(d.location);
                $('#show_topic').val(d.topic);
                $('#show_participants').val(d.participants);
                $('#show_discussion_result').val(d.discussion_result);
                $('#show_client_tasks').val(d.client_tasks);
                $('#show_developer_tasks').val(d.developer_tasks);
                $('#show_note').val(d.note);
                $('#modalShowMoM').modal('show');
            })
            .fail(() => mandalaToast('Gagal mengambil data MoM', 'error'));
    });

    /* EDIT */
    $('#tablemoms').on('click', '.btn-edit', function () {
        const id = $(this).data('id');

        $.get(`{{ url('minutes-of-meeting') }}/${id}/edit`)
            .done(res => {
                const d = res.data;
                $('#edit_id').val(d.id);
                $('#edit_meeting_datetime').val(`${d.meeting_date}T${d.meeting_time.substring(0,5)}`);
                $('#edit_location').val(d.location);
                $('#edit_topic').val(d.topic);
                $('#edit_project_id').val(d.project_id);
                $('#formEditMoM').attr('action', `{{ url('minutes-of-meeting') }}/${id}`);
                $('#modalEditMoM').modal('show');
            })
            .fail(() => mandalaToast('Gagal mengambil data MoM', 'error'));
    });
});

/* SUBMIT EDIT */
$('#formEditMoM').on('submit', function (e) {
    e.preventDefault();

    $.post($(this).attr('action'), $(this).serialize())
        .done(res => {
            $('#modalEditMoM').modal('hide');
            table.ajax.reload(null, false);
            mandalaToast(res.message);
        })
        .fail(() => mandalaToast('Gagal update MoM', 'error'));
});

/* DELETE */
$('#tablemoms').on('click', '.btn-delete', function () {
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
                table.ajax.reload(null, false);
                mandalaToast(res.message);
            });
        }
    });
});
</script>
@endpush
