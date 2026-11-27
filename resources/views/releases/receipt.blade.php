@extends('layouts.app')

@section('title', 'Release Receipt '.$receipt->receipt_number)
@section('page_title', 'Official Release Receipt')

@section('content')
    <x-page-header :title="'Official Release Receipt: '.$receipt->receipt_number" :subtitle="'Passport '.$receipt->passport->tracking_number.' - Released '.$receipt->issued_at->format('d M Y H:i')">
        <x-slot:actions>
            <a href="{{ route('passports.show', $receipt->passport) }}" class="btn-nis-secondary no-print">Passport Dossier</a>
            <button type="button" onclick="window.print()" class="btn-nis-secondary no-print">Print Receipt</button>
            <a href="{{ route('releases.receipt', ['receipt' => $receipt, 'pdf' => 1]) }}" class="btn-nis-primary no-print">Download Official PDF</a>
        </x-slot:actions>
    </x-page-header>

    <x-panel>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/nis-logo.png') }}" alt="NIS Logo" class="nis-logo-img nis-logo-md" width="48" height="48">
                <div>
                    <div class="fw-bold" style="font-size:17px;color:var(--nis-green-dark);">NIGERIA IMMIGRATION SERVICE</div>
                    <div class="fw-semibold">DOCUMENT FRAUD UNIT - OFFICIAL PASSPORT RELEASE RECEIPT</div>
                    <div class="small text-muted nis-mono">Receipt No: {{ $receipt->receipt_number }} - Request Ref: {{ $receipt->releaseRequest->request_ref }}</div>
                </div>
            </div>
            <div class="text-sm-end">
                <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" alt="Receipt Verification QR" style="width:96px;height:96px;border:1px solid var(--nis-border);padding:4px;">
            </div>
        </div>

        <div class="nis-dl-grid cols-3 mb-3">
            <div class="nis-dl-item"><div class="nis-dl-label">Passport Tracking Ref</div><div class="nis-dl-value nis-mono fw-bold">{{ $receipt->passport->tracking_number }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Passport No. (Masked)</div><div class="nis-dl-value nis-mono">{{ $receipt->passport->passport_number_masked }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Passport Holder</div><div class="nis-dl-value">{{ $receipt->passport->holder->full_name }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Claimant / Recipient</div><div class="nis-dl-value fw-semibold">{{ $receipt->claimant_full_name }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Recipient ID Verified</div><div class="nis-dl-value">{{ $receipt->claimant_id_type }} ({{ $receipt->claimant_id_masked }})</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Date & Time of Release</div><div class="nis-dl-value">{{ $receipt->issued_at->format('d M Y H:i:s T') }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Approving Officer</div><div class="nis-dl-value">{{ $receipt->approver?->display_identity ?? '-' }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Releasing Officer</div><div class="nis-dl-value">{{ $receipt->releaser?->display_identity }}</div></div>
            <div class="nis-dl-item"><div class="nis-dl-label">Acknowledgement Hash</div><div class="nis-dl-value nis-mono small">{{ substr($receipt->recipient_acknowledgement_hash, 0, 20) }}…</div></div>
        </div>

        <div class="p-3 bg-light border rounded mb-3 small">
            <div class="nis-dl-label">Recipient Collection Acknowledgement</div>
            <div>{{ $receipt->acknowledgement_statement }}</div>
        </div>

        <div class="small text-muted">
            Full custody, investigation, and release history for {{ $receipt->passport->tracking_number }} is permanently preserved in the Nigeria Immigration Service NIS-PCRMS audit archive.
        </div>
    </x-panel>
@endsection
