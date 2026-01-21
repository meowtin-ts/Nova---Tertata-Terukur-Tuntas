@extends('layouts.app') {{-- GANTI dari base --}}

@section('action')
    <a href="{{ route('project.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">
        <i class="ki-duotone ki-plus fs-4 me-1"></i>
        Add Project
    </a>
@endsection

@section('content')
    {{-- <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 ">
                <div class="card-body d-flex flex-column pt-5">
                    <div class="d-flex align-items-center mb-5">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-gray-800 text-primary fs-6">Projek Berjalan</span>
                            <span class="text-gray-500 fw-semibold">Status Aktif</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <span class="fs-2hx fw-bold text-gray-900 me-2 lh-1 ls-n2">{{ $stats['running'] }}</span>
                    </div>
                    <a href="#" class="btn btn-sm btn-light-primary fw-bold">Detail Projek</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 ">
                <div class="card-body d-flex flex-column pt-5">
                    <div class="d-flex align-items-center mb-5">
                        
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-gray-800 text-warning fs-6">Perencanaan</span>
                            <span class="text-gray-500 fw-semibold">Tahap Awal</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <span class="fs-2hx fw-bold text-gray-900 me-2 lh-1 ls-n2">{{ $stats['planing'] }}</span>
                    </div>
                    <a href="#" class="btn btn-sm btn-light-warning fw-bold text-white">Detail Projek</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex flex-column pt-5">
                    <div class="d-flex align-items-center mb-5">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-gray-800 text-success fs-6">Selesai</span>
                            <span class="text-gray-500 fw-semibold">Terselesaikan</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <span class="fs-2hx fw-bold text-gray-900 me-2 lh-1 ls-n2">{{ $stats['completed'] }}</span>
                    </div>
                    <a href="#" class="btn btn-sm btn-light-success fw-bold text-white">Detail Projek</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex flex-column pt-5">
                    <div class="d-flex align-items-center mb-5">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-gray-800 text-danger fs-6">Dibatalkan</span>
                            <span class="text-gray-500 fw-semibold">Tidak Aktif</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <span class="fs-2hx fw-bold text-gray-900 me-2 lh-1 ls-n2">{{ $stats['cancelled'] }}</span>
                    </div>
                    <a href="#" class="btn btn-sm btn-light-danger fw-bold">Detail Projek</a>
                </div>
            </div>
        </div>
    </div> --}}

    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">List Project</h3>
            </div>
        </div>  

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="tableProject">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px">No</th>
                            <th>Project Name</th>
                            <th>Client</th>
                            <th>Status</th>
                            <th>Phase</th>
                            <th class="text-end min-w-100px">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL SHOW PROJECT --}}
    <div class="modal fade" id="modalShowProject" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Detail Project</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <div class="row g-5">

                        <div class="col-md-6">
                            <label class="fw-semibold">Project Code</label>
                            <input id="show_project_code" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Project Name</label>
                            <input id="show_project_name" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Client</label>
                            <input id="show_client_name" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Status</label>
                            <input id="show_status" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Phase</label>
                            <input id="show_phase" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Priority</label>
                            <input id="show_priority" class="form-control form-control-solid" readonly>
                        </div>

                        <div class="col-md-12">
                            <label class="fw-semibold">Description</label>
                            <textarea id="show_description" rows="3" class="form-control form-control-solid" readonly></textarea>
                        </div>

                        <div class="col-md-12">
                            <label class="fw-semibold">Project Documents</label>
                            <div class="mt-2">
                                <div class="my-3" id="show_document_list">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12 ">
                            <label class="fw-semibold">Project Tasks</label>
                            <ul id="show_task_list" class="list-group gap-5">
                            </ul>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script>
        window.mandalaToast = function(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast'
                }
            });
        };

        $(function() {

            @if (session('success'))
                mandalaToast("{{ session('success') }}", 'success');
            @endif

            @if (session('error'))
                mandalaToast("{{ session('error') }}", 'error');
            @endif


            let table = $('#tableProject').DataTable({
                "bDestroy": true,
                processing: false,
                serverSide: true,
                ajax: "{{ route('project.datatable') }}",
                order: [
                    [1, 'asc']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'project_name'
                    },
                    {
                        data: 'client'
                    },
                    {
                        data: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'phase'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-end'
                    }
                ]
            });

            // DELETE
            $('#tableProject').on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    title: 'Hapus Project?',
                    text: 'Project yang dihapus tidak dapat dikembalikan',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#f1416c'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('project') }}/" + id,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                table.ajax.reload(null, false);
                                mandalaToast(res.message ?? 'Project berhasil dihapus');
                            },
                            error: function() {
                                mandalaToast('Gagal menghapus project', 'error');
                            }
                        });
                    }
                });
            });

            // EDIT
            $('#tableProject').on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                window.location.href = "{{ url('project') }}/" + id + "/edit";
            });

            // show
            $('#tableProject').on('click', '.btn-show', function() {
                let id = $(this).data('id');

                if (!id) {
                    mandalaToast('ID project tidak ditemukan', 'error');
                    return;
                }

                $.get(`{{ url('project') }}/${id}`)
                    .done(function(res) {
                        let data = res.project;
                        let tasks = res.tasks;

                        const statusMap = {
                            planning: 'Perencanaan',
                            running: 'Berjalan',
                            completed: 'Selesai'
                        };

                        $('#show_project_code').val(data.project_code);
                        $('#show_project_name').val(data.project_name);
                        $('#show_client_name').val(data.client?.client_name ?? '-');
                        $('#show_status').val(statusMap[data.status] ?? data.status);
                        $('#show_phase').val(data.phase);
                        $('#show_priority').val(data.priority);
                        $('#show_description').val(data.description ?? '-');
                        $('#show_document_list').empty();

                        if (data.documents && data.documents.length > 0) {
                            data.documents.forEach(function(doc) {
                                $('#show_document_list').append(`
                                    <div class="d-flex flex-column mb-3">
                                        <div class='d-flex'>
                                            <i class="ki-solid ki-file-down fs-2 text-primary me-2"></i>
                                            <a 
                                                href="{{ url('project/document/download') }}/${doc.id}"
                                                class="text-primary fw-bold d-flex mb-2"
                                            >
                                                ${doc.name}
                                            </a>
                                        </div>
                                        <textarea id="show_document_list_deks" rows="3" class="form-control form-control-solid" readonly>${doc.description}</textarea>
                                    </div>
                                `);

                            });
                        } else {
                            $('#show_document_list').append(
                                '<li class="list-group-item text-muted text-center">Tidak ada document</li>'
                            );
                        }

                        $('#show_task_list').empty();

                        if (tasks && tasks.length > 0) {
                            tasks.forEach(function(task) {
                                $('#show_task_list').append(`
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>${task.note}</span>
                            <span class="badge badge-light-primary">${task.deadline ?? '-'}</span>
                        </li>
                    `);
                            });
                        } else {
                            $('#show_task_list').append(
                                '<li class="list-group-item text-muted text-center">Tidak ada task</li>'
                            );
                        }

                        $('#modalShowProject').modal('show');
                    })
                    .fail(function() {
                        mandalaToast('Gagal mengambil detail project', 'error');
                    });
            });


        });
    </script>

    @if ($errors->any())
        <script>
            $(document).ready(function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: 'Mohon periksa kembali rincian input Anda.',
                    confirmButtonColor: '#f1416c'
                });
            });
        </script>
    @endif
@endpush
