<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    $(document).ready(function() {
        @if (session('success'))
            mandalaToast("{{ session('success') }}", 'success');
        @endif

        @if (session('error'))
            mandalaToast("{{ session('error') }}", 'error');
        @endif

        const state = {
            search: NovaUI.queryParams.get('search', $('#momSearch').val() || ''),
            project_id: NovaUI.queryParams.get('project_id', $('#momProjectFilter').val() || ''),
            date_range: NovaUI.queryParams.get('date_range', $('#momDateRangePicker').val() || ''),
            sort: NovaUI.queryParams.get('sort', '{{ $sortDir ?? 'asc' }}') === 'desc' ? 'desc' : 'asc',
        };

        $('#momSearch').val(state.search);
        $('#momProjectFilter').val(state.project_id).trigger('change');
        if (state.date_range) {
            $('#momDateRangePicker').val(state.date_range);
            NovaUI.initDatePicker(document.getElementById('momDateRangePicker'));
        }

        function fetchTimeline() {
            const overlay = document.getElementById('momLoadingOverlay');
            overlay?.classList.remove('d-none');

            NovaUI.queryParams.set({
                search: state.search,
                project_id: state.project_id,
                date_range: state.date_range,
                sort: state.sort === 'asc' ? '' : state.sort,
            });

            $.get("{{ route('minutes-of-meeting.index') }}", {
                partial: 1,
                search: state.search,
                project_id: state.project_id,
                date_range: state.date_range,
                sort: state.sort,
            })
            .done(function(html) {
                $('#momTimelineContainer').html(html);
            })
            .fail(function() {
                mandalaToast('Gagal memuat daftar MoM', 'error');
            })
            .always(function() {
                overlay?.classList.add('d-none');
            });
        }

        NovaUI.bindSearchInput('#momSearch', function(val) {
            state.search = val;
            fetchTimeline();
        }, 300);

        const sortCtrl = NovaUI.bindSortButton('#momSortBtn', state.sort, function(nextDir) {
            state.sort = nextDir;
            fetchTimeline();
        });

        $('#momProjectFilter').on('change', function() {
            state.project_id = $(this).val();
            fetchTimeline();
        });

        $('#momDateRangePicker').on('change', function() {
            state.date_range = $(this).val();
            fetchTimeline();
        });

        $('#momResetBtn').on('click', function() {
            state.search = '';
            state.project_id = '';
            state.date_range = '';
            state.sort = 'asc';

            $('#momSearch').val('');
            document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
            $('#momProjectFilter').val('').trigger('change');

            const dateEl = document.getElementById('momDateRangePicker');
            if (dateEl) {
                dateEl.value = '';
                NovaUI.initDatePicker(dateEl);
            }

            sortCtrl?.setDir('asc');
            NovaUI.queryParams.clear(['search', 'project_id', 'date_range', 'sort']);
            fetchTimeline();
        });

        // SHOW MoM (OPEN MODAL)
        $(document).on('click', '.btn-show', function() {
            let id = $(this).data('id');
            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
            }

            $.get(`{{ url('minutes-of-meeting') }}/${id}`)
                .done(function(res) {
                    let data = res.data;

                    $('#show_id').val(data.id);
                    $('#show_project_name').val(data.project_name || '-');
                    $('#show_meeting_date').val(data.meeting_date || '-');
                    $('#show_meeting_time').val(data.meeting_time || '-');
                    $('#show_location').val(data.location || '-');
                    $('#show_topic').val(data.topic || '-');
                    $('#show_participants').val(data.participants || '-');
                    $('#show_discussion_result').val(data.discussion_result || '-');
                    $('#show_note').val(data.note || '-');
                    $('#show_attachments').val(data.attachments || '-');

                    try {
                        let cTasks = typeof data.client_tasks === 'string' ? JSON.parse(data.client_tasks) : data.client_tasks;
                        if (Array.isArray(cTasks) && cTasks.length > 0) {
                            let clientText = cTasks.map(item => `• ${item.task || '-'} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#show_client_tasks').val(clientText);
                        } else {
                            $('#show_client_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) {
                        $('#show_client_tasks').val(data.client_tasks || '-');
                    }

                    try {
                        let dTasks = typeof data.developer_tasks === 'string' ? JSON.parse(data.developer_tasks) : data.developer_tasks;
                        if (Array.isArray(dTasks) && dTasks.length > 0) {
                            let devText = dTasks.map(item => `• [${item.case_code || 'N/A'}] ${item.task || '-'} (Deadline: ${item.deadline || '-'})`).join('\n');
                            $('#show_developer_tasks').val(devText);
                        } else {
                            $('#show_developer_tasks').val('Tidak ada tugas.');
                        }
                    } catch (e) {
                        $('#show_developer_tasks').val(data.developer_tasks || '-');
                    }

                    if (data.attachments) {
                        let fileName = data.attachments;
                        try {
                            let parsed = JSON.parse(data.attachments);
                            fileName = Array.isArray(parsed) ? parsed[0] : parsed;
                        } catch (e) {}

                        if (fileName) {
                            $('#attachment_link_container').html(`
                                <a href="{{ asset('storage/minutes-of-meeting') }}/${fileName}" target="_blank" class="btn btn-sm btn-light-primary w-100">
                                    <i class="ki-solid ki-download fs-4 me-2"></i> Download / Buka File
                                </a>
                            `);
                        } else {
                            $('#attachment_link_container').empty();
                        }
                    } else {
                        $('#attachment_link_container').empty();
                    }

                    $('#modalShowMom').modal('show');
                })
                .fail(function() {
                    mandalaToast('Gagal mengambil data MoM', 'error');
                });
        });

        // DELETE MoM
        $(document).on('click', '.btn-delete', async function() {
            let id = $(this).data('id');
            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
            }

            const confirmed = await NovaUI.confirm({
                title: 'Hapus Minutes of Meeting?',
                description: 'Data MoM yang dihapus tidak dapat dikembalikan.',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                variant: 'danger'
            });

            if (!confirmed) return;

            $.ajax({
                url: `{{ url('minutes-of-meeting') }}/${id}`,
                method: 'DELETE'
            })
            .done(function(res) {
                mandalaToast(res.message ?? 'MoM berhasil dihapus');
                fetchTimeline();
            })
            .fail(function() {
                mandalaToast('Gagal menghapus MoM', 'error');
            });
        });
    });
</script>
