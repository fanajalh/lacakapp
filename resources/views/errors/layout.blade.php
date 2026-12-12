<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="/images/logo-lacak.svg">
    <title>@yield('code') | @yield('title') | Lacak.app</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: #fafbfc;
            color: #0f172a;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
        }
        .accent-bar {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            height: 6px;
            width: 100%;
        }
        .card-header {
            padding: 18px 28px;
            border-bottom: 1px solid #cbd5e1;
            background: #fafbfc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #0f172a;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.01em;
        }
        .brand-mark {
            width: 32px;
            height: 32px;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
        }
        .badge {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 4px 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
        }
        .badge-blue { border-color: #7dd3fc; background: #f2f6fb; color: #0084f4; }
        .badge-amber { border-color: #fcd34d; background: #fffbeb; color: #b45309; }
        .badge-rose { border-color: #fda4af; background: #fff1f2; color: #be123c; }
        .card-body {
            padding: 36px 28px;
        }
        .error-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 56px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #0f172a;
        }
        .error-title {
            margin-top: 14px;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }
        .error-desc {
            margin-top: 10px;
            font-size: 14px;
            line-height: 1.65;
            color: #475569;
        }
        .error-hint {
            margin-top: 18px;
            padding: 12px 14px;
            background: #fafbfc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #0084f4;
            font-size: 12px;
            line-height: 1.6;
            color: #475569;
        }
        .actions {
            margin-top: 26px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
            font-family: inherit;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #0084f4;
        }
        .btn-secondary {
            background: #ffffff;
            color: #0f172a;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover {
            border-color: #0084f4;
            color: #0084f4;
        }
        .card-footer {
            padding: 14px 28px;
            border-top: 1px solid #e2e8f0;
            background: #fafbfc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <main class="card">
        <div aria-hidden="true" class="accent-bar">
            <span style="background:#cbd5e1"></span>
            <span style="background:#0084f4"></span>
            <span style="background:#f472b6"></span>
            <span style="background:#a78bfa"></span>
            <span style="background:#16a34a"></span>
            <span style="background:#fbbf24"></span>
        </div>

        <header class="card-header">
            <a href="/" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="32" height="32">
                        <rect width="1024" height="1024" fill="#F6F0EF"/>
                        <path d="M267 794V420A190 190 0 0 1 457 230V794Z" fill="#0B2447"/>
                        <path d="M477 510V370A140 140 0 0 1 617 230A140 140 0 0 1 757 370A140 140 0 0 1 617 510Z" fill="#0B2447"/>
                        <circle cx="617" cy="370" r="44" fill="#F7B32B"/>
                        <path d="M477 530H637A120 120 0 0 1 757 650V794H477Z" fill="#19A7CE"/>
                    </svg>
                </span>
                <span>Lacak.app</span>
            </a>
            <span class="badge @yield('badge_class', 'badge-blue')">HTTP @yield('code')</span>
        </header>

        <section class="card-body">
            <div class="error-code">@yield('code')</div>
            <h1 class="error-title">@yield('title')</h1>
            <p class="error-desc">@yield('message')</p>

            @hasSection('hint')
                <div class="error-hint">@yield('hint')</div>
            @endif

            <div class="actions">
                <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
                @hasSection('show_reload')
                    <button type="button" onclick="window.location.reload()" class="btn btn-secondary">Muat Ulang Halaman</button>
                @else
                    <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='/'" class="btn btn-secondary">Halaman Sebelumnya</button>
                @endif
                @yield('extra_actions')
            </div>
        </section>

        <footer class="card-footer">
            <span>&copy; {{ date('Y') }} Lacak.app | BKK &amp; Tracer Study SMK</span>
            <span>Kode Status: @yield('code')</span>
        </footer>
    </main>
</body>
</html>
