<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['user-index'] = function (pageEl) {
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }
    const tableEl = document.getElementById('tableUsers');
    if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
    tableEl.dataset.novaPageInit = 'true';

    const $ = window.jQuery;
    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const datatableUrl = config.datatableUrl || '/user-management/datatable';
    const baseUrl = config.baseUrl || '/user-management';
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

    let createUserGuard = null;
    let editUserGuard = null;

    const state = {
        search: window.NovaUI.queryParams.get('search', $('#userSearch').val() || ''),
        role: window.NovaUI.queryParams.get('role', $('#filterUserRole').val() || ''),
        category: window.NovaUI.queryParams.get('category', $('#filterUserCategory').val() || ''),
        date_range: window.NovaUI.queryParams.get('date_range', $('#filterUserDateRange').val() || ''),
        sort: window.NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
    };

    $('#userSearch').val(state.search);
    $('#filterUserRole').val(state.role).trigger('change');
    $('#filterUserCategory').val(state.category).trigger('change');
    if (state.date_range) {
        $('#filterUserDateRange').val(state.date_range);
        window.NovaUI.initDatePicker(document.getElementById('filterUserDateRange'));
    }

    const userTable = $('#tableUsers').DataTable({
        bDestroy: true,
        processing: true,
        serverSide: true,
        searching: false,
        order: [],
        language: window.NovaUI.datatableLanguage('User tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
        ajax: {
            url: datatableUrl,
            type: 'GET',
            data: (d) => {
                d.search_query = state.search;
                d.role = state.role;
                d.category = state.category;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
            error: (xhr) => {
                if (xhr && xhr.status === 401) return;
                const toastMsg = window.NovaUI.extractErrorMessage(xhr, t('common.load_failed'));
                const detailMsg = window.NovaUI.extractErrorMessage(xhr, t('common.load_failed_desc'));
                window.NovaUI.renderDataTableError(tableEl, {
                    message: detailMsg,
                    onRetry: () => {
                        $('#tableUsers').DataTable().ajax.reload();
                    },
                });
                window.mandalaToast(toastMsg, 'error');
            },
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'photo', orderable: false, searchable: false },
            { data: 'name' },
            { data: 'email' },
            { data: 'role' },
            { data: 'category' },
            { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('tableUsers'));
            $('[data-bs-toggle="tooltip"]').tooltip();
        },
    });

    $(tableEl).off('preXhr.userTableError').on('preXhr.userTableError', () => {
        tableEl.querySelectorAll('tbody .nova-dt-error-row').forEach((row) => row.remove());
    });

    function syncAndReload() {
        window.NovaUI.queryParams.set({
            search: state.search,
            role: state.role,
            category: state.category,
            date_range: state.date_range,
            sort: state.sort === 'asc' ? '' : state.sort,
        });
        userTable.ajax.reload();
    }

    window.NovaUI.bindSearchInput('#userSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = window.NovaUI.bindSortButton('#userSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        userTable.order([]);
        syncAndReload();
    });

    $('#filterUserRole').on('change', function () {
        state.role = $(this).val();
        syncAndReload();
    });

    $('#filterUserCategory').on('change', function () {
        state.category = $(this).val();
        syncAndReload();
    });

    $('#filterUserDateRange').on('change', function () {
        state.date_range = $(this).val();
        syncAndReload();
    });

    $('#userResetBtn').on('click', () => {
        state.search = '';
        state.role = '';
        state.category = '';
        state.date_range = '';
        state.sort = 'asc';

        $('#userSearch').val('');
        document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
        $('#filterUserRole').val('').trigger('change');
        $('#filterUserCategory').val('').trigger('change');

        const dateEl = document.getElementById('filterUserDateRange');
        if (dateEl) {
            dateEl.value = '';
            window.NovaUI.initDatePicker(dateEl);
        }

        sortCtrl?.setDir('asc');
        userTable.order([]);
        window.NovaUI.queryParams.clear(['search', 'role', 'category', 'date_range', 'sort']);
        userTable.ajax.reload();
    });

    function toggleCreateManagerInput() {
        const roleEl = document.getElementById('roleSelect');
        if (!roleEl) return;
        if (roleEl.value === 'staff') {
            $('#managerWrapper').slideDown();
            $('#categoryWrapper').slideDown();
        } else {
            $('#managerWrapper').slideUp();
            $('#categoryWrapper').slideUp();
            $('[name="manager_id"]', '#userForm').val('').trigger('change');
            $('[name="category"]', '#userForm').val('').trigger('change');
        }
    }
    $('#userForm').on('change', '#roleSelect', toggleCreateManagerInput);
    toggleCreateManagerInput();

    createUserGuard = window.NovaUI.initDirtyFormGuard('#userForm', {
        modalSelector: '#kt_modal_create_user',
        confirmSave: true,
        saveTitleKey: 'users.save_title',
        saveDescriptionKey: 'users.save_desc',
        saveConfirmTextKey: 'common.confirm_save',
        onConfirmedSubmit: (form) => {
            window.NovaUI.clearServerValidationErrors(form);
            return new Promise((resolve, reject) => {
                const formData = new FormData(form);
                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { Accept: 'application/json' },
                    success: (res) => {
                        form.reset();
                        $(form).find('select').trigger('change');
                        window.NovaUI.clearServerValidationErrors(form);
                        window.NovaUI.closeModalSafely('#kt_modal_create_user', createUserGuard);
                        userTable.ajax.reload(null, false);
                        window.mandalaToast(res.message ?? t('users.saved_toast'), 'success');
                        resolve(res);
                    },
                    error: (xhr) => {
                        window.NovaUI.applyServerValidationErrors(form, xhr);
                        const msg = window.NovaUI.extractErrorMessage(xhr, t('users.save_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    },
                });
            });
        },
    });

    document.getElementById('kt_modal_create_user')?.addEventListener('show.bs.modal', () => {
        window.NovaUI.clearServerValidationErrors(document.getElementById('userForm'));
    });

    $('#tableUsers').on('click', '.btn-delete', async function () {
        const id = $(this).data('id');
        if (!id) {
            window.mandalaToast(t('users.id_missing'), 'error');
            return;
        }

        await window.NovaUI.confirm({
            title: t('users.delete_title'),
            description: t('users.delete_desc'),
            confirmText: t('common.confirm_delete'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                $.ajax({
                    url: `${baseUrl}/${id}`,
                    type: 'DELETE',
                    data: { _token: (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '') },
                    headers: { Accept: 'application/json' },
                    success: (res) => {
                        window.NovaUI.reloadDataTableAfterDelete(userTable);
                        window.mandalaToast(res.message ?? t('users.deleted_toast'), 'success');
                        resolve(res);
                    },
                    error: (xhr) => {
                        console.error('Delete user error:', xhr.responseText, xhr.status);
                        const msg = window.NovaUI.extractErrorMessage(xhr, t('users.delete_error'));
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    },
                });
            }),
        });
    });

    $('#tableUsers').on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('kt_modal_edit_user')).show();
        $('#editUserContent').html(`<div class="text-center text-muted py-5">${t('common.loading')}</div>`);

        $.get(`${baseUrl}/${id}/edit`)
            .done((res) => {
                $('#editUserContent').html(res);
                window.NovaUI.initAll(document.getElementById('editUserContent'));
                if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('editUserContent'));

                const toggleEditManager = () => {
                    const roleEdit = document.getElementById('roleSelectEdit');
                    if (!roleEdit) return;
                    if (roleEdit.value === 'staff') {
                        $('#managerWrapperEdit').show();
                        $('#categoryWrapperEdit').show();
                    } else {
                        $('#managerWrapperEdit').hide();
                        $('#categoryWrapperEdit').hide();
                        $('[name="manager_id"]', '#editUserForm').val('').trigger('change');
                        $('[name="category"]', '#editUserForm').val('').trigger('change');
                    }
                };
                $('#roleSelectEdit').on('change', toggleEditManager);
                toggleEditManager();

                editUserGuard = window.NovaUI.initDirtyFormGuard('#editUserForm', {
                    modalSelector: '#kt_modal_edit_user',
                    confirmSave: false,
                });
            })
            .fail(() => {
                $('#editUserContent').html(`<div class="text-danger">${t('common.load_failed')}</div>`);
            });
    });

    let isEditConfirming = false;
    $('#kt_modal_edit_user').on('submit', '#editUserForm', async function (e) {
        e.preventDefault();
        const form = this;
        if (editUserGuard?.isSubmitting() || isEditConfirming) return;
        if (!window.NovaUI.validateFormVisibly(form)) return;

        isEditConfirming = true;
        try {
            await window.NovaUI.confirm({
                title: t('users.update_title'),
                description: t('users.update_desc'),
                confirmText: t('common.confirm_update'),
                cancelText: t('common.cancel'),
                variant: 'primary',
                onConfirm: () => submitUserEditForm(form),
            });
        } finally {
            isEditConfirming = false;
        }
    });

    function submitUserEditForm(form) {
        window.NovaUI.clearServerValidationErrors(form);
        return new Promise((resolve, reject) => {
            const formData = new FormData(form);
            editUserGuard?.setSubmitting(true);
            window.NovaUI.setFormSubmitLoading(form, true);

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { Accept: 'application/json' },
                success: (res) => {
                    window.NovaUI.clearServerValidationErrors(form);
                    window.NovaUI.closeModalSafely('#kt_modal_edit_user', editUserGuard);
                    userTable.ajax.reload(null, false);
                    window.mandalaToast(res.message ?? t('users.updated_toast'), 'success');
                    resolve(res);
                },
                error: (xhr) => {
                    editUserGuard?.setSubmitting(false);
                    window.NovaUI.applyServerValidationErrors(form, xhr);
                    const msg = window.NovaUI.extractErrorMessage(xhr, t('users.update_error'));
                    window.mandalaToast(msg, 'error');
                    const err = new Error(msg);
                    err.handled = true;
                    reject(err);
                },
                complete: () => {
                    window.NovaUI.setFormSubmitLoading(form, false);
                },
            });
        });
    }
};
</script>
