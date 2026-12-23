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
            <a href="{{ $sidebarNav['dashboard']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['dashboard']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.dashboard"
                aria-label="Dashboard"
                @if ($sidebarNav['dashboard']['active']) aria-current="page" @endif>
                <i class="ki-outline ki-category" aria-hidden="true"></i>
                <span data-i18n="nav.dashboard">Dashboard</span>
            </a>

            @can('view-clients')
                <a href="{{ $sidebarNav['client']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['client']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.client"
                    aria-label="Client"
                    @if ($sidebarNav['client']['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-address-book" aria-hidden="true"></i>
                    <span data-i18n="nav.client">Client</span>
                </a>
            @endcan

            @can('view-projects')
            <a href="{{ $sidebarNav['project']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['project']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.project"
                aria-label="Project"
                @if ($sidebarNav['project']['active']) aria-current="page" @endif>
                <i class="ki-outline ki-financial-schedule" aria-hidden="true"></i>
                <span data-i18n="nav.project">Project</span>
            </a>
            @endcan

            @can('view-mom')
            <a href="{{ $sidebarNav['mom']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['mom']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.mom"
                aria-label="Minutes of Meeting"
                @if ($sidebarNav['mom']['active']) aria-current="page" @endif>
                <i class="ki-outline ki-message-edit" aria-hidden="true"></i>
                <span data-i18n="nav.mom">Minutes of Meeting</span>
            </a>
            @endcan

            @can('view-mom-leave')
                <a href="{{ $sidebarNav['mom_leave']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['mom_leave']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.mom_leave"
                    aria-label="Izin MoM"
                    @if ($sidebarNav['mom_leave']['active']) aria-current="page" @endif
                    <i class="ki-outline ki-calendar-remove" aria-hidden="true"></i>
                    <span data-i18n="nav.mom_leave">Izin MoM</span>
                </a>
            @endcan

            @can('view-tickets')
                <a href="{{ $sidebarNav['ticket']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['ticket']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.ticket"
                    aria-label="Ticketing"
                    @if ($sidebarNav['ticket']['active']) aria-current="page" @endif
                    <i class="ki-outline ki-message-question" aria-hidden="true"></i>
                    <span data-i18n="nav.ticket">Ticketing</span>
                </a>
            @endcan

            @can('view-manager-report')
                <a href="{{ $sidebarNav['manager_report']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['manager_report']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.manager_report"
                    aria-label="Manager Report"
                    @if ($sidebarNav['manager_report']['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-chart-line-up" aria-hidden="true"></i>
                    <span data-i18n="nav.manager_report">Manager Report</span>
                </a>
            @endcan

            @can('view-users')
                <a href="{{ $sidebarNav['user_management']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['user_management']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.user_management"
                    aria-label="User Management"
                    @if ($sidebarNav['user_management']['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-user-square" aria-hidden="true"></i>
                    <span data-i18n="nav.user_management">User Management</span>
                </a>
            @endcan

            @can('manage-permissions')
                <a href="{{ $sidebarNav['access_control']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['access_control']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.access_control"
                    aria-label="Hak Akses"
                    @if ($sidebarNav['access_control']['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-shield-tick" aria-hidden="true"></i>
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
                <i class="ki-outline ki-message-text-2" aria-hidden="true"></i>
                <span data-i18n="nav.chatbot">Chatbot</span>
            </a>

            @can('view-activity-logs')
                <a href="{{ $sidebarNav['activity_log']['url'] }}"
                    class="nova-nav-link {{ $sidebarNav['activity_log']['active'] ? 'is-active' : '' }}"
                    data-nova-sidebar-i18n="nav.activity_log"
                    aria-label="Activity Log"
                    @if ($sidebarNav['activity_log']['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-time" aria-hidden="true"></i>
                    <span data-i18n="nav.activity_log">Activity Log</span>
                </a>
            @endcan

            <a href="{{ $sidebarNav['profile']['url'] }}"
                class="nova-nav-link {{ $sidebarNav['profile']['active'] ? 'is-active' : '' }}"
                data-nova-sidebar-i18n="nav.settings_profile"
                aria-label="Pengaturan & Profil"
                @if ($sidebarNav['profile']['active']) aria-current="page" @endif>
                <i class="ki-outline ki-user" aria-hidden="true"></i>
                <span data-i18n="nav.settings_profile">Pengaturan & Profil</span>
            </a>

            <a href="{{ route('logout') }}"
                class="nova-nav-link"
                data-nova-sidebar-i18n="nav.logout"
                data-nova-logout-trigger
                data-nova-logout-form="logout-form"
                data-turbo="false"
                aria-label="Keluar">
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
