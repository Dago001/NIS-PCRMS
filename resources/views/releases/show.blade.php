@extends('layouts.app')

@section('title', $release->request_ref.' — Controlled Release')
@section('page_title', 'Release Workflow: '.$release->request_ref)

@section('content')
    <x-page-header
        :title="$release->request_ref.' — '.$release->passport->tracking_number"
        :subtitle="'Claimant: '.$release->claimant_full_name.' • Status: '.strtoupper(str_replace('_', ' ', $release->status))"
    >
        <x-slot:actions>
            <a href="{{ route('releases.index') }}" class="btn-nis-secondary">All Releases</a>
            <a href="{{ route('passports.show', $release->passport) }}" class="btn-nis-secondary">Passport Dossier</a>
            @if($release->receipt)
                <a href="{{ route('releases.receipt', $release->receipt) }}" class="btn-nis-primary">View Official Receipt</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Controlled Release Progress Stepper --}}
    <div class="nis-stepper">
        <div class="nis-step is-done">1. Release Request Logged</div>
        <div class="nis-step {{ $release->identity_verified ? 'is-done' : ($release->status === 'pending_verification' ? 'is-current' : '') }}">2. Claimant ID Verified</div>
        <div class="nis-step {{ $release->entitlement_verified ? 'is-done' : '' }}">3. Entitlement Verified</div>
        <div class="nis-step {{ $release->hold_check_passed ? 'is-done' : '' }}">4. Legal/Inv. Hold Check</div>
        <div class="nis-step {{ $release->approved_at ? 'is-done' : ($release->status === 'pending_approval' ? 'is-current' : '') }}">5. Supervisor Approval ({{ $release->approval_levels_completed }}/{{ $release->approval_levels_required }})</div>
        <div class="nis-step {{ $release->status === 'completed' ? 'is-done' : ($release->status === 'approved' ? 'is-current' : '') }}">6. Handover, Receipt & RELEASED</div>
    </div>

    @if($release->passport->hasAnyActiveHold())
        <x-alert type="danger" title="RELEASE LOCKED — ACTIVE HOLD DETECTED">
            This passport currently carries an active legal or investigative hold and cannot proceed through approval or release handover.
        </x-alert>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-panel title="Claimant & Passport Summary" icon="user-check">
                <div class="nis-dl-grid">
                    <div class="nis-dl-item"><div class="nis-dl-label">Passport Tracking Ref</div><div class="nis-dl-value nis-mono fw-bold">{{ $release->passport->tracking_number }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Passport Holder</div><div class="nis-dl-value">{{ $release->passport->holder->full_name }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Claimant Full Name</div><div class="nis-dl-value fw-semibold">{{ $release->claimant_full_name }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Relationship</div><div class="nis-dl-value">{{ ucwords(str_replace('_', ' ', $release->claimant_relationship)) }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Identification Presented</div><div class="nis-dl-value">{{ $release->claimant_id_type }} ({{ $release->claimant_id_number_masked }})</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Requested By</div><div class="nis-dl-value">{{ $release->requester?->display_identity }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Current Physical Storage</div><div class="nis-dl-value nis-mono">{{ $release->passport->currentStorageLocation?->location_code ?? 'Not in Vault / Released' }}</div></div>
                    <div class="nis-dl-item"><div class="nis-dl-label">Entitlement Basis</div><div class="nis-dl-value">{{ $release->entitlement_basis }}</div></div>
                </div>
            </x-panel>

            {{-- Step 3-5: Verification Form --}}
            @if($release->status === 'pending_verification' && auth()->user()->can('releases.verify'))
                <x-panel title="Record Claimant Identity, Entitlement & Automated Hold Check" icon="check-square">
                    <form method="POST" action="{{ route('releases.verify', $release) }}" class="row g-3" data-prevent-double-submit>
                        @csrf
                        <div class="col-12 col-md-6">
                            <div class="form-check mb-2">
                                <input type="hidden" name="identity_verified" value="0">
                                <input class="form-check-input" type="checkbox" id="identity_verified" name="identity_verified" value="1" checked>
                                <label class="form-check-label fw-semibold" for="identity_verified">Claimant Identity Verified</label>
                            </div>
                            <input type="text" name="identity_verification_method" class="form-control form-control-sm mb-2" value="Original Government ID & Biodata Comparison" required>
                            <textarea name="identity_findings" rows="2" class="form-control form-control-sm" required placeholder="Identity verification observations..."></textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-check mb-2">
                                <input type="hidden" name="entitlement_verified" value="0">
                                <input class="form-check-input" type="checkbox" id="entitlement_verified" name="entitlement_verified" value="1" checked>
                                <label class="form-check-label fw-semibold" for="entitlement_verified">Claimant Entitlement Verified</label>
                            </div>
                            <input type="text" name="entitlement_verification_method" class="form-control form-control-sm mb-2" value="DFU Records & Clearance Confirmation" required>
                            <textarea name="entitlement_findings" rows="2" class="form-control form-control-sm" required placeholder="Entitlement verification findings..."></textarea>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn-nis-primary">Submit Verification & Run Automated Hold Check</button>
                        </div>
                    </form>
                </x-panel>
            @endif

            {{-- Step 6: Supervisor Approval --}}
            @if($release->status === 'pending_approval')
                <x-panel title="Authorised Supervisor Approval (Separation of Duties Enforced)" icon="shield-check">
                    @if(auth()->user()->can('releases.approve') && ($release->requested_by !== auth()->id() || !config('nis.security.enforce_separation_of_duties')))
                        <form method="POST" action="{{ route('releases.approve', $release) }}" data-prevent-double-submit>
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Approving Officer Remarks <span class="text-danger">*</span></label>
                                <textarea name="remarks" rows="2" class="form-control" required placeholder="State approval authority remarks or rejection reasons..."></textarea>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="decision" value="approved" class="btn-nis-primary">Approve Controlled Release</button>
                                <button type="submit" name="decision" value="rejected" class="btn-nis-danger">Reject Release Request</button>
                            </div>
                        </form>
                    @else
                        <x-alert type="warning">
                            Supervisor approval must be performed by an authorised approving officer other than the initiating officer (Separation of Duties policy).
                        </x-alert>
                    @endif
                </x-panel>
            @endif

            {{-- Step 7-11: Handover, Recipient Acknowledgement & Receipt Issuance --}}
            @if($release->status === 'approved' && auth()->user()->can('releases.execute'))
                <x-panel title="Final Release Handover, Recipient Acknowledgement & Receipt Generation" icon="clipboard-check">
                    <form method="POST" action="{{ route('releases.execute', $release) }}" data-prevent-double-submit>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Recipient Acknowledgement Reference (Sign-Out Book / Counterfoil Ref)</label>
                            <input type="text" name="recipient_acknowledgement_ref" class="form-control nis-mono" placeholder="Optional manual register reference">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Formal Recipient Acknowledgement Statement <span class="text-danger">*</span></label>
                            <textarea name="acknowledgement_statement" rows="3" class="form-control" required>I, {{ $release->claimant_full_name }}, confirm physical receipt of passport {{ $release->passport->tracking_number }} in good order from the Nigeria Immigration Service Document Fraud Unit.</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Releasing Officer Handover Notes</label>
                            <textarea name="handover_notes" rows="2" class="form-control" placeholder="Physical retrieval & handover documentation notes..."></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirm_recipient_acknowledgement" name="confirm_recipient_acknowledgement" value="1" required>
                            <label class="form-check-label fw-semibold" for="confirm_recipient_acknowledgement">
                                I confirm physical retrieval from storage, claimant identity re-check, and recipient signature/acknowledgement.
                            </label>
                        </div>
                        <button type="submit" class="btn-nis-primary">Execute Handover, Mark RELEASED & Issue Official Receipt</button>
                    </form>
                </x-panel>
            @endif
        </div>

        <div class="col-12 col-lg-5">
            <x-panel title="Verification Audit Trail" icon="list-checks" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Check</th><th>Status</th><th>Officer & Findings</th></tr></thead>
                        <tbody>
                        @forelse($release->verifications as $v)
                            <tr>
                                <td class="small fw-semibold">{{ ucwords(str_replace('_', ' ', $v->verification_type)) }}</td>
                                <td><x-status-badge :variant="$v->status === 'passed' ? 'success' : 'danger'">{{ strtoupper($v->status) }}</x-status-badge></td>
                                <td class="small">{{ $v->verifier?->service_number }}<br><span class="text-muted">{{ $v->findings }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Pending verification records.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            <x-panel title="Approval Decisions" icon="shield-check" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Level</th><th>Approver</th><th>Decision</th></tr></thead>
                        <tbody>
                        @forelse($release->approvals as $ap)
                            <tr>
                                <td class="nis-mono">L{{ $ap->approval_level }}</td>
                                <td class="small">{{ $ap->approver?->display_identity }}<br><span class="text-muted">{{ $ap->remarks }}</span></td>
                                <td><x-status-badge :variant="$ap->decision === 'approved' ? 'success' : 'danger'">{{ strtoupper($ap->decision) }}</x-status-badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No approval decisions recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>
@endsection
