@extends('layouts.guest')

@section('title', 'Officer Sign In')

@section('content')
    <h1 class="h5 fw-bold mb-1">Officer Authentication</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Sign in with your 5-digit NIS Service Number and password. Google Authenticator verification is required.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" data-prevent-double-submit novalidate>
        @csrf
        <div class="mb-3">
            <label for="username" class="form-label">NIS Service Number (5 Digits) <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light nis-mono fw-semibold" style="border-color:var(--nis-border-strong);color:var(--nis-green-dark);">NIS</span>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    class="form-control nis-mono fw-semibold @error('username') is-invalid @enderror"
                    required
                    autofocus
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    minlength="5"
                    maxlength="5"
                    autocomplete="username"
                    data-digits-only="5"
                    placeholder="e.g. 10001"
                    aria-describedby="nisNumberHelp"
                >
            </div>
            <div id="nisNumberHelp" class="form-text">Digits 0–9 only, exactly 5 digits.</div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label mb-1">Password <span class="text-danger">*</span></label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color:var(--nis-green);">Forgot password?</a>
            </div>
            <div class="input-group">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                >
                <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password" aria-label="Show or hide password">
                    <i data-lucide="eye" style="width:16px;height:16px;"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-nis-primary w-100 mt-2">
            <i data-lucide="lock" style="width:16px;height:16px;"></i>
            <span>Continue to Verification</span>
        </button>

        <div class="nis-auth-hint mt-3">
            <div class="d-flex align-items-start gap-2">
                <i data-lucide="shield-check" style="width:16px;height:16px;color:var(--nis-green);flex-shrink:0;margin-top:2px;"></i>
                <div class="small" style="color:var(--nis-text-secondary);">
                    <strong>First-time sign-in:</strong> You will change your initial password and link Google Authenticator.<br>
                    <strong>Returning officers:</strong> Enter your 5-digit NIS number, password, then your 6-digit Google Authenticator code.
                </div>
            </div>
        </div>
    </form>
@endsection
