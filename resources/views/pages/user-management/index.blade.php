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

    <div class="modal fade" id="kt_modal_show_user" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-body">
                    <div class="text-center text-muted" id="showUserContent">Loading...</div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_edit_user" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h2 class="fw-bold">Edit User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-2"></i>
                    </button>
                </div>

                <div class="modal-body" id="editUserContent">
                    <div class="text-center text-muted">Loading...</div>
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
                            <th></th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="min-w-100px">Action</th>
                            {{-- <th></th> --}}
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('pages.user-management.scripts.script')
@endpush
