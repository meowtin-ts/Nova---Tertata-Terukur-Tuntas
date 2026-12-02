<div class="d-none" data-nova-page="user-index"></div>
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['user-index'] = function() {
        const tableEl = document.getElementById('tableUsers');
        if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
        tableEl.dataset.novaPageInit = 'true';

        let userTable = null;
        let createUserGuard = null;
        let editUserGuard = null;
        const state = {
            search: NovaUI.queryParams.get('search', $('#userSearch').val() || ''),
            role: NovaUI.queryParams.get('role', $('#filterUserRole').val() || ''),
            manager_id: NovaUI.queryParams.get('manager_id', $('#filterUserManager').val() || ''),
            date_range: NovaUI.queryParams.get('date_range', $('#filterUserDateRange').val() || ''),
            sort: NovaUI.queryParams.get('sort', 'asc') === 'desc' ? 'desc' : 'asc',
        };

        $('#userSearch').val(state.search);
        $('#filterUserRole').val(state.role).trigger('change');
        if ($('#filterUserManager').length) {
            $('#filterUserManager').val(state.manager_id).trigger('change');
        }
        if (state.date_range) {
            $('#filterUserDateRange').val(state.date_range);
            NovaUI.initDatePicker(document.getElementById('filterUserDateRange'));
        }

        // INIT DATATABLE
        userTable = $('#tableUsers').DataTable({
            bDestroy: true,
            processing: true,
            serverSide: true,
            searching: false,
            order: [],
            language: NovaUI.datatableLanguage('User tidak ditemukan', 'Coba ubah kata kunci pencarian atau filter Anda.'),
            ajax: {
                url: "{{ route('user-management.datatable') }}",
                data: function(d) {
                    d.search_query = state.search;
                    d.role = state.role;
                    d.manager_id = state.manager_id;
                    d.date_range = state.date_range;
                    d.sort_dir = state.sort;
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'photo', orderable: false, searchable: false },
                { data: 'name' },
                { data: 'email' },
                { data: 'role' },
                { data: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            drawCallback: function() {
                if (window.NovaI18n) window.NovaI18n.apply(document.getElementById('tableUsers'));
                $('[data-bs-toggle="tooltip"]').tooltip();
            }
        });

        function syncAndReload() {
            NovaUI.queryParams.set({
                search: state.search,
                role: state.role,
                manager_id: state.manager_id,
                date_range: state.date_range,
                sort: state.sort === 'asc' ? '' : state.sort,
            });
            userTable.ajax.reload();
        }

        NovaUI.bindSearchInput('#userSearch', function(val) {
            state.search = val;
            syncAndReload();
        }, 300);

        const sortCtrl = NovaUI.bindSortButton('#userSortBtn', state.sort, function(nextDir) {
            state.sort = nextDir;
            userTable.order([]);
            syncAndReload();
        });

        $('#filterUserRole').on('change', function() {
            state.role = $(this).val();
            syncAndReload();
        });

        $('#filterUserManager').on('change', function() {
            state.manager_id = $(this).val();
            syncAndReload();
        });

        $('#filterUserDateRange').on('change', function() {
            state.date_range = $(this).val();
            syncAndReload();
        });

        $('#userResetBtn').on('click', function() {
            state.search = '';
            state.role = '';
            state.manager_id = '';
            state.date_range = '';
            state.sort = 'asc';

            $('#userSearch').val('');
            document.querySelector('.nova-search-box__clear')?.classList.add('d-none');
            $('#filterUserRole').val('').trigger('change');
            if ($('#filterUserManager').length) {
                $('#filterUserManager').val('').trigger('change');
            }

            const dateEl = document.getElementById('filterUserDateRange');
            if (dateEl) {
                dateEl.value = '';
                NovaUI.initDatePicker(dateEl);
            }

            sortCtrl?.setDir('asc');
            userTable.order([]);
            NovaUI.queryParams.clear(['search', 'role', 'manager_id', 'date_range', 'sort']);
            userTable.ajax.reload();
        });

        // Create User: Toggle manager wrapper based on role
        function toggleCreateManagerInput() {
            const roleEl = document.getElementById('roleSelect');
            if (!roleEl) return;
            if (roleEl.value === 'staff') {
                $('#managerWrapper').slideDown();
            } else {
                $('#managerWrapper').slideUp();
                $('[name="manager_id"]', '#userForm').val('').trigger('change');
            }
        }
        $('#userForm').on('change', '#roleSelect', toggleCreateManagerInput);
        toggleCreateManagerInput();

        // Create User Guard & AJAX Submit
        createUserGuard = NovaUI.initDirtyFormGuard('#userForm', {
            modalSelector: '#kt_modal_create_user',
            confirmSave: true,
            saveTitle: 'Simpan User Baru?',
            saveDescription: 'Apakah Anda yakin data user baru sudah sesuai?',
            saveConfirmText: 'Ya, Simpan',
            onConfirmedSubmit: function(form) {
                NovaUI.clearServerValidationErrors(form);
                return new Promise((resolve, reject) => {
                    let formData = new FormData(form);

                    $.ajax({
                        url: $(form).attr('action'),
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: { 'Accept': 'application/json' },
                        success: function(res) {
                            form.reset();
                            $(form).find('select').trigger('change');
                            NovaUI.clearServerValidationErrors(form);
                            NovaUI.closeModalSafely('#kt_modal_create_user', createUserGuard);
                            userTable.ajax.reload(null, false);
                            mandalaToast(res.message ?? 'User berhasil ditambahkan', 'success');
                            resolve(res);
                        },
                        error: function(xhr) {
                            NovaUI.applyServerValidationErrors(form, xhr);
                            const msg = NovaUI.extractErrorMessage(xhr, 'Gagal menambahkan user');
                            mandalaToast(msg, 'error');
                            const err = new Error(msg);
                            err.handled = true;
                            reject(err);
                        }
                    });
                });
            }
        });

        document.getElementById('kt_modal_create_user')?.addEventListener('show.bs.modal', () => {
            NovaUI.clearServerValidationErrors(document.getElementById('userForm'));
        });

        // DELETE USER
        $('#tableUsers').on('click', '.btn-delete', async function() {
        let id = $(this).data('id');
        if (!id) {
            mandalaToast('ID user tidak ditemukan', 'error');
            return;
        }

        const t = window.NovaI18n ? window.NovaI18n.t : (k) => k;
        await NovaUI.confirm({
            title: t('users.delete_title'),
            description: t('users.delete_desc'),
            confirmText: t('project.delete_confirm'),
            cancelText: t('common.cancel'),
            variant: 'danger',
            onConfirm: () => new Promise((resolve, reject) => {
                $.ajax({
                    url: "{{ url('user-management') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        NovaUI.reloadDataTableAfterDelete(userTable);
                        mandalaToast(res.message ?? 'User berhasil dihapus', 'success');
                        resolve(res);
                    },
                    error: function(xhr) {
                        const msg = NovaUI.extractErrorMessage(xhr, 'Gagal menghapus user');
                        mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    }
                });
            })
        });
    });

        // SHOW
        $('#tableUsers').on('click', '.btn-show', function() {
        let id = $(this).data('id');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('kt_modal_show_user')).show();
        $('#showUserContent').html('<div class="text-center text-muted py-5">Loading...</div>');

        $.get("{{ url('user-management') }}/" + id)
            .done(function(res) {
                $('#showUserContent').html(res);
            })
            .fail(function() {
                $('#showUserContent').html(`
                    <div class="text-center text-danger py-10">
                        <i class="ki-duotone ki-cross-circle fs-3x mb-3"></i>
                        <div>Gagal memuat data user</div>
                    </div>
                `);
            });
    });

        // OPEN EDIT MODAL
        $('#tableUsers').on('click', '.btn-edit', function() {
        let id = $(this).data('id');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('kt_modal_edit_user')).show();
        $('#editUserContent').html('<div class="text-center text-muted py-5">Loading...</div>');

        $.get("{{ url('user-management') }}/" + id + "/edit")
            .done(function(res) {
                $('#editUserContent').html(res);
                NovaUI.initAll(document.getElementById('editUserContent'));

                const toggleEditManager = () => {
                    const roleEdit = document.getElementById('roleSelectEdit');
                    if (!roleEdit) return;
                    if (roleEdit.value === 'staff') {
                        $('#managerWrapperEdit').show();
                    } else {
                        $('#managerWrapperEdit').hide();
                        $('[name="manager_id"]', '#editUserForm').val('').trigger('change');
                    }
                };
                $('#roleSelectEdit').on('change', toggleEditManager);
                toggleEditManager();

                editUserGuard = NovaUI.initDirtyFormGuard('#editUserForm', {
                    modalSelector: '#kt_modal_edit_user',
                    confirmSave: false
                });
            })
            .fail(function() {
                $('#editUserContent').html('<div class="text-danger">Gagal memuat data</div>');
            });
    });

        // SUBMIT UPDATE
        let isEditConfirming = false;
        $('#kt_modal_edit_user').on('submit', '#editUserForm', async function(e) {
            e.preventDefault();

            let form = this;
            if (editUserGuard?.isSubmitting() || isEditConfirming) return;
            if (!NovaUI.validateFormVisibly(form)) return;

            let role = $(form).find('[name="role"]').val();

            isEditConfirming = true;
            try {
                await NovaUI.confirm({
                    title: role === 'admin' ? 'Konfirmasi Role Admin' : 'Perbarui Data User?',
                    description: role === 'admin'
                        ? 'Mengubah role menjadi Admin memberikan akses penuh. Lanjutkan?'
                        : 'Perubahan data user akan disimpan ke sistem.',
                    confirmText: role === 'admin' ? 'Ya, Ubah' : 'Ya, Perbarui',
                    cancelText: 'Batal',
                    variant: role === 'admin' ? 'warning' : 'primary',
                    onConfirm: () => submitUserEditForm(form)
                });
            } finally {
                isEditConfirming = false;
            }
        });

        function submitUserEditForm(form) {
            NovaUI.clearServerValidationErrors(form);
            return new Promise((resolve, reject) => {
                let formData = new FormData(form);
                editUserGuard?.setSubmitting(true);
                NovaUI.setFormSubmitLoading(form, true);

                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        NovaUI.clearServerValidationErrors(form);
                        NovaUI.closeModalSafely('#kt_modal_edit_user', editUserGuard);
                        userTable.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'User berhasil diperbarui', 'success');
                        resolve(res);
                    },
                    error: function(xhr) {
                        editUserGuard?.setSubmitting(false);
                        NovaUI.applyServerValidationErrors(form, xhr);
                        const msg = NovaUI.extractErrorMessage(xhr, 'Gagal memperbarui user.');
                        mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    },
                    complete: function() {
                        NovaUI.setFormSubmitLoading(form, false);
                    }
                });
            });
        }
    };
</script>
