@extends('base')

@section('action')
    <a href="#" class="btn btn-flex btn-primary h-40px fs-7 fw-bold" data-bs-toggle="modal"
        data-bs-target="#modalAddClient">
        <i class="ki-duotone ki-plus fs-4 me-1"></i>
        Add Client
    </a>
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">List Client</h3>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="clientSearch"
                :search-value="request('search', '')"
                search-placeholder="Cari kode, nama client, PIC, email, telepon..."
                sort-id="clientSortBtn"
                :sort-dir="request('sort', 'asc')"
                reset-id="clientResetBtn"
            >
                <x-slot:filters>
                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterClientType"
                            placeholder="Semua Tipe"
                            search-placeholder="Cari tipe client..."
                            size="sm"
                        >
                            <option value="">Semua Tipe</option>
                            <option value="Pemerintah" @selected(request('client_type') === 'Pemerintah')>Pemerintah</option>
                            <option value="Swasta" @selected(request('client_type') === 'Swasta')>Swasta</option>
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.searchable-select
                            id="filterClientStatus"
                            placeholder="Semua Status"
                            search-placeholder="Cari status..."
                            size="sm"
                        >
                            <option value="">Semua Status</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </x-ui.searchable-select>
                    </div>

                    <div class="nova-filter-item">
                        <x-ui.date-picker
                            id="filterClientDateRange"
                            mode="range"
                            size="sm"
                            :value="request('date_range', '')"
                            placeholder="Rentang tanggal..."
                        />
                    </div>
                </x-slot:filters>
            </x-ui.filter-bar>

            {{-- TABLE CLIENT --}}
            <div class="table-responsive">
                <table id="clientTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th>No</th>
                            <th>Code</th>
                            <th>Client Name</th>
                            <th>PIC</th>
                            <th>Email</th>
                            <th>No Telepon</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL ADD CLIENT --}}
    <div class="modal fade" id="modalAddClient" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formAddClient" method="POST" action="{{ route('client.store') }}" class="modal-content">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Add Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Tutup">
                        ✕
                    </button>
                </div>

                <div class="modal-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold">Client Name</label>
                            <input name="client_name" class="form-control form-control-solid" required>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <select name="client_type" data-nova-select data-placeholder="-- Select --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                                <option value="">-- Select --</option>
                                <option value="Pemerintah">Pemerintah</option>
                                <option value="Swasta">Swasta</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">PIC Name</label>
                            <input name="pic_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Address</label>
                            <input type="text" name="address" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Phone</label>
                            <input name="phone" class="form-control form-control-solid">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL UPDATE CLIENT --}}
    <div class="modal fade" id="modalEditClient" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formEditClient" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Edit Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold">Client Name</label>
                            <input id="edit_client_name" name="client_name" class="form-control form-control-solid" required>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <select id="edit_client_type" name="client_type" data-nova-select data-placeholder="-- Select --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                                <option value="">-- Select --</option>
                                <option value="Pemerintah">Pemerintah</option>
                                <option value="Swasta">Swasta</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>PIC Name</label>
                            <input id="edit_pic_name" name="pic_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Phone</label>
                            <input id="edit_phone" name="phone" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Address</label>
                            <input id="edit_address" name="address" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Email</label>
                            <input id="edit_email" name="email" class="form-control form-control-solid">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL SHOW CLIENT (READ-ONLY) --}}
    <div class="modal fade" id="modalShowClient" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div id="formShowClient" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Client</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="show_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="fw-semibold">Client Name</label>
                            <input id="show_client_name" name="client_name" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <input id="show_client_type" name="client_type" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">PIC Name</label>
                            <input id="show_pic_name" name="pic_name" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Phone</label>
                            <input id="show_phone" name="phone" class="form-control form-control-solid view-field" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Address</label>
                            <textarea id="show_address" name="address" class="form-control form-control-solid view-field" rows="3" readonly></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Email</label>
                            <input id="show_email" name="email" class="form-control form-control-solid view-field" readonly>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        let table = null;

        $(document).ready(function() {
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

            table = $('#clientTable').DataTable({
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
                    { data: 'action', orderable: false, searchable: false }
                ],
                drawCallback: function() {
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

            // Dirty guard & Save confirm for Add Client
            NovaUI.initDirtyFormGuard('#formAddClient', {
                modalSelector: '#modalAddClient',
                confirmSave: true,
                saveTitle: 'Simpan Client Baru?',
                saveDescription: 'Apakah Anda yakin data client yang dimasukkan sudah benar?',
                saveConfirmText: 'Ya, Simpan'
            });

            // Dirty guard & Save confirm for Edit Client (AJAX)
            const editGuard = NovaUI.initDirtyFormGuard('#formEditClient', {
                modalSelector: '#modalEditClient',
                confirmSave: true,
                saveTitle: 'Perbarui Data Client?',
                saveDescription: 'Perubahan data client akan disimpan ke sistem.',
                saveConfirmText: 'Ya, Perbarui',
                onConfirmedSubmit: function(form) {
                    let id = $('#edit_id').val();
                    let btn = $(form).find('button[type="submit"]');
                    btn.prop('disabled', true);

                    $.ajax({
                        url: `{{ url('client') }}/${id}`,
                        method: 'PUT',
                        data: $(form).serialize(),
                    })
                    .done(function(res) {
                        editGuard?.setSubmitting(true);
                        document.getElementById('modalEditClient').dataset.novaForceClose = 'true';
                        $('#modalEditClient').modal('hide');
                        table.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'Client berhasil diperbarui');
                    })
                    .fail(function() {
                        editGuard?.setSubmitting(false);
                        mandalaToast('Gagal memperbarui client', 'error');
                    })
                    .always(function() {
                        btn.prop('disabled', false);
                    });
                }
            });

            // SHOW CLIENT (OPEN MODAL)
            $('#clientTable').on('click', '.btn-show', function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast('ID client tidak ditemukan', 'error');
                    return;
                }

                $.get(`{{ url('client') }}/${id}`)
                    .done(function(res) {
                        let data = res.data;
                        $('#show_id').val(data.id);
                        $('#show_client_name').val(data.client_name || '-');
                        $('#show_client_type').val(data.client_type || '-');
                        $('#show_pic_name').val(data.pic_name || '-');
                        $('#show_email').val(data.email || '-');
                        $('#show_phone').val(data.phone || '-');
                        $('#show_address').val(data.address || '-');

                        $('#modalShowClient').modal('show');
                    })
                    .fail(function() {
                        mandalaToast('Gagal mengambil data client', 'error');
                    });
            });

            // EDIT CLIENT (OPEN MODAL)
            $('#clientTable').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast('ID client tidak ditemukan', 'error');
                    return;
                }

                $.get(`{{ url('client') }}/${id}/edit`)
                    .done(function(res) {
                        let data = res.data;

                        $('#edit_id').val(data.id);
                        $('#edit_client_name').val(data.client_name);
                        $('#edit_client_type').val(data.client_type || '').trigger('change');
                        $('#edit_pic_name').val(data.pic_name);
                        $('#edit_email').val(data.email);
                        $('#edit_phone').val(data.phone);
                        $('#edit_address').val(data.address);

                        editGuard?.resetDirty();
                        $('#modalEditClient').modal('show');
                    })
                    .fail(function() {
                        mandalaToast('Gagal mengambil data client', 'error');
                    });
            });

            // DELETE CLIENT
            $('#clientTable').on('click', '.btn-delete', async function() {
                let id = $(this).data('id');
                if (!id) {
                    mandalaToast('ID client tidak ditemukan', 'error');
                    return;
                }

                const confirmed = await NovaUI.confirm({
                    title: 'Hapus Client?',
                    description: 'Data yang dihapus tidak dapat dikembalikan.',
                    confirmText: 'Ya, Hapus',
                    cancelText: 'Batal',
                    variant: 'danger'
                });

                if (!confirmed) return;

                $.ajax({
                    url: `{{ url('client') }}/${id}`,
                    method: 'DELETE'
                })
                .done(function(res) {
                    table.ajax.reload(null, false);
                    mandalaToast(res.message ?? 'Client berhasil dihapus');
                })
                .fail(function() {
                    mandalaToast('Gagal menghapus client', 'error');
                });
            });
        });
    </script>
@endpush
