<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | Nova</title>
    <link rel="shortcut icon" href="{{ asset('media/icon.png') }}" />
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('nova_theme');
                var theme = (savedTheme === 'dark' || savedTheme === 'light')
                    ? savedTheme
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
                var savedLang = localStorage.getItem('nova_lang');
                if (savedLang === 'ja' || savedLang === 'id') {
                    document.documentElement.setAttribute('lang', savedLang);
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --nova-bg-canvas-start: #dce8f5;
            --nova-bg-canvas-mid: #edf4fb;
            --nova-bg-canvas-end: #f6f9fd;
            --nova-glass-surface: rgba(255, 255, 255, 0.72);
            --nova-glass-surface-soft: rgba(241, 246, 252, 0.74);
            --nova-glass-edge: rgba(255, 255, 255, 0.82);
            --nova-glass-border: rgba(28, 77, 141, 0.16);
            --nova-text-primary: #0b1f3a;
            --nova-text-secondary: #2b4a70;
            --nova-text-muted: #546f91;
            --nova-primary: #1C4D8D;
            --nova-primary-hover: #4988C4;
            --nova-text-on-primary: #ffffff;
            --nova-shadow-card: 0 24px 64px rgba(15, 40, 84, 0.14);
        }

        [data-theme="dark"] {
            --nova-bg-canvas-start: #081224;
            --nova-bg-canvas-mid: #0c1a32;
            --nova-bg-canvas-end: #102240;
            --nova-glass-surface: rgba(16, 32, 59, 0.76);
            --nova-glass-surface-soft: rgba(21, 40, 71, 0.72);
            --nova-glass-edge: rgba(143, 174, 210, 0.18);
            --nova-glass-border: rgba(73, 136, 196, 0.28);
            --nova-text-primary: #edf4fc;
            --nova-text-secondary: #c2d7f0;
            --nova-text-muted: #8faed2;
            --nova-primary: #1C4D8D;
            --nova-primary-hover: #4988C4;
            --nova-text-on-primary: #ffffff;
            --nova-shadow-card: 0 28px 72px rgba(0, 0, 0, 0.48);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--nova-text-primary);
            background:
                radial-gradient(circle at 14% 18%, rgba(73, 136, 196, 0.24) 0%, transparent 45%),
                radial-gradient(circle at 86% 82%, rgba(28, 77, 141, 0.2) 0%, transparent 48%),
                linear-gradient(135deg, var(--nova-bg-canvas-start) 0%, var(--nova-bg-canvas-mid) 52%, var(--nova-bg-canvas-end) 100%) fixed;
        }

        .nova-403-card {
            width: min(520px, 100%);
            padding: 2.5rem 2.25rem;
            text-align: center;
            border-radius: 28px;
            background: var(--nova-glass-surface);
            backdrop-filter: blur(22px) saturate(160%);
            -webkit-backdrop-filter: blur(22px) saturate(160%);
            border: 1.5px solid var(--nova-glass-edge);
            box-shadow:
                var(--nova-shadow-card),
                inset 0 1px 0 var(--nova-glass-edge);
        }

        .nova-403-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.32rem 0.85rem;
            border-radius: 999px;
            background: var(--nova-glass-surface-soft);
            border: 1px solid var(--nova-glass-border);
            color: var(--nova-primary-hover);
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 0.75rem;
        }

        h1 {
            font-size: clamp(4rem, 11vw, 5.5rem);
            line-height: 1;
            letter-spacing: -0.04em;
            color: var(--nova-primary);
            margin: 0;
            font-weight: 800;
        }

        [data-theme="dark"] h1 {
            color: var(--nova-primary-hover);
        }

        h2 {
            margin: 0.65rem 0 0.75rem;
            color: var(--nova-text-primary);
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        p {
            color: var(--nova-text-secondary);
            font-size: 0.94rem;
            line-height: 1.6;
            margin: 0 0 1.5rem;
        }

        img {
            max-width: 240px;
            width: 100%;
            margin: 1rem auto 1.75rem;
            display: block;
            border-radius: 16px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 1.85rem;
            background: var(--nova-primary);
            color: var(--nova-text-on-primary);
            border-radius: 0.5rem;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 10px 24px rgba(28, 77, 141, 0.25);
            transition: background-color 0.16s ease, transform 0.16s ease;
        }

        .btn:hover {
            background: var(--nova-primary-hover);
            transform: translateY(-1px);
        }

        .btn:focus-visible {
            outline: 2px solid var(--nova-primary-hover);
            outline-offset: 2px;
        }

        .footer {
            margin-top: 2rem;
            font-size: 0.8rem;
            color: var(--nova-text-muted);
        }
    </style>
</head>
<body>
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
            © {{ date('Y') }} Nova — Tertata, Terukur, Tuntas
        </div>
    </main>
</body>
</html>
