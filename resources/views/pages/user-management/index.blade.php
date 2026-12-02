@extends('base')

@push('styles')
    <link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet">
@endpush

@section('action')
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
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">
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
                <div class="modal-header">
                    <h2 class="fw-bold">Detail User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="ki-duotone ki-cross fs-2"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="text-center text-muted" id="showUserContent">Loading...</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_edit_user" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Edit User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="ki-duotone ki-cross fs-2"></i>
                    </button>
                </div>

                <div class="modal-body" id="editUserContent">
                    <div class="text-center text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">User Management</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="userSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari nama, email, PIC, role..."
                sort-id="userSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="userResetBtn"
            >
                <x-slot:filters>
                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterUserRole"
                            placeholder="Semua Role"
                            search-placeholder="Cari role..."
                            size="sm"
                        >
                            <option value="">Semua Role</option>
                            @if (auth()->user()->role === 'admin')
                                <option value="manager" @selected(request('role') === 'manager')>Manager</option>
                            @endif
                            <option value="staff" @selected(request('role') === 'staff')>Staff</option>
                        </x-ui.searchable-select>
                    </div>

                    @if (auth()->user()->role === 'admin')
                        <div class="nova-filter-item">
                            <x-ui.searchable-select
                                id="filterUserManager"
                                placeholder="Semua Manager"
                                search-placeholder="Cari manager..."
                                size="sm"
                            >
                                <option value="">Semua Manager</option>
                                <option value="none" @selected(request('manager_id') === 'none')>Tanpa Manager</option>
                                @foreach ($managers as $m)
                                    <option value="{{ $m->id }}" @selected((string) request('manager_id') === (string) $m->id)>
                                        {{ $m->name }}
                                    </option>
                                @endforeach
                            </x-ui.searchable-select>
                        </div>
                    @endif

                    <div class="nova-filter-item">
                        <x-ui.date-picker
                            id="filterUserDateRange"
                            mode="range"
                            size="sm"
                            :value="request('date_range', '')"
                            placeholder="Rentang tanggal..."
                        />
                    </div>
                </x-slot:filters>
            </x-ui.filter-bar>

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
