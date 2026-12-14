@extends('layouts.app')

@section('action')
    <div class="d-flex align-items-center gap-2">
        @if (!($isOwnProfile ?? true))
            <a href="{{ route('user-management') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                </svg>
                <span data-i18n="users.back_to_list">Kembali ke User Management</span>
            </a>
        @endif

        @if ($isOwnProfile ?? true)
            <a href="{{ route('profile.edit') }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                <span data-i18n="profile.edit_profile">Edit Profil</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
    @php
        $photoUrl = $user->photo
            ? url('/user-photo/' . basename($user->photo))
            : asset('media/avatars/blank.png');
        $bannerUrl = $user->banner
            ? url('/user-banner/' . basename($user->banner))
            : null;
    @endphp

    <div class="nova-profile-page d-flex flex-column gap-4">
        {{-- HERO PROFILE CARD WITH BANNER --}}
        <div class="card nova-profile-hero overflow-hidden">
            <div class="nova-profile-banner {{ $bannerUrl ? 'has-image' : '' }}">
                @if ($bannerUrl)
                    <img src="{{ $bannerUrl }}" alt="{{ $user->name }} banner" class="nova-profile-banner__img" style="{{ $user->bannerStyle() }}" />
                @else
                    <div class="nova-profile-banner__pattern" aria-hidden="true"></div>
                @endif
            </div>

            <div class="card-body nova-profile-hero__body">
                <div class="row align-items-start g-4">
                    {{-- LEFT: AVATAR & IDENTITY --}}
                    <div class="col-lg-4">
                        <div class="nova-profile-identity">
                            <div class="nova-profile-avatar-wrap">
                                <div class="nova-profile-avatar-frame">
                                    <img src="{{ $photoUrl }}" alt="{{ $user->name }}" class="nova-profile-avatar" style="{{ $user->photoStyle() }}" />
                                </div>
                                <span class="nova-profile-status-dot" title="Active"></span>
                            </div>

                            <h2 class="nova-profile-name mt-3 mb-1">{{ $user->name }}</h2>
                            <div class="nova-profile-email mb-3">{{ $user->email }}</div>

                            <div class="d-flex flex-wrap gap-2 mb-4">
                                <span class="badge badge-light-dark px-3 py-2 text-capitalize">{{ $user->role }}</span>
                                <span class="badge badge-light px-3 py-2" data-i18n="profile.active_account">Akun Aktif</span>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                @if ($isOwnProfile ?? true)
                                    <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-2">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                        </svg>
                                        <span data-i18n="profile.edit_profile">Edit Profil</span>
                                    </a>

                                    <a href="{{ route('logout') }}"
                                        data-nova-logout-trigger
                                        data-nova-logout-form="profile-logout-form"
                                        data-turbo="false"
                                        class="btn btn-light-danger btn-sm d-inline-flex align-items-center justify-content-center gap-2">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                                        </svg>
                                        <span data-i18n="nav.logout">Keluar</span>
                                    </a>

                                    <form id="profile-logout-form" action="{{ route('logout') }}" method="POST" class="d-none" data-turbo="false">
                                        @csrf
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT: OVERVIEW STATS & ACCOUNT INFO --}}
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h3 class="nova-card-title mb-0" data-i18n="profile.overview">Ringkasan Profil</h3>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6 col-xl-3">
                                <div class="nova-profile-stat nova-profile-stat--dark">
                                    <div class="nova-profile-stat__label" data-i18n="profile.total_projects">Total Project</div>
                                    <div class="nova-profile-stat__num">{{ $projectCount }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="nova-profile-stat">
                                    <div class="nova-profile-stat__label" data-i18n="profile.completed">Selesai</div>
                                    <div class="nova-profile-stat__num">{{ $completedCount }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="nova-profile-stat">
                                    <div class="nova-profile-stat__label" data-i18n="profile.in_progress">Berjalan</div>
                                    <div class="nova-profile-stat__num">{{ $runningCount }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="nova-profile-stat">
                                    <div class="nova-profile-stat__label" data-i18n="profile.member_since">Bergabung Sejak</div>
                                    <div class="nova-profile-stat__num fs-5 mt-1">{{ optional($user->created_at)->format('M Y') ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- ACCOUNT INFORMATION --}}
                        <div class="nova-profile-info-box">
                            <h4 class="fs-6 fw-bold mb-3" data-i18n="profile.account_info">Informasi Akun</h4>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="nova-profile-field">
                                        <span class="nova-profile-field__label" data-i18n="profile.full_name">Nama Lengkap</span>
                                        <span class="nova-profile-field__val">{{ $user->name }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="nova-profile-field">
                                        <span class="nova-profile-field__label" data-i18n="profile.email">Alamat Email</span>
                                        <span class="nova-profile-field__val">{{ $user->email }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="nova-profile-field">
                                        <span class="nova-profile-field__label" data-i18n="profile.role">Role</span>
                                        <span class="nova-profile-field__val text-capitalize">{{ $user->role }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="nova-profile-field">
                                        <span class="nova-profile-field__label" data-i18n="profile.pic_user">PIC User</span>
                                        <span class="nova-profile-field__val">{{ $user->pic_user ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PREFERENCES: THEME & LANGUAGE + RECENT PROJECTS (only on your own profile) --}}
        <div class="row g-4">
            @if ($isOwnProfile ?? true)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column justify-content-between gap-4">
                        <div>
                            <h3 class="nova-card-title mb-1" data-i18n="profile.preferences">Preferensi Tampilan &amp; Bahasa</h3>
                            <p class="text-muted fs-8 mb-0" data-i18n="profile.preferences_sub">Pengaturan disimpan secara otomatis di browser Anda</p>
                        </div>

                        <div class="d-flex flex-column gap-4">
                            {{-- THEME TOGGLE --}}
                            <div class="nova-pref-row">
                                <div>
                                    <div class="fw-semibold fs-6" data-i18n="profile.theme_label">Tema Aplikasi</div>
                                </div>
                                <div class="nova-segmented" role="group" aria-label="Tema Aplikasi" data-nova-theme-group>
                                    <button type="button" class="nova-segmented__btn" data-nova-set-theme="light" aria-pressed="false">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                                        </svg>
                                        <span data-i18n="profile.theme_light">Siang (Light)</span>
                                    </button>
                                    <button type="button" class="nova-segmented__btn" data-nova-set-theme="dark" aria-pressed="false">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                                        </svg>
                                        <span data-i18n="profile.theme_dark">Malam (Dark)</span>
                                    </button>
                                </div>
                            </div>

                            {{-- LANGUAGE TOGGLE --}}
                            <div class="nova-pref-row">
                                <div>
                                    <div class="fw-semibold fs-6" data-i18n="profile.language_label">Bahasa Antarmuka</div>
                                </div>
                                <div class="nova-segmented" role="group" aria-label="Bahasa Antarmuka" data-nova-lang-group>
                                    <button type="button" class="nova-segmented__btn" data-nova-set-lang="id" aria-pressed="false">
                                        <span data-i18n="profile.lang_id">Indonesia</span>
                                    </button>
                                    <button type="button" class="nova-segmented__btn" data-nova-set-lang="ja" aria-pressed="false">
                                        <span data-i18n="profile.lang_ja">日本語</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- RECENT PROJECTS --}}
            <div class="{{ ($isOwnProfile ?? true) ? 'col-lg-6' : 'col-12' }}">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h3 class="nova-card-title mb-0" data-i18n="profile.recent_projects">Project Terbaru</h3>
                                <span class="text-muted fs-8" data-i18n="profile.recent_projects_sub">Aktivitas project terbaru</span>
                            </div>
                            <a href="{{ route('project.index') }}" class="text-muted text-decoration-none fw-medium fs-7" data-i18n="dashboard.view_all">Lihat semua</a>
                        </div>

                        @if ($recentProjects->count() > 0)
                            <div class="d-flex flex-column">
                                @foreach ($recentProjects as $proj)
                                    <div class="nova-list-row">
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-truncate">{{ $proj->project_name }}</div>
                                            <div class="text-muted fs-8">{{ $proj->project_code }}</div>
                                        </div>
                                        <span class="badge badge-light px-3 py-2 text-capitalize">{{ $proj->status_label ?? $proj->status }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="nova-empty-state py-4">
                                <p class="mb-0 fs-7" data-i18n="dashboard.no_projects">Belum ada project terdaftar.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- DRAG & DROP MUSIK (only on your own profile) --}}
        @if ($isOwnProfile ?? true)
        <div class="card">
            <div class="card-body">
                <x-music-dnd-panel
                    :tracks="$tracks ?? collect()"
                    prefix="profile"
                    title-i18n="profile.playlist_title"
                    title-text="Playlist Musik"
                    sub-i18n="settings.playlist_dnd_sub"
                    sub-text="Seret &amp; lepas file musik atau seret urutan lagu untuk mengatur playlist musik latar akun Anda (maksimal 10 MB per file)"
                />
            </div>
        </div>
        @endif
    </div>
@endsection

@push('scripts')
    <div class="d-none" data-nova-page="profile-index"></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['profile-index'] = function(pageEl) {
            if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
            pageEl.dataset.novaPageInit = 'true';
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

            document.querySelectorAll('[data-nova-set-theme]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    fetch("{{ route('settings.preferences.update') }}", {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ theme: btn.getAttribute('data-nova-set-theme') })
                    }).catch(() => {});
                });
            });

            document.querySelectorAll('[data-nova-set-lang]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    fetch("{{ route('settings.preferences.update') }}", {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ language: btn.getAttribute('data-nova-set-lang') })
                    }).catch(() => {});
                });
            });
        };
    </script>
@endpush
