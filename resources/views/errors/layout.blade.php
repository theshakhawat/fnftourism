{{--
    Shared layout for the error pages. It is self-contained on purpose: inline CSS, no
    Vite build, no React, and the site settings are read in a try block, so the 500 and
    503 pages still render when the database, cache or front-end build is broken.
    Never print exception details here: these pages are shown in production.
--}}
@php
    $brand = ['name' => config('site.name'), 'tagline' => config('site.tagline'), 'logo' => asset(config('site.logo')), 'favicon' => null];

    try {
        $brand = array_merge($brand, array_filter(\Illuminate\Support\Arr::only(\App\Models\Setting::branding(), ['name', 'tagline', 'logo', 'favicon'])));
    } catch (\Throwable) {
        // The defaults from config/site.php are enough to show the page.
    }

    $fonts = '';

    try {
        $fonts = (string) app(\Illuminate\Foundation\Vite::class)->fonts();
    } catch (\Throwable) {
        // System fonts are used instead.
    }

    $links = [
        ['label' => 'Tour Packages', 'href' => url('/packages')],
        ['label' => 'Destinations', 'href' => url('/destinations')],
        ['label' => 'Contact Us', 'href' => url('/contact')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#16904a">
    <title>@yield('title') | {{ $brand['name'] }}</title>
    @if ($brand['favicon'])
        <link rel="icon" href="{{ $brand['favicon'] }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ asset('favicon-32x32.png') }}" type="image/png" sizes="32x32">
    @endif
    {!! $fonts !!}
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root {
            --brand-50: #ecfdf3; --brand-100: #d5f6e1; --brand-200: #aaeac3; --brand-500: #1fa457;
            --brand-600: #16904a; --brand-700: #13753d; --brand-900: #0f4c2b; --brand-950: #052a16;
            --ink: #0f172a; --muted: #64748b; --line: #e5e7eb;
            --sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            --display: 'Outfit', 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        html, body { margin: 0; }
        body { min-height: 100vh; display: flex; flex-direction: column; font-family: var(--sans); color: var(--ink); background: #fff; -webkit-font-smoothing: antialiased; }
        a { color: inherit; text-decoration: none; }
        .wrap { width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        .header { border-bottom: 1px solid var(--line); background: #fff; }
        .header .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; height: 72px; }
        .logo { display: inline-flex; align-items: center; gap: 10px; }
        .logo img { width: 44px; height: 44px; object-fit: contain; }
        .logo b { display: block; font-family: var(--display); font-size: 18px; letter-spacing: -.01em; line-height: 1; }
        .logo small { display: block; margin-top: 4px; font-size: 10px; font-weight: 500; color: var(--muted); }
        .nav { display: flex; gap: 28px; font-size: 15px; font-weight: 500; }
        .nav a:hover { color: var(--brand-600); }

        .main { flex: 1; position: relative; overflow: hidden; display: flex; align-items: center;
                background: radial-gradient(900px 420px at 50% -10%, var(--brand-50), transparent 70%), #fff; }
        .main::after { content: ''; position: absolute; inset: auto 0 0 0; height: 140px; z-index: 0;
                       background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 140' preserveAspectRatio='none'%3E%3Cpath d='M0 70c200-50 380 10 600-12s420-40 600-6c110 20 190 18 240 6v82H0Z' fill='%23d5f6e1'/%3E%3Cpath d='M0 104c240-30 470 14 720 0s480-26 720 2v34H0Z' fill='%23aaeac3'/%3E%3C/svg%3E") bottom / 100% 100% no-repeat; }
        .card { position: relative; z-index: 1; margin: 0 auto; padding: 56px 0 150px; text-align: center; max-width: 640px; }
        .badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: var(--brand-100); color: var(--brand-700); font-size: 13px; font-weight: 600; }
        .badge svg { width: 16px; height: 16px; }
        .code { margin: 18px 0 0; font-family: var(--display); font-weight: 800; font-size: clamp(96px, 22vw, 168px); line-height: .9; letter-spacing: -.04em;
                background: linear-gradient(180deg, var(--brand-500), var(--brand-900)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { margin: 18px 0 0; font-family: var(--display); font-size: clamp(26px, 5vw, 36px); line-height: 1.15; letter-spacing: -.02em; }
        .message { margin: 12px auto 0; max-width: 480px; font-size: 16px; line-height: 1.65; color: var(--muted); }
        .actions { margin-top: 30px; display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 24px; border-radius: 999px; font-size: 15px; font-weight: 600; transition: background .15s, color .15s, border-color .15s; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--brand-600); color: #fff; box-shadow: 0 6px 18px -6px rgba(22, 144, 74, .55); }
        .btn-primary:hover { background: var(--brand-700); }
        .btn-outline { border: 1px solid var(--line); background: #fff; color: var(--ink); }
        .btn-outline:hover { border-color: var(--brand-200); color: var(--brand-700); }
        .links { margin-top: 28px; display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 22px; font-size: 14px; font-weight: 600; color: var(--brand-700); }
        .links a:hover { text-decoration: underline; text-underline-offset: 4px; }

        .footer { background: var(--brand-950); color: rgba(255, 255, 255, .72); font-size: 13px; }
        .footer .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; padding-top: 18px; padding-bottom: 18px; }
        .footer a:hover { color: #fff; }

        @media (max-width: 720px) {
            .nav { display: none; }
            .header .wrap { height: 64px; }
            .card { padding: 40px 0 120px; }
            .btn { width: 100%; }
            .footer .wrap { justify-content: center; text-align: center; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="wrap">
            <a href="{{ url('/') }}" class="logo" aria-label="{{ $brand['name'] }}">
                <img src="{{ $brand['logo'] }}" alt="" width="44" height="44">
                <span><b>{{ $brand['name'] }}</b><small>{{ $brand['tagline'] }}</small></span>
            </a>
            <nav class="nav" aria-label="Main">
                <a href="{{ url('/') }}">Home</a>
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}">{{ str_replace(['Tour ', ' Us'], '', $link['label']) }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="wrap">
            <div class="card">
                <span class="badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                    @yield('badge', 'Error '.trim($__env->yieldContent('code')))
                </span>
                <p class="code">@yield('code')</p>
                <h1>@yield('heading', trim($__env->yieldContent('title')))</h1>
                <p class="message">@yield('message')</p>

                <div class="actions">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a href="{{ url('/') }}" class="btn btn-primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/></svg>
                            Back to Home
                        </a>
                    @endif
                </div>

                @sectionMissing('hide_links')
                    <nav class="links" aria-label="Helpful links">
                        @foreach ($links as $link)
                            <a href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="wrap">
            <span>&copy; {{ date('Y') }} {{ $brand['name'] }}. All rights reserved.</span>
            <a href="{{ url('/contact') }}">Need help? Contact us</a>
        </div>
    </footer>
</body>
</html>
