<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#16904a">

        @if ($branding['favicon'])
            <link rel="icon" href="{{ $branding['favicon'] }}">
            <link rel="apple-touch-icon" href="{{ $branding['favicon'] }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="48x48">
            <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        {{-- Title, description, canonical, sharing tags and structured data from App\Http\SeoTags. --}}
        <title data-inertia="">{{ app(\App\Http\SeoTags::class)->fullTitle() }}</title>
        @foreach ($page['props']['head'] ?? [] as $tag)
            @unless (str_starts_with($tag, '<title'))
                {!! $tag !!}
            @endunless
        @endforeach
        @if ($branding['meta_keywords'])
            <meta name="keywords" content="{{ $branding['meta_keywords'] }}">
        @endif

        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        <x-inertia::head />
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />

        {{-- Custom JavaScript from Admin → General Settings; left out of the admin panel so a broken script can always be fixed there. --}}
        @unless (str_starts_with($page['component'], 'Admin/'))
            {!! \App\Models\Setting::customJavaScriptHtml($branding['custom_js']) !!}
        @endunless
    </body>
</html>
