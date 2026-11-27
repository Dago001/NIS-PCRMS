<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — NIS-PCRMS</title>
    @vite(['resources/css/nis-design-system.css', 'resources/js/app.js'])
</head>
<body>
<div class="nis-auth-page">
    <div class="nis-auth-box">
        <div class="d-flex align-items-center gap-3 pb-3 mb-3" style="border-bottom: 1px solid var(--nis-border);">
            <div class="nis-brand-emblem" style="width:42px;height:42px;font-size:15px;">NIS</div>
            <div>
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
    <footer class="mt-3 text-center small" style="color:var(--nis-text-muted);max-width:440px;">
        Internal Government Records Management Application. Authorised Nigeria Immigration Service personnel only. All access and transactions are monitored and logged.
    </footer>
</div>
</body>
</html>
