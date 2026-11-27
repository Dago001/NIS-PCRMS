@extends('layouts.app')

@section('title', 'QR Scanner & Lookup')
@section('page_title', 'QR Scanner & Reference Lookup')

@push('scripts')
    @vite(['resources/js/qr-scanner.js'])
@endpush

@section('content')
    <x-page-header
        title="Mobile QR Asset Scanner & Manual Lookup"
        subtitle="Scan any NIS-PCRMS opaque QR passport tag using your smartphone or desktop camera, or enter a tracking reference manually."
    />

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-panel title="Camera QR Scanner (ZXing)" icon="camera">
                <div id="qrScannerStatus" class="nis-alert nis-alert-info">
                    Click "Start Camera Scanner" to request camera access. Supports Android, iOS Safari/Chrome, and desktop webcams.
                </div>

                <div class="nis-qr-viewport mx-auto mb-3">
                    <video id="qrVideoPreview" playsinline muted></video>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6">
                        <label for="cameraDeviceSelect" class="form-label">Camera Device</label>
                        <select id="cameraDeviceSelect" class="form-select" disabled>
                            <option value="">Default Rear / Primary Camera</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3">
                        <button type="button" id="startQrScanBtn" class="btn-nis-primary w-100">
                            <i data-lucide="camera" style="width:15px;height:15px;"></i>
                            <span>Start</span>
                        </button>
                    </div>
                    <div class="col-6 col-sm-3">
                        <button type="button" id="stopQrScanBtn" class="btn-nis-secondary w-100" disabled>
                            <i data-lucide="square" style="width:15px;height:15px;"></i>
                            <span>Stop</span>
                        </button>
                    </div>
                </div>
            </x-panel>
        </div>

        <div class="col-12 col-lg-5">
            <x-panel title="Manual Tracking Reference Fallback" icon="search">
                <p class="small mb-3" style="color:var(--nis-text-secondary);">
                    If camera access is unavailable or denied, enter the passport DFU tracking reference (e.g. <span class="nis-mono">DFU-2026-000001</span>) or scanned token below.
                </p>

                <form id="qrLookupForm" method="POST" action="{{ route('qr.lookup') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="manualReferenceInput" class="form-label">Tracking Reference or Opaque QR Token</label>
                        <input type="text" id="manualReferenceInput" name="reference" value="{{ old('reference') }}" class="form-control nis-mono" required placeholder="DFU-2026-000001">
                    </div>
                    <button type="submit" class="btn-nis-primary w-100">
                        <i data-lucide="arrow-right-circle" style="width:16px;height:16px;"></i>
                        <span>Locate Authenticated Passport Record</span>
                    </button>
                </form>

                <div class="mt-4 pt-3 border-top small text-muted">
                    <div class="fw-semibold text-dark mb-1">QR Security Assurance</div>
                    NIS-PCRMS QR codes encode only an opaque random tracking token. No passport numbers, holder names, or personal data are ever stored inside printed QR labels.
                </div>
            </x-panel>
        </div>
    </div>
@endsection
