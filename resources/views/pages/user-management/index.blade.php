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
                    @include('pages.user-management.components.form')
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
    <script>
    let userTable = null;

    $(document).ready(function () {

        // INIT DATATABLE
        userTable = $('#tableUsers').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('user-management.datatable') }}",
            order: [[1, 'asc']],
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'name' },
                { data: 'email' },
                {
                    data: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-end'
                }
            ]
        });

    });

    // SUBMIT FORM AJAX
    $(document).on('submit', '#userForm', function (e) {
        e.preventDefault();

        let form = $(this);
        let btn = $('#btnSubmit');

        btn.prop('disabled', true);
        btn.find('.indicator-label').addClass('d-none');
        btn.find('.indicator-progress').removeClass('d-none');

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            success: function (res) {

                $('#kt_modal_create_user').modal('hide');
                form.trigger('reset');

                userTable.ajax.reload(null, false);

                Swal.fire({
                    icon: res.status,
                    title: res.title,
                    text: res.message,
                    timer: 2000,
                    showConfirmButton: false
                });

            },
            error: function (xhr) {

                btn.prop('disabled', false);
                btn.find('.indicator-label').removeClass('d-none');
                btn.find('.indicator-progress').addClass('d-none');

                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let message = Object.values(errors)[0][0];

                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi gagal',
                        text: message
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });
</script>

@endpush