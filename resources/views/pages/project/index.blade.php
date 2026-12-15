@extends('layouts.app')

@section('action')
    @can('manage-projects')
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
    {{-- MODAL SHOW PROJECT (READ-ONLY) --}}
    <div class="modal fade" id="modalShowProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-3 fw-bold" data-i18n="project.detail">Detail Project</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body py-6">
                    <div class="nova-detail-stack">
                        {{-- 1. INFORMASI PROJECT --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.info_section">Informasi Project</h6>
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_code">Kode Project</span>
                                        <span class="nova-detail-field__value" id="show_project_code">-</span>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_name">Nama Project</span>
                                        <span class="nova-detail-field__value" id="show_project_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_client">Client</span>
                                        <span class="nova-detail-field__value" id="show_client_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_status">Status</span>
                                        <div><span class="badge badge-light-primary" id="show_status">-</span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_phase">Phase</span>
                                        <div><span class="badge badge-light-dark" id="show_phase">-</span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.field_priority">Prioritas</span>
                                        <span class="nova-detail-field__value text-capitalize" id="show_priority">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.start_date">Tanggal Mulai</span>
                                        <span class="nova-detail-field__value" id="show_start_date">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="project.end_date">Tanggal Selesai</span>
                                        <span class="nova-detail-field__value" id="show_end_date">-</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="nova-detail-field">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="nova-detail-field__label" data-i18n="report.col_progress">Progres</span>
                                            <span class="fs-8 fw-bold text-primary" id="show_progress_text">0%</span>
                                        </div>
                                        <div class="progress h-10px mt-1">
                                            <div id="show_progress_bar" class="progress-bar bg-primary" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        {{-- 2. DESKRIPSI --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_description">Deskripsi</h6>
                            <div class="nova-detail-rich" id="show_description">
                                <span class="text-muted">-</span>
                            </div>
                        </section>

                        {{-- 3. DOKUMEN PROJECT --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_documents">Dokumen Project</h6>
                            <div id="show_document_list">
                                <span class="text-muted">-</span>
                            </div>
                        </section>

                        {{-- 4. DAFTAR TUGAS --}}
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="project.field_tasks">Daftar Tugas</h6>
                            <div id="show_task_list">
                                <span class="text-muted">-</span>
                            </div>
                        </section>
                    </div>
                </div>

                <div class="modal-footer border-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                    <a href="#" id="showProjectPageLink" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                        <span data-i18n="project.open_workspace">Buka Detail & Kanban</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    <div
        class="d-none"
        data-nova-page="project-index"
        data-nova-config="{{ json_encode([
            'datatableUrl' => route('project.datatable'),
            'baseUrl' => url('project'),
            'documentDownloadBaseUrl' => url('project/document/download'),
            'taskBaseUrl' => url('project-task'),
            'progressBaseUrl' => url('project-progress'),
            'hasErrors' => $errors->any(),
        ]) }}"
    ></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
@endpush
