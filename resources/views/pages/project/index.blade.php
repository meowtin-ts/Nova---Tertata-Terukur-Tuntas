@extends('layouts.app')

@section('action')
    <a href="{{ route('project.export') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
        data-nova-export-link="{{ route('project.export') }}" data-turbo="false">
        <span data-i18n="common.export">Export</span>
    </a>
    @can('manage-projects')
        <button type="button" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalImportProject">
            <span data-i18n="common.import">Import</span>
        </button>
        <a href="{{ route('project.create') }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="project.add">Tambah Project</span>
        </a>
    @endcan
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="project.title">Daftar Project</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="projectSearch"
                :search-value="$searchValue"
                search-placeholder="Cari nama, kode, klien, status..."
                search-placeholder-i18n="project.search_placeholder"
                sort-id="projectSortBtn"
                :sort-dir="$sortDir"
                reset-id="projectResetBtn"
                :filters="$projectFilters"
            />

            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableProject">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px" data-i18n="project.col_no">No</th>
                            <th data-i18n="project.col_name">Nama Project</th>
                            <th data-i18n="project.col_client">Client</th>
                            <th data-i18n="project.col_status">Status</th>
                            <th data-i18n="project.col_phase">Phase</th>
                            <th data-i18n="project.col_created_by">Dibuat Oleh</th>
                            <th class="text-end min-w-120px" data-i18n="project.col_action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <x-ui.floating-pagination table-id="tableProject" />
        </div>
    </div>
@endsection

@push('modals')
    @include('pages.project.modals.show-project-modal')
    @can('manage-projects')
        <x-ui.import-modal
            id="modalImportProject"
            :action="route('project.import')"
            title="Import Project dari CSV"
            :columns="['project_name', 'client_name', 'status', 'phase', 'priority', 'progress', 'start_date', 'end_date', 'pic_internal']"
            :template-url="route('project.export', ['template' => 1])"
        />
    @endcan
@endpush

@push('scripts')
    @include('pages.project.scripts.script')

    <div
        class="d-none"
        data-nova-page="project-index"
        data-nova-config="{{ $projectIndexConfigJson }}"
    ></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
@endpush
