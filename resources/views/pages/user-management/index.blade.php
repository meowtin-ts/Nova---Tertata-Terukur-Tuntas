@extends('layouts.app')

@push('styles')
    <link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet">
@endpush

@section('action')
    <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal"
        data-bs-target="#kt_modal_create_user">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"/><path d="M5 12h14"/>
        </svg>
        <span data-i18n="users.add">Tambah User</span>
    </button>
@endsection

@section('content')
    @php
        $roleOptions = [];
        if (auth()->user()->role === 'admin') {
            $roleOptions[] = ['value' => 'manager', 'label' => 'Manager'];
        }
        $roleOptions[] = ['value' => 'staff', 'label' => 'Staff'];

        $userFilters = [
            [
                'type' => 'select',
                'id' => 'filterUserRole',
                'name' => 'role',
                'placeholder' => 'Semua Role',
                'placeholderI18n' => 'users.all_role',
                'searchPlaceholder' => 'Cari role...',
                'value' => request('role', ''),
                'options' => $roleOptions,
            ],
        ];

        if (auth()->user()->role === 'admin') {
            $managerOptions = [
                ['value' => 'none', 'label' => 'Tanpa Manager', 'i18n' => 'users.no_manager'],
            ];
            foreach ($managers as $m) {
                $managerOptions[] = ['value' => (string) $m->id, 'label' => $m->name];
            }
            $userFilters[] = [
                'type' => 'select',
                'id' => 'filterUserManager',
                'name' => 'manager_id',
                'placeholder' => 'Semua Manager',
                'placeholderI18n' => 'users.all_manager',
                'searchPlaceholder' => 'Cari manager...',
                'value' => (string) request('manager_id', ''),
                'options' => $managerOptions,
            ];
        }

        $userFilters[] = [
            'type' => 'date-range',
            'id' => 'filterUserDateRange',
            'name' => 'date_range',
            'placeholder' => 'Rentang tanggal...',
            'placeholderI18n' => 'common.date_range_placeholder',
            'value' => request('date_range', ''),
        ];
    @endphp

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="users.title">Manajemen User</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="userSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari nama, email, PIC, role..."
                search-placeholder-i18n="users.search_placeholder"
                sort-id="userSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="userResetBtn"
                :filters="$userFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableUsers">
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
    <div class="modal fade" id="kt_modal_create_user" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold mb-0" data-i18n="users.create">Buat User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body">
                    @include('pages.user-management.components.form')
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_show_user" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold mb-0" data-i18n="users.detail">Detail User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>
                <div class="modal-body">
                    <div class="text-center text-muted" id="showUserContent" data-i18n="common.loading">Memuat data...</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_edit_user" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold mb-0" data-i18n="users.edit">Edit User</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body" id="editUserContent">
                    <div class="text-center text-muted" data-i18n="common.loading">Memuat data...</div>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    @include('pages.user-management.scripts.script')
@endpush
