<div id="kt_app_sidebar" class="app-sidebar flex-column mt-lg-4 ps-2 pe-2 ps-lg-7 pe-lg-4" data-kt-drawer="true"
    data-kt-drawer-name="app-sidebar" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true"
    data-kt-drawer-width="250px" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
    <div class="app-sidebar-logo shrink-0 d-none d-lg-flex flex-center align-items-center" id="kt_app_sidebar_logo">
        <!--begin::Logo-->
        <a href="index.html">
            <img alt="Logo" src="{{ asset('media/logo-name.png') }}"
                class="h-55px d-none d-sm-inline app-sidebar-logo-default theme-light-show" />
            <img alt="Logo" src="{{ asset('media/logo-name.png') }}" class="h-55px theme-dark-show" />
        </a>
        <!--end::Logo-->
        <!--begin::Aside toggle-->
        <div class="d-flex align-items-center d-lg-none ms-n3 me-1" title="Show aside menu">
            <div class="btn btn-icon btn-active-color-primary w-30px h-30px" id="kt_aside_mobile_toggle">
                <i class="ki-outline ki-abstract-14 fs-1"></i>
            </div>
        </div>
        <!--end::Aside toggle-->
    </div>
    <!--begin::sidebar menu-->
    @php
        $photo =
            auth()->check() && auth()->user()->photo
                ? url('/user-photo/' . basename(auth()->user()->photo))
                : asset('media/avatars/blank.png');
    @endphp
    <div class="app-sidebar-menu flex-column-fluid">
        <!--begin::Menu wrapper-->
        <div id="kt_app_sidebar_menu_wrapper" class="hover-scroll-overlay-y my-5" data-kt-scroll="true"
            data-kt-scroll-activate="true" data-kt-scroll-height="auto"
            data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
            data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px">
            <!--begin::Menu-->
            <div class="menu menu-column menu-rounded menu-sub-indention fw-bold px-6" id="#kt_app_sidebar_menu"
                data-kt-menu="true" data-kt-menu-expand="false">
                <!--begin:Menu item-->
                <a href="{{ route('dashboard') }}"
                    class="menu-item menu-accordion {{ Request::routeIs('dashboard', 'dashboard.*') ? 'here' : '' }}">
                    <!--begin:Menu link-->
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="ki-outline ki-category fs-2"></i>
                        </span>
                        <span class="menu-title">Dashboards</span>
                        <span class="menu-arrow"></span>
                    </span>
                    <!--end:Menu link-->
                </a>
                <!--end:Menu item-->
                <!--begin:Menu item-->
                <a href="{{ route('project.index') }}"
                    class="menu-item menu-accordion {{ Request::routeIs('project', 'project.*') ? 'here' : '' }}">
                    <!--begin:Menu link-->
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="ki-outline ki-financial-schedule fs-2"></i>
                        </span>
                        <span class="menu-title">Project</span>
                    </span>
                    <!--end:Menu link-->
                </a>
                <!--end:Menu item-->
                <!--end:Menu item-->
                <!--begin:Menu item-->
                @if (auth()->user()->role == 'manager' || auth()->user()->role == 'admin')
                    <a href="{{ route('client') }}"
                        class="menu-item menu-accordion {{ Request::routeIs('client', 'client.*') ? 'here' : '' }}">
                        <span class="menu-link">
                            <span class="menu-icon">
                                <i class="ki-outline ki-address-book fs-2"></i>
                            </span>
                            <span class="menu-title">Client</span>
                        </span>
                    </a>
                @endif
                <!--end:Menu item-->
                <!--begin:Menu item-->
                <a href="{{ route('minutes-of-meeting.index') }}"
                    class="menu-item menu-accordion {{ Request::routeIs('minutes-of-meeting', 'minutes-of-meeting.*') ? 'here' : '' }}">
                    <!--begin:Menu link-->
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="ki-outline ki-message-edit fs-2"></i>
                        </span>
                        <span class="menu-title">Minutes of Meeting</span>
                    </span>
                    <!--end:Menu link-->
                </a>
                <!--end:Menu item-->
                <!--begin:Menu item-->
                @if (auth()->user()->role == 'manager' || auth()->user()->role == 'admin')
                <a href="{{ route('manager-report') }}"
                    class="menu-item menu-accordion {{ Request::routeIs('manager-report', 'manager-report.*') ? 'here' : '' }}">
                    <!--begin:Menu link-->
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="ki-outline ki-burger-menu fs-2"></i>
                        </span>
                        <span class="menu-title">Manager Report</span>
                    </span>
                    <!--end:Menu link-->
                </a>
                @endif
                <!--end:Menu item-->
                <!--begin:Menu item-->
                @if (auth()->user()->role == 'manager' || auth()->user()->role == 'admin')
                <a href="{{ route('user-management') }}"
                    class="menu-item menu-accordion {{ Request::routeIs('user-management', 'user-management.*') ? 'here' : '' }}">
                    <!--begin:Menu link-->
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="ki-outline ki-user-square fs-2"></i>
                        </span>
                        <span class="menu-title">User Management</span>
                    </span>
                    <!--end:Menu link-->
                </a>
                @endif
                <!--end:Menu item-->
            </div>
            <!--end::Menu-->
        </div>
        <!--end::Menu wrapper-->
    </div>
    <!--end::sidebar menu-->
    <!--begin::Footer-->
    <div class="app-sidebar-footer d-flex align-items-center px-8 pb-10" id="kt_app_sidebar_footer">
        <!--begin::User-->
        <div class="">
            <!--begin::User info-->
            <div class="d-flex align-items-center" data-kt-menu-trigger="{default: 'click', lg: 'hover'}"
                data-kt-menu-overflow="true" data-kt-menu-placement="top-start">
                <div class="d-flex align-items-center">
                    <img src="{{ $photo }}"
                        class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mr-3"
                        style="width: 40px; height: 40px; font-weight: bold;" />
                </div>
                <!--begin::Name-->
                <div class="d-flex flex-column align-items-start justify-content-center ms-3">
                    <span class="text-gray-500 fs-8 fw-semibold">Hello</span>
                    <a href="#"
                        class="text-gray-800 fs-7 fw-bold text-hover-primary">{{ auth()->user()->name }}</a>
                </div>
                <!--end::Name-->
            </div>
            <!--end::User info-->
            <!--begin::User account menu-->
            <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px"
                data-kt-menu="true">
                <!--begin::Menu item-->
                <div class="menu-item px-3">
                    <div class="menu-content d-flex align-items-center px-3">
                        <!--begin::Avatar-->
                        <div class="symbol symbol-50px me-5">
                            <img src="{{ $photo }}" alt="User Photo" class="rounded-circle"
                                style="width:50px;height:50px;object-fit:cover;">
                        </div>

                        <!--end::Avatar-->
                        <!--begin::Username-->
                        <div class="d-flex flex-column">
                            <div class="fw-bold d-flex align-items-center fs-5">{{ auth()->user()->name }}
                                <span
                                    class="badge badge-light-success fw-bold fs-8 px-2 py-1 ms-2">{{ auth()->user()->role }}</span>
                            </div>
                            <a href="#"
                                class="fw-semibold text-muted text-hover-primary fs-7">{{ auth()->user()->email }}</a>
                        </div>
                        <!--end::Username-->
                    </div>
                </div>
                <!--end::Menu item-->
                <!--begin::Menu separator-->
                <div class="separator my-2"></div>
                <!--end::Menu separator-->
                <!--begin::Menu item-->
                <div class="menu-item px-5">
                    <a href="{{ route('profile.index') }}" class="menu-link px-5">My Profile</a>
                </div>
                <!--end::Menu item-->
                <!--begin::Menu item-->
                @php
                    if (auth()->user()->role == 'manager') {
                        $projects = auth()->check()
                            ? \App\Models\Project::where('created_by', auth()->user()->id)->count()
                            : 0;
                    } elseif (auth()->user()->role == 'admin') {
                        $projects = '-';
                    } else {
                        $projects = auth()->check()
                            ? \App\Models\Project::where('created_by', auth()->user()->manager_id)->count()
                            : 0;
                    }

                @endphp

                <div class="menu-item px-5">
                    <a href="{{ route('project.index') }}" class="menu-link px-5">
                        <span class="menu-text">My Projects</span>
                        <span class="menu-badge">
                            <span
                                class="badge badge-light-success badge-circle fw-bold fs-7">{{ $projects }}</span>
                        </span>
                    </a>
                </div>
                <!--end::Menu item-->

                <!--begin::Menu item-->
                <div class="menu-item px-5">
                    <a href="#" class="menu-link px-5"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        Logout
                    </a>

                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </div>
                <!--end::Menu item-->

            </div>
            <!--end::User account menu-->
        </div>
        <!--end::User-->
    </div>
    <!--end::Footer-->
</div>
