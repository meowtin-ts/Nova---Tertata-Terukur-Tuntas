<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | Nova</title>
    <link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />
    @vite(['resources/css/nova-ui.css', 'resources/js/nova-ui.js'])
</head>
<body class="nova-403-body">
    <main class="nova-403-card">
        <span class="nova-403-badge">Error 404</span>
        <h1>404</h1>
        <h2>Halaman Tidak Ditemukan</h2>

        <p>
            Maaf, halaman atau data yang kamu cari tidak ditemukan.
            Periksa kembali alamatnya, atau kembali ke beranda.
        </p>

        <img src="{{ asset('media/illustrations/sigma-1/21.png') }}" alt="404 Illustration">

        <a href="{{ url('/') }}" class="btn">Kembali ke Beranda</a>

        <div class="footer">
            © {{ $currentYear }} Nova — Tertata, Terukur, Tuntas
        </div>
    </main>
</body>
</html>
