<script>
window.__novaMomLeaveBootstrap = function () {
    if (window.__novaMomLeaveReady) return;
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) return;

    const tableEl = document.getElementById('momLeaveTable');
    if (!tableEl) return;
    window.__novaMomLeaveReady = true;

    let config = {};
    try {
        config = JSON.parse(document.querySelector('[data-nova-mom-leave-config]')?.dataset?.novaConfig || '{}');
    } catch (_) {
        config = {};
    }

    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
    const datatableUrl = config.datatableUrl || '/mom-leave/datatable';
    const baseUrl = config.baseUrl || '/mom-leave';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const state = { search: '', status: '', date_range: '', sort: 'desc' };

    const table = $('#momLeaveTable').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        lengthChange: false,
        order: [],
        language: NovaUI.datatableLanguage(t('mom_leave.empty_title'), t('mom_leave.empty_desc')),
        ajax: {
            url: datatableUrl,
            type: 'GET',
            data: (d) => {
                d.search_query = state.search;
                d.status = state.status;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
            error: (xhr) => {
                const msg = NovaUI.extractErrorMessage(xhr, t('mom_leave.load_error'));
                NovaUI.renderDataTableError(tableEl, {
                    message: msg,
                    onRetry: () => $('#momLeaveTable').DataTable().ajax.reload(),
                });
                window.mandalaToast(msg, 'error');
            },
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'requester', orderable: false, searchable: false },
            { data: 'meeting', orderable: false, searchable: false },
            { data: 'meeting_date_label', orderable: false, searchable: false },
            { data: 'reason_label', orderable: false, searchable: false },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(tableEl);
            NovaUI.initAll(tableEl);
        },
    });

    window.__novaMomLeaveAdjust = () => {
        try { table.columns.adjust().responsive.recalc(); } catch (_) {}
        table.ajax.reload(null, false);
    };

    const reload = () => table.ajax.reload();

    NovaUI.bindSearchInput('#leaveSearch', (val) => {
        state.search = val;
        reload();
    }, 300);

    NovaUI.bindSortButton('#leaveSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        table.order([]);
        reload();
    });

    $('#filterLeaveStatus').on('change', function () {
        state.status = $(this).val();
        reload();
    });

    $('#filterLeaveDateRange').on('change', function () {
        state.date_range = $(this).val();
        reload();
    });

    $('#leaveResetBtn').on('click', () => {
        state.search = '';
        state.status = '';
        state.date_range = '';
        state.sort = 'desc';
        $('#leaveSearch').val('');
        $('#filterLeaveStatus').val('').trigger('change');
        const dateEl = document.getElementById('filterLeaveDateRange');
        if (dateEl) {
            dateEl.value = '';
            NovaUI.initDatePicker(dateEl);
        }
        table.order([]);
        reload();
    });

    // Create leave request
    const createForm = document.getElementById('formCreateLeave');
    const momSelect = document.getElementById('leaveMomSelect');
    if (momSelect) {
        momSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            const projectId = opt.getAttribute('data-project-id') || '';
            const date = opt.getAttribute('data-date') || '';
            const projectSelect = document.getElementById('leaveProjectSelect');
            const dateInput = document.getElementById('leaveMeetingDate');
            if (projectSelect && projectId) projectSelect.value = projectId;
            if (dateInput && date) dateInput.value = date;
        });
    }

    if (createForm) {
        createForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!NovaUI.validateFormVisibly(createForm)) return;

            const submitBtn = document.getElementById('btnSubmitLeave');
            submitBtn?.setAttribute('disabled', 'disabled');
            NovaUI.clearServerValidationErrors(createForm);

            $.ajax({
                url: $(createForm).attr('action') || baseUrl,
                type: 'POST',
                data: new FormData(createForm),
                processData: false,
                contentType: false,
                headers: { Accept: 'application/json' },
                success: (res) => {
                    createForm.reset();
                    NovaUI.closeModalSafely('#modalCreateLeave');
                    window.mandalaToast(res.message || t('mom_leave.saved_toast'), 'success');
                    reload();
                },
                error: (xhr) => {
                    if (xhr.status === 422) {
                        NovaUI.applyServerValidationErrors(createForm, xhr);
                    }
                    window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('mom_leave.save_error')), 'error');
                },
                complete: () => {
                    submitBtn?.removeAttribute('disabled');
                },
            });
        });
    }

    // Detail / review modal
    const reviewModalEl = document.getElementById('modalReviewLeave');
    const reviewModal = reviewModalEl && window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(reviewModalEl) : null;
    const loadingEl = document.getElementById('leaveDetailLoading');
    const bodyEl = document.getElementById('leaveDetailBody');
    let currentLeave = null;

    function openReview(id) {
        if (!id || !reviewModal) return;
        currentLeave = null;
        loadingEl?.classList.remove('d-none');
        bodyEl?.classList.add('d-none');
        reviewModal.show();

        $.ajax({
            url: `${baseUrl}/${id}`,
            type: 'GET',
            headers: { Accept: 'application/json' },
            success: (res) => {
                const d = res?.data;
                if (!d) return;
                currentLeave = d;

                const statusEl = document.getElementById('leaveDetailStatus');
                if (statusEl) {
                    statusEl.textContent = d.status_label || '-';
                    statusEl.className = 'badge ' + (d.status === 'approved' ? 'badge-light-success' : (d.status === 'rejected' ? 'badge-light-danger' : 'badge-light-warning'));
                }

                const setText = (id, value) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = value || '-';
                };
                setText('leaveDetailRequester', d.requester_name);
                setText('leaveDetailDate', d.meeting_date_label);
                setText('leaveDetailMeeting', d.meeting_label);
                setText('leaveDetailProject', d.project_name);
                setText('leaveDetailReason', d.reason);

                const reviewResult = document.getElementById('leaveReviewResult');
                if (reviewResult) {
                    if (d.review_note || d.reviewer_name) {
                        reviewResult.classList.remove('d-none');
                        const note = d.review_note || '-';
                        setText('leaveDetailReviewNote', d.reviewer_name ? `${note} — ${d.reviewer_name}` : note);
                    } else {
                        reviewResult.classList.add('d-none');
                    }
                }

                document.getElementById('leaveReviewFormSection')?.classList.toggle('d-none', !(d.can_review && d.status === 'pending'));
                document.getElementById('btnDeleteLeaveDetail')?.classList.toggle('d-none', !d.can_delete);

                loadingEl?.classList.add('d-none');
                bodyEl?.classList.remove('d-none');
            },
            error: (xhr) => {
                reviewModal.hide();
                window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('mom_leave.load_error')), 'error');
            },
        });
    }

    $(document).off('click.leaveReviewPanel').on('click.leaveReviewPanel', '.btn-review-leave', function () {
        openReview($(this).data('id'));
    });

    const reviewForm = document.getElementById('formReviewLeave');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!currentLeave) return;

            const btn = document.getElementById('btnSubmitLeaveReview');
            btn?.setAttribute('disabled', 'disabled');

            $.ajax({
                url: `${baseUrl}/${currentLeave.id}/review`,
                type: 'PUT',
                data: {
                    _token: csrf,
                    status: document.getElementById('leaveReviewStatus').value,
                    review_note: document.getElementById('leaveReviewNote').value || '',
                },
                headers: { Accept: 'application/json' },
                success: (res) => {
                    reviewModal?.hide();
                    window.mandalaToast(res.message || t('mom_leave.review_saved_toast'), 'success');
                    reload();
                },
                error: (xhr) => {
                    window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('mom_leave.save_error')), 'error');
                },
                complete: () => {
                    btn?.removeAttribute('disabled');
                },
            });
        });
    }

    async function deleteLeave(id) {
        if (!id) return;
        const confirmed = await NovaUI.confirm({
            title: t('mom_leave.delete_title'),
            description: t('mom_leave.delete_desc'),
            confirmText: t('common.confirm_delete'),
            cancelText: t('common.cancel'),
            variant: 'danger',
        });
        if (!confirmed) return;

        $.ajax({
            url: `${baseUrl}/${id}`,
            type: 'DELETE',
            data: { _token: csrf },
            headers: { Accept: 'application/json' },
            success: (res) => {
                reviewModal?.hide();
                window.mandalaToast(res.message || t('mom_leave.deleted_toast'), 'success');
                reload();
            },
            error: (xhr) => {
                window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('common.request_failed')), 'error');
            },
        });
    }

    $(document).off('click.leaveDeletePanel').on('click.leaveDeletePanel', '.btn-delete-leave', function () {
        deleteLeave($(this).data('id'));
    });

    const detailDeleteBtn = document.getElementById('btnDeleteLeaveDetail');
    if (detailDeleteBtn) {
        detailDeleteBtn.addEventListener('click', () => {
            if (currentLeave) deleteLeave(currentLeave.id);
        });
    }
};
</script>
