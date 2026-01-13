@extends('base')

@push('styles')
    <link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet">
@endpush

@section('action')
    {{-- <a href="{{ route('userManagement.create') }}"
   class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
    <i class="ki-duotone ki-plus fs-4 me-1"></i>
    Add User
</a> --}}

    <a href="#" class="btn btn-flex btn-primary h-40px fs-7 fw-bold" data-bs-toggle="modal"
        data-bs-target="#kt_modal_create_user">
        <i class="ki-duotone ki-plus fs-4 me-1"></i>
        Add User
    </a>
@endsection

@section('content')
    <div class="modal fade" id="kt_modal_create_user" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h2 class="fw-bold">Create User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-2"></i>
                    </button>
                </div>

                <div class="modal-body">
                    @include('pages.user-management.components.form', ['action' => route('user-management.store'), 'method' => 'POST'])
                </div>

            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            Ini dashboard
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableUsers">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px">No</th>
                            <th>Name</th>
                            <th>Email</th>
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
    <script src="{{ asset('plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
    <script>
        new FullCalendar.Calendar(...)
    </script>
    <script>
        $(function() {

            let table = $('#tableUsers').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('user-management.datatable') }}",
                order: [
                    [1, 'asc']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'email'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-end'
                    }
                ]
            });

            // DELETE
            $('#tableUsers').on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    title: 'Hapus User?',
                    text: 'User yang dihapus tidak dapat dikembalikan',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#f1416c'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('user-management') }}/" + id,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                table.ajax.reload(null, false);
                                mandalaToast(res.message ?? 'User berhasil dihapus');
                            },
                            error: function() {
                                mandalaToast('Gagal menghapus user', 'error');
                            }
                        });
                    }
                });
            });

            $('#tableProject').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                window.location.href = "{{ url('project') }}/" + id + "/edit";
            });

        });
    </script>
@endpush
