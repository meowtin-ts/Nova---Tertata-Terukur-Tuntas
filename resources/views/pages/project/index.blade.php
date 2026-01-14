@extends('layouts.app')

@push('styles')
<link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet">
@endpush

@section('action')
<a href="{{ route('project.create') }}"
   class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
    <i class="ki-duotone ki-plus fs-4 me-1"></i>
    Add Project
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold">List Project</h3>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableProject">
                <thead>
                    <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                        <th class="w-10px">No</th>
                        <th>Project Name</th>
                        <th>Client</th>
                        <th>Status</th>
                        <th>Phase</th>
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
{{-- Pastikan di layouts.app TIDAK load datatables.bundle.js lagi --}}
<script src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}"></script>

<script>
$(document).ready(function () {

    let table;

    // Cegah "Cannot reinitialise DataTable"
    if ($.fn.DataTable.isDataTable('#tableProject')) {
        $('#tableProject').DataTable().destroy();
    }

    table = $('#tableProject').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('project.datatable') }}",
        order: [[1, 'asc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'project_name' },
            { data: 'client' },
            { data: 'status', orderable: false, searchable: false },
            { data: 'phase' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        language: {
            processing: "Loading data..."
        }
    });

    /* =========================
       DELETE
    ========================== */
    $('#tableProject').on('click', '.btn-delete', function () {
        let id = $(this).data('id');

        Swal.fire({
            title: 'Hapus Project?',
            text: 'Project yang dihapus tidak dapat dikembalikan',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#f1416c'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('project') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function (res) {
                        table.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'Project berhasil dihapus');
                    },
                    error: function () {
                        mandalaToast('Gagal menghapus project', 'error');
                    }
                });
            }
        });
    });

    /* =========================
       EDIT
    ========================== */
    $('#tableProject').on('click', '.btn-edit', function () {
        let id = $(this).data('id');
        window.location.href = "{{ url('project') }}/" + id + "/edit";
    });

    /* =========================
       SHOW / DETAIL
    ========================== */
    $('#tableProject').on('click', '.btn-show', function () {
        let id = $(this).data('id');
        window.location.href = "{{ url('project') }}/" + id;
    });

});
</script>
@endpush
