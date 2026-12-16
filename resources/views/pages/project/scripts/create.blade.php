<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-create'] = function () {

    const formEl = document.getElementById('projectForm');
    if (!formEl || formEl.dataset.novaPageInit === 'true') return;
    formEl.dataset.novaPageInit = 'true';

    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

    $('#repeater_task').repeater({
        initEmpty: false,
        show: function () {
            $(this).slideDown();
            $(this).find('.nova-select, .nova-datepicker').remove();
            $(this).find('input[type="text"]').val('');
            $(this).find('select').each(function () {
                this.selectedIndex = -1;
                Array.from(this.options).forEach((opt) => { opt.selected = false; });
            });
            NovaUI.initAll(this);
            NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_task'));
        },
        hide: function (deleteElement) {
            const row = $(this);
            NovaUI.confirm({
                title: t('project.delete_task_title'),
                description: t('project.delete_task_row_desc'),
                confirmText: t('common.confirm_delete'),
                cancelText: t('common.cancel'),
                variant: 'danger',
            }).then((ok) => {
                if (ok) {
                    row.slideUp(deleteElement);
                }
            });
        },
    });

    $('#repeater_document').repeater({
        initEmpty: false,
        show: function () {
            $(this).slideDown();
            $(this).find('input[type="text"], input[type="file"], textarea').val('');
            NovaUI.initAll(this);
            NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_document'));
        },
        hide: function (deleteElement) {
            const row = $(this);
            NovaUI.confirm({
                title: t('project.delete_doc_title'),
                description: t('project.delete_doc_row_desc'),
                confirmText: t('common.confirm_delete'),
                cancelText: t('common.cancel'),
                variant: 'danger',
            }).then((ok) => {
                if (ok) {
                    row.slideUp(deleteElement);
                }
            });
        },
    });

    NovaUI.initDirtyFormGuard('#projectForm', {
        cancelSelector: '[data-nova-cancel]',
        confirmSave: true,
        saveTitleKey: 'project.save_title',
        saveDescriptionKey: 'project.save_desc',
        saveConfirmTextKey: 'common.confirm_save',
    });
}
</script>
