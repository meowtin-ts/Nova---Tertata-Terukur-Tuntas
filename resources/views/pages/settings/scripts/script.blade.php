<div
    class="d-none"
    data-nova-page="settings-index"
    data-nova-config="{{ json_encode([
        'preferencesUpdateUrl' => route('settings.preferences.update'),
        'preferencesResetUrl' => route('settings.preferences.reset'),
        'supabaseStatusUrl' => route('settings.supabase.status'),
        'datatableUrl' => route('settings.datatable'),
        'appSettingsBaseUrl' => url('settings/app'),
    ]) }}"
></div>
