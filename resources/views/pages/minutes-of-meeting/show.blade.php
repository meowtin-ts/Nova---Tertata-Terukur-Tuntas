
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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold">List Minutes of Meeting</h3>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="tablemoms">
                <thead>
                    <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                        <th class="w-10px">No</th>
                        <th>Project</th>
                        <th>Meeting Date</th>
                        <th>Meeting Time</th>
                        <th>Location</th>
                        <th>Topic</th>
                        <th class="text-end min-w-100px">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
$(function () {

    let table = $('#tablemoms').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('minutes-of-meeting.datatable') }}",
        order: [[2, 'desc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'project_name' },
            { data: 'meeting_date' },
            { data: 'meeting_time' },
            { data: 'location' },
            { data: 'topic' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' }
        ]
    });

    // DELETE
    $('#tablemoms').on('click', '.btn-delete', function () {
        let id = $(this).data('id');

        Swal.fire({
            title: 'Hapus MoM?',
            text: 'MoM yang dihapus tidak dapat dikembalikan',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#f1416c'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('minutes-of-meeting') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function (res) {
                        table.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'MoM berhasil dihapus');
                    },
                    error: function () {
                        mandalaToast('Gagal menghapus MoM', 'error');
                    }
                });
            }
        });
    });

    // EDIT
    $('#tablemoms').on('click', '.btn-edit', function () {
        let id = $(this).data('id');
        window.location.href = "{{ url('minutes-of-meeting') }}/" + id + "/edit";
    });

    // SHOW
    $('#tablemoms').on('click', '.btn-show', function () {
        let id = $(this).data('id');
        window.location.href = "{{ url('minutes-of-meeting') }}/" + id;
    });

});
</script>
@endpush

