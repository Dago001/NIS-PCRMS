@extends('layouts.app')

@section('title', 'Immutable Audit Trail')
@section('page_title', 'Immutable Audit Trail')

@section('content')
    <x-page-header
        title="Cryptographically Hash-Chained Audit Ledger"
        subtitle="Append-only operational ledger protected by SHA-256 hash chaining and database triggers. Historical events cannot be silently modified or deleted."
    >
        <x-slot:actions>
            @can('audit.verify')
                <form method="POST" action="{{ route('audit.verify') }}">
                    @csrf
                    <button type="submit" class="btn-nis-primary">
                        <i data-lucide="shield-check" style="width:15px;height:15px;"></i>
                        <span>Verify SHA-256 Hash Chain</span>
                    </button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if($chainResult)
        <x-alert :type="$chainResult['valid'] ? 'success' : 'danger'" :title="$chainResult['valid'] ? 'Audit Chain Integrity Verified' : 'Audit Integrity Alert'">
            Checked {{ $chainResult['checked'] }} sequential entries.
            @if(!$chainResult['valid'])
                Broken at sequence #{{ $chainResult['broken_sequence'] }}: {{ $chainResult['reason'] }}
            @endif
        </x-alert>
    @endif

    <ul class="nav nis-tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-audit-ledger" type="button">Audit Ledger ({{ $logs->total() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-login-history" type="button">Authentication & Failed Login Monitor</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-doc-access" type="button">Document Access Logs</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-audit-ledger">
            <x-panel title="Filter Audit Records" icon="filter">
                <form method="GET" action="{{ route('audit.index') }}" class="row g-2">
                    <div class="col-6 col-md-2">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ strtoupper($cat) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2"><label class="form-label">Officer / Service No.</label><input type="text" name="actor" value="{{ request('actor') }}" class="form-control"></div>
                    <div class="col-6 col-md-2"><label class="form-label">From Date</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control"></div>
                    <div class="col-6 col-md-2"><label class="form-label">To Date</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control"></div>
                    <div class="col-12 col-md-2"><label class="form-label">Keyword</label><input type="text" name="q" value="{{ request('q') }}" class="form-control"></div>
                    <div class="col-12 col-md-2 d-flex align-items-end gap-1">
                        <button type="submit" class="btn-nis-primary w-100">Filter</button>
                    </div>
                </form>
            </x-panel>

            <x-panel title="Immutable Audit Entries" icon="history" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Seq #</th>
                            <th>Timestamp</th>
                            <th>Officer & Role</th>
                            <th>Category / Action</th>
                            <th>Event Description</th>
                            <th>IP & SHA-256 Digest</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td class="nis-mono fw-semibold">#{{ $log->sequence_number }}</td>
                                <td class="nis-mono small text-nowrap">{{ $log->occurred_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $log->actor_name }}</div>
                                    <div class="text-muted nis-mono" style="font-size:11px;">{{ $log->actor_service_number ?? 'SYSTEM' }} ({{ $log->actor_role ?? 'System' }})</div>
                                </td>
                                <td class="small">
                                    <x-status-badge variant="neutral">{{ strtoupper($log->category) }}</x-status-badge>
                                    <div class="nis-mono text-muted mt-1" style="font-size:11px;">{{ $log->action }}</div>
                                </td>
                                <td class="small">{{ $log->description }}</td>
                                <td class="nis-mono small text-muted">
                                    <div>{{ $log->ip_address }}</div>
                                    <div title="{{ $log->record_hash }}">{{ substr($log->record_hash, 0, 14) }}…</div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($logs->hasPages())
                    <div class="p-3 border-top">{{ $logs->links('pagination::bootstrap-5') }}</div>
                @endif
            </x-panel>
        </div>

        <div class="tab-pane fade" id="tab-login-history">
            <x-panel title="Recent Authentication & Failed Login Events" icon="lock" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Timestamp</th><th>Identifier Attempted</th><th>Officer</th><th>Status</th><th>IP Address</th><th>Details</th></tr></thead>
                        <tbody>
                        @forelse($loginHistories as $lh)
                            <tr>
                                <td class="nis-mono small">{{ $lh->occurred_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="nis-mono small">{{ $lh->identifier_attempted }}</td>
                                <td class="small">{{ $lh->user?->display_identity ?? 'Unknown' }}</td>
                                <td><x-status-badge :variant="$lh->status === 'success' ? 'success' : ($lh->status === 'logout' ? 'neutral' : 'danger')">{{ strtoupper($lh->status) }}</x-status-badge></td>
                                <td class="nis-mono small">{{ $lh->ip_address }}</td>
                                <td class="small text-muted">{{ $lh->failure_reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No login events recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        <div class="tab-pane fade" id="tab-doc-access">
            <x-panel title="Private Vault Document Access Log" icon="file-lock-2" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Timestamp</th><th>Officer</th><th>Action</th><th>Document Type & ID</th><th>Passport</th><th>IP</th></tr></thead>
                        <tbody>
                        @forelse($docAccessLogs as $dl)
                            <tr>
                                <td class="nis-mono small">{{ $dl->accessed_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="small">{{ $dl->user?->display_identity }}</td>
                                <td><x-status-badge variant="info">{{ strtoupper($dl->action) }}</x-status-badge></td>
                                <td class="nis-mono small">{{ $dl->document_type }} #{{ $dl->document_id }}</td>
                                <td class="nis-mono small">{{ $dl->passport?->tracking_number ?? '—' }}</td>
                                <td class="nis-mono small">{{ $dl->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No document access logs yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>
@endsection
