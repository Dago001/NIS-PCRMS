@extends('layouts.app')

@section('title', 'Custody and Movement')
@section('page_title', 'Custody and Movement Management')

@section('content')
    <x-page-header
        title="Custody & Movement Control"
        subtitle="Controlled physical handovers, temporary issuances, external transfers, and mandatory recipient acknowledgements."
    />

    {{-- Pending Handover Acknowledgements --}}
    @if($pendingAcknowledgements->isNotEmpty())
        <x-panel title="Pending Custody Acknowledgements ({{ $pendingAcknowledgements->count() }})" icon="clock" :noPadding="true">
            <div class="nis-table-wrap">
                <table class="nis-table">
                    <thead>
                    <tr>
                        <th>Request Ref</th>
                        <th>Passport</th>
                        <th>Transfer Type</th>
                        <th>Sender → Receiving Officer</th>
                        <th>Reason</th>
                        <th class="text-end">Handover Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($pendingAcknowledgements as $req)
                        <tr>
                            <td class="nis-mono fw-semibold">{{ $req->request_ref }}</td>
                            <td>
                                <a href="{{ route('passports.show', $req->passport) }}" class="nis-mono fw-bold text-decoration-none">{{ $req->passport->tracking_number }}</a>
                                <div class="small text-muted">{{ $req->passport->holder?->full_name }}</div>
                            </td>
                            <td class="small">{{ ucwords(str_replace('_', ' ', $req->transfer_type)) }}</td>
                            <td class="small">
                                <div>From: {{ $req->fromOfficer?->display_identity }}</div>
                                <div class="fw-semibold text-success">To: {{ $req->toOfficer?->display_identity }}</div>
                            </td>
                            <td class="small">{{ $req->reason }}</td>
                            <td class="text-end">
                                @if(auth()->id() === $req->to_officer_id || auth()->user()->hasAnyRole(['System Administrator', 'Super Admin']))
                                    <form method="POST" action="{{ route('custody.acknowledge', $req) }}" class="d-inline-flex gap-1 align-items-center">
                                        @csrf
                                        <input type="text" name="acknowledgement_notes" class="form-control form-control-sm" style="width:160px;" placeholder="Receipt note...">
                                        <button type="submit" class="btn-nis-primary btn-nis-sm">Acknowledge Receipt</button>
                                    </form>
                                @else
                                    <x-status-badge variant="warning">Awaiting {{ $req->toOfficer?->service_number }}</x-status-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif

    {{-- Pending External Transfer Supervisor Approvals --}}
    @if($pendingApprovals->isNotEmpty())
        <x-panel title="Pending External Transfer Approvals ({{ $pendingApprovals->count() }})" icon="shield-check" :noPadding="true">
            <div class="nis-table-wrap">
                <table class="nis-table">
                    <thead>
                    <tr>
                        <th>Request Ref</th>
                        <th>Passport</th>
                        <th>Destination</th>
                        <th>Requested By & Reason</th>
                        <th class="text-end">Supervisor Decision</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($pendingApprovals as $req)
                        <tr>
                            <td class="nis-mono fw-semibold">{{ $req->request_ref }}</td>
                            <td class="nis-mono fw-bold">{{ $req->passport->tracking_number }}</td>
                            <td class="small">
                                {{ ucwords(str_replace('_', ' ', $req->transfer_type)) }}<br>
                                <span class="text-muted">{{ $req->toFormation?->name ?? $req->toForeignAgency?->name ?? $req->toDiplomaticMission?->name ?? $req->external_recipient_name }}</span>
                            </td>
                            <td class="small">{{ $req->requester?->display_identity }}<br><span class="text-muted">{{ $req->reason }}</span></td>
                            <td class="text-end">
                                @can('custody.approve_external')
                                    @if($req->requested_by !== auth()->id())
                                        <form method="POST" action="{{ route('custody.decide', $req) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input type="text" name="remarks" class="form-control form-control-sm" style="width:140px;" placeholder="Remarks">
                                            <button type="submit" name="decision" value="approved" class="btn-nis-primary btn-nis-sm">Approve</button>
                                            <button type="submit" name="decision" value="rejected" class="btn-nis-danger btn-nis-sm">Reject</button>
                                        </form>
                                    @else
                                        <x-status-badge variant="neutral">Separation of Duties — Other Approver Required</x-status-badge>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif

    {{-- Initiate New Movement --}}
    @can('custody.initiate')
        <x-panel title="Initiate Custody Retrieval, Issuance, or Transfer" icon="send">
            <form method="POST" action="{{ route('custody.initiate') }}" class="row g-3" data-prevent-double-submit>
                @csrf
                <div class="col-12 col-md-4">
                    <label class="form-label">Select Passport <span class="text-danger">*</span></label>
                    <select name="passport_id" class="form-select" required>
                        <option value="">Choose Passport...</option>
                        @foreach($eligiblePassports as $p)
                            <option value="{{ $p->id }}">{{ $p->tracking_number }} — {{ $p->holder?->full_name }} ({{ $p->operational_status->label() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Transaction Type <span class="text-danger">*</span></label>
                    <select name="transfer_type" class="form-select" data-transfer-type-select required>
                        <option value="retrieval">Retrieval from Storage</option>
                        <option value="temporary_issuance">Temporary Issuance</option>
                        <option value="officer_transfer">Transfer Between Officers</option>
                        <option value="unit_transfer">Transfer Between Units</option>
                        <option value="formation_transfer">Transfer to NIS Formation</option>
                        <option value="foreign_authority_transfer">Transfer to Foreign Authority</option>
                        <option value="diplomatic_mission_transfer">Transfer to Diplomatic Mission</option>
                    </select>
                </div>
                <div class="col-12 col-md-4" data-internal-only>
                    <label class="form-label">Receiving Officer <span class="text-danger">*</span></label>
                    <select name="to_officer_id" class="form-select">
                        <option value="">Select Receiving Officer...</option>
                        @foreach($officers as $off)
                            <option value="{{ $off->id }}">{{ $off->display_identity }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4" data-internal-only>
                    <label class="form-label">Expected Return Date/Time</label>
                    <input type="datetime-local" name="expected_return_at" class="form-control">
                </div>
                <div class="col-12 col-md-4" data-external-only style="display:none;">
                    <label class="form-label">External Recipient / Liaison</label>
                    <input type="text" name="external_recipient_name" class="form-control">
                </div>
                <div class="col-12 col-md-4" data-external-only style="display:none;">
                    <label class="form-label">Destination Formation</label>
                    <select name="to_formation_id" class="form-select">
                        <option value="">None</option>
                        @foreach($formations as $fm)<option value="{{ $fm->id }}">{{ $fm->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Operational Reason <span class="text-danger">*</span></label>
                    <input type="text" name="reason" class="form-control" required placeholder="State investigative, forensic, or operational justification...">
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn-nis-primary w-100">Submit</button>
                </div>
            </form>
        </x-panel>
    @endcan

    {{-- Full Movement Ledger --}}
    <x-panel title="Chain-of-Custody Transaction Ledger" icon="list-checks" :noPadding="true">
        <div class="nis-table-wrap">
            <table class="nis-table">
                <thead>
                <tr>
                    <th>Txn Ref & Timestamp</th>
                    <th>Passport</th>
                    <th>Movement Type</th>
                    <th>Initiator → Recipient</th>
                    <th>Storage Movement</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($transactions as $txn)
                    <tr>
                        <td class="small">
                            <div class="nis-mono fw-semibold">{{ $txn->transaction_ref }}</div>
                            <div class="text-muted">{{ $txn->transaction_at?->format('d M Y H:i') }}</div>
                        </td>
                        <td><a href="{{ route('passports.show', $txn->passport) }}" class="nis-mono fw-bold text-decoration-none">{{ $txn->passport->tracking_number }}</a></td>
                        <td class="small fw-semibold">{{ $txn->transaction_type->label() }}</td>
                        <td class="small">
                            <div>By: {{ $txn->initiatingOfficer?->service_number }}</div>
                            <div>To: {{ $txn->receivingOfficer?->service_number ?? $txn->external_recipient ?? '—' }}</div>
                        </td>
                        <td class="small nis-mono">
                            {{ $txn->previousLocation?->location_code ?? '—' }} → {{ $txn->newLocation?->location_code ?? 'Custody/Out' }}
                        </td>
                        <td class="small">{{ $txn->reason }}</td>
                        <td><x-status-badge :variant="$txn->status === 'completed' ? 'success' : 'warning'">{{ strtoupper(str_replace('_', ' ', $txn->status)) }}</x-status-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No custody transactions recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="p-3 border-top">{{ $transactions->links('pagination::bootstrap-5') }}</div>
        @endif
    </x-panel>
@endsection
