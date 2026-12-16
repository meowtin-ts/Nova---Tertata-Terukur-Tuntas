<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};

function initMomFormPage({ saveTitleKey, saveDescriptionKey, saveConfirmTextKey }) {
    const formEl = document.getElementById('formMoM');
    if (!formEl || formEl.dataset.novaPageInit === 'true') return;
    formEl.dataset.novaPageInit = 'true';

    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
    const ckEditors = [];
    const guard = window.NovaUI.initDirtyFormGuard('#formMoM', {
        cancelSelector: '[data-nova-cancel]',
        confirmSave: true,
        saveTitleKey,
        saveDescriptionKey,
        saveConfirmTextKey,
        beforeConfirm: () => {
            ckEditors.forEach((editor) => {
                try { editor.updateSourceElement(); } catch (_) {}
            });
        },
    });

    window.NovaUI.loadCKEditor().then((ClassicEditor) => {
        if (!document.body.contains(formEl) || typeof ClassicEditor === 'undefined') return;
        formEl.querySelectorAll('.my-editor').forEach((el) => {
            if (!el.classList.contains('ck-initialized')) {
                ClassicEditor
                    .create(el, {
                        toolbar: [
                            'heading', '|', 'bold', 'italic', 'link',
                            'bulletedList', 'numberedList', 'blockQuote', '|',
                            'undo', 'redo',
                        ],
                    })
                    .then((editor) => {
                        el.classList.add('ck-initialized');
                        ckEditors.push(editor);
                        window.NovaUI.registerCKEditor(editor);
                        editor.editing.view.change((writer) => {
                            writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                        });
                        editor.model.document.on('change:data', () => {
                            try { editor.updateSourceElement(); } catch (_) {}
                            guard?.markDirty();
                        });
                    })
                    .catch((error) => {
                        console.error('CKEditor error on element:', el, error);
                    });
            }
        });
    }).catch((err) => {
        console.error('Failed to load CKEditor:', err);
    });

    if ($ && typeof $.fn.repeater !== 'undefined') {
        $('#repeater_consultant, #repeater_client').repeater({
            initEmpty: false,
            show: function () {
                $(this).slideDown();
                $(this).find('.nova-select, .nova-datepicker').remove();
                $(this).find('input').val('');
                window.NovaUI.initAll(this);
                window.NovaUI.syncRepeaterDeleteButtons($(this).closest('[data-nova-repeater]')[0]);
            },
            hide: async function (deleteElement) {
                const row = $(this);
                const ok = await window.NovaUI.confirm({
                    title: t('common.remove_row_title'),
                    description: t('common.remove_row_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                });
                if (ok) {
                    row.slideUp(deleteElement);
                }
            },
        });
    }
}

window.__novaPageHandlers['mom-create'] = function () {
    initMomFormPage({
        saveTitleKey: 'mom.save_title',
        saveDescriptionKey: 'mom.save_desc',
        saveConfirmTextKey: 'common.confirm_save',
    });
}

window.__novaPageHandlers['mom-edit'] = function () {
    initMomFormPage({
        saveTitleKey: 'mom.update_title',
        saveDescriptionKey: 'mom.update_desc',
        saveConfirmTextKey: 'common.confirm_update',
    });
}
</script>
