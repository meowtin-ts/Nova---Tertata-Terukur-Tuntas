<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | Nova</title>

    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #e5e7eb;
        }

        .container {
            text-align: center;
            max-width: 520px;
            padding: 32px;
        }

        h1 {
            font-size: 96px;
            color: #34D4F5;
            margin: 0;
            font-weight: 800;
        }

        h2 {
            margin: 8px 0 16px;
            color: #34D4F5;
            font-size: 24px;
            font-weight: 600;
        }

        p {
            color: #34D4F5;
            line-height: 1.6;
            margin-bottom: 32px;
        }

        img {
            max-width: 320px;
            width: 100%;
            margin: 24px auto;
            display: block;
        }

        .btn {
            display: inline-block;
            padding: 12px 28px;
            background: #34D4F5;
            color: #052e16;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .btn:hover {
            background: #08bbdf;
            transform: translateY(-2px);
        }

        .footer {
            margin-top: 40px;
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 >403</h1>
        <h2>Akses Ditolak</h2>

        <p>
            Maaf, kamu tidak memiliki izin untuk mengakses halaman ini.
            Jika menurutmu ini kesalahan, silakan hubungi administrator.
        </p>

        <img src="{{ asset('media/illustrations/sigma-1/21.png') }}" alt="403 Illustration">

        <a href="{{ url()->previous() }}" class="btn">Kembali</a>

        <div class="footer">
            © {{ date('Y') }} Nova — Tertata, Terukur, Tuntas
        </div>
    </div>
</body>
</html>
