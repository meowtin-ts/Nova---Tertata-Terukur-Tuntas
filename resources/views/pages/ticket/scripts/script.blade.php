<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['ticket-index'] = function (pageEl) {
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }

    const tableEl = document.getElementById('ticketTable');
    if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
    tableEl.dataset.novaPageInit = 'true';

    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }

    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
    const datatableUrl = config.datatableUrl || '/ticket/datatable';
    const baseUrl = config.baseUrl || '/ticket';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const state = {
        search: NovaUI.queryParams.get('search', $('#ticketSearch').val() || ''),
        status: NovaUI.queryParams.get('status', $('#filterTicketStatus').val() || ''),
        type: NovaUI.queryParams.get('type', $('#filterTicketType').val() || ''),
        priority: NovaUI.queryParams.get('priority', $('#filterTicketPriority').val() || ''),
        sort: NovaUI.queryParams.get('sort', 'desc') === 'asc' ? 'asc' : 'desc',
    };

    $('#ticketSearch').val(state.search);
    $('#filterTicketStatus').val(state.status).trigger('change');
    $('#filterTicketType').val(state.type).trigger('change');
    $('#filterTicketPriority').val(state.priority).trigger('change');

    const table = $('#ticketTable').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        lengthChange: false,
        order: [],
        language: NovaUI.datatableLanguage(
            t('ticket.empty_title'),
            t('ticket.empty_desc')
        ),
        ajax: {
            url: datatableUrl,
            type: 'GET',
            data: (d) => {
                d.search_query = state.search;
                d.status = state.status;
                d.type = state.type;
                d.priority = state.priority;
                d.sort_dir = state.sort;
            },
            error: (xhr) => {
                const toastMsg = NovaUI.extractErrorMessage(xhr, t('ticket.load_error'));
                const detailMsg = NovaUI.extractErrorMessage(xhr, t('ticket.load_error'));
                NovaUI.renderDataTableError(tableEl, {
                    message: detailMsg,
                    onRetry: () => {
                        $('#ticketTable').DataTable().ajax.reload();
                    },
                });
                window.mandalaToast(toastMsg, 'error');
            },
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'ticket_info', orderable: false, searchable: false },
            { data: 'creator_name', orderable: false, searchable: false },
            { data: 'assignee_name', orderable: false, searchable: false },
            { data: 'priority_badge', orderable: false, searchable: false },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(tableEl);
        },
    });

    function syncAndReload() {
        NovaUI.queryParams.set({
            search: state.search,
            status: state.status,
            type: state.type,
            priority: state.priority,
            sort: state.sort === 'desc' ? '' : state.sort,
        });
        table.ajax.reload();
    }

    NovaUI.bindSearchInput('#ticketSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = NovaUI.bindSortButton('#ticketSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        table.order([]);
        syncAndReload();
    });

    $('#filterTicketStatus').on('change', function () {
        state.status = $(this).val();
        syncAndReload();
    });
    $('#filterTicketType').on('change', function () {
        state.type = $(this).val();
        syncAndReload();
    });
    $('#filterTicketPriority').on('change', function () {
        state.priority = $(this).val();
        syncAndReload();
    });

    $('#ticketResetBtn').on('click', () => {
        state.search = '';
        state.status = '';
        state.type = '';
        state.priority = '';
        state.sort = 'desc';

        $('#ticketSearch').val('');
        document.querySelector('#ticketSearch')?.closest('.nova-search-box')?.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#filterTicketStatus').val('').trigger('change');
        $('#filterTicketType').val('').trigger('change');
        $('#filterTicketPriority').val('').trigger('change');
        sortCtrl?.setDir('desc');
        table.order([]);
        syncAndReload();
    });

    // Create ticket
    const createForm = document.getElementById('formCreateTicket');
    if (createForm) {
        createForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!NovaUI.validateFormVisibly(createForm)) return;

            const submitBtn = document.getElementById('btnSubmitTicket');
            submitBtn?.setAttribute('disabled', 'disabled');
            NovaUI.clearServerValidationErrors(createForm);

            const formData = new FormData(createForm);

            $.ajax({
                url: $(createForm).attr('action') || baseUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { Accept: 'application/json' },
                success: (res) => {
                    createForm.reset();
                    NovaUI.closeModalSafely('#modalCreateTicket');
                    window.mandalaToast(res.message || t('ticket.saved_toast'), 'success');
                    window.location.reload();
                },
                error: (xhr) => {
                    if (xhr.status === 422) {
                        NovaUI.applyServerValidationErrors(createForm, xhr);
                    }
                    window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('ticket.save_error')), 'error');
                },
                complete: () => {
                    submitBtn?.removeAttribute('disabled');
                },
            });
        });
    }

    // Detail modal
    const detailModalEl = document.getElementById('modalTicketDetail');
    const detailModal = detailModalEl && window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl) : null;
    const loadingEl = document.getElementById('ticketDetailLoading');
    const bodyEl = document.getElementById('ticketDetailBody');
    let currentTicketId = null;

    function setBadge(el, text, cls) {
        if (!el) return;
        el.textContent = text || '-';
        el.className = 'badge ' + (cls || 'badge-light');
    }

    function openDetail(id) {
        if (!id || !detailModal) return;
        currentTicketId = id;
        loadingEl.classList.remove('d-none');
        bodyEl.classList.add('d-none');
        detailModal.show();

        $.ajax({
            url: `${baseUrl}/${id}`,
            type: 'GET',
            headers: { Accept: 'application/json' },
            success: (res) => {
                const d = res?.data;
                if (!d) return;

                document.getElementById('ticketDetailCode').textContent = d.ticket_code || '-';
                setBadge(document.getElementById('ticketDetailType'), d.type_label, d.type === 'request' ? 'badge-light-info' : 'badge-light-danger');
                setBadge(
                    document.getElementById('ticketDetailPriority'),
                    d.priority_label,
                    d.priority === 'urgent' ? 'badge-light-danger' : (d.priority === 'high' ? 'badge-light-warning' : 'badge-light-info')
                );
                const statusClass = d.status === 'resolved' ? 'badge-light-success' : (d.status === 'closed' ? 'badge-light-dark' : (d.status === 'in_progress' ? 'badge-light-info' : 'badge-light-warning'));
                setBadge(document.getElementById('ticketDetailStatus'), d.status_label, statusClass);

                document.getElementById('ticketDetailTitleText').textContent = d.title || '-';
                document.getElementById('ticketDetailDescription').textContent = d.description || '-';
                document.getElementById('ticketDetailCreator').textContent = d.creator_name || '-';
                document.getElementById('ticketDetailProject').textContent = d.project_name || '-';
                document.getElementById('ticketDetailAssignee').textContent = d.assignee_name && d.assignee_name !== '-' ? d.assignee_name : t('ticket.unassigned');
                document.getElementById('ticketDetailCreatedAt').textContent = d.created_at || '-';
                document.getElementById('ticketDetailResolvedAt').textContent = d.resolved_at || '-';
                document.getElementById('ticketDetailCreatorEmail').textContent = d.creator_email || '-';

                const resolutionSection = document.getElementById('ticketResolutionSection');
                if (d.resolution_note) {
                    resolutionSection.classList.remove('d-none');
                    document.getElementById('ticketDetailResolution').textContent = d.resolution_note;
                } else {
                    resolutionSection.classList.add('d-none');
                }

                const handlerForm = document.getElementById('formHandleTicket');
                if (handlerForm) {
                    document.getElementById('ticketHandleStatus').value = d.status || 'open';
                    document.getElementById('ticketHandleAssignee').value = d.assignee_id ? String(d.assignee_id) : '';
                    document.getElementById('ticketHandleResolution').value = d.resolution_note || '';
                }

                const deleteBtn = document.getElementById('btnDeleteTicketDetail');
                if (deleteBtn) {
                    deleteBtn.classList.toggle('d-none', !d.can_delete);
                }

                loadingEl.classList.add('d-none');
                bodyEl.classList.remove('d-none');
            },
            error: (xhr) => {
                detailModal.hide();
                window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('ticket.load_error')), 'error');
            },
        });
    }

    $(document).off('click.ticketDetail').on('click.ticketDetail', '.btn-show-ticket', function () {
        openDetail($(this).data('id'));
    });

    // Handle ticket (manager)
    const handleForm = document.getElementById('formHandleTicket');
    if (handleForm) {
        handleForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!currentTicketId) return;

            const btn = document.getElementById('btnSaveTicketHandler');
            btn?.setAttribute('disabled', 'disabled');

            $.ajax({
                url: `${baseUrl}/${currentTicketId}`,
                type: 'PUT',
                data: {
                    _token: csrf,
                    status: document.getElementById('ticketHandleStatus').value,
                    assigned_to: document.getElementById('ticketHandleAssignee').value || '',
                    resolution_note: document.getElementById('ticketHandleResolution').value || '',
                },
                headers: { Accept: 'application/json' },
                success: (res) => {
                    window.mandalaToast(res.message || t('ticket.updated_toast'), 'success');
                    window.location.reload();
                },
                error: (xhr) => {
                    window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('ticket.save_error')), 'error');
                },
                complete: () => {
                    btn?.removeAttribute('disabled');
                },
            });
        });
    }

    // Delete ticket (from detail modal or row menu)
    async function deleteTicket(id) {
        if (!id) return;
        const confirmed = await NovaUI.confirm({
            title: t('ticket.delete_title'),
            description: t('ticket.delete_desc'),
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
                detailModal?.hide();
                window.mandalaToast(res.message || t('ticket.deleted_toast'), 'success');
                window.location.reload();
            },
            error: (xhr) => {
                window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('common.request_failed')), 'error');
            },
        });
    }

    $('#ticketTable').on('click', '.btn-delete-ticket', function () {
        deleteTicket($(this).data('id'));
    });

    document.getElementById('btnDeleteTicketDetail')?.addEventListener('click', function () {
        deleteTicket(currentTicketId);
    });
};
</script>
