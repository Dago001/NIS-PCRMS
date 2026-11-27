@extends('layouts.app')

@section('title', $case->case_reference.' — Investigation Case')
@section('page_title', 'Investigation Case: '.$case->case_reference)

@section('content')
    <x-page-header :title="$case->case_reference.' — '.$case->title" :subtitle="$case->nature_of_investigation.' • Lead: '.$case->leadInvestigator?->display_identity">
        <x-slot:actions>
            <a href="{{ route('investigations.index') }}" class="btn-nis-secondary">All Cases</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            {{-- Linked Passports & Legal/Investigative Hold Controls --}}
            <x-panel title="Linked Passports & Active Hold Governance" icon="shield-alert" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Passport</th><th>Role</th><th>Hold Status & Justification</th><th class="text-end">Hold Action</th></tr></thead>
                        <tbody>
                        @forelse($case->passportLinks as $link)
                            <tr>
                                <td>
                                    <a href="{{ route('passports.show', $link->passport) }}" class="nis-mono fw-bold text-decoration-none">{{ $link->passport->tracking_number }}</a>
                                    <div class="small text-muted">{{ $link->passport->holder?->full_name }}</div>
                                </td>
                                <td class="small">{{ $link->role_in_case }}</td>
                                <td class="small">
                                    @if($link->hold_active)
                                        <x-status-badge variant="danger">{{ strtoupper(str_replace('_', ' ', $link->hold_type)) }}</x-status-badge>
                                        <div class="mt-1">{{ $link->hold_reason }}</div>
                                        <div class="text-muted">Imposed by {{ $link->holdImposedBy?->service_number }} on {{ $link->hold_imposed_at?->format('d M Y') }}</div>
                                    @else
                                        <x-status-badge variant="neutral">No Active Hold</x-status-badge>
                                        @if($link->hold_lifted_at)
                                            <div class="text-muted mt-1">Lifted {{ $link->hold_lifted_at->format('d M Y') }}: {{ $link->hold_lift_reason }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($link->hold_active)
                                        @can('investigations.lift_holds')
                                            <form method="POST" action="{{ route('investigations.lift-hold', $link) }}" class="d-flex flex-column gap-1 align-items-end">
                                                @csrf
                                                <input type="text" name="hold_lift_reason" class="form-control form-control-sm" style="min-width:180px;" required placeholder="Mandatory clearance justification...">
                                                <button type="submit" class="btn-nis-primary btn-nis-sm">Lift Hold (Authorised)</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('investigations.manage_holds')
                                            <form method="POST" action="{{ route('investigations.impose-hold', $link) }}" class="d-flex flex-column gap-1 align-items-end">
                                                @csrf
                                                <select name="hold_type" class="form-select form-select-sm" style="min-width:180px;">
                                                    <option value="investigative_hold">Investigative Hold</option>
                                                    <option value="legal_hold">Legal Hold</option>
                                                </select>
                                                <input type="text" name="hold_reason" class="form-control form-control-sm" style="min-width:180px;" required placeholder="Hold justification...">
                                                <button type="submit" class="btn-nis-danger btn-nis-sm">Impose Hold</button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No passports linked to this case yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @can('investigations.update')
                    <div class="p-3 border-top bg-light">
                        <form method="POST" action="{{ route('investigations.link-passport', $case) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-12 col-md-4">
                                <label class="form-label">Link Additional Passport</label>
                                <select name="passport_id" class="form-select form-select-sm" required>
                                    <option value="">Choose Passport...</option>
                                    @foreach($availablePassports as $p)
                                        <option value="{{ $p->id }}">{{ $p->tracking_number }} — {{ $p->holder?->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Role in Case</label>
                                <input type="text" name="role_in_case" value="Linked Exhibit" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Hold Option</label>
                                <select name="hold_type" class="form-select form-select-sm">
                                    <option value="none">No Hold</option>
                                    <option value="investigative_hold">Investigative Hold</option>
                                    <option value="legal_hold">Legal Hold</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <button type="submit" class="btn-nis-primary btn-nis-sm w-100">Link</button>
                            </div>
                        </form>
                    </div>
                @endcan
            </x-panel>

            {{-- Investigation Notes --}}
            <x-panel title="Chronological Investigation Notes ({{ $case->notes->count() }})" icon="file-text">
                @can('investigations.update')
                    <form method="POST" action="{{ route('investigations.notes.store', $case) }}" class="row g-2 mb-3 pb-3 border-bottom">
                        @csrf
                        <div class="col-12 col-md-4">
                            <select name="note_type" class="form-select form-select-sm">
                                <option value="progress">Progress Update</option>
                                <option value="finding">Forensic Finding</option>
                                <option value="clearance">Clearance Recommendation</option>
                                <option value="general">General Note</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-8">
                            <textarea name="content" rows="2" class="form-control form-control-sm" required placeholder="Document forensic observations, interview results, or clearance findings..."></textarea>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn-nis-primary btn-nis-sm">Record Investigation Note</button>
                        </div>
                    </form>
                @endcan

                @forelse($case->notes as $note)
                    <div class="p-2 mb-2 border rounded bg-white">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $note->author?->display_identity }}</span>
                            <span class="text-muted">{{ strtoupper($note->note_type) }} • {{ $note->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <div class="small">{{ $note->content }}</div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">No investigation notes documented yet.</p>
                @endforelse
            </x-panel>
        </div>

        <div class="col-12 col-lg-4">
            {{-- Update Case Status & Outcome --}}
            <x-panel title="Case Status & Outcome" icon="check-square">
                <form method="POST" action="{{ route('investigations.update', $case) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-2">
                        <label class="form-label">Case Status</label>
                        <select name="status" class="form-select">
                            @foreach(['open', 'active', 'suspended', 'concluded', 'closed'] as $st)
                                <option value="{{ $st }}" @selected($case->status === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Case Summary</label>
                        <textarea name="summary" rows="3" class="form-control">{{ old('summary', $case->summary) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Investigation Outcome</label>
                        <textarea name="outcome" rows="3" class="form-control" placeholder="Record final findings, prosecution referral, or release clearance...">{{ old('outcome', $case->outcome) }}</textarea>
                    </div>
                    @can('investigations.update')
                        <button type="submit" class="btn-nis-primary w-100">Update Case Record</button>
                    @endcan
                </form>
            </x-panel>

            {{-- Investigation Evidence Documents --}}
            <x-panel title="Encrypted Case Evidence ({{ $case->documents->count() }})" icon="paperclip">
                @can('documents.upload')
                    <form method="POST" action="{{ route('investigations.documents.upload', $case) }}" enctype="multipart/form-data" class="mb-3 pb-3 border-bottom">
                        @csrf
                        <input type="hidden" name="document_type" value="investigation_report">
                        <div class="mb-2"><input type="text" name="title" class="form-control form-control-sm" required placeholder="Evidence report title"></div>
                        <div class="mb-2"><input type="file" name="document_file" class="form-control form-control-sm" required accept=".pdf,.jpg,.jpeg,.png"></div>
                        <button type="submit" class="btn-nis-secondary btn-nis-sm w-100">Upload Encrypted Evidence</button>
                    </form>
                @endcan
                @forelse($case->documents as $doc)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div class="min-w-0 pe-2">
                            <div class="fw-semibold text-truncate">{{ $doc->title }}</div>
                            <div class="text-muted" style="font-size:11px;">{{ $doc->uploaded_at?->format('d M Y') }}</div>
                        </div>
                        @can('documents.download')
                            <a href="{{ route('investigations.documents.download', [$case, $doc]) }}" class="btn-nis-secondary btn-nis-sm">Download</a>
                        @endcan
                    </div>
                @empty
                    <p class="small text-muted mb-0">No evidence documents uploaded.</p>
                @endforelse
            </x-panel>
        </div>
    </div>
@endsection
