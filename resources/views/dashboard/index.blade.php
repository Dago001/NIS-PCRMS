@extends('layouts.app')

@section('title', 'Management Dashboard')
@section('page_title', 'Management Dashboard')

@push('scripts')
    @vite(['resources/js/dashboard-charts.js'])
@endpush

@section('content')
    @php $kpis = $data['kpis']; @endphp

    <x-page-header
        title="DFU Operations Overview"
        subtitle="Real-time passport inventory, physical vault status, active investigations, and release governance from live database records."
    >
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

    {{-- All 11+ Required Live Database KPIs --}}
    <div class="nis-kpi-grid">
        <x-stat-tile label="Total Passports Registered" :value="$kpis['total_registered']" sub="Finalised inventory" tone="primary" />
        <x-stat-tile label="Total in NIS Custody" :value="$kpis['total_in_custody']" sub="Active DFU holdings" tone="primary" />
        <x-stat-tile label="Newly Received (7d)" :value="$kpis['newly_received']" sub="Recent intake" />
        <x-stat-tile label="Awaiting Registration" :value="$kpis['awaiting_registration']" sub="Saved drafts" tone="warning" />
        <x-stat-tile label="In Physical Storage" :value="$kpis['in_storage']" sub="Assigned vault slots" />
        <x-stat-tile label="Under Investigation" :value="$kpis['under_investigation']" sub="Active forensic cases" />
        <x-stat-tile label="Temporarily Issued" :value="$kpis['temporarily_issued']" sub="Checked out to officers" tone="warning" />
        <x-stat-tile label="Awaiting Release Approval" :value="$kpis['awaiting_release_approval']" sub="Command queue" tone="warning" />
        <x-stat-tile label="Approved for Collection" :value="$kpis['approved_for_release']" sub="Ready for handover" />
        <x-stat-tile label="Released" :value="$kpis['released']" sub="Official receipts issued" />
        <x-stat-tile label="Transferred" :value="$kpis['transferred']" sub="External formations/missions" />
        <x-stat-tile label="Under Legal / Inv. Hold" :value="$kpis['under_legal_hold']" sub="Release locked" tone="danger" />
    </div>

    {{-- Live Analytics Charts (Chart.js) --}}
    <script id="nisDashboardChartsData" type="application/json">@json($data['charts'])</script>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-5">
            <x-panel title="Monthly Registration & Release Trends" icon="trending-up">
                <div style="height:240px;position:relative;">
                    <canvas id="monthlyTrendsChart"></canvas>
                </div>
            </x-panel>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <x-panel title="Recovery Trends by Country" icon="globe">
                <div style="height:240px;position:relative;">
                    <canvas id="recoveryCountryChart"></canvas>
                </div>
            </x-panel>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <x-panel title="Distribution by Nationality" icon="pie-chart">
                <div style="height:240px;position:relative;">
                    <canvas id="nationalityDistChart"></canvas>
                </div>
            </x-panel>
        </div>
    </div>

    {{-- Operational Queues: Pending Approvals & Overdue Returns --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <x-panel title="Pending Release & Transfer Approvals" icon="clipboard-check" :noPadding="true">
                <x-slot:headerActions>
                    <a href="{{ route('releases.index') }}" class="btn-nis-secondary btn-nis-sm">Releases</a>
                    <a href="{{ route('custody.index') }}" class="btn-nis-secondary btn-nis-sm">Custody</a>
                </x-slot:headerActions>

                @if($data['pending_release_approvals']->isEmpty() && $data['pending_transfer_approvals']->isEmpty())
                    <x-empty-state icon="check-circle" title="No Pending Approvals" message="All release and custody transfer requests are currently up to date." />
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
            <x-panel title="Overdue Temporary Returns" icon="clock-alert" :noPadding="true">
                @if($data['overdue_returns']->isEmpty())
                    <x-empty-state icon="check-circle" title="No Overdue Returns" message="All temporarily issued passports are within their authorised return windows." />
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

    {{-- Storage Vault Occupancy & Recent Immutable Audit Activity --}}
    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <x-panel title="Physical Vault Storage Inventory" icon="archive" :noPadding="true">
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
            <x-panel title="Recent Operational & Audit Activity" icon="history" :noPadding="true">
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
