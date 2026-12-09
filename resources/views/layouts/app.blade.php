<!DOCTYPE html>
<html lang="id" data-theme="light" data-bs-theme="light">
<head>
    @include('layouts.head')
</head>

<body id="kt_app_body" class="app-default nova-app-body">
    <audio id="novaGlobalAudio" preload="none" data-turbo-permanent></audio>
    @include('components.login-splash')

    @php
        $shellUser = auth()->user();
        $shellUserPhoto = $shellUser && $shellUser->photo
            ? url('/user-photo/' . basename($shellUser->photo))
            : asset('media/avatars/blank.png');
        $shellUserPhotoStyle = $shellUser ? $shellUser->photoStyle() : '';
    @endphp

    <div class="nova-app-layout">
        @include('components.sidebar')

        <main class="nova-shell-main"
            data-nova-active-url="{{ \App\Support\SidebarState::activeUrl() }}"
            data-nova-user-name="{{ $shellUser->name ?? '' }}"
            data-nova-user-photo="{{ $shellUserPhoto }}"
            data-nova-user-photo-style="{{ $shellUserPhotoStyle }}">
            @include('components.header')

            <div id="kt_app_content" class="nova-app-content flex-grow-1">
                @yield('content')
            </div>

            @include('layouts.footer')
        </main>
    </div>

    <div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true" data-turbo-permanent>
        <i class="ki-outline ki-arrow-up"></i>
    </div>

    <x-ui.confirm-dialog />
    @auth
        <x-ui.notification-modal />
    @endauth
    @stack('modals')

    @include('layouts.scripts')
    @stack('scripts')
</body>
</html>
