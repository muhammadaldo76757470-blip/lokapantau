<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Terjadi Kendala') | LOKAPANTAU</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f6f5f0;
            color: #14181f;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.55;
        }
        .shell { width: 100%; max-width: 640px; }
        .strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 18px;
            background: #0f2d52;
            color: #e2e8f0;
            border-radius: 14px 14px 0 0;
            font-size: 12px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .strip strong { color: #f6f5f0; letter-spacing: 0.08em; }
        .card {
            background: #ffffff;
            border: 1px solid #e2dfd7;
            border-top: 0;
            border-radius: 0 0 14px 14px;
            padding: 40px 36px 34px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .code {
            font-family: "JetBrains Mono", ui-monospace, "Cascadia Mono", Consolas, monospace;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.14em;
            color: #0f2d52;
            background: #efece4;
            border: 1px solid #d6d3c9;
            border-radius: 999px;
            display: inline-block;
            padding: 4px 12px;
        }
        h1 {
            font-family: Georgia, Cambria, "Times New Roman", serif;
            font-size: clamp(28px, 5vw, 38px);
            line-height: 1.15;
            margin: 18px 0 12px;
            letter-spacing: -0.01em;
        }
        p { margin: 0; font-size: 15px; color: #525b69; }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #e2dfd7;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #d6d3c9;
            background: #ffffff;
            color: #14181f;
        }
        .btn-primary { background: #0f2d52; border-color: #0f2d52; color: #ffffff; }
        .btn:hover { border-color: #0f2d52; }
        .btn-primary:hover { background: #163d6e; }
        .btn:focus-visible { outline: 3px solid #c26a05; outline-offset: 2px; }
        .foot {
            margin-top: 18px;
            text-align: center;
            font-size: 12px;
            color: #525b69;
        }
        @media (max-width: 480px) {
            .card { padding: 28px 22px 24px; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <div class="strip">
            <strong>LOKAPANTAU</strong>
            <span>SDG 16 &middot; Tata Kelola Terbuka</span>
        </div>
        <section class="card">
            <span class="code">@yield('code')</span>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ url('/') }}">Kembali ke Beranda</a>
                <a class="btn" href="{{ url('/proyek') }}">Lihat Proyek Publik</a>
            </div>
        </section>
        <div class="foot">LOKAPANTAU &mdash; Portal Transparansi Anggaran &amp; Layanan Publik</div>
    </main>
</body>
</html>
