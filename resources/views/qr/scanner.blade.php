@extends('layouts.app')

@section('title', 'QR Scanner')
@section('page_title', 'QR Scanner')

@push('scripts')
    @vite(['resources/js/qr-scanner.js'])
@endpush

@section('content')
    <x-page-header title="QR Scanner" />

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-panel title="Camera Scanner">
                <div id="qrScannerStatus" class="nis-alert nis-alert-info">
                    Click Start to activate the camera scanner.
                </div>

                <div class="nis-qr-viewport mx-auto mb-3">
                    <video id="qrVideoPreview" playsinline muted></video>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6">
                        <label for="cameraDeviceSelect" class="form-label">Camera</label>
                        <select id="cameraDeviceSelect" class="form-select" disabled>
                            <option value="">Default Camera</option>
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
            <x-panel title="Manual Lookup">
                <form id="qrLookupForm" method="POST" action="{{ route('qr.lookup') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="manualReferenceInput" class="form-label">Tracking Reference or QR Token</label>
                        <input type="text" id="manualReferenceInput" name="reference" value="{{ old('reference') }}" class="form-control nis-mono" required placeholder="DFU-2026-000001">
                    </div>
                    <button type="submit" class="btn-nis-primary w-100">
                        <span>Find Record</span>
                    </button>
                </form>
            </x-panel>
        </div>
    </div>
@endsection
