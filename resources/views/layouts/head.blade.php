<title>{{ $title ?? 'Nova - Tertata, Terukur, Tuntas' }}</title>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />

<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />

<link href="{{ asset('plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />

<link href="{{ asset('plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
@vite(['resources/css/nova-ui.css'])

<style>
    #tableSubject th { white-space: nowrap; }
    .no-wrap { white-space: nowrap; }
</style>

@stack('styles')