@extends('layouts.app')

@section('action')
    <a href="{{ route('client.export') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-nova-export-link="{{ route('client.export') }}" data-turbo="false">
        <span data-i18n="common.export">Export</span>
    </a>
    @can('manage-clients')
        <button type="button" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalImportClient">
            <span data-i18n="common.import">Import</span>
        </button>
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal"
            data-bs-target="#modalAddClient">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="client.add">Tambah Client</span>
        </button>
    @endcan
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="client.title">Daftar Client</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="clientSearch"
                :search-value="$searchValue"
                search-placeholder="Cari kode, nama client, PIC, email, telepon..."
                search-placeholder-i18n="client.search_placeholder"
                sort-id="clientSortBtn"
                :sort-dir="$sortDir"
                reset-id="clientResetBtn"
                :filters="$clientFilters"
            />

            {{-- TABLE CLIENT --}}
            <div class="table-responsive">
                <table id="clientTable" data-nova-page="client-index"
                        data-nova-config="{{ $clientConfigJson }}" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="client.col_no">No</th>
                            <th data-i18n="client.col_code">Kode</th>
                            <th data-i18n="client.col_name">Nama Client</th>
                            <th data-i18n="client.col_pic">PIC</th>
                            <th data-i18n="client.col_email">Email</th>
                            <th data-i18n="client.col_phone">No Telepon</th>
                            <th data-i18n="client.col_address">Alamat</th>
                            <th data-i18n="client.col_status">Status</th>
                            <th class="text-center" data-i18n="client.col_action">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <x-ui.floating-pagination table-id="clientTable" />
        </div>
    </div>
@endsection

{{-- MODALS --}}
@push('modals')
    {{-- MODAL ADD CLIENT --}}
    @include('pages.client.modals.add-client-modal')

    {{-- MODAL UPDATE CLIENT --}}
    @include('pages.client.modals.update-client-modal')

    {{-- MODAL SHOW CLIENT (READ-ONLY) --}}
    @include('pages.client.modals.show-client-modal')

    @can('manage-clients')
        <x-ui.import-modal
            id="modalImportClient"
            :action="route('client.import')"
            title="Import Client dari CSV"
            :columns="['client_code', 'client_name', 'client_type', 'pic_name', 'email', 'phone', 'address', 'status']"
            :template-url="route('client.export', ['template' => 1])"
        />
    @endcan

@endpush

@push('scripts')
    @include("pages.client.scripts.script")

    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
@endpush


