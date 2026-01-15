@extends('base')

@section('action')
<a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">Add MoM</a>
@endsection

@section('content')
<div class="card mb-5">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">

            <!-- Date Range -->
            <input class="form-control form-control-solid w-300px"
                placeholder="20/07/2025 - 31/12/2025"/>

            <!-- Filter pekerjaan -->
            <select class="form-select form-select-solid w-300px">
                <option>Filter berdasarkan pekerjaan</option>
                <option>BOQ A.1</option>
                <option>BOQ A.2</option>
            </select>

            <div class="ms-auto d-flex gap-2">
                <button class="btn btn-warning btn-sm">
                    <i class="ki-solid ki-arrows-circle fs-4"></i>
                    Muat Ulang
                </button>
            </div>
        </div>

        <!-- Category Pills -->
        <div class="d-flex flex-wrap gap-2">
            <span class="badge badge-light-primary">Notulensi Rapat</span>
            <span class="badge badge-light-success">Berita Acara</span>
            <span class="badge badge-light-info">Surat</span>
            <span class="badge badge-light-warning">Dokumen Lain</span>
            <span class="badge badge-light-dark">Semua</span>
        </div>

    </div>
</div>

<div class="card">
    <div class="card-body overflow-auto">

        <div class="d-flex gap-6" style="min-width: max-content">

            @foreach ($item as $mom)

            <div class="w-350px">

                <h4 class="text-gray-700 mb-5 text-center">
                    October 2025
                </h4>

                <div class="timeline">

                    <!-- ITEM -->
                    <div class="timeline-item">

                        <div class="timeline-line"></div>

                        <div class="timeline-icon symbol symbol-circle symbol-35px">
                        <div class="symbol-label p-0 overflow-hidden">
                            <img
                                src="{{ auth()->user()->photo
                                    ? asset('storage/' . auth()->user()->photo)
                                    : asset('media/avatars/blank.png') }}"
                                alt="User Avatar"
                                class="w-100 h-100 object-fit-cover"
                            >
                        </div>
                    </div>


                        <div class="timeline-content mb-6 mt-n1">

                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="fw-bold fs-6">{{$mom->meeting_date}}</div>

                                    <span class="badge badge-light mb-3">
                                        {{$mom->project->project_name}}
                                    </span>

                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span>{{$mom->project->status}}</span>
                                        <span class="fw-semibold">{{$mom->meeting_time}}</span>
                                    </div>

                                    <div class="text-muted fs-7 mb-3">
                                        {{$mom->topic}}
                                    </div>

                                    <hr>

                                    <div class="d-flex flex-column gap-2">
                                        <a href="{{ route('mom.pdf', $mom->id) }}" class="btn btn-light-danger btn-sm d-flex align-items-center justify-content-start">
                                            <i class="ki-solid ki-file fs-4 me-2"></i>
                                            Surat_Konfirmasi.pdf
                                        </a>

                                        <button type="button"
                                            class="btn btn-light-primary btn-sm d-flex align-items-center justify-content-start btn-show"
                                            data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-eye fs-4 me-2"></i>
                                            Detail
                                        </button>

                                        <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}"
                                            class="btn btn-light-success btn-sm d-flex align-items-center justify-content-start">
                                            <i class="ki-solid ki-pencil fs-4 me-2"></i>
                                            Edit
                                        </a>


                                        <button type="button" 
                                                class="btn btn-light-danger btn-sm d-flex align-items-center justify-content-start btn-delete" 
                                                data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-trash fs-4 me-2"></i>
                                            Delete
                                        </button>
                                    </div>


                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- END ITEM -->

                </div>
            </div>
            @endforeach
            <!-- END BULAN -->
        </div>
    </div>
</div>

{{-- MODAL SHOW MoM --}}
    <div class="modal fade" id="modalShowMom" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div id="formShowMom" class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Detail MoM</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">✕</div>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="show_id" name="id">

                    <div class="row g-5">
                        <div class="col-md-6">
                            <label class="fw-semibold">Project</label>
                            <input id="show_project_name"
                                class="form-control form-control-solid"
                                disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-semibold">Meeting Date</label>
                            <input id="show_meeting_date"
                                class="form-control form-control-solid"
                                disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Meeting Time</label>
                            <input id="show_meeting_time"
                                class="form-control form-control-solid"
                                disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Location</label>
                            <input id="show_location"
                                class="form-control form-control-solid"
                                disabled>
                        </div>

                        <div class="col-md-6">
                            <label>Topic</label>
                            <input id="show_topic"
                                class="form-control form-control-solid"
                                disabled>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
        </div>
    </div>
    {{-- END MODAL SHOW MoM --}}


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
            table = $('#MomTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                searching: true,
                ajax: {
                    url: "{{ route('minutes-of-meeting.datatable') }}",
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
                        data: 'project_name'
                    },
                    {
                        data: 'meeting_date'
                    },
                    {
                        data: 'meeting_time'
                    },
                    {
                        data: 'location',
                        defaultContent: '-'
                    },
                    {
                        data: 'topic',
                        defaultContent: '-'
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

        $(document).on('click', '.btn-show', function () {
            let id = $(this).data('id');

            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error')
            }

            $.get(`{{ url('minutes-of-meeting') }}/${id}`)
                .done(function(res) {
                    let data = res.data;
                    $('#show_id').val(data.id);
                    $('#show_project_name').val(data.project_name);
                    $('#show_meeting_date').val(data.meeting_date);
                    $('#show_meeting_time').val(data.meeting_time);
                    $('#show_location').val(data.location);
                    $('#show_topic').val(data.topic);
                    $('#modalShowMom').modal('show');
                })
                .fail(function() {
                    mandalaToast('Gagal mengambil data MoM', 'error')
                })
        });

        /* =========================
        DELETE CLIENT
        ========================== */
        $(document).on('click', '.btn-delete', function () {
            let id = $(this).data('id');

            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
            }

            Swal.fire({
                title: 'Hapus MoM?',
                text: 'Data yang dihapus tidak dapat dikembalikan',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f1416c'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                            url: `{{ url('minutes-of-meeting') }}/${id}`,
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
