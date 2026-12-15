<title>{{ $title ?? 'Nova - Tertata, Terukur, Tuntas' }}</title>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
@auth
<meta name="user-id" content="{{ $authUserId ?? '' }}" />
@endauth
<link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />

<script>
    (function () {
        try {
            var savedTheme = localStorage.getItem('nova_theme');
            var theme = (savedTheme === 'dark' || savedTheme === 'light')
                ? savedTheme
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);

            var savedLang = localStorage.getItem('nova_lang');
            var lang = (savedLang === 'ja' || savedLang === 'id') ? savedLang : 'id';
            document.documentElement.setAttribute('lang', lang);

            var sidebarCollapsed = localStorage.getItem('nova_sidebar_collapsed') === 'true';
            document.documentElement.setAttribute('data-sidebar-collapsed', sidebarCollapsed ? 'true' : 'false');
        } catch (e) {}
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+JP:wght@400;500;600;700&family=Noto+Sans+KR:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" media="print" onload="this.media='all'" />
<noscript>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+JP:wght@400;500;600;700&family=Noto+Sans+KR:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" />
</noscript>

<link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
@vite(['resources/css/nova-ui.css'])

@if (!empty($isAuthLayout))
    <meta name="turbo-visit-control" content="reload" />
    @vite(['resources/js/nova-ui.js'])
@else
    <script>
        if (window.top != window.self) {
            window.top.location.replace(window.self.location.href);
        }
        var hostUrl = "{{ asset('/') }}";
    </script>
    <script>
        // Prevent KTApp init errors
        window.KTApp = window.KTApp || {};
        window.KTApp.init = window.KTApp.init || function() {};
    </script>
    <script defer src="{{ asset('plugins/global/plugins.bundle.js') }}" data-turbo-track="reload"></script>
    <script defer src="{{ asset('js/scripts.bundle.js') }}" data-turbo-track="reload"></script>
    <script defer src="{{ asset('plugins/custom/datatables/datatables.bundle.js') }}" data-turbo-track="reload"></script>
    <script defer src="{{ asset('plugins/custom/formrepeater/formrepeater.bundle.js') }}" data-turbo-track="reload"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11" data-turbo-track="reload"></script>
    @vite(['resources/js/nova-ui.js'])
@endif

<style>
    #tableSubject th { white-space: nowrap; }
    .no-wrap { white-space: nowrap; }
</style>

@stack('styles')
