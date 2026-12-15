@extends('layouts.app')

@section('action')
    @can('manage-settings')
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
            data-bs-toggle="modal" data-bs-target="#modalAddSetting">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="settings.add">Tambah Pengaturan</span>
        </button>
    @endcan
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    {{-- ROW 1: PREFERENCES + SUPABASE STATUS --}}
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header border-0 pt-6 d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="nova-card-title mb-1" data-i18n="settings.preferences_title">Preferensi Tampilan &amp; Bahasa</h3>
                        <p class="text-muted fs-8 mb-0" data-i18n="settings.preferences_sub">Sesuaikan tema tampilan, bahasa antarmuka, zona waktu, preferensi notifikasi, dan daftar putar musik latar akun Anda dalam satu menu terpadu.</p>
                    </div>
                    <button type="button" id="btnResetPreferences" class="btn btn-light btn-sm" data-i18n="settings.reset_defaults">
                        Reset Default
                    </button>
                </div>

                <div class="card-body pt-2">
                    <form id="formUserPreferences" action="{{ route('settings.preferences.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" data-i18n="profile.theme_label">Tema Aplikasi</label>
                                <div class="nova-segmented w-100" role="group" data-nova-theme-group>
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-theme="light" data-pref-theme="light">
                                        <span data-i18n="profile.theme_light">Siang (Light)</span>
                                    </button>
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-theme="dark" data-pref-theme="dark">
                                        <span data-i18n="profile.theme_dark">Malam (Dark)</span>
                                    </button>
                                </div>
                                <input type="hidden" name="theme" id="prefThemeInput" value="{{ $userSetting->theme }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" data-i18n="profile.language_label">Bahasa Antarmuka</label>
                                <div class="nova-segmented w-100" role="group" data-nova-lang-group>
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-lang="id" data-pref-lang="id">
                                        <span data-i18n="profile.lang_id">Indonesia</span>
                                    </button>
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-lang="ja" data-pref-lang="ja">
                                        <span data-i18n="profile.lang_ja">日本語</span>
                                    </button>
                                </div>
                                <input type="hidden" name="language" id="prefLangInput" value="{{ $userSetting->language }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="prefTimezone" data-i18n="settings.timezone">Zona Waktu</label>
                                <select name="timezone" id="prefTimezone" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                                    <option value="Asia/Jakarta" {{ $userSetting->timezone === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                                    <option value="Asia/Makassar" {{ $userSetting->timezone === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                                    <option value="Asia/Jayapura" {{ $userSetting->timezone === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                                    <option value="Asia/Tokyo" {{ $userSetting->timezone === 'Asia/Tokyo' ? 'selected' : '' }}>Asia/Tokyo (JST)</option>
                                    <option value="UTC" {{ $userSetting->timezone === 'UTC' ? 'selected' : '' }}>UTC</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="prefItemsPerPage" data-i18n="settings.items_per_page">Baris per Halaman</label>
                                <select name="items_per_page" id="prefItemsPerPage" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                                    @foreach ([10, 25, 50, 100] as $perPage)
                                        <option value="{{ $perPage }}" {{ (int) $userSetting->items_per_page === $perPage ? 'selected' : '' }}>{{ $perPage }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="prefNotifEnabled" name="notifications_enabled" value="1"
                                        {{ $userSetting->notifications_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-medium" for="prefNotifEnabled" data-i18n="settings.notifications_enabled">
                                        Notifikasi Dalam Aplikasi
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="prefEmailNotif" name="email_notifications" value="1"
                                        {{ $userSetting->email_notifications ? 'checked' : '' }}>
                                    <label class="form-check-label fw-medium" for="prefEmailNotif" data-i18n="settings.email_notifications">
                                        Ringkasan Email
                                    </label>
                                </div>
                            </div>

                            <div class="col-12 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary btn-sm px-4" data-i18n="settings.save_preferences">
                                    Simpan Preferensi
                                </button>
                            </div>
                        </div>
                    </form>

                    <hr class="my-5 nova-glass-divider">

                    {{-- DND PLAYLIST MUSIK (TERINTEGRASI DALAM PREFERENSI) --}}
                    <x-music-dnd-panel :tracks="$tracks" prefix="settings" />
                </div>
            </div>
        </div>

        {{-- SUPABASE CONNECTION STATUS CARD --}}
        <div class="col-lg-5">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between gap-4">
                    <div>
                        <div class="nova-card-head mb-2">
                            <h3 class="nova-card-title text-white mb-0" data-i18n="settings.supabase_title">Koneksi Supabase</h3>
                            <span id="supabaseStatusBadge" class="badge {{ $dbStatus['connected'] ? 'badge-light-success' : 'badge-light-danger' }}">
                                {{ $dbStatus['connected'] ? 'Connected' : 'Disconnected' }}
                            </span>
                        </div>
                        <p class="fs-8 mb-4 nova-text-on-dark-muted" data-i18n="settings.supabase_sub">
                            Status database PostgreSQL pooler &amp; endpoint API Supabase
                        </p>

                        <div class="d-flex flex-column gap-2 fs-8">
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span class="nova-text-on-dark-muted">Host</span>
                                <span class="text-white fw-medium text-truncate ms-2">{{ $dbStatus['host'] ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span class="nova-text-on-dark-muted">Port / Database</span>
                                <span class="text-white fw-medium">{{ ($dbStatus['port'] ?? '-') . ' / ' . ($dbStatus['database'] ?? '-') }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span class="nova-text-on-dark-muted">Username</span>
                                <span class="text-white fw-medium text-truncate ms-2">{{ $dbStatus['username'] ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span class="nova-text-on-dark-muted">REST API</span>
                                <span id="supabaseRestState" class="text-white fw-medium">{{ $restStatus['configured'] ? 'Configured' : 'Not Configured' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span class="nova-text-on-dark-muted">Latency</span>
                                <span id="supabaseLatency" class="text-white fw-medium">{{ $dbStatus['latency_ms'] ?? '-' }} ms</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="button" id="btnTestSupabase" class="btn btn-light btn-sm px-4 fw-semibold" data-i18n="settings.test_connection">
                            Uji Koneksi Supabase
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ROW 2: WORKSPACE / APP SETTINGS CRUD TABLE (ADMIN & MANAGER) --}}
    @can('manage-settings')
        <div class="card nova-datatable-card">
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <h3 class="fw-bold mb-0" data-i18n="settings.workspace_config">Konfigurasi Workspace</h3>
                </div>
            </div>

            <div class="card-body pt-0">
                <x-ui.filter-bar
                    search-id="settingSearch"
                    search-value=""
                    search-placeholder="Cari key, label, nilai, grup..."
                    search-placeholder-i18n="settings.search_placeholder"
                    sort-id="settingSortBtn"
                    sort-dir="asc"
                    reset-id="settingResetBtn"
                    :filters="$settingFilters"
                />

                <div class="table-responsive">
                    <table id="settingsTable" class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead>
                            <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                <th class="w-10px">No</th>
                                <th data-i18n="settings.col_key">Key</th>
                                <th data-i18n="settings.col_label">Label</th>
                                <th data-i18n="settings.col_value">Nilai</th>
                                <th data-i18n="settings.col_group">Grup</th>
                                <th data-i18n="settings.col_updated_by">Diperbarui Oleh</th>
                                <th class="text-end min-w-120px" data-i18n="common.actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <x-ui.floating-pagination table-id="settingsTable" />
            </div>
        </div>
    @endcan
</div>
@endsection

@push('modals')
    @include('pages.settings.modals.add-setting-modal')
    @include('pages.settings.modals.edit-setting-modal')
    @include('pages.settings.modals.show-setting-modal')
@endpush

@push('scripts')
@include('pages.settings.scripts.script')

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
@endpush
