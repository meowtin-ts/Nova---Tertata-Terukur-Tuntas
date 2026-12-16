<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | Nova</title>
    <link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />
    @vite(['resources/css/nova-ui.css', 'resources/js/nova-ui.js'])
</head>
<body class="nova-403-body">
    <main class="nova-403-card">
        <span class="nova-403-badge">Error 403</span>
        <h1>403</h1>
        <h2>Akses Ditolak</h2>

        <p>
            Maaf, kamu tidak memiliki izin untuk mengakses halaman ini.
            Jika menurutmu ini kesalahan, silakan hubungi administrator.
        </p>

        <img src="{{ asset('media/illustrations/sigma-1/21.png') }}" alt="403 Illustration">

        <a href="{{ url('/') }}" class="btn">Kembali</a>

        <div class="footer">
            © {{ $currentYear }} Nova — Tertata, Terukur, Tuntas
        </div>
    </main>
</body>
</html>
