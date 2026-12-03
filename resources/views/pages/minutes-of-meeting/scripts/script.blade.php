<div class="d-none" data-nova-page="mom-index" data-default-sort="{{ $sortDir ?? 'asc' }}"></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['mom-index'] = function(pageEl) {
        const containerEl = document.getElementById('momTimelineContainer');
        if (!containerEl || containerEl.dataset.novaPageInit === 'true') return;
        containerEl.dataset.novaPageInit = 'true';

        const defaultSort = pageEl?.dataset?.defaultSort || 'asc';
        const state = {
            search: NovaUI.queryParams.get('search', $('#momSearch').val() || ''),
            project_id: NovaUI.queryParams.get('project_id', $('#momProjectFilter').val() || ''),
            date_range: NovaUI.queryParams.get('date_range', $('#momDateRangePicker').val() || ''),
            sort: NovaUI.queryParams.get('sort', defaultSort) === 'desc' ? 'desc' : 'asc',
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
                if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('momTimelineContainer'));
                $('[data-bs-toggle="tooltip"]').tooltip();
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
        $('#momTimelineContainer').on('click', '.btn-show', function() {
            let id = $(this).data('id');
            if (!id) {
                mandalaToast('ID MoM tidak ditemukan', 'error');
                return;
            }

            $.ajax({
                url: `{{ url('minutes-of-meeting') }}/${id}`,
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            })
                .done(function(res) {
                    const data = res.data || {};
                    const modalEl = document.getElementById('modalShowMom');
                    const detailContainer = modalEl?.querySelector('[data-nova-mom-detail]');
                    if (detailContainer && window.NovaUI?.renderMomDetail) {
                        window.NovaUI.renderMomDetail(detailContainer, data);
                    }
                    const editBtn = document.getElementById('momModalEditBtn');
                    if (editBtn) {
                        editBtn.setAttribute('href', data.edit_url || `{{ url('minutes-of-meeting') }}/${id}/edit`);
                    }
                    if (modalEl) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                })
                .fail(function(xhr) {
                    const t = window.NovaI18n ? window.NovaI18n.t : (k) => k;
                    mandalaToast(NovaUI.extractErrorMessage(xhr, t('mom.load_error')), 'error');
                });
        });

        // DELETE MoM
        $('#momTimelineContainer').on('click', '.btn-delete', async function() {
            let id = $(this).data('id');
            const t = window.NovaI18n ? window.NovaI18n.t : (k) => k;
            if (!id) {
                mandalaToast(t('mom.id_missing'), 'error');
                return;
            }

            await NovaUI.confirm({
                title: t('mom.delete_title'),
                description: t('mom.delete_desc'),
                confirmText: t('common.confirm_delete'),
                cancelText: t('common.cancel'),
                variant: 'danger',
                onConfirm: () => new Promise((resolve, reject) => {
                    $.ajax({
                        url: `{{ url('minutes-of-meeting') }}/${id}`,
                        method: 'DELETE',
                        data: { _token: "{{ csrf_token() }}" },
                        headers: { 'Accept': 'application/json' },
                    })
                    .done(function(res) {
                        mandalaToast(res.message ?? t('mom.deleted_toast'), 'success');
                        fetchTimeline();
                        resolve(res);
                    })
                    .fail(function(xhr) {
                        const msg = NovaUI.extractErrorMessage(xhr, t('mom.delete_error'));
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
