<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#207027">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="NIS-PCRMS">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <title>@yield('title', 'Sign In') — NIS-PCRMS</title>
    @vite(['resources/css/nis-design-system.css', 'resources/js/app.js'])
</head>
<body class="nis-auth-body">
<div class="nis-auth-shell">
    {{-- Animated 5-image showcase panel (left column on desktop, native hero banner on mobile app view) --}}
    <div class="nis-auth-media-col">
        <x-auth-showcase :badge="$showcaseBadge ?? 'Nigeria Immigration Service • DFU'" />
    </div>

    {{-- Form Column (right column on desktop, rounded native app bottom-sheet on mobile) --}}
    <div class="nis-auth-form-col">
        <div class="nis-auth-box">
            <div class="d-flex align-items-center gap-3 pb-3 mb-3" style="border-bottom: 1px solid var(--nis-border);">
                <picture class="flex-shrink-0">
                    <source srcset="{{ asset('images/nis-logo.webp') }}" type="image/webp">
                    <img src="{{ asset('images/nis-logo.png') }}" alt="Nigeria Immigration Service Logo" class="nis-logo-img nis-logo-md" width="44" height="44">
                </picture>
                <div class="min-w-0">
                    <div class="fw-bold" style="font-size:15px;color:var(--nis-charcoal);line-height:1.2;">Nigeria Immigration Service</div>
                    <div style="font-size:12px;color:var(--nis-green-dark);font-weight:600;">Document Fraud Unit — NIS-PCRMS</div>
                </div>
            </div>

            @if(session('status'))
                <x-alert type="info">{{ session('status') }}</x-alert>
            @endif
            @if(session('warning'))
                <x-alert type="warning">{{ session('warning') }}</x-alert>
            @endif
            @if(session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif

            @yield('content')
        </div>

        <footer class="nis-auth-footer">
            Internal Government Records Management Application. Authorised Nigeria Immigration Service personnel only. All access and transactions are monitored and logged.
        </footer>
    </div>
</div>
</body>
</html>
