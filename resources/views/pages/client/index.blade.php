@extends('layouts.app')

@section('action')
    @can('manage-clients')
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
                <table id="clientTable" class="table align-middle table-row-dashed fs-6 gy-5">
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

@push('modals')
    {{-- MODAL ADD CLIENT --}}
    <div class="modal fade" id="modalAddClient" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formAddClient" method="POST" action="{{ route('client.store') }}" class="modal-content">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="client.add">Tambah Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">
                        ✕
                    </button>
                </div>

                <div class="modal-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="add_client_name" data-i18n="client.field_name">Nama Client</label>
                            <input id="add_client_name" name="client_name" class="form-control form-control-solid" required>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_client_type" data-i18n="client.field_type">Tipe Client</label>
                            <select id="add_client_type" name="client_type" data-nova-select data-placeholder="-- Pilih --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                                <option value="" data-i18n="common.select_placeholder">-- Pilih --</option>
                                <option value="Pemerintah" data-i18n="client.type_gov">Pemerintah</option>
                                <option value="Swasta" data-i18n="client.type_private">Swasta</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_pic_name" data-i18n="client.field_pic">Nama PIC</label>
                            <input id="add_pic_name" name="pic_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_email" data-i18n="client.field_email">Email</label>
                            <input id="add_email" type="email" name="email" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_address" data-i18n="client.field_address">Alamat</label>
                            <input id="add_address" type="text" name="address" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_phone" data-i18n="client.field_phone">Telepon</label>
                            <input id="add_phone" name="phone" class="form-control form-control-solid">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label" data-i18n="common.save">Simpan</span>
                        <span class="indicator-progress d-none">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            <span data-i18n="common.saving">Menyimpan...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL UPDATE CLIENT --}}
    <div class="modal fade" id="modalEditClient" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formEditClient" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="client.edit">Edit Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="edit_client_name" data-i18n="client.field_name">Nama Client</label>
                            <input id="edit_client_name" name="client_name" class="form-control form-control-solid" required>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_client_type" data-i18n="client.field_type">Tipe Client</label>
                            <select id="edit_client_type" name="client_type" data-nova-select data-placeholder="-- Pilih --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                                <option value="" data-i18n="common.select_placeholder">-- Pilih --</option>
                                <option value="Pemerintah" data-i18n="client.type_gov">Pemerintah</option>
                                <option value="Swasta" data-i18n="client.type_private">Swasta</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_pic_name" data-i18n="client.field_pic">Nama PIC</label>
                            <input id="edit_pic_name" name="pic_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_phone" data-i18n="client.field_phone">Telepon</label>
                            <input id="edit_phone" name="phone" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_address" data-i18n="client.field_address">Alamat</label>
                            <input id="edit_address" name="address" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_email" data-i18n="client.field_email">Email</label>
                            <input id="edit_email" name="email" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_status" data-i18n="client.col_status">Status</label>
                            <select id="edit_status" name="status" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                                <option value="active" data-i18n="common.active">Aktif</option>
                                <option value="inactive" data-i18n="common.inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label" data-i18n="common.update">Perbarui</span>
                        <span class="indicator-progress d-none">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            <span data-i18n="common.processing">Memproses...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL SHOW CLIENT (READ-ONLY) --}}
    <div class="modal fade" id="modalShowClient" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div id="formShowClient" class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-3 fw-bold" data-i18n="client.detail">Detail Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>

                <div class="modal-body py-6">
                    <input type="hidden" id="show_id" name="id">

                    <div class="nova-detail-stack">
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="client.info_section">Informasi Client</h6>
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.col_code">Kode</span>
                                        <span class="nova-detail-field__value" id="show_client_code">-</span>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.field_name">Nama Client</span>
                                        <span class="nova-detail-field__value" id="show_client_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.field_type">Tipe Client</span>
                                        <span class="nova-detail-field__value text-capitalize" id="show_client_type">-</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.col_status">Status</span>
                                        <div><span class="badge badge-light-primary text-capitalize" id="show_status">-</span></div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="client.contact_section">Kontak & PIC</h6>
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.field_pic">Nama PIC</span>
                                        <span class="nova-detail-field__value" id="show_pic_name">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.field_email">Email</span>
                                        <span class="nova-detail-field__value" id="show_email">-</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="client.field_phone">Telepon</span>
                                        <span class="nova-detail-field__value" id="show_phone">-</span>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="client.field_address">Alamat</h6>
                            <div class="nova-detail-rich" id="show_address">
                                <span class="text-muted">-</span>
                            </div>
                        </section>

                        <section class="nova-detail-section">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="nova-detail-section__title mb-0" data-i18n="client.projects_section">Daftar Project</h6>
                                    <span class="badge badge-light-primary" id="show_client_projects_count">0</span>
                                </div>
                                <button type="button" id="show_client_projects_toggle" class="btn btn-sm btn-light d-none" aria-expanded="false">
                                    <span id="show_client_projects_toggle_label">Lihat Semua</span>
                                </button>
                            </div>
                            <div id="show_client_projects_dropdown_wrap" class="mb-3 d-none">
                                <select id="show_client_projects_select" class="form-select form-select-sm form-select-solid" aria-label="Pilih project client">
                                    <option value="">-- Pilih / Cari Project --</option>
                                </select>
                            </div>
                            <div id="show_client_projects_list">
                                <span class="text-muted" data-i18n="client.no_projects">Belum ada project untuk client ini.</span>
                            </div>
                            <div id="show_client_projects_extra" class="mt-2 d-none"></div>
                        </section>
                    </div>
                </div>

                <div class="modal-footer border-0 d-flex justify-content-end">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    <div
        class="d-none"
        data-nova-page="client-index"
        data-nova-config="{{ json_encode([
            'datatableUrl' => route('client.datatable'),
            'baseUrl' => url('client'),
            'projectBaseUrl' => url('project'),
        ]) }}"
    ></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
@endpush


