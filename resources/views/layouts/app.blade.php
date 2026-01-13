<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.head')
</head>

<body id="kt_app_body" class="app-default">

    <div class="app-root d-flex flex-column">
        
        <div class="app-wrapper d-flex">
            @include('components.sidebar')
            
            <main class="app-main flex-column flex-row-fluid">
                {{-- Toolbar --}}
                @include('components.header')
                <div class="app-toolbar pt-2 pt-lg-10">
                <div class="container-fluid d-flex justify-content-between">
                    <h1 class="fs-3 fw-bold">
                        {{ $breadcrumb['main'] ?? '' }}
                    </h1>

                    <div>
                        @yield('action')
                    </div>
                </div>
            </div>

            {{-- Content --}}
            <div class="app-content container-fluid">
                @yield('content')
            </div>

            @include('layouts.footer')
        </main>
    </div>
</div>

@include('layouts.scripts')

@stack('scripts')
</body>
</html>
