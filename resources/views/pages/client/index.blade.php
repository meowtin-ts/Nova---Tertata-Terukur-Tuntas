@extends('layouts.app')

@section('action')
    @if (auth()->user()->role !== 'staff')
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-bs-toggle="modal"
            data-bs-target="#modalAddClient">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="client.add">Tambah Client</span>
        </button>
    @endif
@endsection

@section('content')
    @php
        $clientFilters = [
            [
                'type' => 'select',
                'id' => 'filterClientType',
                'name' => 'client_type',
                'placeholder' => 'Semua Tipe',
                'placeholderI18n' => 'client.all_type',
                'searchPlaceholder' => 'Cari tipe client...',
                'value' => request('client_type', ''),
                'options' => [
                    ['value' => 'Pemerintah', 'label' => 'Pemerintah', 'i18n' => 'client.type_gov'],
                    ['value' => 'Swasta', 'label' => 'Swasta', 'i18n' => 'client.type_private'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterClientStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'client.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => request('status', ''),
                'options' => [
                    ['value' => 'active', 'label' => 'Aktif', 'i18n' => 'common.active'],
                    ['value' => 'inactive', 'label' => 'Nonaktif', 'i18n' => 'common.inactive'],
                ],
            ],
            [
                'type' => 'date-range',
                'id' => 'filterClientDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => request('date_range', ''),
            ],
        ];
    @endphp

    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold" data-i18n="client.title">Daftar Client</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="clientSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari kode, nama client, PIC, email, telepon..."
                search-placeholder-i18n="client.search_placeholder"
                sort-id="clientSortBtn"
                :sort-dir="request('sort', 'asc')"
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
    <div class="d-none" data-nova-page="client-index"></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['client-index'] = function() {
            if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
                console.warn('NovaUI dependencies not ready');
                return;
            }
            const tableEl = document.getElementById('clientTable');
            if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
            tableEl.dataset.novaPageInit = 'true';

            const state = {
                search: NovaUI.queryParams.get('search', $('#clientSearch').val() || ''),
                client_type: NovaUI.queryParams.get('client_type', $('#filterClientType').val() || ''),
                status: NovaUI.queryParams.get('status', $('#filterClientStatus').val() || ''),
                date_range: NovaUI.queryParams.get('date_range', $('#filterClientDateRange').val() || ''),
                sort: NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
            };

            $('#clientSearch').val(state.search);
            $('#filterClientType').val(state.client_type).trigger('change');
            $('#filterClientStatus').val(state.status).trigger('change');
            if (state.date_range) {
                $('#filterClientDateRange').val(state.date_range);
                NovaUI.initDatePicker(document.getElementById('filterClientDateRange'));
            }

            let table = $('#clientTable').DataTable({
                bDestroy: true,
                processing: true,
                serverSide: true,
                responsive: true,
                searching: false,
                order: [],
                language: NovaUI.datatableLanguage('Client tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
                ajax: {
                    url: "{{ route('client.datatable') }}",
                    type: "GET",
                    data: function(d) {
                        d.search_query = state.search;
                        d.client_type = state.client_type;
                        d.status = state.status;
                        d.date_range = state.date_range;
                        d.sort_dir = state.sort;
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'client_code' },
                    { data: 'client_name' },
                    { data: 'pic_name', defaultContent: '-' },
                    { data: 'email', defaultContent: '-' },
                    { data: 'phone', defaultContent: '-' },
                    { data: 'address', defaultContent: '-' },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                drawCallback: function() {
                    if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('clientTable'));
                    $('[data-bs-toggle="tooltip"]').tooltip();
                }
            });

            function syncAndReload() {
                NovaUI.queryParams.set({
                    search: state.search,
                    client_type: state.client_type,
                    status: state.status,
                    date_range: state.date_range,
                    sort: state.sort === 'asc' ? '' : state.sort,
                });
                table.ajax.reload();
            }

            NovaUI.bindSearchInput('#clientSearch', function(val) {
                state.search = val;
                syncAndReload();
            }, 300);

            const sortCtrl = NovaUI.bindSortButton('#clientSortBtn', state.sort, function(nextDir) {
                state.sort = nextDir;
                table.order([]);
                syncAndReload();
            });

            $('#filterClientType').on('change', function() {
                state.client_type = $(this).val();
                syncAndReload();
            });

            $('#filterClientStatus').on('change', function() {
                state.status = $(this).val();
                syncAndReload();
            });

            $('#filterClientDateRange').on('change', function() {
                state.date_range = $(this).val();
                syncAndReload();
            });

            $('#clientResetBtn').on('click', function() {
                state.search = '';
                state.client_type = '';
                state.status = '';
                state.date_range = '';
                state.sort = 'asc';

                $('#clientSearch').val('');
                document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
                $('#filterClientType').val('').trigger('change');
                $('#filterClientStatus').val('').trigger('change');

                const dateEl = document.getElementById('filterClientDateRange');
                if (dateEl) {
                    dateEl.value = '';
                    NovaUI.initDatePicker(dateEl);
                }

                sortCtrl?.setDir('asc');
                table.order([]);
                NovaUI.queryParams.clear(['search', 'client_type', 'status', 'date_range', 'sort']);
                table.ajax.reload();
            });

            const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

            const addGuard = NovaUI.initDirtyFormGuard('#formAddClient', {
                modalSelector: '#modalAddClient',
                confirmSave: true,
                saveTitleKey: 'client.save_title',
                saveDescriptionKey: 'client.save_desc',
                saveConfirmTextKey: 'common.confirm_save',
                onConfirmedSubmit: function(form) {
                    NovaUI.clearServerValidationErrors(form);
                    return new Promise((resolve, reject) => {
                        $.ajax({
                            url: $(form).attr('action'),
                            method: 'POST',
                            data: $(form).serialize(),
                            headers: { 'Accept': 'application/json' },
                        })
                        .done(function(res) {
                            form.reset();
                            $(form).find('select').val('').trigger('change');
                            NovaUI.clearServerValidationErrors(form);
                            NovaUI.closeModalSafely('#modalAddClient', addGuard);
                            table.ajax.reload(null, false);
                            mandalaToast(res.message ?? t('client.saved_toast'), 'success');
                            resolve(res);
                        })
                        .fail(function(xhr) {
                            NovaUI.applyServerValidationErrors(form, xhr);
                            const msg = NovaUI.extractErrorMessage(xhr, t('client.save_error'));
                            mandalaToast(msg, 'error');
                            const err = new Error(msg);
                            err.handled = true;
                            reject(err);
                        });
                    });
                }
            });

            document.getElementById('modalAddClient')?.addEventListener('show.bs.modal', () => {
                NovaUI.clearServerValidationErrors(document.getElementById('formAddClient'));
            });

            const editGuard = NovaUI.initDirtyFormGuard('#formEditClient', {
                modalSelector: '#modalEditClient',
                confirmSave: true,
                saveTitleKey: 'client.update_title',
                saveDescriptionKey: 'client.update_desc',
                saveConfirmTextKey: 'common.confirm_update',
                onConfirmedSubmit: function(form) {
                    NovaUI.clearServerValidationErrors(form);
                    return new Promise((resolve, reject) => {
                        let id = $('#edit_id').val();
                        if (!id) {
                            const err = new Error(t('client.id_missing'));
                            mandalaToast(err.message, 'error');
                            err.handled = true;
                            reject(err);
                            return;
                        }

                        $.ajax({
                            url: `{{ url('client') }}/${id}`,
                            method: 'PUT',
                            data: $(form).serialize(),
                            headers: { 'Accept': 'application/json' },
                        })
                        .done(function(res) {
                            NovaUI.clearServerValidationErrors(form);
                            NovaUI.closeModalSafely('#modalEditClient', editGuard);
                            table.ajax.reload(null, false);
                            mandalaToast(res.message ?? t('client.updated_toast'), 'success');
                            resolve(res);
                        })
                        .fail(function(xhr) {
                            NovaUI.applyServerValidationErrors(form, xhr);
                            const msg = NovaUI.extractErrorMessage(xhr, t('client.update_error'));
                            mandalaToast(msg, 'error');
                            const err = new Error(msg);
                            err.handled = true;
                            reject(err);
                        });
                    });
                }
            });

            // SHOW CLIENT (OPEN MODAL)
            $('#clientTable').on('click', '.btn-show', function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast(t('client.id_missing'), 'error');
                    return;
                }

                $.get(`{{ url('client') }}/${id}`)
                    .done(function(res) {
                        const data = res.data || {};
                        const isActive = (data.status || 'active') === 'active';
                        $('#show_id').val(data.id);
                        $('#show_client_code').text(data.client_code || '-');
                        $('#show_client_name').text(data.client_name || '-');
                        $('#show_client_type').text(data.client_type || '-');
                        $('#show_pic_name').text(data.pic_name || '-');
                        $('#show_email').text(data.email || '-');
                        $('#show_phone').text(data.phone || '-');
                        $('#show_status')
                            .attr('class', `badge text-capitalize ${isActive ? 'badge-light-success' : 'badge-light-danger'}`)
                            .text(data.status || 'active');
                        $('#show_address').text(data.address || '-');

                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowClient')).show();
                    })
                    .fail(function() {
                        mandalaToast(t('client.load_error'), 'error');
                    });
            });

            // EDIT CLIENT (OPEN MODAL)
            $('#clientTable').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast(t('client.id_missing'), 'error');
                    return;
                }

                $.get(`{{ url('client') }}/${id}/edit`)
                    .done(function(res) {
                        let data = res.data;
                        NovaUI.clearServerValidationErrors(document.getElementById('formEditClient'));

                        $('#edit_id').val(data.id);
                        $('#edit_client_name').val(data.client_name);
                        $('#edit_client_type').val(data.client_type || '').trigger('change');
                        $('#edit_pic_name').val(data.pic_name);
                        $('#edit_email').val(data.email);
                        $('#edit_phone').val(data.phone);
                        $('#edit_address').val(data.address);
                        $('#edit_status').val(data.status || 'active').trigger('change');

                        editGuard?.resetDirty();
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditClient')).show();
                    })
                    .fail(function() {
                        mandalaToast(t('client.load_error'), 'error');
                    });
            });

            // DELETE CLIENT
            $('#clientTable').on('click', '.btn-delete', async function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast(t('client.id_missing'), 'error');
                    return;
                }

                await NovaUI.confirm({
                    title: t('client.delete_title'),
                    description: t('client.delete_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                    onConfirm: () => new Promise((resolve, reject) => {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";
                        $.ajax({
                            url: `{{ url('client') }}/${id}`,
                            method: 'DELETE',
                            data: { _token: csrfToken },
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        })
                        .done(function(res) {
                            NovaUI.reloadDataTableAfterDelete(table);
                            mandalaToast(res.message ?? t('client.deleted_toast'), 'success');
                            resolve(res);
                        })
                        .fail(function(xhr) {
                            const msg = NovaUI.extractErrorMessage(xhr, t('client.delete_error'));
                            mandalaToast(msg, 'error');
                            const err = new Error(msg);
                            err.handled = true;
                            reject(err);
                        });
                    })
                });
            });
        };
    </script>
@endpush


