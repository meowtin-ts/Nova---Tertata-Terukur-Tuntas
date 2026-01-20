@extends('base')

@section('action')
<a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">Add MoM</a>
@endsection

@section('content')
<div class="card mb-5">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">

            <form
                id="filterForm"
                method="GET"
                action="{{ route('minutes-of-meeting.index') }}"
                class="d-flex flex-wrap gap-3 align-items-center"
            >
                
                <div class="w-300px">
                    <input
                        type="text"
                        id="date_range"
                        name="date_range"
                        class="form-control form-control-solid"
                        placeholder="20/07/2025 - 31/12/2025"
                        value="{{ request('date_range') }}"
                    >
                </div>

                
                <div class="w-300px">
                    <select
                        name="project_id"
                        class="form-select form-select-solid"
                        onchange="this.form.submit()">
                        <option value="">Filter berdasarkan pekerjaan</option>

                        @foreach ($projects as $project)
                            <option
                                value="{{ $project->id }}"
                                @selected(request('project_id') == $project->id)>
                                {{ $project->project_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>



            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('minutes-of-meeting.index') }}"
                class="btn btn-warning btn-sm">
                    <i class="ki-solid ki-arrows-circle fs-4"></i>
                    Muat Ulang
                </a>
            </div>
        </div>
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

            @forelse ($item as $mom)

        <div class="w-350px">

            <h4 class="text-gray-700 mb-5 text-center">
            {{ \Carbon\Carbon::parse($mom->created_at)->format('d M Y') }}
            </h4>

            <div class="timeline">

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

                                <div class="fw-bold fs-6">
                                    {{ \Carbon\Carbon::parse($mom->meeting_date)->format('d M Y') }}
                                </div>

                                <span class="badge badge-light mb-3">
                                    {{ $mom->project->project_name ?? '-' }}
                                </span>

                                <div class="d-flex justify-content-between fs-7 mb-2">
                                    <span>{{ $mom->project->status ?? 'Active' }}</span>
                                    <span class="fw-semibold">
                                        {{ \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') }} WIB
                                    </span>
                                </div>

                                <div class="text-muted fs-7 mb-3">
                                    {{ $mom->topic }}
                                </div>

                                <hr>

                                <div class="d-flex flex-column gap-2">
                                    <a href="{{ route('mom.pdf', $mom->id) }}"
                                    class="btn btn-light-danger btn-sm d-flex align-items-center">
                                        <i class="ki-solid ki-file fs-4 me-2"></i>
                                        Surat_Konfirmasi.pdf
                                    </a>

                                    <button type="button"
                                        class="btn btn-light-primary btn-sm d-flex align-items-center btn-show"
                                        data-id="{{ $mom->id }}">
                                        <i class="ki-solid ki-eye fs-4 me-2"></i>
                                        Detail
                                    </button>

                                    <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}"
                                    class="btn btn-light-success btn-sm d-flex align-items-center">
                                        <i class="ki-solid ki-pencil fs-4 me-2"></i>
                                        Edit
                                    </a>

                                    <button type="button"
                                        class="btn btn-light-danger btn-sm d-flex align-items-center btn-delete"
                                        data-id="{{ $mom->id }}">
                                        <i class="ki-solid ki-trash fs-4 me-2"></i>
                                        Delete
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    @empty
        {{-- EMPTY STATE --}}
        <div class="w-100">
            <div class="text-center py-15">
                <i class="ki-solid ki-calendar-remove fs-3x text-muted mb-4"></i>

                <h4 class="text-gray-700 mb-2">
                    Belum ada Minutes of Meeting
                </h4>

                <div class="text-muted fs-7 mb-4">
                    Data MoM belum tersedia atau tidak sesuai dengan filter yang dipilih
                </div>

                <a href="{{ route('minutes-of-meeting.create') }}"
                class="btn btn-primary btn-sm">
                    <i class="ki-solid ki-plus fs-5 me-1"></i>
                    Buat MoM Baru
                </a>
            </div>
        </div>
    @endforelse

            <!-- END BULAN -->
        </div>
    </div>
</div>

{{-- MODAL SHOW MoM --}}
<div class="modal fade" id="modalShowMom" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold">Detail Minutes of Meeting</h5>
                <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>

            <div class="modal-body py-10">
                <input type="hidden" id="show_id">

                <div class="row g-7">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Project</label>
                        <input type="text" id="show_project_name" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Topik Pembahasan</label>
                        <input type="text" id="show_topic" class="form-control form-control-solid" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Tanggal</label>
                        <input type="text" id="show_meeting_date" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Waktu</label>
                        <input type="text" id="show_meeting_time" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-gray-700">Lokasi</label>
                        <input type="text" id="show_location" class="form-control form-control-solid" readonly>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-gray-700">Peserta</label>
                        <textarea id="show_participants" class="form-control form-control-solid" rows="2" readonly></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-gray-700">Hasil Pembahasan</label>
                        <textarea id="show_discussion_result" class="form-control form-control-solid" rows="4" readonly></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Tindak Lanjut Klien</label>
                        <textarea id="show_client_taks" class="form-control form-control-solid border-light-primary" rows="4" readonly></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Tindak Lanjut Developer</label>
                        <textarea id="show_developer_taks" class="form-control form-control-solid border-light-success" rows="4" readonly></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">Note Lampiran</label>
                        <textarea id="show_note" class="form-control form-control-solid" rows="2" readonly></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-gray-700">File</label>
                        <input type="text" id="show_attachments" class="form-control form-control-solid mb-3" readonly>
                        <div id="attachment_link_container"></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Tutup</button>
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
                    },
                    {
                        data: 'participants',
                        defaultContent: '-'
                    },
                    {
                        data: 'discussion_result',
                        defaultContent: '-'
                    },
                    {
                        data: 'note',
                        defaultContent: '-'
                    },
                    {
                        data: 'attachments',
                        defaultContent: '-'
                    },
                    {
                        data: 'client_tasks',
                        defaultContent: '-'
                    },
                    {
                        data: 'develope_tasks',
                        defaultContent: '-'
                    },
                ],
                drawCallback: function() {
                    $('[data-bs-toggle="tooltip"]').tooltip();
                }
            })
        });

        /* =========================
        SHOW MoM (OPEN MODAL)
        ========================== */
        $(document).on('click', '.btn-show', function () {
            let id = $(this).data('id');

            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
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
                    $('#show_participants').val(data.participants);
                    $('#show_discussion_result').val(data.discussion_result);
                    $('#show_note').val(data.note);
                    $('#show_attachments').val(data.attachments);

                    try {
                        let cTasks = typeof data.client_tasks === 'string' ? JSON.parse(data.client_tasks) : data.client_tasks;
                        if (Array.isArray(cTasks) && cTasks.length > 0) {
                            let clientText = cTasks.map(item => `• ${item.task} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#show_client_taks').val(clientText);
                        } else {
                            $('#show_client_taks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#show_client_taks').val(data.client_tasks || '-'); }

                    try {
                        let dTasks = typeof data.developer_tasks === 'string' ? JSON.parse(data.developer_tasks) : data.developer_tasks;
                        if (Array.isArray(dTasks) && dTasks.length > 0) {
                            let devText = dTasks.map(item => `• [${item.case_code || 'N/A'}] ${item.task} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#show_developer_taks').val(devText);
                        } else {
                            $('#show_developer_taks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#show_developer_taks').val(data.developer_tasks || '-'); }

                    if (data.attachments) {
                        let fileName = data.attachments;
                        try {
                            let parsed = JSON.parse(data.attachments);
                            fileName = Array.isArray(parsed) ? parsed[0] : parsed;
                        } catch(e) {}

                        $('#attachment_link_container').html(`
                            <a href="{{ asset('storage/minutes-of-meeting') }}/${fileName}" target="_blank" class="btn btn-sm btn-light-primary w-100">
                                <i class="ki-solid ki-download fs-4 me-2"></i> Download / Buka File
                            </a>
                        `);
                    } else {
                        $('#attachment_link_container').empty();
                    }

                    $('#modalShowMom').modal('show');
                })
                .fail(function() {
                    mandalaToast('Gagal mengambil data MoM', 'error');
                });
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

        //my-editor

            document.addEventListener("DOMContentLoaded", function() {
            const initEditors = () => {
                const editors = document.querySelectorAll('.my-editor');
                editors.forEach(el => {
                    if (!el.classList.contains('ck-initialized')) {
                        ClassicEditor
                            .create(el, {
                                toolbar: [
                                    'heading', '|', 'bold', 'italic', 'link', 
                                    'bulletedList', 'numberedList', 'blockQuote', '|', 
                                    'undo', 'redo'
                                ]
                            })
                            .then(editor => {
                                el.classList.add('ck-initialized');
                                editor.editing.view.change(writer => {
                                    writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                                });
                            })
                            .catch(error => {
                                console.error('CKEditor error on element:', el, error);
                            });
                    }
                });
            };

            initEditors();

            if (typeof $.fn.repeater !== 'undefined') {
                $('#repeater_consultant, #repeater_client').repeater({
                    initEmpty: false,
                    show: function() {
                        $(this).slideDown();
                    },
                    hide: function(deleteElement) {
                        if (confirm('Hapus baris ini?')) {
                            $(this).slideUp(deleteElement);
                        }
                    }
                });
            }
        });
</script>

<style>
        .ck-editor__editable {
            min-height: 200px !important;
        }
        .ck-rounded-corners .ck.ck-editor__main>.ck-editor__editable, 
        .ck.ck-editor__main>.ck-editor__editable.ck-rounded-corners {
            background-color: #ffffff;
        }
</style>

    <script>
        flatpickr("#date_range", {
        mode: "range",
        dateFormat: "Y-m-d",
        onClose: function(selectedDates) {
            if (selectedDates.length === 2) {
                document.getElementById('filterForm').submit();
            }
        }
    });
    </script>

    <script>
        document.getElementById('date_range').addEventListener('change', function () {
            document.getElementById('filterForm').submit();
        });
    </script>

@endpush
