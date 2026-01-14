@extends('base')

@section('action')
    <a href="#" class="btn btn-flex btn-primary h-40px fs-7 fw-bold" data-bs-toggle="modal"
        data-bs-target="#modalAddClient">
        Add Client
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            {{-- TABLE CLIENT --}}
            <div class="table-responsive">
                <table id="clientTable" class="table table-row-bordered align-middle">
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
            <form method="POST" action="{{ route('client.store') }}" class="modal-content">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Add Client</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                        ✕
                    </div>
                </div>

                <div class="modal-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold">Client Name</label>
                            <input name="client_name" class="form-control form-control-solid" required>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <select id="edit_client_type" name="client_type" class="form-select form-select-solid">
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
                            <input type="text" name="addres" class="form-control form-control-solid">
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
                    <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold">Client Name</label>
                            <input id="edit_client_name" name="client_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <select id="edit_client_type" name="client_type" class="form-select form-select-solid">
                                <option selected value="" id="edit_client_type"></option>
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
                    <button class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL SHOW CLIENT --}}
    <div class="modal fade" id="modalShowClient" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div id="formShowClient" class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Edit Client</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="show_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="required fw-semibold">Client Name</label>
                            <input id="show_client_name" name="client_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client Type</label>
                            <select id="show_client_type" name="client_type" class="form-select form-select-solid">
                                <option selected value="" id="edit_client_type"></option>
                                <option value="Pemerintah">Pemerintah</option>
                                <option value="Swasta">Swasta</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>PIC Name</label>
                            <input id="show_pic_name" name="pic_name" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Phone</label>
                            <input id="show_phone" name="phone" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Address</label>
                            <input id="show_address" name="address" class="form-control form-control-solid">
                        </div>

                        <div class="col-md-6">
                            <label>Email</label>
                            <input id="show_email" name="email" class="form-control form-control-solid">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    {{-- <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Update</button> --}}
                </div>
            </div>
        </div>
    </div>

    
@endsection

@push('scripts')
    <script>
        /* =========================
                           GLOBAL AJAX CSRF
                        ========================== */
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        /* =========================
           METRONIC TOAST (SweetAlert2)
        ========================== */
        window.mandalaToast = function(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type, // success | error | warning | info
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast'
                }
            });
        };

        let table = null;

        $(document).ready(function() {
            table = $('#clientTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                searching: true,
                ajax: {
                    url: "{{ route('client.datatable') }}",
                    type: "GET"
                },
                order: [
                    [1, 'desc']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'client_code'
                    },
                    {
                        data: 'client_name'
                    },
                    {
                        data: 'pic_name',
                        defaultContent: '-'
                    },
                    {
                        data: 'email',
                        defaultContent: '-'
                    },
                    {
                        data: 'phone',
                        defaultContent: '-'
                    },
                    {
                        data: 'address',
                        defaultContent: '-'
                    },
                    {
                        data: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    }
                ],
                drawCallback: function() {
                    // Tooltip / dropdown Metronic-safe
                    $('[data-bs-toggle="tooltip"]').tooltip();
                }
            })
        });



        /* =========================
           SHOW CLIENT (OPEN MODAL)
        ========================== */

        $('#clientTable').on('click', '.btn-show', function(){
            let id = $(this).data('id');

            if (!id) {
                mandalaToast('ID client tidak ditemukan', 'error')
            }

            $.get(`{{ url('client') }}/${id}`)
                .done(function(res) {
                    let data = res.data;
                    $('#show_id').val(data.id);
                    $('#show_client_name').val(data.client_name);
                    $('#show_client_type').val(data.client_type);
                    $('#show_pic_name').val(data.pic_name);
                    $('#show_email').val(data.email);
                    $('#show_phone').val(data.phone);
                    $('#show_address').val(data.address);

                    $('#modalShowClient').modal('show');
                })
                .fail(function() {
                    mandalaToast('Gagal mengambil data client', 'error')
                })
        });

        /* =========================
           EDIT CLIENT (OPEN MODAL)
        ========================== */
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
                    $('#edit_client_type').val(data.client_type);
                    $('#edit_pic_name').val(data.pic_name);
                    $('#edit_email').val(data.email);
                    $('#edit_phone').val(data.phone);
                    $('#edit_address').val(data.address);

                    $('#modalEditClient').modal('show');
                })
                .fail(function() {
                    mandalaToast('Gagal mengambil data client', 'error');
                });

        });

        /* =========================
           SUBMIT EDIT CLIENT
        ========================== */
        $('#formEditClient').on('submit', function(e) {
            e.preventDefault();

            let id = $('#edit_id').val();
            let btn = $(this).find('button[type="submit"]');

            btn.prop('disabled', true);

            $.ajax({
                    url: `{{ url('client') }}/${id}`,
                    method: 'PUT',
                    data: $(this).serialize(),
                })
                .done(function(res) {
                    $('#modalEditClient').modal('hide');
                    table.ajax.reload(null, false);
                    mandalaToast(res.message ?? 'Client berhasil diperbarui');
                })
                .fail(function() {
                    mandalaToast('Gagal memperbarui client', 'error');
                })
                .always(function() {
                    btn.prop('disabled', false);
                });
        });

        /* =========================
           DELETE CLIENT
        ========================== */
        $('#clientTable').on('click', '.btn-delete', function() {
            let id = $(this).data('id');

            if (!id) {
                mandalaToast('ID client tidak ditemukan', 'error');
                return;
            }

            Swal.fire({
                title: 'Hapus client?',
                text: 'Data yang dihapus tidak dapat dikembalikan',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f1416c'
            }).then((result) => {
                if (result.isConfirmed) {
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
                }
            });
        });
    </script>
@endpush
