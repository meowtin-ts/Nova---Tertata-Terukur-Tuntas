<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['settings-index'] = function (pageEl) {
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

};
</script>
