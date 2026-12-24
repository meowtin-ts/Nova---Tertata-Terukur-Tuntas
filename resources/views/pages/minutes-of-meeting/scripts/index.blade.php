<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['mom-index'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }
    const containerEl = document.getElementById('momTimelineContainer');
    if (!containerEl || containerEl.dataset.novaPageInit === 'true') return;
    containerEl.dataset.novaPageInit = 'true';

    const $ = window.jQuery;
    const config = readPageConfig(pageEl);
    const indexUrl = config.indexUrl || '/minutes-of-meeting';
    const baseUrl = config.baseUrl || '/minutes-of-meeting';
    const defaultSort = config.defaultSort || pageEl?.dataset?.defaultSort || 'asc';

    const state = {
        search: window.NovaUI.queryParams.get('search', $('#momSearch').val() || ''),
        project_id: window.NovaUI.queryParams.get('project_id', $('#momProjectFilter').val() || ''),
        date_range: window.NovaUI.queryParams.get('date_range', $('#momDateRangePicker').val() || ''),
        category: window.NovaUI.queryParams.get('category', config.activeCategory || 'all'),
        sort: window.NovaUI.queryParams.get('sort', defaultSort) === 'desc' ? 'desc' : 'asc',
    };

    function syncCategoryChips() {
        document.querySelectorAll('#momCategoryChips [data-mom-category]').forEach((btn) => {
            const isSelected = btn.dataset.momCategory === state.category;
            btn.classList.toggle('badge-light-dark', isSelected);
            btn.classList.toggle('badge-light', !isSelected && btn.dataset.momCategory !== 'notulensi');
            btn.classList.toggle('badge-light-primary', !isSelected && btn.dataset.momCategory === 'notulensi');
        });
    }
    syncCategoryChips();

    const leavePanel = document.getElementById('momLeavePanel');
    const timelineCard = document.getElementById('momTimelineCard');

    function applyCategoryView() {
        if (state.category === 'izin_mom') {
            timelineCard?.classList.add('d-none');
            leavePanel?.classList.remove('d-none');
            if (typeof window.__novaMomLeaveBootstrap === 'function') {
                window.__novaMomLeaveBootstrap();
                requestAnimationFrame(() => window.__novaMomLeaveAdjust?.());
            }
            if (window.NovaI18n && leavePanel) window.NovaI18n.apply(leavePanel);
            return;
        }
        leavePanel?.classList.add('d-none');
        timelineCard?.classList.remove('d-none');
        fetchTimeline();
    }

    if (state.category === 'izin_mom') {
        applyCategoryView();
    }

    $('#momSearch').val(state.search);
    $('#momProjectFilter').val(state.project_id).trigger('change');
    if (state.date_range) {
        $('#momDateRangePicker').val(state.date_range);
        window.NovaUI.initDatePicker(document.getElementById('momDateRangePicker'));
    }

    function fetchTimeline() {
        const overlay = document.getElementById('momLoadingOverlay');
        overlay?.classList.remove('d-none');

        window.NovaUI.queryParams.set({
            search: state.search,
            project_id: state.project_id,
            date_range: state.date_range,
            category: state.category === 'all' ? '' : state.category,
            sort: state.sort === 'asc' ? '' : state.sort,
        });

        $.get(indexUrl, {
            partial: 1,
            search: state.search,
            project_id: state.project_id,
            date_range: state.date_range,
            category: state.category,
            sort: state.sort,
        })
            .done((html) => {
                $('#momTimelineContainer').html(html);
                if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('momTimelineContainer'));
                $('[data-bs-toggle="tooltip"]').tooltip();
            })
            .fail(() => {
                window.mandalaToast('Gagal memuat daftar MoM', 'error');
            })
            .always(() => {
                overlay?.classList.add('d-none');
            });
    }

    window.NovaUI.bindSearchInput('#momSearch', (val) => {
        state.search = val;
        fetchTimeline();
    }, 300);

    const sortCtrl = window.NovaUI.bindSortButton('#momSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        fetchTimeline();
    });

    $('#momProjectFilter').on('change', function () {
        state.project_id = $(this).val();
        fetchTimeline();
    });

    $('#momDateRangePicker').on('change', function () {
        state.date_range = $(this).val();
        fetchTimeline();
    });

    $('#momCategoryChips').on('click', '[data-mom-category]', function () {
        state.category = this.dataset.momCategory || 'all';
        syncCategoryChips();
        applyCategoryView();
    });

    $('[data-mom-open-leave]').on('click', function () {
        state.category = 'izin_mom';
        syncCategoryChips();
        window.NovaUI.queryParams.set({ category: 'izin_mom' });
        applyCategoryView();
        leavePanel?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    $('#momResetBtn').on('click', () => {
        state.search = '';
        state.project_id = '';
        state.date_range = '';
        state.category = 'all';
        state.sort = 'asc';

        $('#momSearch').val('');
        document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#momProjectFilter').val('').trigger('change');
        syncCategoryChips();

        const dateEl = document.getElementById('momDateRangePicker');
        if (dateEl) {
            dateEl.value = '';
            window.NovaUI.initDatePicker(dateEl);
        }

        sortCtrl?.setDir('asc');
        window.NovaUI.queryParams.clear(['search', 'project_id', 'date_range', 'category', 'sort']);
        applyCategoryView();
    });

    $('#momTimelineContainer').on('click', '.btn-show', function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast('ID MoM tidak ditemukan', 'error');
            return;
        }

        $.ajax({
            url: `${baseUrl}/${id}`,
            method: 'GET',
            headers: { Accept: 'application/json' },
        })
            .done((res) => {
                const data = res.data || {};
                const modalEl = document.getElementById('modalShowMom');
                const detailContainer = modalEl?.querySelector('[data-nova-mom-detail]');
                if (detailContainer && window.NovaUI?.renderMomDetail) {
                    window.NovaUI.renderMomDetail(detailContainer, data);
                }
                const editBtn = document.getElementById('momModalEditBtn');
                if (editBtn) {
                    editBtn.setAttribute('href', data.edit_url || `${baseUrl}/${id}/edit`);
                }
                if (modalEl && typeof window.bootstrap !== 'undefined') {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            })
            .fail((xhr) => {
                const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);
                window.mandalaToast(window.NovaUI.extractErrorMessage(xhr, t('mom.load_error')), 'error');
            });
    });

    $('#momTimelineContainer').on('click', '.btn-delete', async function () {
        const id = $(this).data('id');
        const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);
        if (!id) {
            window.mandalaToast(t('mom.id_missing'), 'error');
            return;
        }

        await window.NovaUI.confirm({
            title: t('mom.delete_title'),
            description: t('mom.delete_desc'),
            confirmText: t('common.confirm_delete'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                const csrfToken = getCsrfToken();
                $.ajax({
                    url: `${baseUrl}/${id}`,
                    method: 'DELETE',
                    timeout: 10000,
                    data: { _token: csrfToken },
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .done((res) => {
                        window.mandalaToast(res.message ?? t('mom.deleted_toast'), 'success');
                        fetchTimeline();
                        resolve(res);
                    })
                    .fail((xhr) => {
                        console.error('Delete MoM error:', xhr.responseText, xhr.status);
                        const msg = window.NovaUI.extractErrorMessage(xhr, t('mom.delete_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
            }),
        });
    });
}
</script>
