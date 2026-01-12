<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>{{ $title ?? 'Nova' }}</title>

<link rel="shortcut icon" href="{{ asset('media/icon.png') }}">

<!-- Fonts -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700">

<!-- GLOBAL CSS -->
<link href="{{ asset('plugins/global/plugins.bundle.css') }}" rel="stylesheet">
<link href="{{ asset('css/style.bundle.css') }}" rel="stylesheet">

{{-- PAGE CSS --}}
@stack('styles')
