@extends('layouts.app')

@section('title', 'Release Management')
@section('page_title', 'Controlled Release Management')

@section('content')
    <x-page-header
        title="Controlled Passport Release Workflow"
        subtitle="Enforced verification, automated legal/investigative hold clearance, multi-level supervisor approval (separation of duties), and official release receipts."
    />

    @can('releases.create')
        <x-panel id="newReleasePanel" title="Initiate Passport Release Request" icon="file-check">
            <form method="POST" action="{{ route('releases.store') }}" class="row g-3" data-prevent-double-submit>
                @csrf
                <div class="col-12 col-md-4">
                    <label class="form-label">Select Eligible Passport (No Active Holds) <span class="text-danger">*</span></label>
                    <select name="passport_id" class="form-select" required>
                        <option value="">Choose Passport...</option>
                        @foreach($eligiblePassports as $p)
                            <option value="{{ $p->id }}" @selected((string) request('passport_id', old('passport_id')) === (string) $p->id)>
                                {{ $p->tracking_number }} — {{ $p->holder?->full_name }} ({{ $p->passport_number_masked }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Claimant Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="claimant_full_name" value="{{ old('claimant_full_name') }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Claimant Relationship <span class="text-danger">*</span></label>
                    <select name="claimant_relationship" class="form-select" required>
                        <option value="holder">Passport Holder (Self)</option>
                        <option value="legal_representative">Authorised Legal Representative</option>
                        <option value="next_of_kin">Verified Next of Kin</option>
                        <option value="diplomatic_officer">Accredited Diplomatic Officer</option>
                        <option value="authorised_agent">Authorised Proxy / Agent</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Claimant Identification Type <span class="text-danger">*</span></label>
                    <input type="text" name="claimant_id_type" value="{{ old('claimant_id_type', 'National Identification Number (NIN)') }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Claimant Identification Number (Encrypted) <span class="text-danger">*</span></label>
                    <input type="text" name="claimant_id_number" value="{{ old('claimant_id_number') }}" class="form-control nis-mono" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Claimant Phone (Encrypted, Digits Only)</label>
                    <input type="tel" name="claimant_phone" value="{{ old('claimant_phone') }}" class="form-control nis-mono" inputmode="tel" pattern="\+?[0-9]{7,15}" maxlength="16" data-phone-only placeholder="e.g. +2348000001234">
                </div>
                <div class="col-12 col-md-9">
                    <label class="form-label">Entitlement Basis & Justification <span class="text-danger">*</span></label>
                    <input type="text" name="entitlement_basis" value="{{ old('entitlement_basis') }}" class="form-control" required placeholder="State documentary proof of ownership, clearance, or diplomatic Note Verbale...">
                </div>
                <div class="col-12 col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn-nis-primary w-100">Submit Release Request</button>
                </div>
            </form>
        </x-panel>
    @endcan

    <x-panel :title="'Release Requests ('.$releaseRequests->total().')'" icon="clipboard-check" :noPadding="true">
        <div class="nis-table-wrap">
            <table class="nis-table">
                <thead>
                <tr>
                    <th>Request Ref</th>
                    <th>Passport</th>
                    <th>Claimant</th>
                    <th>Verification / Holds</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($releaseRequests as $rel)
                    <tr>
                        <td class="nis-mono fw-bold"><a href="{{ route('releases.show', $rel) }}" class="text-decoration-none" style="color:var(--nis-green-dark);">{{ $rel->request_ref }}</a></td>
                        <td>
                            <div class="nis-mono fw-semibold">{{ $rel->passport->tracking_number }}</div>
                            <div class="small text-muted">{{ $rel->passport->holder?->full_name }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $rel->claimant_full_name }}</div>
                            <div class="text-muted">{{ $rel->claimant_id_type }}: {{ $rel->claimant_id_number_masked }}</div>
                        </td>
                        <td class="small">
                            <x-status-badge :variant="$rel->identity_verified ? 'success' : 'neutral'">ID</x-status-badge>
                            <x-status-badge :variant="$rel->entitlement_verified ? 'success' : 'neutral'">Entitlement</x-status-badge>
                            <x-status-badge :variant="$rel->hold_check_passed ? 'success' : 'warning'">Holds</x-status-badge>
                        </td>
                        <td>
                            <x-status-badge :variant="match($rel->status) { 'completed' => 'success', 'approved' => 'teal', 'rejected' => 'danger', default => 'warning' }">
                                {{ strtoupper(str_replace('_', ' ', $rel->status)) }}
                            </x-status-badge>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('releases.show', $rel) }}" class="btn-nis-secondary btn-nis-sm">Process</a>
                            @if($rel->receipt)
                                <a href="{{ route('releases.receipt', $rel->receipt) }}" class="btn-nis-primary btn-nis-sm">Receipt</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No release requests submitted yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($releaseRequests->hasPages())
            <div class="p-3 border-top">{{ $releaseRequests->links('pagination::bootstrap-5') }}</div>
        @endif
    </x-panel>
@endsection
