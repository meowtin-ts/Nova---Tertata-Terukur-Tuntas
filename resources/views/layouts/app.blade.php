<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.head')
</head>

<body id="kt_app_body" class="app-default nova-app-body">
    <script>
        var defaultThemeMode = "light";
        if (document.documentElement) {
            document.documentElement.setAttribute("data-bs-theme", defaultThemeMode);
        }
    </script>

    <div class="nova-shell-outer">
        <div class="nova-shell-frame">
            @include('components.sidebar')

            <main class="nova-shell-main">
                @include('components.header')

                <div id="kt_app_content" class="flex-grow-1">
                    @yield('content')
                </div>

                @include('layouts.footer')
            </main>
        </div>
    </div>

    <x-ui.confirm-dialog />

    @include('layouts.scripts')
    @stack('scripts')
</body>
</html>
