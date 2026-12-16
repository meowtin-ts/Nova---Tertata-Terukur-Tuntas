<<<<<<<< HEAD:resources/views/pages/project/scripts/edit.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-edit'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';
>>>>>>>> origin/main:resources/js/pages/project/edit.js

    const formEl = document.getElementById('projectEditForm');
    if (!formEl || formEl.dataset.novaPageInit === 'true') return;
    formEl.dataset.novaPageInit = 'true';

    const config = readPageConfig(pageEl);
    const taskDeleteBaseUrl = config.taskDeleteBaseUrl || '/project/task/delete';
    const fileDeleteBaseUrl = config.fileDeleteBaseUrl || '/project/file';
    const $ = window.jQuery;
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

    $('#repeater_task').repeater({
        initEmpty: false,
        show: function () {
            $(this).slideDown();
            $(this).find('.nova-select, .nova-datepicker').remove();
            $(this).find('input[name*="[id]"]').val('');
            $(this).find('input[type="text"]').val('');
            $(this).find('.badge').text('Tugas Baru');
            $(this).find('select').each(function () {
                this.selectedIndex = -1;
                Array.from(this.options).forEach((opt) => { opt.selected = false; });
            });
            NovaUI.initAll(this);
            NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_task'));
        },
        hide: async function (deleteElement) {
            const row = $(this);
            const id = row.find('input[name*="[id]"]').val();

            if (id) {
                await NovaUI.confirm({
                    title: t('project.delete_task_title'),
                    description: t('project.delete_task_db_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                    onConfirm: () => new Promise((resolve, reject) => {
                        $.ajax({
                            url: `${taskDeleteBaseUrl}/${id}`,
                            type: 'DELETE',
                            timeout: 10000,
                            data: { _token: getCsrfToken() },
                            headers: { Accept: 'application/json' },
                            success: (res) => {
                                row.slideUp(deleteElement);
                                window.mandalaToast(res.message ?? t('project.task_deleted'));
                                resolve(res);
                            },
                            error: (xhr) => {
                                const msg = NovaUI.extractErrorMessage(xhr, t('project.task_delete_error'));
                                window.mandalaToast(msg, 'error');
                                const err = new Error(msg);
                                err.handled = true;
                                reject(err);
                            },
                        });
                    }),
                });
            } else {
                const confirmed = await NovaUI.confirm({
                    title: t('project.delete_task_title'),
                    description: t('project.delete_task_row_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                });
                if (confirmed) {
                    row.slideUp(deleteElement);
                }
            }
        },
        isFirstItemUndeletable: false,
    });

    $('#repeater_document').repeater({
        initEmpty: false,
        show: function () {
            $(this).slideDown();
            $(this).find('input[type="text"], input[type="file"], textarea').val('');
            $(this).find('input[type="hidden"]').val('');
            $(this).find('.badge').text('Document Baru');
            NovaUI.initAll(this);
            NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_document'));
        },
        hide: async function (deleteElement) {
            const row = $(this);
            const id = row.find('input[name*="[id]"]').val();

            if (id) {
                await NovaUI.confirm({
                    title: t('project.delete_doc_title'),
                    description: t('project.delete_doc_db_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                    onConfirm: () => new Promise((resolve, reject) => {
                        $.ajax({
                            url: `${fileDeleteBaseUrl}/${id}`,
                            type: 'DELETE',
                            timeout: 10000,
                            data: { _token: getCsrfToken() },
                            headers: { Accept: 'application/json' },
                            success: (res) => {
                                row.slideUp(deleteElement);
                                window.mandalaToast(res.message ?? t('project.doc_deleted'));
                                resolve(res);
                            },
                            error: (xhr) => {
                                const msg = NovaUI.extractErrorMessage(xhr, t('project.doc_delete_error'));
                                window.mandalaToast(msg, 'error');
                                const err = new Error(msg);
                                err.handled = true;
                                reject(err);
                            },
                        });
                    }),
                });
            } else {
                const confirmed = await NovaUI.confirm({
                    title: t('project.delete_doc_title'),
                    description: t('project.delete_doc_row_desc'),
                    confirmText: t('common.confirm_delete'),
                    cancelText: t('common.cancel'),
                    variant: 'danger',
                });
                if (confirmed) {
                    row.slideUp(deleteElement);
                }
            }
        },
        isFirstItemUndeletable: false,
    });

    NovaUI.initDirtyFormGuard('#projectEditForm', {
        cancelSelector: '[data-nova-cancel]',
        confirmSave: true,
        saveTitleKey: 'project.update_title',
        saveDescriptionKey: 'project.update_desc',
        saveConfirmTextKey: 'common.confirm_update',
    });
}
</script>
