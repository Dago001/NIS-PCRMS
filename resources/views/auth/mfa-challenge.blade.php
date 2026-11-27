@extends('layouts.guest')

@section('title', 'Google Authenticator Verification')

@section('content')
    <h1 class="h5 fw-bold mb-1">Google Authenticator Verification</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">
        Signed in as <strong class="nis-mono">NIS {{ auth()->user()?->service_number }}</strong>. Enter the 6-digit code from your <strong>Google Authenticator</strong> app to access NIS-PCRMS.
    </p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('mfa.verify') }}" data-prevent-double-submit>
        @csrf
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="code" class="form-label mb-0" data-mfa-label>6-Digit Google Authenticator Code <span class="text-danger">*</span></label>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" style="color:var(--nis-green);" data-mfa-mode-toggle>
                    Use recovery code
                </button>
            </div>
            <input
                type="text"
                id="code"
                name="code"
                class="form-control nis-mono text-center fw-bold"
                style="font-size:20px;letter-spacing:0.25em;"
                required
                autofocus
                inputmode="numeric"
                maxlength="6"
                pattern="[0-9]{6}"
                autocomplete="one-time-code"
                data-digits-only="6"
                data-mfa-code-input
                placeholder="000000"
            >
            <div class="form-text" data-mfa-help>Enter the 6 numeric digits shown in Google Authenticator.</div>
        </div>
        <button type="submit" class="btn-nis-primary w-100">
            <i data-lucide="shield-check" style="width:16px;height:16px;"></i>
            <span>Verify &amp; Sign In</span>
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">Cancel and Sign Out</button>
    </form>
@endsection
