@extends('layouts.app')

@section('title', 'QR Label - '.$passport->tracking_number)
@section('page_title', 'Printable Passport QR Label')

@section('content')
    <x-page-header title="Printable Archival Identification Label" :subtitle="$passport->tracking_number">
        <x-slot:actions>
            <a href="{{ route('passports.show', $passport) }}" class="btn-nis-secondary no-print">Back to Dossier</a>
            <button type="button" onclick="window.print()" class="btn-nis-secondary no-print">Print Label</button>
            <a href="{{ route('passports.qr-label', ['passport' => $passport, 'pdf' => 1]) }}" class="btn-nis-primary no-print">Download Label PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="nis-panel mx-auto" style="max-width:440px;">
        <div class="nis-panel-body">
            <div class="d-flex align-items-center gap-3">
                <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" alt="Opaque QR Tag" style="width:130px;height:130px;border:1px solid var(--nis-border);padding:4px;flex-shrink:0;">
                <div class="min-w-0">
                    <div class="fw-bold small" style="color:var(--nis-green-dark);">NIGERIA IMMIGRATION SERVICE</div>
                    <div class="text-muted" style="font-size:11px;">DOCUMENT FRAUD UNIT - ARCHIVAL TAG</div>
                    <div class="nis-mono fw-bold mt-2" style="font-size:16px;">{{ $passport->tracking_number }}</div>
                    <div class="small mt-1">Type: {{ $passport->passportType->code }} ({{ $passport->issuingCountry->iso3 }})</div>
                    <div class="nis-mono small text-muted mt-1">{{ $passport->currentStorageLocation?->location_code ?? 'UNASSIGNED SLOT' }}</div>
                    <div class="text-muted mt-2" style="font-size:10px;">NIS DOCUMENT FRAUD UNIT - AUTHORISED SCAN ONLY</div>
                </div>
            </div>
        </div>
    </div>
@endsection
