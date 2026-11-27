@extends('layouts.app')

@section('title', 'Registration Acknowledgement - '.$passport->tracking_number)
@section('page_title', 'Registration Acknowledgement')

@section('content')
    <x-page-header title="Official Registration Acknowledgement" :subtitle="'Tracking Reference: '.$passport->tracking_number">
        <x-slot:actions>
            <a href="{{ route('passports.show', $passport) }}" class="btn-nis-secondary no-print">Back to Dossier</a>
            <button type="button" onclick="window.print()" class="btn-nis-secondary no-print">Print</button>
            <a href="{{ route('passports.acknowledgement', ['passport' => $passport, 'pdf' => 1]) }}" class="btn-nis-primary no-print">Download Official PDF</a>
        </x-slot:actions>
    </x-page-header>

    <x-panel>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/nis-logo.png') }}" alt="NIS Logo" class="nis-logo-img nis-logo-md" width="48" height="48">
                <div>
                    <div class="fw-bold" style="font-size:17px;color:var(--nis-green-dark);">NIGERIA IMMIGRATION SERVICE</div>
                    <div class="fw-semibold">DOCUMENT FRAUD UNIT - PASSPORT CUSTODY & RECORDS MANAGEMENT</div>
                    <div class="small text-muted">OFFICIAL PASSPORT INTAKE & REGISTRATION ACKNOWLEDGEMENT</div>
                </div>
            </div>
            <div class="text-sm-end">
                <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" alt="Opaque QR Tracking Tag" style="width:96px;height:96px;border:1px solid var(--nis-border);padding:4px;">
                <div class="nis-mono fw-bold small mt-1">{{ $passport->tracking_number }}</div>
            </div>
        </div>

        <div class="nis-dl-grid cols-3 mb-4">
            <div class="nis-dl-item"><div class="nis-dl-label">Tracking Reference</div><div class="nis-dl-value nis-mono fw-bold">{{ $passport->tracking_number }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Passport No. (Masked)</div><div class="nis-dl-value nis-mono">{{ $passport->passport_number_masked }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Document Type</div><div class="nis-dl-value">{{ $passport->passportType->name }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Holder Full Name</div><div class="nis-dl-value">{{ $passport->holder->full_name }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Issuing Country</div><div class="nis-dl-value">{{ $passport->issuingCountry->name }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Recovery Category / Country</div><div class="nis-dl-value">{{ $passport->recoveryRecord?->category?->name }} ({{ $passport->recoveryRecord?->recoveryCountry?->name }})</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Date Received</div><div class="nis-dl-value">{{ $passport->date_received?->format('d M Y') }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Receiving Officer</div><div class="nis-dl-value">{{ $passport->receivingOfficer?->display_identity }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Physical Storage Slot</div><div class="nis-dl-value nis-mono">{{ $passport->currentStorageLocation?->location_code ?? 'Pending Assignment' }}</div></div>
        </div>

        <div class="pt-3 border-top small text-muted">
            Generated electronically by NIS-PCRMS on {{ now()->format('d M Y H:i:s T') }}. This acknowledgement confirms physical intake into Nigeria Immigration Service custody.
        </div>
    </x-panel>
@endsection
