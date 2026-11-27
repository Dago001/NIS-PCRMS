@extends('layouts.guest')

@section('title', 'Reset Password Request')

@section('content')
    <h1 class="h5 fw-bold mb-1">Password Reset Request</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Enter your 5-digit NIS Service Number to issue an expiring reset token to your registered official email.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-prevent-double-submit>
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
                    class="form-control nis-mono fw-semibold"
                    required
                    autofocus
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    minlength="5"
                    maxlength="5"
                    data-digits-only="5"
                    placeholder="e.g. 10001"
                >
            </div>
            <div class="form-text">Digits 0–9 only, exactly 5 digits.</div>
        </div>

        <button type="submit" class="btn-nis-primary w-100">Request Expiring Reset Token</button>
        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none" style="color:var(--nis-green);">Back to Officer Sign In</a>
        </div>
    </form>
@endsection
