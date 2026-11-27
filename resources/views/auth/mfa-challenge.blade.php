@extends('layouts.guest')

@section('title', 'MFA Verification')

@section('content')
    <h1 class="h5 fw-bold mb-1">Two-Factor Verification</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Enter the 6-digit code from your authenticator app or a one-time recovery code.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('mfa.verify') }}" data-prevent-double-submit>
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label">Authenticator or Recovery Code</label>
            <input type="text" id="code" name="code" class="form-control nis-mono text-center" style="font-size:18px;letter-spacing:0.15em;" required autofocus autocomplete="one-time-code" placeholder="000000">
        </div>
        <button type="submit" class="btn-nis-primary w-100">Verify & Continue</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">Cancel and Sign Out</button>
    </form>
@endsection
