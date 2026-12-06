<aside id="kt_app_sidebar" class="app-sidebar flex-column"
    data-turbo-permanent
    data-kt-drawer="true"
    data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}"
    data-kt-drawer-overlay="true"
    data-kt-drawer-width="250px"
    data-kt-drawer-direction="start"
    data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    @php
        $authUser = auth()->user();
        $photo = $authUser && $authUser->photo
            ? url('/user-photo/' . basename($authUser->photo))
            : asset('media/avatars/blank.png');
    @endphp

    <div class="nova-sidebar-logo">
        <a href="{{ route('dashboard') }}" class="nova-brand-lockup" aria-label="Nova">
            <img src="{{ asset('media/logo-name.png') }}" alt="Nova" class="nova-brand-logo-full" />
            <img src="{{ asset('media/icon.png') }}" alt="Nova" class="nova-brand-icon-collapsed d-none" />
        </a>

        <button
            type="button"
            id="novaSidebarToggle"
            class="nova-sidebar-toggle d-none d-lg-inline-flex"
            aria-expanded="true"
            aria-controls="kt_app_sidebar"
            aria-label="Ciutkan sidebar"
        >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="15 18 9 12 15 6" />
            </svg>
        </button>
    </div>

    <div class="nova-sidebar-scroll">
        <div class="nova-sidebar-section" data-i18n="common.menu">Menu</div>
        <nav class="nova-nav-list" aria-label="Main navigation">
            <a href="{{ route('dashboard') }}"
                class="nova-nav-link {{ Request::routeIs('dashboard', 'dashboard.*') ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.dashboard"
                aria-label="Dashboard"
                @if (Request::routeIs('dashboard', 'dashboard.*')) aria-current="page" @endif>
                <i class="ki-outline ki-category" aria-hidden="true"></i>
                <span data-i18n="nav.dashboard">Dashboard</span>
            </a>

            @if ($authUser && ($authUser->role == 'manager' || $authUser->role == 'admin'))
                <a href="{{ route('client') }}"
                    class="nova-nav-link {{ Request::routeIs('client', 'client.*') ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.client"
                    aria-label="Client"
                    @if (Request::routeIs('client', 'client.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-address-book" aria-hidden="true"></i>
                    <span data-i18n="nav.client">Client</span>
                </a>
            @endif

            <a href="{{ route('project.index') }}"
                class="nova-nav-link {{ Request::routeIs('project', 'project.*') ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.project"
                aria-label="Project"
                @if (Request::routeIs('project', 'project.*')) aria-current="page" @endif>
                <i class="ki-outline ki-financial-schedule" aria-hidden="true"></i>
                <span data-i18n="nav.project">Project</span>
            </a>

            <a href="{{ route('minutes-of-meeting.index') }}"
                class="nova-nav-link {{ Request::routeIs('minutes-of-meeting', 'minutes-of-meeting.*') ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.mom"
                aria-label="Minutes of Meeting"
                @if (Request::routeIs('minutes-of-meeting', 'minutes-of-meeting.*')) aria-current="page" @endif>
                <i class="ki-outline ki-message-edit" aria-hidden="true"></i>
                <span data-i18n="nav.mom">Minutes of Meeting</span>
            </a>

            @if ($authUser && ($authUser->role == 'manager' || $authUser->role == 'admin'))
                <a href="{{ route('manager-report') }}"
                    class="nova-nav-link {{ Request::routeIs('manager-report', 'manager-report.*') ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.manager_report"
                    aria-label="Manager Report"
                    @if (Request::routeIs('manager-report', 'manager-report.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-chart-line-up" aria-hidden="true"></i>
                    <span data-i18n="nav.manager_report">Manager Report</span>
                </a>

                <a href="{{ route('user-management') }}"
                    class="nova-nav-link {{ Request::routeIs('user-management', 'user-management.*') ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.user_management"
                    aria-label="User Management"
                    @if (Request::routeIs('user-management', 'user-management.*')) aria-current="page" @endif>
                    <i class="ki-outline ki-user-square" aria-hidden="true"></i>
                    <span data-i18n="nav.user_management">User Management</span>
                </a>
            @endif
        </nav>

        <div class="nova-sidebar-section mt-2" data-i18n="common.support">Support</div>
        <nav class="nova-nav-list" aria-label="Support and account navigation">
            <a href="{{ route('chatbot.index') }}"
                class="nova-nav-link {{ Request::routeIs('chatbot.*') ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.chatbot"
                aria-label="Chatbot"
                @if (Request::routeIs('chatbot.*')) aria-current="page" @endif>
                <i class="ki-outline ki-message-text-2" aria-hidden="true"></i>
                <span data-i18n="nav.chatbot">Chatbot</span>
            </a>

            <a href="{{ route('profile.index') }}"
                class="nova-nav-link {{ Request::routeIs('profile.*') ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.settings_profile"
                aria-label="Pengaturan & Profil"
                @if (Request::routeIs('profile.*')) aria-current="page" @endif>
                <i class="ki-outline ki-user" aria-hidden="true"></i>
                <span data-i18n="nav.settings_profile">Pengaturan & Profil</span>
            </a>

            <a href="{{ route('logout') }}"
                class="nova-nav-link"
                data-nova-sidebar-i18n="nav.logout"
                aria-label="Keluar"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="ki-outline ki-exit-right" aria-hidden="true"></i>
                <span data-i18n="nav.logout">Keluar</span>
            </a>
        </nav>

        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" data-turbo="false">
            @csrf
        </form>
    </div>

    <div class="nova-sidebar-footer">
        <div class="nova-sidebar-profile" aria-label="User session">
            <span class="nova-sidebar-profile__avatar-frame">
                <img src="{{ $photo }}" alt="{{ $authUser->name ?? 'User' }}"
                    class="nova-sidebar-profile__avatar" style="{{ $authUser?->photoStyle() ?? '' }}" />
            </span>
            <div class="nova-sidebar-profile__meta min-w-0">
                <div class="nova-sidebar-profile__name text-truncate">{{ $authUser->name ?? '-' }}</div>
                <div class="nova-sidebar-profile__role text-capitalize">{{ $authUser->role ?? '-' }}</div>
            </div>
        </div>
    </div>
</aside>
