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
                            $('#show_client_tasks').val(clientText);
                        } else {
                            $('#show_client_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#show_client_tasks').val(data.client_tasks || '-'); }

                    try {
                        let dTasks = typeof data.developer_tasks === 'string' ? JSON.parse(data.developer_tasks) : data.developer_tasks;
                        if (Array.isArray(dTasks) && dTasks.length > 0) {
                            let devText = dTasks.map(item => `• [${item.case_code || 'N/A'}] ${item.task} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#show_developer_tasks').val(devText);
                        } else {
                            $('#show_developer_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) { $('#show_developer_tasks').val(data.developer_tasks || '-'); }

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
                            mandalaToast(res.message ?? 'MoM berhasil dihapus');
                        })
                        .fail(function() {
                            mandalaToast('Gagal menghapus MoM', 'error');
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
        flatpickr("#dateRangePicker", {
            mode: "range",
            minDate: "today",
            dateFormat: "Y-m-d",
            disable: [
                function(date) {
                    return !(date.getDate());
                }
            ],
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    document.getElementById('filterForm').submit();
                }
            }
        });
    </script>