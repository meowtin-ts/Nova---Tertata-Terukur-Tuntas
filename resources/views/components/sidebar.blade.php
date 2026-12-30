<aside id="kt_app_sidebar" class="app-sidebar flex-column"
    data-turbo-permanent
    data-nova-active-url="{{ $sidebarActiveUrl }}"
    data-kt-drawer="true"
    data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}"
    data-kt-drawer-overlay="true"
    data-kt-drawer-width="250px"
    data-kt-drawer-direction="start"
    data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    <div class="nova-sidebar-logo">
        <a href="{{ route('dashboard') }}" class="nova-brand-lockup" aria-label="Nova">
            <img src="{{ asset('media/logo-name.png') }}" alt="Nova" class="nova-brand-logo-full nova-logo-for-light" />
            <img src="{{ asset('media/logo-name-on-dark.png') }}" alt="Nova" class="nova-brand-logo-full nova-logo-for-dark" />
            <img src="{{ asset('media/icon.png') }}" alt="Nova" class="nova-brand-icon-collapsed nova-logo-for-light" />
            <img src="{{ asset('media/icon-on-dark.png') }}" alt="Nova" class="nova-brand-icon-collapsed nova-logo-for-dark" />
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
            <a href="{{ $sidebarNav['dashboard']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['dashboard']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.dashboard"
                aria-label="Dashboard"
                @if ($sidebarNav['dashboard']['active']) aria-current="page" @endif>
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                </span>
                <span data-i18n="nav.dashboard">Dashboard</span>
            </a>

            @can('view-clients')
                <a href="{{ $sidebarNav['client']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['client']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.client"
                    aria-label="Client"
                    @if ($sidebarNav['client']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><circle cx="12" cy="9" r="2"/><path d="M8.5 15a4 4 0 0 1 7 0"/></svg>
                    </span>
                    <span data-i18n="nav.client">Client</span>
                </a>
            @endcan

            @can('view-projects')
            <a href="{{ $sidebarNav['project']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['project']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.project"
                aria-label="Project"
                @if ($sidebarNav['project']['active']) aria-current="page" @endif>
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 11h18"/></svg>
                </span>
                <span data-i18n="nav.project">Project</span>
            </a>
            @endcan

            @can('view-mom')
            <a href="{{ $sidebarNav['mom']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['mom']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.mom"
                aria-label="Minutes of Meeting"
                @if ($sidebarNav['mom']['active']) aria-current="page" @endif>
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                </span>
                <span data-i18n="nav.mom">Minutes of Meeting</span>
            </a>
            @endcan

            @can('view-tickets')
                <a href="{{ $sidebarNav['ticket']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['ticket']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.ticket"
                    aria-label="Ticketing"
                    @if ($sidebarNav['ticket']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><line x1="13" y1="6" x2="13" y2="18" stroke-dasharray="2 2"/></svg>
                    </span>
                    <span data-i18n="nav.ticket">Ticketing</span>
                </a>
            @endcan

            @can('view-manager-report')
                <a href="{{ $sidebarNav['manager_report']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['manager_report']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.manager_report"
                    aria-label="Manager Report"
                    @if ($sidebarNav['manager_report']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><polyline points="7 15 11 10 15 13 20 6"/></svg>
                    </span>
                    <span data-i18n="nav.manager_report">Manager Report</span>
                </a>
            @endcan

            @can('view-users')
                <a href="{{ $sidebarNav['user_management']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['user_management']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.user_management"
                    aria-label="User Management"
                    @if ($sidebarNav['user_management']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M17 11h5"/><path d="M19.5 8.5v5"/></svg>
                    </span>
                    <span data-i18n="nav.user_management">User Management</span>
                </a>
            @endcan

            @can('manage-permissions')
                <a href="{{ $sidebarNav['access_control']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['access_control']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.access_control"
                    aria-label="Hak Akses"
                    @if ($sidebarNav['access_control']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 3.5v6c0 5-3.4 8.8-8 10.5-4.6-1.7-8-5.5-8-10.5v-6z"/><polyline points="8.5 12 11 14.5 15.5 9.5"/></svg>
                    </span>
                    <span data-i18n="nav.access_control">Hak Akses</span>
                </a>
            @endcan
        </nav>

        <div class="nova-sidebar-section mt-2" data-i18n="common.support">Support</div>
        <nav class="nova-nav-list" aria-label="Support and account navigation">
            <a href="{{ $sidebarNav['chatbot']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['chatbot']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.chatbot"
                aria-label="Chatbot"
                @if ($sidebarNav['chatbot']['active']) aria-current="page" @endif>
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8.5 8.5 0 0 1-12.3 7.6L3 21l1.4-5.7A8.5 8.5 0 1 1 21 12z"/><circle cx="8.5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="15.5" cy="12" r="1"/></svg>
                </span>
                <span data-i18n="nav.chatbot">Chatbot</span>
            </a>

            @can('view-activity-logs')
                <a href="{{ $sidebarNav['activity_log']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['activity_log']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.activity_log"
                    aria-label="Activity Log"
                    @if ($sidebarNav['activity_log']['active']) aria-current="page" @endif>
                    <span class="nova-nav-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>
                    </span>
                    <span data-i18n="nav.activity_log">Activity Log</span>
                </a>
            @endcan

            <a href="{{ $sidebarNav['profile']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['profile']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.settings_profile"
                aria-label="Pengaturan & Profil"
                @if ($sidebarNav['profile']['active']) aria-current="page" @endif>
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                </span>
                <span data-i18n="nav.settings_profile">Pengaturan & Profil</span>
            </a>

            <a href="{{ route('logout') }}"
                class="nova-nav-link"
                data-nova-sidebar-i18n="nav.logout"
                data-nova-logout-trigger
                data-nova-logout-form="logout-form"
                data-turbo="false"
                aria-label="Keluar">
                <span class="nova-nav-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </span>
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
                <img src="{{ $shellUserPhoto }}" alt="{{ $shellUser->name ?? 'User' }}"
                    class="nova-sidebar-profile__avatar" style="{{ $shellUserPhotoStyle }}" />
            </span>
            <div class="nova-sidebar-profile__meta min-w-0">
                <div class="nova-sidebar-profile__name text-truncate">{{ $shellUser->name ?? '-' }}</div>
                <div class="nova-sidebar-profile__role text-capitalize">{{ $shellUser->role ?? '-' }}</div>
            </div>
        </div>
    </div>
</aside>
