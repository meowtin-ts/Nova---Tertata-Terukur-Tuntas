@extends('layouts.app')

@section('action')
    @if (in_array(auth()->user()->role, ['admin', 'manager'], true))
        <button type="button" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2"
            data-bs-toggle="modal" data-bs-target="#modalAddSetting">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="settings.add">Tambah Pengaturan</span>
        </button>
    @endif
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    {{-- ROW 1: PREFERENCES + SUPABASE STATUS --}}
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header border-0 pt-6 d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="nova-card-title mb-1" data-i18n="settings.preferences_title">Preferensi Pengguna</h3>
                        <p class="text-muted fs-8 mb-0" data-i18n="settings.preferences_sub">Tersimpan langsung ke tabel user_settings di Supabase</p>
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
                        <p class="fs-8 mb-4" style="color: var(--nova-text-on-dark-muted);" data-i18n="settings.supabase_sub">
                            Status database PostgreSQL pooler &amp; endpoint API Supabase
                        </p>

                        <div class="d-flex flex-column gap-2 fs-8">
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span style="color: var(--nova-text-on-dark-muted);">Host</span>
                                <span class="text-white fw-medium text-truncate ms-2">{{ $dbStatus['host'] ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span style="color: var(--nova-text-on-dark-muted);">Port / Database</span>
                                <span class="text-white fw-medium">{{ ($dbStatus['port'] ?? '-') . ' / ' . ($dbStatus['database'] ?? '-') }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span style="color: var(--nova-text-on-dark-muted);">Username</span>
                                <span class="text-white fw-medium text-truncate ms-2">{{ $dbStatus['username'] ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10">
                                <span style="color: var(--nova-text-on-dark-muted);">REST API</span>
                                <span id="supabaseRestState" class="text-white fw-medium">{{ $restStatus['configured'] ? 'Configured' : 'Not Configured' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span style="color: var(--nova-text-on-dark-muted);">Latency</span>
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
    @if (in_array(auth()->user()->role, ['admin', 'manager'], true))
        @php
            $settingFilters = [
                [
                    'type' => 'select',
                    'id' => 'filterSettingGroup',
                    'name' => 'setting_group',
                    'placeholder' => 'Semua Grup',
                    'placeholderI18n' => 'settings.all_groups',
                    'searchPlaceholder' => 'Cari grup...',
                    'value' => '',
                    'options' => [
                        ['value' => 'general', 'label' => 'General'],
                        ['value' => 'project', 'label' => 'Project'],
                        ['value' => 'notification', 'label' => 'Notification'],
                        ['value' => 'supabase', 'label' => 'Supabase'],
                    ],
                ],
            ];
        @endphp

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
    @endif

    {{-- ROW 3: AUDIO PLAYLIST MANAGER --}}
    <div class="card">
        <div class="card-header border-0 pt-6 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="nova-card-title mb-1" data-i18n="profile.playlist_title">Playlist Musik</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="profile.playlist_sub">Atur musik latar yang diputar di dashboard</p>
            </div>
            <div>
                <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="settingsAudioInput">
                    <span data-i18n="profile.upload_audio">Upload MP3</span>
                    <input type="file" id="settingsAudioInput" accept=".mp3,.wav,.ogg,.m4a,audio/mpeg,audio/wav,audio/ogg,audio/mp4" class="d-none" />
                </label>
            </div>
        </div>
        <div class="card-body pt-2">
            <div id="settingsPlaylistContainer" class="nova-playlist">
                <div class="text-muted text-center py-4 {{ $tracks->isNotEmpty() ? 'd-none' : '' }}" id="settingsPlaylistEmpty" data-i18n="profile.playlist_empty">
                    Belum ada lagu. Upload file MP3 untuk memulai.
                </div>
                <ul id="settingsPlaylistItems" class="list-unstyled mb-0 {{ $tracks->isEmpty() ? 'd-none' : '' }}">
                    @foreach ($tracks as $idx => $t)
                        <li class="nova-playlist-item" draggable="true" data-id="{{ $t->id }}" data-order="{{ $idx }}">
                            <span class="nova-playlist-drag">⋮⋮</span>
                            <span class="nova-playlist-title">{{ $t->title }}</span>
                            <button type="button" class="btn btn-sm btn-light me-2 btn-rename-track" data-id="{{ $t->id }}" data-title="{{ $t->title }}" data-i18n="common.edit">Edit</button>
                            <button type="button" class="nova-playlist-delete" data-id="{{ $t->id }}">×</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('modals')
    {{-- MODAL ADD APP SETTING --}}
    <div class="modal fade" id="modalAddSetting" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formAddSetting" method="POST" action="{{ route('settings.app.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="settings.add">Tambah Pengaturan</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="add_setting_key" data-i18n="settings.col_key">Key</label>
                            <input id="add_setting_key" name="setting_key" class="form-control form-control-solid" placeholder="contoh: max_upload_mb" required>
                        </div>
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="add_setting_group" data-i18n="settings.col_group">Grup</label>
                            <select id="add_setting_group" name="setting_group" data-nova-select data-allow-clear="false" class="form-select form-select-solid" required>
                                <option value="general">General</option>
                                <option value="project">Project</option>
                                <option value="notification">Notification</option>
                                <option value="supabase">Supabase</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="add_setting_label" data-i18n="settings.col_label">Label</label>
                            <input id="add_setting_label" name="setting_label" class="form-control form-control-solid" required>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-semibold" for="add_setting_value" data-i18n="settings.col_value">Nilai</label>
                            <input id="add_setting_value" name="setting_value" class="form-control form-control-solid">
                        </div>
                        <div class="col-12">
                            <label class="fw-semibold" for="add_setting_desc" data-i18n="project.field_description">Deskripsi</label>
                            <textarea id="add_setting_desc" name="description" rows="3" class="form-control form-control-solid"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary" data-i18n="common.save">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT APP SETTING --}}
    <div class="modal fade" id="modalEditSetting" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formEditSetting" class="modal-content">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_setting_id">
                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="settings.edit">Edit Pengaturan</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_setting_key" data-i18n="settings.col_key">Key</label>
                            <input id="edit_setting_key" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="edit_setting_group" data-i18n="settings.col_group">Grup</label>
                            <select id="edit_setting_group" name="setting_group" data-nova-select data-allow-clear="false" class="form-select form-select-solid" required>
                                <option value="general">General</option>
                                <option value="project">Project</option>
                                <option value="notification">Notification</option>
                                <option value="supabase">Supabase</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="required fw-semibold" for="edit_setting_label" data-i18n="settings.col_label">Label</label>
                            <input id="edit_setting_label" name="setting_label" class="form-control form-control-solid" required>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-semibold" for="edit_setting_value" data-i18n="settings.col_value">Nilai</label>
                            <input id="edit_setting_value" name="setting_value" class="form-control form-control-solid">
                        </div>
                        <div class="col-12">
                            <label class="fw-semibold" for="edit_setting_desc" data-i18n="project.field_description">Deskripsi</label>
                            <textarea id="edit_setting_desc" name="description" rows="3" class="form-control form-control-solid"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary" data-i18n="common.update">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL SHOW APP SETTING --}}
    <div class="modal fade" id="modalShowSetting" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" data-i18n="settings.detail">Detail Pengaturan</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="fw-semibold" data-i18n="settings.col_key">Key</label>
                            <input id="show_setting_key" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-semibold" data-i18n="settings.col_group">Grup</label>
                            <input id="show_setting_group" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-semibold" data-i18n="settings.col_label">Label</label>
                            <input id="show_setting_label" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="fw-semibold" data-i18n="settings.col_value">Nilai</label>
                            <input id="show_setting_value" class="form-control form-control-solid view-field" readonly>
                        </div>
                        <div class="col-12">
                            <label class="fw-semibold" data-i18n="project.field_description">Deskripsi</label>
                            <textarea id="show_setting_desc" rows="3" class="form-control form-control-solid view-field" readonly></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
<div class="d-none" data-nova-page="settings-index"></div>
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['settings-index'] = function() {
    const prefForm = document.getElementById('formUserPreferences');
    if (!prefForm || prefForm.dataset.novaPageInit === 'true') return;
    prefForm.dataset.novaPageInit = 'true';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    // Sync theme & lang buttons into hidden inputs
    document.querySelectorAll('[data-pref-theme]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('prefThemeInput').value = btn.dataset.prefTheme;
        });
    });
    document.querySelectorAll('[data-pref-lang]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('prefLangInput').value = btn.dataset.prefLang;
        });
    });

    // Save preferences via AJAX
    prefForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const payload = {
            theme: document.getElementById('prefThemeInput').value,
            language: document.getElementById('prefLangInput').value,
            timezone: document.getElementById('prefTimezone').value,
            items_per_page: parseInt(document.getElementById('prefItemsPerPage').value, 10) || 10,
            notifications_enabled: document.getElementById('prefNotifEnabled').checked ? 1 : 0,
            email_notifications: document.getElementById('prefEmailNotif').checked ? 1 : 0,
        };
        fetch("{{ route('settings.preferences.update') }}", {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            if (res.status) {
                mandalaToast(res.message || 'Preferensi disimpan', 'success');
            } else {
                mandalaToast(res.message || 'Gagal menyimpan preferensi', 'error');
            }
        })
        .catch(() => mandalaToast('Gagal menyimpan preferensi', 'error'));
    });

    // Reset preferences
    document.getElementById('btnResetPreferences')?.addEventListener('click', async () => {
        const ok = await NovaUI.confirm({
            title: 'Reset Preferensi?',
            description: 'Semua preferensi pribadi Anda akan dikembalikan ke default.',
            confirmText: 'Ya, Reset',
            cancelText: 'Batal',
            variant: 'warning'
        });
        if (!ok) return;

        fetch("{{ route('settings.preferences.reset') }}", {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        })
        .then(r => r.json())
        .then(res => {
            if (res.status && res.data) {
                NovaTheme.setTheme(res.data.theme || 'light');
                NovaI18n.setLang(res.data.language || 'id');
                document.getElementById('prefThemeInput').value = res.data.theme || 'light';
                document.getElementById('prefLangInput').value = res.data.language || 'id';
                $('#prefTimezone').val(res.data.timezone || 'Asia/Jakarta').trigger('change');
                $('#prefItemsPerPage').val(String(res.data.items_per_page || 10)).trigger('change');
                document.getElementById('prefNotifEnabled').checked = !!res.data.notifications_enabled;
                document.getElementById('prefEmailNotif').checked = !!res.data.email_notifications;
                mandalaToast(res.message || 'Preferensi direset', 'success');
            }
        });
    });

    // Test Supabase connection
    document.getElementById('btnTestSupabase')?.addEventListener('click', function() {
        const btn = this;
        btn.disabled = true;
        fetch("{{ route('settings.supabase.status') }}", { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                const dbOk = !!res.database?.connected;
                const restOk = !!res.rest_api?.reachable;
                const badge = document.getElementById('supabaseStatusBadge');
                const restEl = document.getElementById('supabaseRestState');
                const latEl = document.getElementById('supabaseLatency');
                if (badge) {
                    badge.className = 'badge ' + (dbOk ? 'badge-light-success' : 'badge-light-danger');
                    badge.textContent = dbOk ? 'Connected' : 'Disconnected';
                }
                if (restEl) {
                    restEl.textContent = restOk ? `Reachable (${res.rest_api.status})` : (res.rest_api?.configured ? 'Unreachable' : 'Not Configured');
                }
                if (latEl) {
                    latEl.textContent = (res.database?.latency_ms ?? '-') + ' ms';
                }
                mandalaToast(dbOk ? 'Koneksi Supabase aktif!' : ('Koneksi gagal: ' + (res.database?.error || '')), dbOk ? 'success' : 'error');
            })
            .catch(() => mandalaToast('Gagal menguji koneksi Supabase', 'error'))
            .finally(() => { btn.disabled = false; });
    });

    // App Settings DataTable (if present for admin/manager)
    const tableEl = document.getElementById('settingsTable');
    if (tableEl) {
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
            language: NovaUI.datatableLanguage('Pengaturan tidak ditemukan', 'Coba ubah kata kunci pencarian.'),
            ajax: {
                url: "{{ route('settings.datatable') }}",
                data: function(d) {
                    d.search_query = state.search;
                    d.setting_group = state.setting_group;
                    d.sort_dir = state.sort;
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'setting_key' },
                { data: 'setting_label' },
                { data: 'setting_value', defaultContent: '-' },
                { data: 'setting_group', orderable: false, searchable: false },
                { data: 'updated_by_name', orderable: false, searchable: false },
                { data: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            drawCallback: function() {
                if (window.NovaI18n) window.NovaI18n.apply(tableEl);
            }
        });

        NovaUI.bindSearchInput('#settingSearch', (val) => { state.search = val; table.ajax.reload(); }, 300);
        const sortCtrl = NovaUI.bindSortButton('#settingSortBtn', state.sort, (dir) => { state.sort = dir; table.ajax.reload(); });
        $('#filterSettingGroup').on('change', function() { state.setting_group = $(this).val(); table.ajax.reload(); });
        $('#settingResetBtn').on('click', () => {
            state.search = ''; state.setting_group = ''; state.sort = 'asc';
            $('#settingSearch').val('');
            $('#filterSettingGroup').val('').trigger('change');
            sortCtrl?.setDir('asc');
            table.ajax.reload();
        });

        // Create Setting
        $('#formAddSetting').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'Accept': 'application/json' }
            }).done((res) => {
                this.reset();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddSetting')).hide();
                table.ajax.reload(null, false);
                mandalaToast(res.message || 'Pengaturan ditambahkan', 'success');
            }).fail((xhr) => {
                mandalaToast(NovaUI.extractErrorMessage(xhr, 'Gagal menambah pengaturan'), 'error');
            });
        });

        // Show Setting
        $('#settingsTable').on('click', '.btn-show-setting', function() {
            const id = $(this).data('id');
            $.get(`{{ url('settings/app') }}/${id}`).done((res) => {
                const d = res.data || {};
                $('#show_setting_key').val(d.setting_key || '-');
                $('#show_setting_group').val(d.setting_group || '-');
                $('#show_setting_label').val(d.setting_label || '-');
                $('#show_setting_value').val(d.setting_value || '-');
                $('#show_setting_desc').val(d.description || '-');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalShowSetting')).show();
            });
        });

        // Edit Setting
        $('#settingsTable').on('click', '.btn-edit-setting', function() {
            const id = $(this).data('id');
            $.get(`{{ url('settings/app') }}/${id}`).done((res) => {
                const d = res.data || {};
                $('#edit_setting_id').val(d.id);
                $('#edit_setting_key').val(d.setting_key || '');
                $('#edit_setting_group').val(d.setting_group || 'general').trigger('change');
                $('#edit_setting_label').val(d.setting_label || '');
                $('#edit_setting_value').val(d.setting_value || '');
                $('#edit_setting_desc').val(d.description || '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSetting')).show();
            });
        });

        $('#formEditSetting').on('submit', function(e) {
            e.preventDefault();
            const id = $('#edit_setting_id').val();
            $.ajax({
                url: `{{ url('settings/app') }}/${id}`,
                method: 'PUT',
                data: $(this).serialize(),
                headers: { 'Accept': 'application/json' }
            }).done((res) => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSetting')).hide();
                table.ajax.reload(null, false);
                mandalaToast(res.message || 'Pengaturan diperbarui', 'success');
            }).fail((xhr) => {
                mandalaToast(NovaUI.extractErrorMessage(xhr, 'Gagal memperbarui pengaturan'), 'error');
            });
        });

        // Delete Setting
        $('#settingsTable').on('click', '.btn-delete-setting', async function() {
            const id = $(this).data('id');
            await NovaUI.confirm({
                title: 'Hapus Pengaturan?',
                description: 'Pengaturan ini akan dihapus dari database.',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                variant: 'danger',
                onConfirm: () => new Promise((resolve, reject) => {
                    $.ajax({
                        url: `{{ url('settings/app') }}/${id}`,
                        method: 'DELETE',
                        data: { _token: csrf },
                        headers: { 'Accept': 'application/json' }
                    }).done((res) => {
                        NovaUI.reloadDataTableAfterDelete(table);
                        mandalaToast(res.message || 'Pengaturan dihapus', 'success');
                        resolve(res);
                    }).fail((xhr) => {
                        const msg = NovaUI.extractErrorMessage(xhr, 'Gagal menghapus pengaturan');
                        mandalaToast(msg, 'error');
                        reject(new Error(msg));
                    });
                })
            });
        });
    }

    // Audio playlist upload, rename, delete
    const audioInput = document.getElementById('settingsAudioInput');
    const playlistList = document.getElementById('settingsPlaylistItems');
    const playlistEmpty = document.getElementById('settingsPlaylistEmpty');

    function refreshAudioPlaylist() {
        fetch('{{ route("audio-tracks.index") }}')
            .then(r => r.json())
            .then(res => {
                const tracks = res.tracks || [];
                if (tracks.length === 0) {
                    playlistEmpty?.classList.remove('d-none');
                    playlistList?.classList.add('d-none');
                    if (playlistList) playlistList.innerHTML = '';
                    return;
                }
                playlistEmpty?.classList.add('d-none');
                playlistList?.classList.remove('d-none');
                if (playlistList) {
                    playlistList.innerHTML = tracks.map((t, idx) => `
                        <li class="nova-playlist-item" draggable="true" data-id="${t.id}" data-order="${idx}">
                            <span class="nova-playlist-drag">⋮⋮</span>
                            <span class="nova-playlist-title">${NovaUI.escapeHtml(t.title || 'Untitled')}</span>
                            <button type="button" class="btn btn-sm btn-light me-2 btn-rename-track" data-id="${t.id}" data-title="${NovaUI.escapeHtml(t.title || '')}">Edit</button>
                            <button type="button" class="nova-playlist-delete" data-id="${t.id}">×</button>
                        </li>
                    `).join('');
                }
            });
    }

    audioInput?.addEventListener('change', function() {
        const file = this.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('audio', file);
        fd.append('title', file.name.replace(/\.[^.]+$/, ''));
        fetch('{{ route("audio-tracks.store") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        }).then(r => r.json()).then(res => {
            if (res.status) {
                mandalaToast('Lagu ditambahkan', 'success');
                refreshAudioPlaylist();
            } else {
                mandalaToast('Gagal mengupload lagu', 'error');
            }
            audioInput.value = '';
        }).catch(() => { audioInput.value = ''; });
    });

    playlistList?.addEventListener('click', async function(e) {
        const delBtn = e.target.closest('.nova-playlist-delete');
        if (delBtn) {
            const id = delBtn.dataset.id;
            fetch(`{{ url('audio-tracks') }}/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    mandalaToast('Lagu dihapus', 'success');
                    refreshAudioPlaylist();
                }
            });
            return;
        }
        const editBtn = e.target.closest('.btn-rename-track');
        if (editBtn) {
            const id = editBtn.dataset.id;
            const currentTitle = editBtn.dataset.title || '';
            const nextTitle = window.prompt('Judul Lagu:', currentTitle);
            if (!nextTitle || nextTitle.trim() === '') return;
            fetch(`{{ url('audio-tracks') }}/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ title: nextTitle.trim() })
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    mandalaToast('Judul lagu diperbarui', 'success');
                    refreshAudioPlaylist();
                }
            });
        }
    });
};
</script>
@endpush
