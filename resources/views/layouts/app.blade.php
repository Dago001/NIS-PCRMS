<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — NIS-PCRMS</title>
    @vite(['resources/css/nis-design-system.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body>
<a href="#main-content" class="nis-skip-link">Skip to main content</a>

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
    $initials = $user ? collect(explode(' ', $user->name))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') : 'OF';
@endphp

<div class="nis-app-shell">
    <div id="nisSidebarBackdrop" class="nis-sidebar-backdrop" aria-hidden="true"></div>

    <aside id="nisSidebar" class="nis-sidebar" aria-label="Primary Navigation">
        <div class="nis-sidebar-brand">
            <div class="nis-brand-emblem" aria-hidden="true">NIS</div>
            <div class="flex-grow-1 min-w-0">
                <div class="nis-brand-title">NIS-PCRMS</div>
                <div class="nis-brand-subtitle">Document Fraud Unit</div>
            </div>
            <button id="nisSidebarClose" type="button" class="btn btn-sm text-white d-lg-none p-1" aria-label="Close navigation menu">
                <i data-lucide="x" style="width:18px;height:18px;"></i>
            </button>
        </div>

        <nav class="nis-sidebar-nav">
            <div class="nis-nav-group-label">Overview</div>
            <a href="{{ route('dashboard') }}" class="nis-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                <i data-lucide="layout-dashboard"></i>
                <span>Dashboard</span>
            </a>

            <div class="nis-nav-group-label">Passport Records</div>
            @can('passports.view')
                <a href="{{ route('passports.index') }}" class="nis-nav-link {{ request()->routeIs('passports.index', 'passports.show') ? 'is-active' : '' }}">
                    <i data-lucide="book-open"></i>
                    <span>Passport Records</span>
                </a>
            @endcan
            @can('passports.create')
                <a href="{{ route('passports.create') }}" class="nis-nav-link {{ request()->routeIs('passports.create', 'passports.edit-draft') ? 'is-active' : '' }}">
                    <i data-lucide="file-plus-2"></i>
                    <span>Register Passport</span>
                </a>
            @endcan
            @can('passports.view')
                <a href="{{ route('passports.search') }}" class="nis-nav-link {{ request()->routeIs('passports.search') ? 'is-active' : '' }}">
                    <i data-lucide="search"></i>
                    <span>Passport Search</span>
                </a>
                <a href="{{ route('qr.scanner') }}" class="nis-nav-link {{ request()->routeIs('qr.*') ? 'is-active' : '' }}">
                    <i data-lucide="qr-code"></i>
                    <span>QR Scanner & Lookup</span>
                </a>
            @endcan

            <div class="nis-nav-group-label">Custody & Operations</div>
            @can('storage.view')
                <a href="{{ route('storage.index') }}" class="nis-nav-link {{ request()->routeIs('storage.*') ? 'is-active' : '' }}">
                    <i data-lucide="archive"></i>
                    <span>Storage Management</span>
                </a>
            @endcan
            @can('custody.view')
                <a href="{{ route('custody.index') }}" class="nis-nav-link {{ request()->routeIs('custody.*') ? 'is-active' : '' }}">
                    <i data-lucide="arrow-left-right"></i>
                    <span>Custody and Movement</span>
                </a>
            @endcan
            @can('investigations.view')
                <a href="{{ route('investigations.index') }}" class="nis-nav-link {{ request()->routeIs('investigations.*') ? 'is-active' : '' }}">
                    <i data-lucide="shield-alert"></i>
                    <span>Investigation Management</span>
                </a>
            @endcan
            @can('releases.view')
                <a href="{{ route('releases.index') }}" class="nis-nav-link {{ request()->routeIs('releases.*') ? 'is-active' : '' }}">
                    <i data-lucide="clipboard-check"></i>
                    <span>Release Management</span>
                </a>
            @endcan
            @can('agencies.view')
                <a href="{{ route('agencies.index') }}" class="nis-nav-link {{ request()->routeIs('agencies.*') ? 'is-active' : '' }}">
                    <i data-lucide="globe-2"></i>
                    <span>Foreign Agencies</span>
                </a>
            @endcan

            <div class="nis-nav-group-label">Governance & Admin</div>
            @can('reports.view')
                <a href="{{ route('reports.index') }}" class="nis-nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                    <i data-lucide="bar-chart-3"></i>
                    <span>Reports and Analytics</span>
                </a>
            @endcan
            @can('audit.view')
                <a href="{{ route('audit.index') }}" class="nis-nav-link {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">
                    <i data-lucide="history"></i>
                    <span>Audit Trail</span>
                </a>
            @endcan
            @can('users.view')
                <a href="{{ route('users.index') }}" class="nis-nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                    <i data-lucide="users"></i>
                    <span>User Management</span>
                </a>
            @endcan
            @can('settings.manage')
                <a href="{{ route('settings.index') }}" class="nis-nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                    <i data-lucide="settings"></i>
                    <span>System Settings</span>
                </a>
            @endcan
        </nav>

        <div class="nis-sidebar-footer">
            <div class="fw-semibold text-white">Nigeria Immigration Service</div>
            <div>Document Fraud Unit • Official RMS</div>
        </div>
    </aside>

    <div class="nis-main-wrapper">
        <header class="nis-topbar">
            <div class="nis-topbar-left">
                <button id="nisMenuToggle" type="button" class="nis-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="nisSidebar">
                    <i data-lucide="menu" style="width:20px;height:20px;"></i>
                </button>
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
                            <span class="nis-officer-sub d-block">{{ $user->rank }} • {{ $user->service_number }}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:250px;border-color:var(--nis-border-strong);">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small">{{ $user->name }}</div>
                            <div class="text-muted" style="font-size:12px;">{{ $user->rank }}</div>
                            <div class="nis-mono text-success mt-1" style="font-size:11.5px;">{{ $user->service_number }} • {{ $user->primary_role_name }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 small" href="{{ route('mfa.setup') }}">
                                <i data-lucide="shield-check" style="width:15px;height:15px;"></i>
                                <span>MFA Security ({{ $user->mfa_enabled ? 'Enabled' : 'Not Enrolled' }})</span>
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
    </div>
</div>
</body>
</html>
