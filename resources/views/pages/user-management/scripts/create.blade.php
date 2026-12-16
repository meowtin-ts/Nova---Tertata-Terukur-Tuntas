<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['user-create'] = function () {
    const formEl = document.getElementById('userForm');
    if (!formEl || formEl.dataset.novaPageInit === 'true') return;
    formEl.dataset.novaPageInit = 'true';

    const $ = window.jQuery;

    function toggleManagerInput() {
        const roleEl = document.getElementById('roleSelect');
        if (!roleEl) return;
        if (roleEl.value === 'staff') {
            $('#managerWrapper').slideDown();
        } else {
            $('#managerWrapper').slideUp();
            $('[name="manager_id"]', '#userForm').val('').trigger('change');
        }
    }

    $('#userForm').on('change', '#roleSelect', toggleManagerInput);
    toggleManagerInput();

    window.NovaUI.initDirtyFormGuard('#userForm', {
        cancelSelector: '[data-nova-cancel]',
        confirmSave: true,
        saveTitle: 'Simpan User Baru?',
        saveDescription: 'Apakah Anda yakin data user baru sudah sesuai?',
        saveConfirmText: 'Ya, Simpan',
    });
};
</script>
