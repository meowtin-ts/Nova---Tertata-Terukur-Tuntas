<script>
    let userTable = null;

    $(document).ready(function() {

        // INIT DATATABLE
        userTable = $('#tableUsers').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('user-management.datatable') }}",
            order: [
                [1, 'asc']
            ],
            columns: [{
                    data: 'DT_RowIndex'
                },
                {
                    data: 'photo',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'name'
                },
                {
                    data: 'email'
                },
                {
                    data: 'role'
                },
                {
                    data: 'action'
                }
            ]

        });

    });

    // SUBMIT FORM AJAX
    $(document).on('submit', '#userForm', function(e) {
        e.preventDefault();

        let form = $(this);
        let btn = $('#btnSubmit');
        let formData = new FormData(this);

        btn.prop('disabled', true);
        btn.find('.indicator-label').addClass('d-none');
        btn.find('.indicator-progress').removeClass('d-none');

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,

            success: function(res) {

                $('#kt_modal_create_user').modal('hide');
                form.trigger('reset');

                userTable.ajax.reload(null, false);

                Swal.fire({
                    icon: res.status,
                    title: res.title,
                    text: res.message,
                    timer: 2000,
                    showConfirmButton: false
                });

            },
            error: function(xhr) {

                btn.prop('disabled', false);
                btn.find('.indicator-label').removeClass('d-none');
                btn.find('.indicator-progress').addClass('d-none');

                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let message = Object.values(errors)[0][0];

                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi gagal',
                        text: message
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });

    // DELETE USER
    $('#tableUsers').on('click', '.btn-delete', function() {
        let id = $(this).data('id');

        Swal.fire({
            title: 'Hapus User?',
            text: 'User yang dihapus tidak dapat dikembalikan',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#f1416c'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('user-management') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(res) {
                        userTable.ajax.reload(null, false);
                        mandalaToast(res.message ?? 'User berhasil dihapus');
                    },
                    error: function() {
                        mandalaToast('Gagal menghapus user', 'error');
                    }
                })
            }
        })
    });

    // SHOW
    $(document).on('click', '.btn-show', function () {
    let id = $(this).data('id');

    $('#kt_modal_show_user').modal('show');
    $('#showUserContent').html('Loading...');

    $.get("{{ url('user-management') }}/" + id)
        .done(function (res) {
            $('#showUserContent').html(res);
        })
        .fail(function (xhr) {
            console.error(xhr.responseText);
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
        $('#editUserContent').html('Loading...');

        $.get("{{ url('user-management') }}/" + id + "/edit")
            .done(function(res) {
                $('#editUserContent').html(res);
            })
            .fail(function() {
                $('#editUserContent').html(
                    '<div class="text-danger">Gagal memuat data</div>'
                );
            });
    });


    // SUBMIT UPDATE
    $(document).on('submit', '#editUserForm', function(e) {
        e.preventDefault();

        let form = this;
        let role = $(form).find('[name="role"]').val();

        if (role === 'admin') {
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Role Admin',
                text: 'Mengubah role menjadi Admin memberikan akses penuh. Lanjutkan?',
                showCancelButton: true,
                confirmButtonText: 'Ya, ubah',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    submitForm(form);
                }
            });

            return;
        }

        submitForm(form);
    });

    function submitForm(form) {
        let formData = new FormData(form);

        $.ajax({
            url: $(form).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                $('#kt_modal_edit_user').modal('hide');
                userTable.ajax.reload(null, false);

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: xhr.responseJSON?.message ?? 'Terjadi kesalahan'
                });
            }
        });
    }
</script>
