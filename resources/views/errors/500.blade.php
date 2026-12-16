<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Terjadi Kesalahan Server | Nova</title>
    <link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />
    @vite(['resources/css/nova-ui.css', 'resources/js/nova-ui.js'])
</head>
<body class="nova-403-body">
    <main class="nova-403-card">
        <span class="nova-403-badge">Error 500</span>
        <h1>500</h1>
        <h2>Terjadi Kesalahan Server</h2>

        <p>
            Maaf, terjadi kendala saat memproses permintaanmu.
            Silakan muat ulang halaman atau coba beberapa saat lagi.
        </p>

        <img src="{{ asset('media/illustrations/sigma-1/21.png') }}" alt="500 Illustration">

        <a href="{{ url('/') }}" class="btn">Kembali ke Beranda</a>

        <div class="footer">
            © {{ $currentYear }} Nova — Tertata, Terukur, Tuntas
        </div>
    </main>
</body>
</html>
