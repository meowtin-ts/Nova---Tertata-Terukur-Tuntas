@php
    $headerPhoto = auth()->check() && auth()->user()->photo
        ? url('/user-photo/' . basename(auth()->user()->photo))
        : asset('media/avatars/blank.png');
    $isDashboard = Request::routeIs('dashboard', 'dashboard.*');

    // Load user's audio playlist from database
    $audioPlaylist = [];
    if (auth()->check()) {
        $tracks = auth()->user()->audioTracks()->orderBy('sort_order')->get(['filename']);
        foreach ($tracks as $track) {
            $audioPlaylist[] = url('/audio/' . basename($track->filename));
        }
    }
@endphp

<header class="nova-topbar">
    <div class="nova-topbar__left">
        <button
            type="button"
            class="nova-icon-circle d-lg-none"
            id="kt_app_sidebar_mobile_toggle"
            aria-label="Buka navigasi"
            data-i18n-aria="header.toggle_nav"
        >
            <i class="ki-outline ki-abstract-14 fs-3" aria-hidden="true"></i>
        </button>

        <div class="min-w-0">
            @if ($isDashboard)
                <h1
                    class="nova-page-title"
                    data-i18n="header.greeting"
                    data-i18n-params='@json(["name" => auth()->user()->name ?? "User"])'
                >Hi, {{ auth()->user()->name ?? 'User' }}!</h1>
                <div class="nova-breadcrumb-sub" data-i18n="header.dashboard_sub">
                    Ringkasan progres proyek dan aktivitas tim Anda
                </div>
            @else
                <h1 class="nova-page-title">{{ $breadcrumb['main'] ?? 'Dashboard' }}</h1>
                <div class="nova-breadcrumb-sub">
                    <a href="{{ route('dashboard') }}" class="text-muted text-decoration-none" data-i18n="common.home">Beranda</a>
                    @if (!empty($breadcrumb['main']))
                        <span class="mx-1">/</span>
                        <span>{{ $breadcrumb['main'] }}</span>
                    @endif
                    @if (!empty($breadcrumb['sub']))
                        <span class="mx-1">/</span>
                        <span>{{ $breadcrumb['sub'] }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="nova-topbar__right">
        @hasSection('action')
            @yield('action')
        @else
            <div class="dropdown">
                <button
                    type="button"
                    class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-4 h-40px"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Buat data baru"
                    data-i18n-aria="header.create_new"
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14"/><path d="M5 12h14"/>
                    </svg>
                    <span data-i18n="common.create">Buat</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 p-2">
                    @if (auth()->check() && auth()->user()->role !== 'staff')
                        <li>
                            <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('project.create') }}">
                                <i class="ki-outline ki-financial-schedule me-2" aria-hidden="true"></i>
                                <span data-i18n="header.new_project">Project Baru</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('minutes-of-meeting.create') }}">
                            <i class="ki-outline ki-message-edit me-2" aria-hidden="true"></i>
                            <span data-i18n="header.new_mom">Minutes of Meeting</span>
                        </a>
                    </li>
                    @if (auth()->check() && auth()->user()->role === 'admin')
                        <li>
                            <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('user-management.create') }}">
                                <i class="ki-outline ki-user-square me-2" aria-hidden="true"></i>
                                <span data-i18n="header.new_user">User Baru</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <button
            type="button"
            id="novaThemeToggle"
            class="nova-icon-circle"
            data-turbo-permanent
            aria-label="Ganti tema"
            title="Ganti Tema"
            data-i18n-aria="header.toggle_theme"
        >
            <svg class="nova-theme-icon--light" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="5"></circle>
                <line x1="12" y1="1" x2="12" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="23"></line>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                <line x1="1" y1="12" x2="3" y2="12"></line>
                <line x1="21" y1="12" x2="23" y2="12"></line>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
            </svg>
            <svg class="nova-theme-icon--dark d-none" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
            </svg>
        </button>

        <button
            type="button"
            id="novaMusicToggle"
            class="nova-icon-circle nova-music-btn"
            data-turbo-permanent
            data-playlist='@json($audioPlaylist)'
            aria-label="Putar musik latar"
            aria-pressed="false"
            title="Musik Latar"
            data-i18n-aria="header.toggle_music"
        >
            <svg class="nova-music-icon--off" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                <line x1="22" y1="9" x2="16" y2="15"></line>
                <line x1="16" y1="9" x2="22" y2="15"></line>
            </svg>
            <svg class="nova-music-icon--on d-none" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                <path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path>
            </svg>
            <span class="nova-music-indicator" aria-hidden="true">
                <span></span><span></span><span></span>
            </span>
        </button>

        <div class="dropdown" id="novaNotificationDropdownWrap">
            <button
                type="button"
                id="novaNotificationToggle"
                class="nova-icon-circle"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
                aria-label="Notifikasi"
                title="Notifikasi"
                data-i18n-aria="header.notifications"
            >
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <span class="nova-icon-circle__badge" data-notification-count="0" style="display: none;"></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end nova-notification-dropdown shadow-sm border-0 rounded-4 p-0" style="width: 360px; max-width: calc(100vw - 24px); max-height: 500px;">
                <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom">
                    <h6 class="mb-0 fw-semibold" data-i18n="notifications.title">Notifikasi</h6>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="novaMarkAllRead" data-i18n="notifications.mark_all_read">Tandai semua dibaca</button>
                </div>
                <div id="novaNotificationList" class="overflow-auto" style="max-height: 360px;">
                    <div class="text-center py-5 text-muted" data-i18n="notifications.empty">Tidak ada notifikasi</div>
                </div>
                <div class="border-top text-center">
                    <button type="button" class="btn btn-link btn-sm w-100 text-decoration-none py-2 fs-8 fw-semibold" id="novaOpenNotificationModal" data-i18n="notifications.view_all">
                        Lihat Semua Notifikasi
                    </button>
                </div>
            </div>
        </div>

        <a
            href="{{ route('profile.index') }}"
            class="nova-avatar-btn"
            title="Profil Saya"
            aria-label="Profil Saya"
            data-i18n-aria="header.my_profile"
        >
            <img src="{{ $headerPhoto }}" alt="{{ auth()->user()->name ?? 'Avatar' }}" style="{{ auth()->user()?->photoStyle() ?? '' }}">
        </a>
    </div>
</header>
