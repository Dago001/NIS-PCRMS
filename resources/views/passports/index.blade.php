@extends('layouts.app')

@section('title', $isSearchMode ? 'Passport Search' : 'Passport Records')
@section('page_title', $isSearchMode ? 'Passport Search' : 'Passport Records')

@section('content')
    <x-page-header
        :title="$isSearchMode ? 'Advanced Passport Search' : 'Passport Custody Registry'"
        subtitle="Server-side filtered inventory. Sensitive passport numbers are masked by default; authorised views and searches are audited."
    >
        <x-slot:actions>
            <a href="{{ route('qr.scanner') }}" class="btn-nis-secondary">
                <i data-lucide="qr-code" style="width:16px;height:16px;"></i>
                <span>QR Scanner</span>
            </a>
            @can('passports.create')
                <a href="{{ route('passports.create') }}" class="btn-nis-primary">
                    <i data-lucide="file-plus-2" style="width:16px;height:16px;"></i>
                    <span>Register Passport</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-panel title="Search & Filter Criteria" icon="filter">
        <form method="GET" action="{{ $isSearchMode ? route('passports.search') : route('passports.index') }}">
            <div class="row g-2">
                <div class="col-12 col-md-4">
                    <label for="q" class="form-label">Keyword (Tracking Ref, Passport No, Name, Case / Police Ref, Location)</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="e.g. DFU-2026-000001 or Surname">
                </div>
                <div class="col-6 col-md-2">
                    <label for="status" class="form-label">Operational Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $val => $lbl)
                            <option value="{{ $val }}" @selected(request('status') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="recovery_country_id" class="form-label">Recovery Country</label>
                    <select id="recovery_country_id" name="recovery_country_id" class="form-select">
                        <option value="">All Countries</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) request('recovery_country_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="issuing_country_id" class="form-label">Issuing Country</label>
                    <select id="issuing_country_id" name="issuing_country_id" class="form-select">
                        <option value="">All Countries</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) request('issuing_country_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="nationality_id" class="form-label">Nationality</label>
                    <select id="nationality_id" name="nationality_id" class="form-select">
                        <option value="">All Nationalities</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" @selected((string) request('nationality_id') === (string) $c->id)>{{ $c->nationality ?? $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="storage_room_id" class="form-label">Storage Room</label>
                    <select id="storage_room_id" name="storage_room_id" class="form-select">
                        <option value="">All Rooms</option>
                        @foreach($storageRooms as $r)
                            <option value="{{ $r->id }}" @selected((string) request('storage_room_id') === (string) $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex align-items-end gap-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="holds_only" name="holds_only" value="1" @checked(request()->boolean('holds_only'))>
                        <label class="form-check-label small" for="holds_only">Active Holds Only</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="drafts_only" name="drafts_only" value="1" @checked(request()->boolean('drafts_only'))>
                        <label class="form-check-label small" for="drafts_only">Drafts Only</label>
                    </div>
                </div>
                <div class="col-12 col-md-7 d-flex align-items-end justify-content-md-end gap-2 mt-2">
                    <a href="{{ $isSearchMode ? route('passports.search') : route('passports.index') }}" class="btn-nis-secondary">Reset</a>
                    <button type="submit" class="btn-nis-primary">
                        <i data-lucide="search" style="width:15px;height:15px;"></i>
                        <span>Search Registry</span>
                    </button>
                </div>
            </div>
        </form>
    </x-panel>

    <x-panel :title="'Matching Passport Records ('.$passports->total().')'" icon="book-open" :noPadding="true">
        @if($passports->isEmpty())
            <x-empty-state icon="book-open" title="No Passport Records Found" message="Adjust your filters or register a newly received passport." />
        @else
            <div class="nis-table-wrap">
                <table class="nis-table">
                    <thead>
                    <tr>
                        <th>Tracking Ref</th>
                        <th>Passport No.</th>
                        <th>Holder & Nationality</th>
                        <th>Recovery Source</th>
                        <th>Physical Location</th>
                        <th>Operational Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($passports as $p)
                        <tr>
                            <td>
                                <a href="{{ route('passports.show', $p) }}" class="nis-mono fw-bold text-decoration-none" style="color:var(--nis-green-dark);">
                                    {{ $p->tracking_number }}
                                </a>
                                @if($p->is_draft)
                                    <div><x-status-badge variant="warning">DRAFT</x-status-badge></div>
                                @endif
                            </td>
                            <td>
                                <div class="nis-mono fw-semibold">{{ $p->passport_number_masked }}</div>
                                <div class="small text-muted">{{ $p->issuingCountry?->iso3 }} • {{ $p->passportType?->code }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $p->holder?->full_name }}</div>
                                <div class="small text-muted">{{ $p->holder?->nationality?->nationality ?? $p->holder?->nationality?->name }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $p->recoveryRecord?->recoveryCountry?->name ?? '—' }}</div>
                                <div class="text-muted">{{ $p->recoveryRecord?->category?->name ?? '—' }}</div>
                            </td>
                            <td class="small">
                                @if($p->currentStorageLocation)
                                    <span class="nis-mono">{{ $p->currentStorageLocation->location_code }}</span>
                                @else
                                    <span class="text-muted">{{ $p->currentCustodian ? 'Custodian: '.$p->currentCustodian->service_number : 'Not in Vault' }}</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :variant="$p->operational_status->badgeVariant()">
                                    {{ $p->operational_status->label() }}
                                </x-status-badge>
                                @if($p->has_legal_hold)
                                    <div class="mt-1"><x-status-badge variant="danger">LEGAL HOLD</x-status-badge></div>
                                @elseif($p->has_investigative_hold)
                                    <div class="mt-1"><x-status-badge variant="danger">INV. HOLD</x-status-badge></div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if($p->is_draft)
                                    <a href="{{ route('passports.edit-draft', $p) }}" class="btn-nis-primary btn-nis-sm">Resume Draft</a>
                                @else
                                    <a href="{{ route('passports.show', $p) }}" class="btn-nis-secondary btn-nis-sm">Open Record</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($passports->hasPages())
                <div class="p-3 border-top">
                    {{ $passports->links('pagination::bootstrap-5') }}
                </div>
            @endif
        @endif
    </x-panel>
@endsection
