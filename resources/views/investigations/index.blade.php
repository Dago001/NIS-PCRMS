@extends('layouts.app')

@section('title', 'Investigation Management')
@section('page_title', 'Investigation Management')

@section('content')
    <x-page-header
        title="Document Fraud Investigations & Holds"
        subtitle="Manage forensic investigations, linked passport exhibits, and active legal or investigative holds."
    />

    @can('investigations.create')
        <x-panel title="Open New Investigation Case" icon="folder-plus">
            <form method="POST" action="{{ route('investigations.store') }}" class="row g-3" data-prevent-double-submit>
                @csrf
                <div class="col-12 col-md-5">
                    <label class="form-label">Case Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Forged Biodata Page Investigation — Case 2026">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Nature of Investigation <span class="text-danger">*</span></label>
                    <input type="text" name="nature_of_investigation" class="form-control" required placeholder="e.g. Biodata Substitution / Imposter Usage">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Investigation Date <span class="text-danger">*</span></label>
                    <input type="date" name="investigation_date" value="{{ now()->toDateString() }}" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Lead Investigating Officer <span class="text-danger">*</span></label>
                    <select name="lead_investigator_id" class="form-select" required>
                        @foreach($officers as $off)
                            <option value="{{ $off->id }}" @selected($off->id === auth()->id())>{{ $off->display_identity }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Link Passport Exhibit (optional)</label>
                    <select name="passport_ids[]" class="form-select">
                        <option value="">None (Link Later)</option>
                        @foreach($passports as $p)
                            <option value="{{ $p->id }}">{{ $p->tracking_number }} — {{ $p->holder?->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Initial Hold Action</label>
                    <select name="initial_hold_type" class="form-select">
                        <option value="none">No Hold</option>
                        <option value="investigative_hold">Impose Investigative Hold</option>
                        <option value="legal_hold">Impose Legal Hold</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Case Summary</label>
                    <textarea name="summary" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Hold Justification (required if imposing hold)</label>
                    <textarea name="hold_reason" rows="2" class="form-control" placeholder="Cite court order, prosecution reference, or forensic hold basis..."></textarea>
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn-nis-primary w-100">Open Case</button>
                </div>
            </form>
        </x-panel>
    @endcan

    <x-panel :title="'Investigation Cases ('.$cases->total().') • Active Holds: '.$activeHoldsCount" icon="shield-alert" :noPadding="true">
        <div class="nis-table-wrap">
            <table class="nis-table">
                <thead>
                <tr>
                    <th>Case Ref</th>
                    <th>Case Title & Nature</th>
                    <th>Lead Investigator</th>
                    <th>Linked Passports</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($cases as $c)
                    <tr>
                        <td class="nis-mono fw-bold"><a href="{{ route('investigations.show', $c) }}" class="text-decoration-none" style="color:var(--nis-green-dark);">{{ $c->case_reference }}</a></td>
                        <td>
                            <div class="fw-semibold">{{ $c->title }}</div>
                            <div class="small text-muted">{{ $c->nature_of_investigation }} • Opened {{ $c->investigation_date?->format('d M Y') }}</div>
                        </td>
                        <td class="small">{{ $c->leadInvestigator?->display_identity }}</td>
                        <td>
                            <span class="fw-semibold">{{ $c->passports_count }}</span>
                            @if($c->passportLinks->where('hold_active', true)->isNotEmpty())
                                <x-status-badge variant="danger" class="ms-1">HOLD ACTIVE</x-status-badge>
                            @endif
                        </td>
                        <td><x-status-badge :variant="in_array($c->status, ['closed', 'concluded']) ? 'neutral' : 'purple'">{{ strtoupper($c->status) }}</x-status-badge></td>
                        <td class="text-end"><a href="{{ route('investigations.show', $c) }}" class="btn-nis-secondary btn-nis-sm">Manage Case</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No investigation cases opened yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($cases->hasPages())
            <div class="p-3 border-top">{{ $cases->links('pagination::bootstrap-5') }}</div>
        @endif
    </x-panel>
@endsection
