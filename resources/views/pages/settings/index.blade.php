@extends('layouts.app')

@section('action')
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    {{-- ROW 1: PREFERENCES + SUPABASE STATUS --}}
    <div class="row g-4">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header border-0 pt-6 d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="nova-card-title mb-0" data-i18n="settings.preferences_title">Preferensi Tampilan &amp; Bahasa</h3>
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
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-lang="su" data-pref-lang="su">
                                        <span data-i18n="profile.lang_su">Basa Sunda</span>
                                    </button>
                                    <button type="button" class="nova-segmented__btn flex-grow-1" data-nova-set-lang="en" data-pref-lang="en">
                                        <span data-i18n="profile.lang_en">English</span>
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

    </div>

</div>
@endsection


@push('scripts')
@include('pages.settings.scripts.script')

<div
    class="d-none"
    data-nova-page="settings-index"
    data-nova-config="{{ $settingsConfigJson }}"
></div>
@endpush
