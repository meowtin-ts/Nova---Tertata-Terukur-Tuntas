@extends('layouts.app')

@section('action')
    @can('manage-users')
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal"
            data-bs-target="#kt_modal_create_user">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="users.add">Tambah User</span>
        </button>
    @else
        <span class="badge badge-light-primary px-3 py-2 fs-8">Mode Baca (Read-Only)</span>
    @endcan
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="users.title">Manajemen User</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="userSearch"
                :search-value="$searchValue"
                search-placeholder="Cari nama, email, PIC, role..."
                search-placeholder-i18n="users.search_placeholder"
                sort-id="userSortBtn"
                :sort-dir="$sortDir"
                reset-id="userResetBtn"
                :filters="$userFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableUsers" data-nova-page="user-index"
                    data-nova-config="{{ json_encode([
                        'datatableUrl' => route('user-management.datatable'),
                        'baseUrl' => url('user-management'),
                    ]) }}">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px" data-i18n="users.col_no">No</th>
                            <th></th>
                            <th data-i18n="users.col_name">Nama</th>
                            <th data-i18n="users.col_email">Email</th>
                            <th data-i18n="users.col_role">Role</th>
                            <th class="min-w-120px text-end" data-i18n="users.col_action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="tableUsers" />
        </div>
    </div>
@endsection

@push('modals')
    @include('pages.user-management.modals.create-user-modal')
    @include('pages.user-management.modals.edit-user-modal')
@endpush

@push('scripts')
    @include('pages.user-management.scripts.index')
@endpush
