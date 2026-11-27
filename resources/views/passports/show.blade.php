@extends('layouts.app')

@section('title', $passport->tracking_number.' — Passport Dossier')
@section('page_title', 'Passport Dossier: '.$passport->tracking_number)

@section('content')
    <x-page-header
        :title="$passport->tracking_number.' — '.$passport->holder->full_name"
        :subtitle="$passport->passportType->name.' • Issued by '.$passport->issuingCountry->name.' • Received '.$passport->date_received?->format('d M Y')"
    >
        <x-slot:actions>
            <a href="{{ route('passports.acknowledgement', $passport) }}" class="btn-nis-secondary">
                <i data-lucide="file-text" style="width:15px;height:15px;"></i>
                <span>Acknowledgement</span>
            </a>
            @can('passports.print_qr')
                <a href="{{ route('passports.qr-label', $passport) }}" class="btn-nis-secondary">
                    <i data-lucide="qr-code" style="width:15px;height:15px;"></i>
                    <span>QR Label</span>
                </a>
            @endcan
            @can('releases.create')
                @if(!$passport->is_draft && !$passport->hasAnyActiveHold() && $passport->operational_status->value !== 'released')
                    <a href="{{ route('releases.index', ['passport_id' => $passport->id]) }}#newReleasePanel" class="btn-nis-primary">
                        <i data-lucide="clipboard-check" style="width:15px;height:15px;"></i>
                        <span>Initiate Release</span>
                    </a>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Active Hold or Unassigned Storage Alerts --}}
    @if($passport->has_legal_hold || $passport->has_investigative_hold)
        <x-alert type="danger" title="ACTIVE LEGAL / INVESTIGATIVE HOLD ENFORCED">
            This passport is locked under an active {{ $passport->has_legal_hold ? 'Legal Hold' : 'Investigative Hold' }}. Normal release and external transfer workflows are prohibited until lifted by an authorised supervisor.
        </x-alert>
    @endif

    @if(!$passport->is_draft && !$passport->currentStorageLocation && !in_array($passport->operational_status->value, ['released', 'transferred', 'temporarily_issued']))
        <x-alert type="warning" title="Physical Storage Assignment Pending">
            This passport does not currently occupy an assigned vault room/cabinet/shelf/box/envelope. Assign a physical storage location using the Storage panel below.
        </x-alert>
    @endif

    <div class="row g-3 mb-3">
        {{-- Summary & QR Column --}}
        <div class="col-12 col-lg-8">
            <x-panel title="Passport & Holder Summary" icon="id-card">
                <x-slot:headerActions>
                    <x-status-badge :variant="$passport->operational_status->badgeVariant()">
                        {{ $passport->operational_status->label() }}
                    </x-status-badge>
                </x-slot:headerActions>

                <div class="nis-dl-grid cols-3">
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Tracking Reference</div>
                        <div class="nis-dl-value nis-mono fw-bold" style="color:var(--nis-green-dark);">{{ $passport->tracking_number }}</div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Passport Number</div>
                        <div class="nis-dl-value nis-mono fw-bold d-flex align-items-center gap-2">
                            <span>{{ $revealUnmasked ? $passport->passport_number_encrypted : $passport->passport_number_masked }}</span>
                            @can('passports.view_unmasked')
                                @if(!$revealUnmasked)
                                    <a href="{{ route('passports.show', ['passport' => $passport, 'reveal' => 1]) }}" class="btn-nis-secondary btn-nis-sm py-0 px-2" style="min-height:24px;font-size:11px;">Reveal</a>
                                @else
                                    <a href="{{ route('passports.show', $passport) }}" class="btn-nis-secondary btn-nis-sm py-0 px-2" style="min-height:24px;font-size:11px;">Mask</a>
                                @endif
                            @endcan
                        </div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Document Type</div>
                        <div class="nis-dl-value">{{ $passport->passportType->name }}</div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Holder Full Name</div>
                        <div class="nis-dl-value">{{ $passport->holder->full_name }}</div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Nationality / Sex / DOB</div>
                        <div class="nis-dl-value">
                            {{ $passport->holder->nationality?->nationality ?? $passport->holder->nationality?->name }} •
                            {{ $passport->holder->sex }} •
                            {{ $passport->holder->date_of_birth?->format('d M Y') ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Issuing Country & Expiry</div>
                        <div class="nis-dl-value">{{ $passport->issuingCountry->name }} (Exp: {{ $passport->expiry_date?->format('d M Y') ?? 'N/A' }})</div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Current Physical Storage</div>
                        <div class="nis-dl-value nis-mono">
                            {{ $passport->currentStorageLocation?->location_code ?? 'Not Currently in Vault' }}
                        </div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Active Custodian</div>
                        <div class="nis-dl-value">
                            {{ $passport->currentCustodian?->display_identity ?? 'None (Released / Transferred)' }}
                        </div>
                    </div>
                    <div class="nis-dl-item">
                        <div class="nis-dl-label">Physical Condition</div>
                        <div class="nis-dl-value">{{ $passport->passport_condition }}</div>
                    </div>
                </div>
            </x-panel>
        </div>

        {{-- Opaque QR Tracking Box --}}
        <div class="col-12 col-lg-4">
            <x-panel title="Opaque QR Asset Tag" icon="qr-code">
                <div class="d-flex flex-column align-items-center text-center">
                    <div class="p-2 bg-white border rounded mb-2">{!! $qrSvg !!}</div>
                    <div class="nis-mono fw-bold small">{{ $passport->tracking_number }}</div>
                    <p class="small text-muted mt-1 mb-3">
                        QR encodes an opaque token only — zero holder PII embedded. Scanning requires officer authentication.
                    </p>
                    @can('passports.print_qr')
                        <div class="d-flex gap-2">
                            <a href="{{ route('passports.qr-label', $passport) }}" class="btn-nis-secondary btn-nis-sm">Print View</a>
                            <a href="{{ route('passports.qr-label', ['passport' => $passport, 'pdf' => 1]) }}" class="btn-nis-primary btn-nis-sm">Download Label PDF</a>
                        </div>
                    @endcan
                </div>
            </x-panel>
        </div>
    </div>

    {{-- Tabbed Dossier Sections --}}
    <ul class="nav nis-tabs" id="passportDossierTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-recovery" type="button">Recovery & Foreign Agency</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-storage" type="button">Physical Storage ({{ $passport->storageLocations->count() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-custody" type="button">Chain of Custody ({{ $passport->custodyTransactions->count() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-documents" type="button">Supporting Vault ({{ $passport->documents->count() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-investigations" type="button">Investigations & Releases</button></li>
    </ul>

    <div class="tab-content">
        {{-- TAB 1: Recovery & NIS Receipt --}}
        <div class="tab-pane fade show active" id="tab-recovery">
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <x-panel title="Recovery & Seizure Information" icon="map-pin">
                        @if($passport->recoveryRecord)
                            @php $rec = $passport->recoveryRecord; @endphp
                            <div class="nis-dl-grid">
                                <div class="nis-dl-item"><div class="nis-dl-label">Recovery Classification</div><div class="nis-dl-value fw-semibold">{{ $rec->category?->name }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Recovery Country</div><div class="nis-dl-value">{{ $rec->recoveryCountry?->name }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">City / Specific Location</div><div class="nis-dl-value">{{ implode(' — ', array_filter([$rec->city, $rec->specific_location])) ?: '—' }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Date of Recovery</div><div class="nis-dl-value">{{ $rec->date_of_recovery?->format('d M Y') ?? '—' }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Case / Police Reference</div><div class="nis-dl-value nis-mono">{{ $rec->case_reference ?? '—' }} / {{ $rec->police_report_number ?? '—' }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Foreign Agency</div><div class="nis-dl-value">{{ $rec->foreignAgency?->name ?? '—' }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Diplomatic Mission</div><div class="nis-dl-value">{{ $rec->diplomaticMission?->name ?? '—' }}</div></div>
                                <div class="nis-dl-item"><div class="nis-dl-label">Correspondence & Method</div><div class="nis-dl-value">{{ $rec->correspondence_reference ?? '—' }} ({{ $rec->transmission_method ?? 'N/A' }})</div></div>
                            </div>
                            @if($rec->circumstances || $rec->narrative)
                                <div class="mt-3 pt-3 border-top small">
                                    <div class="nis-dl-label">Circumstances & Narrative</div>
                                    <p class="mb-1">{{ $rec->circumstances }}</p>
                                    <p class="mb-0 text-muted">{{ $rec->narrative }}</p>
                                </div>
                            @endif
                        @endif
                    </x-panel>
                </div>
                <div class="col-12 col-lg-6">
                    <x-panel title="NIS Receipt & Handover Details" icon="file-check-2">
                        <div class="nis-dl-grid">
                            <div class="nis-dl-item"><div class="nis-dl-label">Date Received</div><div class="nis-dl-value">{{ $passport->date_received?->format('d M Y') ?? '—' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Receiving Officer</div><div class="nis-dl-value">{{ $passport->receivingOfficer?->display_identity }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Receiving Formation</div><div class="nis-dl-value">{{ $passport->receivingFormation?->name ?? '—' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Source of Receipt</div><div class="nis-dl-value">{{ $passport->source_of_receipt ?? '—' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Handing-Over Officer</div><div class="nis-dl-value">{{ trim("{$passport->handing_over_officer_rank} {$passport->handing_over_officer_name} {$passport->handing_over_officer_service_no}") ?: '—' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Handover Reference</div><div class="nis-dl-value nis-mono">{{ $passport->handover_reference ?? '—' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Registered Timestamp</div><div class="nis-dl-value">{{ $passport->registered_at?->format('d M Y H:i') ?? 'Draft' }}</div></div>
                            <div class="nis-dl-item"><div class="nis-dl-label">Registered By</div><div class="nis-dl-value">{{ $passport->registrar?->display_identity }}</div></div>
                        </div>
                    </x-panel>
                </div>
            </div>
        </div>

        {{-- TAB 2: Physical Storage Assignment & History --}}
        <div class="tab-pane fade" id="tab-storage">
            @can('storage.assign')
                @if(!$passport->is_draft && $passport->operational_status->value !== 'released')
                    <x-panel title="Assign / Relocate / Return to Physical Storage" icon="archive">
                        <form method="POST" action="{{ route('storage.assign', $passport) }}" class="row g-3" data-prevent-double-submit>
                            @csrf
                            <div class="col-12 col-md-5">
                                <label for="storage_envelope_id" class="form-label">Available Vault Location (Room → Cabinet → Shelf → Box → Envelope) <span class="text-danger">*</span></label>
                                <select id="storage_envelope_id" name="storage_envelope_id" class="form-select" required>
                                    <option value="">Select Vacant Security Envelope/Pouch</option>
                                    @foreach($availableRooms as $room)
                                        @foreach($room->cabinets as $cab)
                                            @foreach($cab->shelves as $shf)
                                                @foreach($shf->boxes as $box)
                                                    @foreach($box->envelopes as $env)
                                                        <option value="{{ $env->id }}">{{ $room->code }} → {{ $cab->code }} → {{ $shf->code }} → {{ $box->code }} → {{ $env->code }}</option>
                                                    @endforeach
                                                @endforeach
                                            @endforeach
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="storage_reason" class="form-label">Reason for Placement / Relocation <span class="text-danger">*</span></label>
                                <input type="text" id="storage_reason" name="reason" class="form-control" required placeholder="e.g. Initial intake archival / Return after forensic review">
                            </div>
                            <div class="col-12 col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn-nis-primary w-100">Assign Physical Slot</button>
                            </div>
                        </form>
                    </x-panel>
                @endif
            @endcan

            <x-panel title="Physical Storage Assignment History" icon="history" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Location Path</th>
                            <th>Status</th>
                            <th>Assigned By & Time</th>
                            <th>Vacated By & Reason</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($passport->storageLocations as $loc)
                            <tr>
                                <td class="nis-mono fw-semibold">{{ $loc->location_code }}</td>
                                <td><x-status-badge :variant="$loc->is_active ? 'success' : 'neutral'">{{ $loc->is_active ? 'ACTIVE SLOT' : 'HISTORICAL' }}</x-status-badge></td>
                                <td class="small">{{ $loc->assignedBy?->display_identity }}<br><span class="text-muted">{{ $loc->assigned_at?->format('d M Y H:i') }}</span></td>
                                <td class="small">
                                    @if($loc->vacated_at)
                                        {{ $loc->vacatedBy?->display_identity }} ({{ $loc->vacated_at->format('d M Y H:i') }})<br>
                                        <span class="text-muted">{{ $loc->vacated_reason }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No storage locations recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        {{-- TAB 3: Chain of Custody --}}
        <div class="tab-pane fade" id="tab-custody">
            @can('custody.initiate')
                @if(!$passport->is_draft && $passport->operational_status->value !== 'released')
                    <x-panel title="Initiate Retrieval, Issuance, or Custody Transfer" icon="arrow-left-right">
                        <form method="POST" action="{{ route('custody.initiate') }}" class="row g-3" data-prevent-double-submit>
                            @csrf
                            <input type="hidden" name="passport_id" value="{{ $passport->id }}">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Movement / Transfer Type <span class="text-danger">*</span></label>
                                <select name="transfer_type" class="form-select" data-transfer-type-select required>
                                    <option value="retrieval">Retrieval from Storage (to Officer)</option>
                                    <option value="temporary_issuance">Temporary Issuance (with Return Due Date)</option>
                                    <option value="officer_transfer">Transfer Between Officers</option>
                                    <option value="unit_transfer">Transfer Between Units</option>
                                    <option value="formation_transfer">Transfer to Another NIS Formation</option>
                                    <option value="foreign_authority_transfer">Transfer to Foreign Authority</option>
                                    <option value="diplomatic_mission_transfer">Transfer to Diplomatic Mission</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4" data-internal-only>
                                <label class="form-label">Receiving Officer <span class="text-danger">*</span></label>
                                <select name="to_officer_id" class="form-select">
                                    <option value="">Select Receiving Officer</option>
                                    @foreach($officers as $off)
                                        <option value="{{ $off->id }}">{{ $off->display_identity }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4" data-internal-only>
                                <label class="form-label">Expected Return Date (if temporary)</label>
                                <input type="datetime-local" name="expected_return_at" class="form-control">
                            </div>
                            <div class="col-12 col-md-4" data-external-only style="display:none;">
                                <label class="form-label">External Recipient / Authority Name</label>
                                <input type="text" name="external_recipient_name" class="form-control" placeholder="Officer / Mission / Authority Name">
                            </div>
                            <div class="col-12 col-md-4" data-external-only style="display:none;">
                                <label class="form-label">Destination NIS Formation (optional)</label>
                                <select name="to_formation_id" class="form-select">
                                    <option value="">Select Formation</option>
                                    @foreach($formations as $fm)
                                        <option value="{{ $fm->id }}">{{ $fm->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-9">
                                <label class="form-label">Operational Reason / Justification <span class="text-danger">*</span></label>
                                <input type="text" name="reason" class="form-control" required placeholder="Specify why this custody movement is required...">
                            </div>
                            <div class="col-12 col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn-nis-primary w-100">Submit Custody Request</button>
                            </div>
                        </form>
                    </x-panel>
                @endif
            @endcan

            <x-panel title="Complete Chain-of-Custody Ledger" icon="list-checks" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Txn Ref & Date</th>
                            <th>Action Type</th>
                            <th>From → To Custodian</th>
                            <th>Location Change</th>
                            <th>Reason & Acknowledgement</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($passport->custodyTransactions as $txn)
                            <tr>
                                <td class="small">
                                    <div class="nis-mono fw-semibold">{{ $txn->transaction_ref }}</div>
                                    <div class="text-muted">{{ $txn->transaction_at?->format('d M Y H:i') }}</div>
                                </td>
                                <td class="fw-semibold small">{{ $txn->transaction_type->label() }}</td>
                                <td class="small">
                                    <div>From: {{ $txn->previousCustodian?->service_number ?? 'Intake' }}</div>
                                    <div>To: {{ $txn->newCustodian?->display_identity ?? $txn->external_recipient ?? '—' }}</div>
                                </td>
                                <td class="small nis-mono">
                                    <div>{{ $txn->previousLocation?->location_code ?? '—' }}</div>
                                    <div class="text-success">→ {{ $txn->newLocation?->location_code ?? 'Officer / Released' }}</div>
                                </td>
                                <td class="small">
                                    <div>{{ $txn->reason }}</div>
                                    @if($txn->acknowledged_at)
                                        <div class="text-muted">Ack: {{ $txn->acknowledged_at->format('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td><x-status-badge :variant="$txn->status === 'completed' ? 'success' : 'warning'">{{ strtoupper(str_replace('_', ' ', $txn->status)) }}</x-status-badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No custody transactions recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        {{-- TAB 4: Private Encrypted Supporting Documents --}}
        <div class="tab-pane fade" id="tab-documents">
            @can('documents.upload')
                <x-panel title="Upload Encrypted Supporting Evidence" icon="upload">
                    <form method="POST" action="{{ route('passports.documents.upload', $passport) }}" enctype="multipart/form-data" class="row g-3">
                        @csrf
                        <div class="col-12 col-md-3">
                            <label class="form-label">Document Category</label>
                            <select name="document_type" class="form-select" required>
                                @foreach($documentTypes as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Document Title</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Embassy Handover Dispatch">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">File (PDF, JPG, PNG)</label>
                            <input type="file" name="document_file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn-nis-primary w-100">Upload</button>
                        </div>
                    </form>
                </x-panel>
            @endcan

            <x-panel title="Private Vault Documents (Authorised Streaming Only)" icon="lock" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead>
                        <tr>
                            <th>Document Title & Category</th>
                            <th>Format & Size</th>
                            <th>SHA-256 Digest</th>
                            <th>Uploaded By & Time</th>
                            <th class="text-end">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($passport->documents as $doc)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $doc->title }}</div>
                                    <div class="small text-muted">{{ $doc->document_type->label() }} • {{ $doc->original_filename }}</div>
                                </td>
                                <td class="small">{{ $doc->mime_type }}<br>{{ $doc->formatted_size }}</td>
                                <td class="nis-mono small text-muted">{{ substr($doc->sha256_hash, 0, 16) }}…</td>
                                <td class="small">{{ $doc->uploader?->service_number }}<br>{{ $doc->uploaded_at?->format('d M Y H:i') }}</td>
                                <td class="text-end text-nowrap">
                                    @can('documents.download')
                                        <a href="{{ route('passports.documents.download', ['passport' => $passport, 'document' => $doc, 'inline' => 1]) }}" target="_blank" class="btn-nis-secondary btn-nis-sm">Preview</a>
                                        <a href="{{ route('passports.documents.download', ['passport' => $passport, 'document' => $doc]) }}" class="btn-nis-primary btn-nis-sm">Download</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No supporting documents uploaded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>

        {{-- TAB 5: Investigations & Releases --}}
        <div class="tab-pane fade" id="tab-investigations">
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <x-panel title="Linked Investigation Cases & Holds" icon="shield-alert" :noPadding="true">
                        <div class="nis-table-wrap">
                            <table class="nis-table">
                                <thead><tr><th>Case Ref</th><th>Role</th><th>Hold Status</th><th>Action</th></tr></thead>
                                <tbody>
                                @forelse($passport->investigationLinks as $link)
                                    <tr>
                                        <td class="nis-mono fw-semibold">{{ $link->investigationCase->case_reference }}</td>
                                        <td class="small">{{ $link->role_in_case }}</td>
                                        <td>
                                            @if($link->hold_active)
                                                <x-status-badge variant="danger">{{ strtoupper(str_replace('_', ' ', $link->hold_type)) }}</x-status-badge>
                                            @else
                                                <x-status-badge variant="neutral">None</x-status-badge>
                                            @endif
                                        </td>
                                        <td><a href="{{ route('investigations.show', $link->investigationCase) }}" class="btn-nis-secondary btn-nis-sm">Open Case</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No investigation cases linked.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-panel>
                </div>
                <div class="col-12 col-lg-6">
                    <x-panel title="Release Requests & Receipts" icon="clipboard-check" :noPadding="true">
                        <div class="nis-table-wrap">
                            <table class="nis-table">
                                <thead><tr><th>Release Ref</th><th>Claimant</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                @forelse($passport->releaseRequests as $rel)
                                    <tr>
                                        <td class="nis-mono fw-semibold">{{ $rel->request_ref }}</td>
                                        <td class="small">{{ $rel->claimant_full_name }}</td>
                                        <td><x-status-badge :variant="$rel->status === 'completed' ? 'success' : 'info'">{{ strtoupper(str_replace('_', ' ', $rel->status)) }}</x-status-badge></td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('releases.show', $rel) }}" class="btn-nis-secondary btn-nis-sm">View</a>
                                            @if($rel->receipt)
                                                <a href="{{ route('releases.receipt', $rel->receipt) }}" class="btn-nis-primary btn-nis-sm">Receipt</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No release requests recorded.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-panel>
                </div>
            </div>
        </div>
    </div>
@endsection
