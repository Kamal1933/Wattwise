{{--
    Standalone error layout: plain inline CSS and no database, session or Vite calls,
    so it still renders when the error itself comes from one of those.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — WattWise</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        :root { --navy: #172554; --navy-800: #1E3A8A; --electric: #2563EB; --ice: #F8FAFC; --line: #DBEAFE; --ink: #0F172A; --muted: #475569; }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body {
            display: grid; place-items: center; padding: 1.5rem;
            background: var(--ice); color: var(--ink);
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
            line-height: 1.5;
        }
        main { width: 100%; max-width: 32rem; }
        .brand { display: flex; align-items: center; gap: .6rem; margin-bottom: 1.5rem; color: var(--navy); font-weight: 800; font-size: 1.15rem; text-decoration: none; }
        .brand img { width: 2.5rem; height: 2.5rem; }
        .brand strong { font-weight: 800; }
        .brand strong span { color: var(--electric); }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 1rem; padding: 2rem; box-shadow: 0 1px 2px rgba(23, 37, 84, .06); }
        .code { display: inline-block; margin: 0 0 .75rem; padding: .2rem .65rem; border-radius: .5rem; background: #EFF6FF; color: var(--electric); font-weight: 700; font-size: .85rem; font-variant-numeric: tabular-nums; }
        h1 { margin: 0; color: var(--navy); font-size: 1.6rem; line-height: 1.25; letter-spacing: -.01em; }
        p { margin: .75rem 0 0; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.75rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 2.6rem; padding: .55rem 1.1rem; border-radius: .7rem; font: inherit; font-weight: 600; font-size: .95rem; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--electric); color: #fff; }
        .btn-primary:hover { background: var(--navy-800); }
        .btn-secondary { background: #fff; color: var(--navy); border-color: var(--line); }
        .btn-secondary:hover { background: var(--ice); }
        .btn:focus-visible, .brand:focus-visible { outline: 3px solid #93C5FD; outline-offset: 2px; }
        .hint { margin-top: 1.25rem; font-size: .85rem; }
    </style>
</head>
<body>
    <main>
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('images/logo/wattwise-mark.svg') }}" alt="">
            <strong>Watt<span>Wise</span></strong>
        </a>
        <div class="card">
            <p class="code">Kode @yield('code')</p>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>
            <div class="actions">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ url('/dashboard') }}" class="btn btn-primary">Ke Dashboard</a>
                    <button type="button" class="btn btn-secondary" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">Kembali</button>
                @endif
            </div>
            @hasSection('hint')
                <p class="hint">@yield('hint')</p>
            @endif
        </div>
    </main>
</body>
</html>
