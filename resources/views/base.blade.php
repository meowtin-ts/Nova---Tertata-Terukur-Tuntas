<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ $title ?? 'Nova - Tertata, Terukur, Tuntas' }}</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <link href="{{ asset('plugins/custom/fullcalendar/fullcalendar.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('plugins/global/plugins.bundle.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/style.bundle.css') }}" rel="stylesheet" />
    @vite(['resources/css/nova-ui.css'])
    @stack('styles')

    <style>
        #tableSubject th { white-space: nowrap; }
        .no-wrap { white-space: nowrap; }
    </style>

    <script>
        if (window.top != window.self) {
            window.top.location.replace(window.self.location.href);
        }
    </script>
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
            </main>
        </div>
    </div>

    <div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true">
        <i class="ki-outline ki-arrow-up"></i>
    </div>

    <x-ui.confirm-dialog />

    <script>
        var hostUrl = "{{ asset('/') }}";
    </script>
    <script src="{{ asset('plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
    <script src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
    <script src="{{ asset('plugins/custom/formrepeater/formrepeater.bundle.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/js/nova-ui.js'])

    <script>
        window.mandalaToast = function(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast swal2-icon-' + type
                }
            });
        };
    </script>

    @stack('scripts')
</body>
</html>
