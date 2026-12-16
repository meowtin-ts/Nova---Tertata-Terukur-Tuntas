<<<<<<<< HEAD:resources/views/pages/settings/scripts/script.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['settings-index'] = function (pageEl) {
========
import { getCsrfToken, readPageConfig } from '../../modules/state.js';

export function initSettingsPage(pageEl) {
>>>>>>>> origin/main:resources/js/pages/settings/index.js
    const prefForm = document.getElementById('formUserPreferences');
    if (!prefForm || prefForm.dataset.novaPageInit === 'true') return;
    prefForm.dataset.novaPageInit = 'true';

    const $ = window.jQuery;
    const csrf = (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const preferencesUpdateUrl = config.preferencesUpdateUrl || '/settings/preferences';
    const preferencesResetUrl = config.preferencesResetUrl || '/settings/preferences';
    const supabaseStatusUrl = config.supabaseStatusUrl || '/settings/supabase-status';
    const datatableUrl = config.datatableUrl || '/settings/datatable';
    const appSettingsBaseUrl = config.appSettingsBaseUrl || '/settings/app';

    document.querySelectorAll('[data-pref-theme]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('prefThemeInput').value = btn.dataset.prefTheme;
        });
    });
    document.querySelectorAll('[data-pref-lang]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('prefLangInput').value = btn.dataset.prefLang;
        });
    });

    prefForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const payload = {
            theme: document.getElementById('prefThemeInput').value,
            language: document.getElementById('prefLangInput').value,
            timezone: document.getElementById('prefTimezone').value,
            items_per_page: parseInt(document.getElementById('prefItemsPerPage').value, 10) || 10,
            notifications_enabled: document.getElementById('prefNotifEnabled').checked ? 1 : 0,
            email_notifications: document.getElementById('prefEmailNotif').checked ? 1 : 0,
        };
        fetch(preferencesUpdateUrl, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(payload),
        })
            .then((r) => r.json())
            .then((res) => {
                if (res.status) {
                    window.mandalaToast(res.message || 'Preferensi disimpan', 'success');
                } else {
                    window.mandalaToast(res.message || 'Gagal menyimpan preferensi', 'error');
                }
            })
            .catch(() => window.mandalaToast('Gagal menyimpan preferensi', 'error'));
    });

    document.getElementById('btnResetPreferences')?.addEventListener('click', async () => {
        await window.NovaUI.confirm({
            title: 'Reset Preferensi?',
            description: 'Semua preferensi pribadi Anda akan dikembalikan ke default.',
            confirmText: 'Ya, Reset',
            cancelText: 'Batal',
            variant: 'warning',
            onConfirm: async () => {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 15000);
                try {
                    const r = await fetch(preferencesResetUrl, {
                        method: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        signal: controller.signal,
                    });
                    const res = await r.json().catch(() => ({}));
                    if (r.ok && res.status && res.data) {
                        window.NovaTheme.setTheme(res.data.theme || 'light');
                        window.NovaI18n.setLang(res.data.language || 'id');
                        document.getElementById('prefThemeInput').value = res.data.theme || 'light';
                        document.getElementById('prefLangInput').value = res.data.language || 'id';
                        $('#prefTimezone').val(res.data.timezone || 'Asia/Jakarta').trigger('change');
                        $('#prefItemsPerPage').val(String(res.data.items_per_page || 10)).trigger('change');
                        document.getElementById('prefNotifEnabled').checked = !!res.data.notifications_enabled;
                        document.getElementById('prefEmailNotif').checked = !!res.data.email_notifications;
                        window.mandalaToast(res.message || 'Preferensi direset', 'success');
                        return true;
                    }
                    window.mandalaToast(res.message || 'Gagal mereset preferensi', 'error');
                    return false;
                } catch (_) {
                    window.mandalaToast('Gagal mereset preferensi', 'error');
                    return false;
                } finally {
                    clearTimeout(timer);
                }
            },
        });
    });

    document.getElementById('btnTestSupabase')?.addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        fetch(supabaseStatusUrl, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .then((res) => {
                const dbOk = !!res.database?.connected;
                const restOk = !!res.rest_api?.reachable;
                const badge = document.getElementById('supabaseStatusBadge');
                const restEl = document.getElementById('supabaseRestState');
                const latEl = document.getElementById('supabaseLatency');
                if (badge) {
                    badge.className = `badge ${dbOk ? 'badge-light-success' : 'badge-light-danger'}`;
                    badge.textContent = dbOk ? 'Connected' : 'Disconnected';
                }
                if (restEl) {
                    restEl.textContent = restOk
                        ? `Reachable (${res.rest_api.status})`
                        : (res.rest_api?.configured ? 'Unreachable' : 'Not Configured');
                }
                if (latEl) {
                    latEl.textContent = `${res.database?.latency_ms ?? '-'} ms`;
                }
                window.mandalaToast(
                    dbOk ? 'Koneksi Supabase aktif!' : (`Koneksi gagal: ${res.database?.error || ''}`),
                    dbOk ? 'success' : 'error'
                );
            })
            .catch(() => window.mandalaToast('Gagal menguji koneksi Supabase', 'error'))
            .finally(() => {
                btn.disabled = false;
            });
    });

    const tableEl = document.getElementById('settingsTable');
    if (tableEl && $) {
        const state = {
            search: '',
            setting_group: '',
            sort: 'asc',
        };

        const table = $('#settingsTable').DataTable({
            bDestroy: true,
            processing: true,
            serverSide: true,
            responsive: true,
            searching: false,
            order: [],
            language: window.NovaUI.datatableLanguage('Pengaturan tidak ditemukan', 'Coba ubah kata kunci pencarian.'),
            ajax: {
                url: datatableUrl,
                data: (d) => {
                    d.search_query = state.search;
                    d.setting_group = state.setting_group;
                    d.sort_dir = state.sort;
                },
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'setting_key' },
                { data: 'setting_label' },
                { data: 'setting_value', defaultContent: '-' },
                { data: 'setting_group', orderable: false, searchable: false },
                { data: 'updated_by_name', orderable: false, searchable: false },
                { data: 'action', orderable: false, searchable: false, className: 'text-end' },
            ],
            drawCallback: () => {
                if (window.NovaI18n) window.NovaI18n.apply(tableEl);
            },
        });

        window.NovaUI.bindSearchInput('#settingSearch', (val) => {
            state.search = val;
            table.ajax.reload();
        }, 300);

        const sortCtrl = window.NovaUI.bindSortButton('#settingSortBtn', state.sort, (dir) => {
            state.sort = dir;
            table.ajax.reload();
        });

        $('#filterSettingGroup').on('change', function () {
            state.setting_group = $(this).val();
            table.ajax.reload();
        });

        $('#settingResetBtn').on('click', () => {
            state.search = '';
            state.setting_group = '';
            state.sort = 'asc';
            $('#settingSearch').val('');
            $('#filterSettingGroup').val('').trigger('change');
            sortCtrl?.setDir('asc');
            table.ajax.reload();
        });

        $('#formAddSetting').on('submit', function (e) {
            e.preventDefault();
            const form = this;
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn?.disabled) return;
            if (submitBtn) submitBtn.disabled = true;
            window.NovaUI.clearServerValidationErrors(form);
            $.ajax({
                url: $(form).attr('action'),
                method: 'POST',
                timeout: 10000,
                data: $(form).serialize(),
                headers: { Accept: 'application/json' },
            }).done((res) => {
                form.reset();
                window.NovaUI.closeModalSafely('#modalAddSetting');
                table.ajax.reload(null, false);
                window.mandalaToast(res.message || 'Pengaturan ditambahkan', 'success');
            }).fail((xhr) => {
                window.NovaUI.applyServerValidationErrors(form, xhr);
                window.mandalaToast(window.NovaUI.extractErrorMessage(xhr, 'Gagal menambah pengaturan'), 'error');
            }).always(() => {
                if (submitBtn) submitBtn.disabled = false;
            });
        });

        $('#settingsTable').on('click', '.btn-show-setting', function () {
            const id = $(this).data('id');
            $.get(`${appSettingsBaseUrl}/${id}`).done((res) => {
                const d = res.data || {};
                $('#show_setting_key').text(d.setting_key || '-');
                $('#show_setting_group').text(d.setting_group || '-');
                $('#show_setting_label').text(d.setting_label || '-');
                $('#show_setting_value').text(d.setting_value || '-');
                $('#show_setting_desc').text(d.description || '-');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowSetting')).show();
            });
        });

        $('#settingsTable').on('click', '.btn-edit-setting', function () {
            const id = $(this).data('id');
            $.get(`${appSettingsBaseUrl}/${id}`).done((res) => {
                const d = res.data || {};
                $('#edit_setting_id').val(d.id);
                $('#edit_setting_key').val(d.setting_key || '');
                $('#edit_setting_group').val(d.setting_group || 'general').trigger('change');
                $('#edit_setting_label').val(d.setting_label || '');
                $('#edit_setting_value').val(d.setting_value || '');
                $('#edit_setting_desc').val(d.description || '');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSetting')).show();
            });
        });

        $('#formEditSetting').on('submit', function (e) {
            e.preventDefault();
            const form = this;
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn?.disabled) return;
            const id = $('#edit_setting_id').val();
            if (!id) {
                window.mandalaToast('ID pengaturan tidak ditemukan', 'error');
                return;
            }
            if (submitBtn) submitBtn.disabled = true;
            window.NovaUI.clearServerValidationErrors(form);
            $.ajax({
                url: `${appSettingsBaseUrl}/${id}`,
                method: 'PUT',
                timeout: 10000,
                data: $(form).serialize(),
                headers: { Accept: 'application/json' },
            }).done((res) => {
                window.NovaUI.closeModalSafely('#modalEditSetting');
                table.ajax.reload(null, false);
                window.mandalaToast(res.message || 'Pengaturan diperbarui', 'success');
            }).fail((xhr) => {
                window.NovaUI.applyServerValidationErrors(form, xhr);
                window.mandalaToast(window.NovaUI.extractErrorMessage(xhr, 'Gagal memperbarui pengaturan'), 'error');
            }).always(() => {
                if (submitBtn) submitBtn.disabled = false;
            });
        });

        $('#settingsTable').on('click', '.btn-delete-setting', async function () {
            const id = $(this).data('id');
            await window.NovaUI.confirm({
                title: 'Hapus Pengaturan?',
                description: 'Pengaturan ini akan dihapus dari database.',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                variant: 'danger',
                onConfirm: () => new Promise((resolve, reject) => {
                    $.ajax({
                        url: `${appSettingsBaseUrl}/${id}`,
                        method: 'DELETE',
                        timeout: 10000,
                        data: { _token: csrf },
                        headers: { Accept: 'application/json' },
                    }).done((res) => {
                        window.NovaUI.reloadDataTableAfterDelete(table);
                        window.mandalaToast(res.message || 'Pengaturan dihapus', 'success');
                        resolve(res);
                    }).fail((xhr) => {
                        const msg = window.NovaUI.extractErrorMessage(xhr, 'Gagal menghapus pengaturan');
                        window.mandalaToast(msg, 'error');
                        const err = new Error(msg);
                        err.handled = true;
                        reject(err);
                    });
                }),
            });
        });
    }
};
</script>
