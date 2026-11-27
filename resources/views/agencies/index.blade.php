@extends('layouts.app')

@section('title', 'Foreign Agencies & Diplomatic Missions')
@section('page_title', 'Foreign Agencies & Missions')

@section('content')
    <x-page-header
        title="Foreign Agencies & Nigerian Diplomatic Missions"
        subtitle="Manage international law enforcement partners, border forces, and Nigerian diplomatic missions transmitting recovered passports."
    />

    <ul class="nav nis-tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-agencies" type="button">Foreign Agencies ({{ $agencies->total() }})</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-missions" type="button">Diplomatic Missions ({{ $missions->count() }})</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-agencies">
            @can('agencies.manage')
                <x-panel title="Register Foreign Agency" icon="plus-circle">
                    <form method="POST" action="{{ route('agencies.store') }}" class="row g-2">
                        @csrf
                        <div class="col-6 col-md-2"><label class="form-label">Code *</label><input type="text" name="code" class="form-control nis-mono" required placeholder="UK-NCA"></div>
                        <div class="col-12 col-md-4"><label class="form-label">Agency Name *</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-6 col-md-3"><label class="form-label">Agency Type *</label>
                            <select name="agency_type" class="form-select" required>
                                @foreach(['Immigration Authority', 'Border Force', 'Police / Law Enforcement', 'Airport Security', 'Customs', 'INTERPOL / International', 'Ministry of Foreign Affairs', 'Other'] as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3"><label class="form-label">Country *</label>
                            <select name="country_id" class="form-select" required>@foreach($countries as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        </div>
                        <div class="col-6 col-md-3"><label class="form-label">City</label><input type="text" name="city" class="form-control"></div>
                        <div class="col-6 col-md-3"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control"></div>
                        <div class="col-6 col-md-3"><label class="form-label">Official Email (Encrypted)</label><input type="email" name="contact_email" class="form-control"></div>
                        <div class="col-6 col-md-3 d-flex align-items-end"><button type="submit" class="btn-nis-primary w-100">Add Foreign Agency</button></div>
                    </form>
                </x-panel>
            @endcan

            <x-panel title="Registered Foreign Agencies" icon="globe-2" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Code</th><th>Agency Name</th><th>Type</th><th>Country / City</th><th>Passports Transmitted</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($agencies as $a)
                            <tr>
                                <td class="nis-mono fw-semibold">{{ $a->code }}</td>
                                <td class="fw-semibold">{{ $a->name }}</td>
                                <td class="small">{{ $a->agency_type }}</td>
                                <td class="small">{{ $a->country?->name }}{{ $a->city ? " ({$a->city})" : '' }}</td>
                                <td class="fw-semibold">{{ $a->recovery_records_count }}</td>
                                <td><x-status-badge :variant="$a->is_active ? 'success' : 'neutral'">{{ $a->is_active ? 'ACTIVE' : 'INACTIVE' }}</x-status-badge></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($agencies->hasPages())
                    <div class="p-3 border-top">{{ $agencies->links('pagination::bootstrap-5') }}</div>
                @endif
            </x-panel>
        </div>

        <div class="tab-pane fade" id="tab-missions">
            @can('agencies.manage')
                <x-panel title="Register Nigerian Diplomatic Mission" icon="plus-circle">
                    <form method="POST" action="{{ route('missions.store') }}" class="row g-2">
                        @csrf
                        <div class="col-6 col-md-2"><label class="form-label">Code *</label><input type="text" name="code" class="form-control nis-mono" required placeholder="EMB-VIE"></div>
                        <div class="col-12 col-md-4"><label class="form-label">Mission Name *</label><input type="text" name="name" class="form-control" required placeholder="Embassy of Nigeria, Vienna"></div>
                        <div class="col-6 col-md-2"><label class="form-label">Mission Type *</label>
                            <select name="mission_type" class="form-select" required>
                                <option value="Embassy">Embassy</option>
                                <option value="High Commission">High Commission</option>
                                <option value="Consulate General">Consulate General</option>
                                <option value="Permanent Mission">Permanent Mission</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2"><label class="form-label">Host Country *</label>
                            <select name="country_id" class="form-select" required>@foreach($countries as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        </div>
                        <div class="col-6 col-md-2"><label class="form-label">City *</label><input type="text" name="city" class="form-control" required></div>
                        <div class="col-12 d-flex justify-content-end"><button type="submit" class="btn-nis-primary btn-nis-sm">Add Diplomatic Mission</button></div>
                    </form>
                </x-panel>
            @endcan

            <x-panel title="Nigerian Diplomatic Missions" icon="landmark" :noPadding="true">
                <div class="nis-table-wrap">
                    <table class="nis-table">
                        <thead><tr><th>Code</th><th>Mission Name</th><th>Type</th><th>Host Country & City</th><th>Passports Transmitted</th></tr></thead>
                        <tbody>
                        @foreach($missions as $m)
                            <tr>
                                <td class="nis-mono fw-semibold">{{ $m->code }}</td>
                                <td class="fw-semibold">{{ $m->name }}</td>
                                <td class="small">{{ $m->mission_type }}</td>
                                <td class="small">{{ $m->country?->name }} — {{ $m->city }}</td>
                                <td class="fw-semibold">{{ $m->recovery_records_count }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>
@endsection
