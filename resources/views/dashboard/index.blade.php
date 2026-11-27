@extends('layouts.app')

@section('title', 'Management Dashboard')
@section('page_title', 'Management Dashboard')

@push('scripts')
    @vite(['resources/js/dashboard-charts.js'])
@endpush

@section('content')
    @php $kpis = $data['kpis']; @endphp

    <x-page-header title="Dashboard">
        <x-slot:actions>
            @can('passports.create')
                <a href="{{ route('passports.create') }}" class="btn-nis-primary">
                    <i data-lucide="file-plus-2" style="width:16px;height:16px;"></i>
                    <span>Register Passport</span>
                </a>
            @endcan
            @can('passports.view')
                <a href="{{ route('qr.scanner') }}" class="btn-nis-secondary">
                    <i data-lucide="qr-code" style="width:16px;height:16px;"></i>
                    <span>Scan QR</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="nis-kpi-grid">
        <x-stat-tile label="Total Registered" :value="$kpis['total_registered']" tone="primary" />
        <x-stat-tile label="In NIS Custody" :value="$kpis['total_in_custody']" tone="primary" />
        <x-stat-tile label="Newly Received (7d)" :value="$kpis['newly_received']" />
        <x-stat-tile label="Drafts" :value="$kpis['awaiting_registration']" tone="warning" />
        <x-stat-tile label="In Storage" :value="$kpis['in_storage']" />
        <x-stat-tile label="Under Investigation" :value="$kpis['under_investigation']" />
        <x-stat-tile label="Temporarily Issued" :value="$kpis['temporarily_issued']" tone="warning" />
        <x-stat-tile label="Pending Release" :value="$kpis['awaiting_release_approval']" tone="warning" />
        <x-stat-tile label="Approved for Collection" :value="$kpis['approved_for_release']" />
        <x-stat-tile label="Released" :value="$kpis['released']" />
        <x-stat-tile label="Transferred" :value="$kpis['transferred']" />
        <x-stat-tile label="Legal / Inv. Hold" :value="$kpis['under_legal_hold']" tone="danger" />
    </div>

    <script id="nisDashboardChartsData" type="application/json">@json($data['charts'])</script>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-5">
            <x-panel title="Monthly Registrations & Releases">
                <div style="height:240px;position:relative;">
                    <canvas id="monthlyTrendsChart"></canvas>
                </div>
            </x-panel>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <x-panel title="Recoveries by Country">
                <div style="height:240px;position:relative;">
                    <canvas id="recoveryCountryChart"></canvas>
                </div>
            </x-panel>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <x-panel title="Holders by Nationality">
                <div style="height:240px;position:relative;">
                    <canvas id="nationalityDistChart"></canvas>
                </div>
            </x-panel>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <x-panel title="Pending Approvals" :noPadding="true">
                <x-slot:headerActions>
                    <a href="{{ route('releases.index') }}" class="btn-nis-secondary btn-nis-sm">Releases</a>
                    <a href="{{ route('custody.index') }}" class="btn-nis-secondary btn-nis-sm">Custody</a>
                </x-slot:headerActions>

                @if($data['pending_release_approvals']->isEmpty() && $data['pending_transfer_approvals']->isEmpty())
                    <x-empty-state title="No pending approvals." />
                @else
                    <div class="nis-table-wrap">
                        <table class="nis-table">
                            <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Passport</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($data['pending_release_approvals'] as $rel)
                                <tr>
                                    <td class="nis-mono fw-semibold">{{ $rel->request_ref }}</td>
                                    <td>
                                        <div class="nis-mono">{{ $rel->passport->tracking_number }}</div>
                                        <div class="small text-muted">{{ $rel->claimant_full_name }}</div>
                                    </td>
                                    <td>Passport Release</td>
                                    <td><x-status-badge variant="warning">Pending Approval</x-status-badge></td>
                                    <td><a href="{{ route('releases.show', $rel) }}" class="btn-nis-secondary btn-nis-sm">Review</a></td>
                                </tr>
                            @endforeach
                            @foreach($data['pending_transfer_approvals'] as $trf)
                                <tr>
                                    <td class="nis-mono fw-semibold">{{ $trf->request_ref }}</td>
                                    <td>
                                        <div class="nis-mono">{{ $trf->passport->tracking_number }}</div>
                                        <div class="small text-muted">To: {{ $trf->toOfficer?->name ?? $trf->external_recipient_name ?? 'External' }}</div>
                                    </td>
                                    <td>{{ ucwords(str_replace('_', ' ', $trf->transfer_type)) }}</td>
                                    <td><x-status-badge variant="info">{{ ucwords(str_replace('_', ' ', $trf->status)) }}</x-status-badge></td>
                                    <td><a href="{{ route('custody.index') }}" class="btn-nis-secondary btn-nis-sm">Open</a></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <div class="col-12 col-lg-6">
            <x-panel title="Overdue Returns" :noPadding="true">
                @if($data['overdue_returns']->isEmpty())
                    <x-empty-state title="No overdue returns." />
                @else
                    <div class="nis-table-wrap">
                        <table class="nis-table">
                            <thead>
                            <tr>
                                <th>Tracking Ref</th>
                                <th>Custodian</th>
                                <th>Due Date</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($data['overdue_returns'] as $ov)
                                <tr>
                                    <td>
                                        <div class="nis-mono fw-semibold">{{ $ov->passport->tracking_number }}</div>
                                        <div class="small text-muted">{{ $ov->passport->holder?->full_name }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $ov->custodian?->name }}</div>
                                        <div class="small text-muted nis-mono">{{ $ov->custodian?->service_number }}</div>
                                    </td>
                                    <td>
                                        <x-status-badge variant="danger">Overdue {{ $ov->expected_return_at->diffForHumans() }}</x-status-badge>
                                    </td>
                                    <td>
                                        <a href="{{ route('passports.show', $ov->passport) }}" class="btn-nis-secondary btn-nis-sm">Inspect</a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <x-panel title="Vault Occupancy" :noPadding="true">
                <x-slot:headerActions>
                    @can('storage.view')
                        <a href="{{ route('storage.index') }}" class="btn-nis-secondary btn-nis-sm">Manage Vault</a>
                    @endcan
                </x-slot:headerActions>
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Room</th>
                            <th>Occupied</th>
                            <th>Capacity</th>
                            <th>Utilisation</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($data['storage_inventory'] as $room)
                            <tr>
                                <td>
                                    <div class="fw-semibold nis-mono">{{ $room['code'] }}</div>
                                    <div class="small text-muted">{{ $room['name'] }}</div>
                                </td>
                                <td class="fw-semibold">{{ number_format($room['occupied']) }}</td>
                                <td>{{ number_format($room['capacity']) }}</td>
                                <td style="min-width:110px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:6px;">
                                            <div class="progress-bar" style="width:{{ min(100, $room['utilization']) }}%;background:var(--nis-green);"></div>
                                        </div>
                                        <span class="small nis-mono">{{ $room['utilization'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        <div class="col-12 col-lg-7">
            <x-panel title="Recent Activity" :noPadding="true">
                <x-slot:headerActions>
                    @can('audit.view')
                        <a href="{{ route('audit.index') }}" class="btn-nis-secondary btn-nis-sm">Full Audit Trail</a>
                    @endcan
                </x-slot:headerActions>
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Time</th>
                            <th>Officer</th>
                            <th>Category</th>
                            <th>Event Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($data['recent_activities'] as $act)
                            <tr>
                                <td class="nis-mono small text-nowrap">{{ $act->occurred_at?->format('d M H:i') }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $act->actor_name }}</div>
                                    <div class="text-muted nis-mono" style="font-size:11px;">{{ $act->actor_service_number ?? 'SYSTEM' }}</div>
                                </td>
                                <td><x-status-badge variant="neutral">{{ strtoupper($act->category) }}</x-status-badge></td>
                                <td class="small">{{ $act->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No audit events recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>
@endsection
