<script>
    let userTable = null;
    let createUserGuard = null;
    let editUserGuard = null;

    $(document).ready(function() {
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
                { data: 'action', orderable: false, searchable: false }
            ]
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
        $(document).on('change', '#roleSelect', toggleCreateManagerInput);
        toggleCreateManagerInput();

        // Create User Guard & AJAX Submit
        createUserGuard = NovaUI.initDirtyFormGuard('#userForm', {
            modalSelector: '#kt_modal_create_user',
            confirmSave: true,
            saveTitle: 'Simpan User Baru?',
            saveDescription: 'Apakah Anda yakin data user baru sudah sesuai?',
            saveConfirmText: 'Ya, Simpan',
            onConfirmedSubmit: function(form) {
                let btn = $('#btnSubmit');
                let formData = new FormData(form);

                btn.prop('disabled', true);
                btn.find('.indicator-label').addClass('d-none');
                btn.find('.indicator-progress').removeClass('d-none');

                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        createUserGuard?.setSubmitting(true);
                        document.getElementById('kt_modal_create_user').dataset.novaForceClose = 'true';
                        $('#kt_modal_create_user').modal('hide');
                        form.reset();
                        $(form).find('select').trigger('change');
                        userTable.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'User berhasil ditambahkan');
                    },
                    error: function(xhr) {
                        createUserGuard?.setSubmitting(false);
                        let message = 'Terjadi kesalahan sistem';
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            message = Object.values(xhr.responseJSON.errors)[0][0];
                        }
                        NovaUI.alert({
                            title: 'Validasi Gagal',
                            description: message,
                            variant: 'danger'
                        });
                    },
                    complete: function() {
                        btn.prop('disabled', false);
                        btn.find('.indicator-label').removeClass('d-none');
                        btn.find('.indicator-progress').addClass('d-none');
                    }
                });
            }
        });
    });

    // DELETE USER
    $('#tableUsers').on('click', '.btn-delete', async function() {
        let id = $(this).data('id');

        const confirmed = await NovaUI.confirm({
            title: 'Hapus User?',
            description: 'User yang dihapus tidak dapat dikembalikan.',
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal',
            variant: 'danger'
        });

        if (!confirmed) return;

        $.ajax({
            url: "{{ url('user-management') }}/" + id,
            type: 'DELETE',
            data: { _token: "{{ csrf_token() }}" },
            success: function(res) {
                userTable.ajax.reload(null, false);
                mandalaToast(res.message ?? 'User berhasil dihapus');
            },
            error: function(xhr) {
                mandalaToast(xhr.responseJSON?.message ?? 'Gagal menghapus user', 'error');
            }
        });
    });

    // SHOW
    $(document).on('click', '.btn-show', function() {
        let id = $(this).data('id');

        $('#kt_modal_show_user').modal('show');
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
    $(document).on('click', '.btn-edit', function() {
        let id = $(this).data('id');

        $('#kt_modal_edit_user').modal('show');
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
    $(document).on('submit', '#editUserForm', async function(e) {
        e.preventDefault();

        let form = this;
        let role = $(form).find('[name="role"]').val();

        const confirmed = await NovaUI.confirm({
            title: role === 'admin' ? 'Konfirmasi Role Admin' : 'Perbarui Data User?',
            description: role === 'admin'
                ? 'Mengubah role menjadi Admin memberikan akses penuh. Lanjutkan?'
                : 'Perubahan data user akan disimpan ke sistem.',
            confirmText: role === 'admin' ? 'Ya, Ubah' : 'Ya, Perbarui',
            cancelText: 'Batal',
            variant: role === 'admin' ? 'warning' : 'primary'
        });

        if (confirmed) {
            submitUserEditForm(form);
        }
    });

    function submitUserEditForm(form) {
        let formData = new FormData(form);

        $.ajax({
            url: $(form).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                editUserGuard?.setSubmitting(true);
                document.getElementById('kt_modal_edit_user').dataset.novaForceClose = 'true';
                $('#kt_modal_edit_user').modal('hide');
                userTable.ajax.reload(null, false);
                mandalaToast(res.message ?? 'User berhasil diperbarui');
            },
            error: function(xhr) {
                NovaUI.alert({
                    title: 'Gagal Memperbarui User',
                    description: xhr.responseJSON?.message ?? 'Terjadi kesalahan sistem.',
                    variant: 'danger'
                });
            }
        });
    }
</script>
