@php
    $headerPhoto = auth()->check() && auth()->user()->photo
        ? url('/user-photo/' . basename(auth()->user()->photo))
        : asset('media/avatars/blank.png');
    $isDashboard = Request::routeIs('dashboard', 'dashboard.*');
@endphp

<header class="nova-topbar">
    <div class="nova-topbar__left">
        <button
            type="button"
            class="nova-icon-circle d-lg-none"
            id="kt_app_sidebar_mobile_toggle"
            aria-label="Toggle navigation"
        >
            <i class="ki-outline ki-abstract-14 fs-3"></i>
        </button>

        <div>
            @if ($isDashboard)
                <h1 class="nova-page-title">Hi, {{ auth()->user()->name ?? 'User' }}!</h1>
                <div class="nova-breadcrumb-sub">Ringkasan progres proyek dan aktivitas tim Anda</div>
            @else
                <h1 class="nova-page-title">{{ $breadcrumb['main'] ?? 'Dashboard' }}</h1>
                <div class="nova-breadcrumb-sub">
                    <a href="{{ route('dashboard') }}" class="text-muted text-decoration-none">Home</a>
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
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14"/><path d="M5 12h14"/>
                    </svg>
                    <span>Create</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 p-2">
                    <li>
                        <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('project.create') }}">
                            <i class="ki-outline ki-financial-schedule me-2"></i>Project Baru
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('minutes-of-meeting.create') }}">
                            <i class="ki-outline ki-message-edit me-2"></i>Minutes of Meeting
                        </a>
                    </li>
                    @if (auth()->check() && in_array(auth()->user()->role, ['admin', 'manager'], true))
                        <li>
                            <a class="dropdown-item rounded-3 py-2 px-3 fw-medium" href="{{ route('user-management.create') }}">
                                <i class="ki-outline ki-user-square me-2"></i>User Baru
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <a
            href="{{ route('project.index') }}"
            class="nova-icon-circle text-decoration-none"
            title="Cari Project"
            aria-label="Cari Project"
            onclick="var s = document.getElementById('novaSearchInput'); if (s) { event.preventDefault(); s.focus(); s.scrollIntoView({behavior: 'smooth', block: 'center'}); }"
        >
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.3-4.3"></path>
            </svg>
        </a>

        <a href="{{ route('minutes-of-meeting.index') }}" class="nova-icon-circle text-decoration-none" title="Minutes of Meeting" aria-label="Minutes of Meeting">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span class="nova-icon-circle__dot" aria-hidden="true"></span>
        </a>

        <a href="{{ route('profile.index') }}" class="nova-avatar-btn" title="Profil Saya" aria-label="Profil Saya">
            <img src="{{ $headerPhoto }}" alt="{{ auth()->user()->name ?? 'Avatar' }}">
        </a>
    </div>
</header>
