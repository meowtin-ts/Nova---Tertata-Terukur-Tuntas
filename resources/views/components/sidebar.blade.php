<aside id="kt_app_sidebar" class="app-sidebar flex-column"
    data-kt-drawer="true"
    data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}"
    data-kt-drawer-overlay="true"
    data-kt-drawer-width="250px"
    data-kt-drawer-direction="start"
    data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    @php
        $photo = auth()->check() && auth()->user()->photo
            ? url('/user-photo/' . basename(auth()->user()->photo))
            : asset('media/avatars/blank.png');
    @endphp

    <div class="nova-sidebar-logo">
        <a href="{{ route('dashboard') }}" class="nova-brand-lockup">
            <span class="nova-brand-mark" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 17L10 7L14 14L20 5" />
                </svg>
            </span>
            <span class="nova-brand-name">Nova</span>
        </a>
    </div>

    <div class="flex-grow-1 overflow-y-auto pe-1">
        <div class="nova-sidebar-section">Menu</div>
        <nav class="nova-nav-list" aria-label="Main navigation">
            <a href="{{ route('dashboard') }}"
                class="nova-nav-link {{ Request::routeIs('dashboard', 'dashboard.*') ? 'is-active' : '' }}"
                @if (Request::routeIs('dashboard', 'dashboard.*')) aria-current="page" @endif>
                <i class="ki-outline ki-category" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('project.index') }}"
                class="nova-nav-link {{ Request::routeIs('project', 'project.*') ? 'is-active' : '' }}"
                @if (Request::routeIs('project', 'project.*')) aria-current="page" @endif>
                <i class="ki-outline ki-financial-schedule" aria-hidden="true"></i>
                <span>Project</span>
            </a>

            @if (auth()->check() && (auth()->user()->role == 'manager' || auth()->user()->role == 'admin'))
                <a href="{{ route('client') }}"
                    class="nova-nav-link {{ Request::routeIs('client', 'client.*') ? 'is-active' : '' }}"
                    @if (Request::routeIs('client', 'client.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-address-book" aria-hidden="true"></i>
                    <span>Client</span>
                </a>
            @endif

            <a href="{{ route('minutes-of-meeting.index') }}"
                class="nova-nav-link {{ Request::routeIs('minutes-of-meeting', 'minutes-of-meeting.*') ? 'is-active' : '' }}"
                @if (Request::routeIs('minutes-of-meeting', 'minutes-of-meeting.*')) aria-current="page" @endif>
                <i class="ki-outline ki-message-edit" aria-hidden="true"></i>
                <span>Minutes of Meeting</span>
            </a>

            @if (auth()->check() && (auth()->user()->role == 'manager' || auth()->user()->role == 'admin'))
                <a href="{{ route('manager-report') }}"
                    class="nova-nav-link {{ Request::routeIs('manager-report', 'manager-report.*') ? 'is-active' : '' }}"
                    @if (Request::routeIs('manager-report', 'manager-report.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-chart-line-up" aria-hidden="true"></i>
                    <span>Manager Report</span>
                </a>

                <a href="{{ route('user-management') }}"
                    class="nova-nav-link {{ Request::routeIs('user-management', 'user-management.*') ? 'is-active' : '' }}"
                    @if (Request::routeIs('user-management', 'user-management.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-user-square" aria-hidden="true"></i>
                    <span>User Management</span>
                </a>
            @endif
        </nav>

        <div class="nova-sidebar-section mt-2">Account</div>
        <nav class="nova-nav-list" aria-label="Account navigation">
            <a href="{{ route('profile.index') }}"
                class="nova-nav-link {{ Request::routeIs('profile.*') ? 'is-active' : '' }}"
                @if (Request::routeIs('profile.*')) aria-current="page" @endif>
                <i class="ki-outline ki-setting-2" aria-hidden="true"></i>
                <span>Settings &amp; Profile</span>
            </a>

            <a href="{{ route('logout') }}"
                class="nova-nav-link"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="ki-outline ki-exit-right" aria-hidden="true"></i>
                <span>Logout</span>
            </a>
        </nav>

        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </div>

    <div class="nova-sidebar-footer">
        <a href="{{ route('profile.index') }}" class="d-flex align-items-center gap-3 text-decoration-none px-2 py-1 rounded-pill">
            <img src="{{ $photo }}" alt="{{ auth()->user()->name }}"
                class="rounded-circle object-fit-cover flex-shrink-0"
                style="width: 38px; height: 38px; border: 1.5px solid var(--nova-border-subtle);" />
            <div class="min-w-0">
                <div class="fw-semibold text-gray-900 fs-7 text-truncate">{{ auth()->user()->name }}</div>
                <div class="text-muted fs-8 text-capitalize">{{ auth()->user()->role }}</div>
            </div>
        </a>
    </div>
</aside>
