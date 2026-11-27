@extends('layouts.guest')

@section('title', 'Google Authenticator Setup')

@section('content')
    <h1 class="h5 fw-bold mb-1">Link Google Authenticator</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">
        Scan the QR code with Google Authenticator and enter the verification code below.
    </p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <div class="text-center p-3 bg-light border rounded mb-3">
        <div class="d-inline-block p-2 bg-white border rounded">{!! $qrSvg !!}</div>
        <div class="nis-dl-label mt-2">Setup Key</div>
        <div class="nis-mono small fw-semibold user-select-all text-break">{{ $secret }}</div>
    </div>

    <form method="POST" action="{{ route('mfa.enable') }}" data-prevent-double-submit>
        @csrf
        <div class="mb-4">
            <label for="code" class="form-label">Verification Code</label>
            <input
                type="text"
                id="code"
                name="code"
                class="form-control nis-mono text-center fw-bold"
                style="font-size:20px;letter-spacing:0.25em;"
                maxlength="6"
                minlength="6"
                pattern="[0-9]{6}"
                inputmode="numeric"
                autocomplete="one-time-code"
                data-digits-only="6"
                required
                autofocus
                placeholder="000000"
            >
        </div>
        <button type="submit" class="btn-nis-primary w-100">
            <span>Verify &amp; Activate</span>
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">Sign Out</button>
    </form>
@endsection
