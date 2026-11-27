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
    <title>@yield('title', 'Dashboard') — NIS-PCRMS</title>
    @vite(['resources/css/nis-design-system.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body>
<a href="#main-content" class="nis-skip-link">Skip to main content</a>

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->cachedUnreadNotificationsCount() : 0;
    $initials = $user ? collect(explode(' ', $user->name))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') : 'OF';
@endphp

<div class="nis-app-shell">
    <div id="nisSidebarBackdrop" class="nis-sidebar-backdrop" aria-hidden="true"></div>

    <aside id="nisSidebar" class="nis-sidebar" aria-label="Primary Navigation">
        <div class="nis-sidebar-brand">
            <picture class="flex-shrink-0">
                <source srcset="{{ asset('images/nis-logo.webp') }}" type="image/webp">
                <img src="{{ asset('images/nis-logo.png') }}" alt="NIS Logo" class="nis-logo-img nis-logo-sm" width="36" height="36">
            </picture>
            <div class="flex-grow-1 min-w-0">
                <div class="nis-brand-title">NIS-PCRMS</div>
                <div class="nis-brand-subtitle">Document Fraud Unit</div>
            </div>
            <button id="nisSidebarClose" type="button" class="btn btn-sm text-white d-lg-none p-1" aria-label="Close navigation menu">
                <i data-lucide="x" style="width:18px;height:18px;"></i>
            </button>
        </div>

        <nav class="nis-sidebar-nav">
            @can('dashboard.view')
                <div class="nis-nav-group-label">Overview</div>
                <a href="{{ route('dashboard') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            @endcan

            @canany(['passports.view', 'passports.create'])
                <div class="nis-nav-group-label">Passport Records</div>
                @can('passports.view')
                    <a href="{{ route('passports.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('passports.index', 'passports.show', 'passports.acknowledgement') ? 'is-active' : '' }}">
                        <i data-lucide="book-open"></i>
                        <span>Passport Records</span>
                    </a>
                @endcan
                @can('passports.create')
                    <a href="{{ route('passports.create') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('passports.create', 'passports.edit-draft') ? 'is-active' : '' }}">
                        <i data-lucide="file-plus-2"></i>
                        <span>Register Passport</span>
                    </a>
                @endcan
                @can('passports.view')
                    <a href="{{ route('passports.search') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('passports.search') ? 'is-active' : '' }}">
                        <i data-lucide="search"></i>
                        <span>Passport Search</span>
                    </a>
                    <a href="{{ route('qr.scanner') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('qr.*') ? 'is-active' : '' }}">
                        <i data-lucide="qr-code"></i>
                        <span>QR Scanner & Lookup</span>
                    </a>
                @endcan
            @endcanany

            @canany(['storage.view', 'custody.view', 'investigations.view', 'releases.view', 'agencies.view'])
                <div class="nis-nav-group-label">Custody & Operations</div>
                @can('storage.view')
                    <a href="{{ route('storage.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('storage.*') ? 'is-active' : '' }}">
                        <i data-lucide="archive"></i>
                        <span>Storage Management</span>
                    </a>
                @endcan
                @can('custody.view')
                    <a href="{{ route('custody.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('custody.*') ? 'is-active' : '' }}">
                        <i data-lucide="arrow-left-right"></i>
                        <span>Custody and Movement</span>
                    </a>
                @endcan
                @can('investigations.view')
                    <a href="{{ route('investigations.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('investigations.*') ? 'is-active' : '' }}">
                        <i data-lucide="shield-alert"></i>
                        <span>Investigation Management</span>
                    </a>
                @endcan
                @can('releases.view')
                    <a href="{{ route('releases.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('releases.*') ? 'is-active' : '' }}">
                        <i data-lucide="clipboard-check"></i>
                        <span>Release Management</span>
                    </a>
                @endcan
                @can('agencies.view')
                    <a href="{{ route('agencies.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('agencies.*', 'missions.*') ? 'is-active' : '' }}">
                        <i data-lucide="globe-2"></i>
                        <span>Foreign Agencies</span>
                    </a>
                @endcan
            @endcanany

            @canany(['reports.view', 'audit.view', 'users.view', 'settings.manage'])
                <div class="nis-nav-group-label">Governance & Admin</div>
                @can('reports.view')
                    <a href="{{ route('reports.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                        <i data-lucide="bar-chart-3"></i>
                        <span>Reports and Analytics</span>
                    </a>
                @endcan
                @can('audit.view')
                    <a href="{{ route('audit.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">
                        <i data-lucide="history"></i>
                        <span>Audit Trail</span>
                    </a>
                @endcan
                @can('users.view')
                    <a href="{{ route('users.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                        <i data-lucide="users"></i>
                        <span>User Management</span>
                    </a>
                @endcan
                @can('settings.manage')
                    <a href="{{ route('settings.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                        <i data-lucide="settings"></i>
                        <span>System Settings</span>
                    </a>
                @endcan
            @endcanany

            <div class="nis-nav-group-label">My Account</div>
            <a href="{{ route('notifications.index') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}">
                <i data-lucide="bell"></i>
                <span>Notifications</span>
                @if($unreadCount > 0)
                    <span class="badge bg-danger ms-auto rounded-pill">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </a>
            <a href="{{ route('mfa.setup') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('mfa.*') ? 'is-active' : '' }}">
                <i data-lucide="shield-check"></i>
                <span>Google Authenticator</span>
            </a>
            <a href="{{ route('password.change') }}" data-prefetch class="nis-nav-link {{ request()->routeIs('password.change*') ? 'is-active' : '' }}">
                <i data-lucide="key-round"></i>
                <span>Change Password</span>
            </a>
        </nav>

        <div class="nis-sidebar-footer">
            <div class="fw-semibold text-white">Nigeria Immigration Service</div>
            <div>NIS No: {{ $user->service_number }} • {{ $user->primary_role_name }}</div>
        </div>
    </aside>

    <div class="nis-main-wrapper">
        <header class="nis-topbar">
            <div class="nis-topbar-left">
                <button id="nisMenuToggle" type="button" class="nis-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="nisSidebar">
                    <i data-lucide="menu" style="width:20px;height:20px;"></i>
                </button>
                <a href="{{ route('dashboard') }}" class="d-inline-flex d-lg-none align-items-center text-decoration-none flex-shrink-0" aria-label="NIS-PCRMS Home">
                    <picture>
                        <source srcset="{{ asset('images/nis-logo.webp') }}" type="image/webp">
                        <img src="{{ asset('images/nis-logo.png') }}" alt="NIS Logo" class="nis-logo-img nis-logo-xs" width="30" height="30">
                    </picture>
                </a>
                <div class="nis-topbar-page-title">@yield('page_title', 'Dashboard')</div>
            </div>

            @can('passports.view')
                <form action="{{ route('passports.search') }}" method="GET" class="nis-global-search" role="search">
                    <i data-lucide="search" class="nis-search-icon"></i>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search tracking ref, passport no, holder..." aria-label="Global passport search">
                </form>
            @endcan

            <div class="nis-topbar-right">
                <a href="{{ route('notifications.index') }}" class="nis-icon-btn" aria-label="Notifications ({{ $unreadCount }} unread)">
                    <i data-lucide="bell" style="width:18px;height:18px;"></i>
                    @if($unreadCount > 0)
                        <span class="nis-notif-dot">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <div class="dropdown">
                    <button class="nis-officer-trigger dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="nis-officer-avatar">{{ $initials }}</span>
                        <span class="nis-officer-meta">
                            <span class="nis-officer-name d-block">{{ $user->name }}</span>
                            <span class="nis-officer-sub d-block">{{ $user->rank }} • NIS {{ $user->service_number }}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:255px;border-color:var(--nis-border-strong);">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small">{{ $user->name }}</div>
                            <div class="text-muted" style="font-size:12px;">{{ $user->rank }}</div>
                            <div class="nis-mono text-success mt-1" style="font-size:11.5px;">NIS {{ $user->service_number }} • {{ $user->primary_role_name }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 small" href="{{ route('mfa.setup') }}">
                                <i data-lucide="shield-check" style="width:15px;height:15px;"></i>
                                <span>Google Authenticator ({{ $user->mfa_enabled ? 'Active' : 'Setup Required' }})</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 small" href="{{ route('password.change') }}">
                                <i data-lucide="key-round" style="width:15px;height:15px;"></i>
                                <span>Change Password</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item d-flex align-items-center gap-2 py-2 small text-danger">
                                    <i data-lucide="log-out" style="width:15px;height:15px;"></i>
                                    <span>Sign Out Securely</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main id="main-content" class="nis-main-content">
            @if(session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif
            @if(session('status'))
                <x-alert type="info">{{ session('status') }}</x-alert>
            @endif
            @if(session('warning'))
                <x-alert type="warning">{{ session('warning') }}</x-alert>
            @endif
            @if(session('error'))
                <x-alert type="danger">{{ session('error') }}</x-alert>
            @endif
            @if($errors->any())
                <x-alert type="danger" title="Please review the following validation errors:">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @yield('content')
        </main>

        {{-- Native Mobile App Bottom Tab Navigation (Mobile & Tablet < 992px) --}}
        <nav class="nis-mobile-tabbar d-lg-none no-print" aria-label="Mobile App Navigation">
            @can('dashboard.view')
                <a href="{{ route('dashboard') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Home</span>
                </a>
            @endcan

            @can('passports.view')
                <a href="{{ route('passports.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('passports.*') ? 'is-active' : '' }}">
                    <i data-lucide="book-open"></i>
                    <span>Records</span>
                </a>

                <a href="{{ route('qr.scanner') }}" data-prefetch class="nis-tabbar-fab {{ request()->routeIs('qr.*') ? 'is-active' : '' }}" aria-label="Scan QR Code">
                    <span class="nis-tabbar-fab-circle">
                        <i data-lucide="qr-code"></i>
                    </span>
                    <span>Scan QR</span>
                </a>
            @endcan

            @if($user->can('custody.view'))
                <a href="{{ route('custody.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('custody.*') ? 'is-active' : '' }}">
                    <i data-lucide="arrow-left-right"></i>
                    <span>Custody</span>
                </a>
            @elseif($user->can('releases.view'))
                <a href="{{ route('releases.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('releases.*') ? 'is-active' : '' }}">
                    <i data-lucide="clipboard-check"></i>
                    <span>Releases</span>
                </a>
            @elseif($user->can('investigations.view'))
                <a href="{{ route('investigations.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('investigations.*') ? 'is-active' : '' }}">
                    <i data-lucide="shield-alert"></i>
                    <span>Cases</span>
                </a>
            @elseif($user->can('storage.view'))
                <a href="{{ route('storage.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('storage.*') ? 'is-active' : '' }}">
                    <i data-lucide="archive"></i>
                    <span>Vault</span>
                </a>
            @elseif($user->can('reports.view'))
                <a href="{{ route('reports.index') }}" data-prefetch class="nis-tabbar-item {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                    <i data-lucide="bar-chart-3"></i>
                    <span>Reports</span>
                </a>
            @endif

            <button type="button" class="nis-tabbar-item" data-open-sidebar aria-label="Open full application menu">
                <i data-lucide="menu"></i>
                <span>Menu</span>
            </button>
        </nav>
    </div>
</div>
</body>
</html>
