@extends('layouts.guest')

@section('title', 'Complete Password Reset')

@section('content')
    @php($minLen = $passwordMinLength ?? \App\Support\NisValidation::passwordMinLength())
    <h1 class="h5 fw-bold mb-1">Set New Officer Password</h1>
    <p class="small mb-3" style="color:var(--nis-text-secondary);">Password must be at least {{ $minLen }} characters and include a letter, a number (0–9), and a special character.</p>

    @if($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.update') }}" data-prevent-double-submit data-password-policy data-min-length="{{ $minLen }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label for="username" class="form-label">NIS Service Number (5 Digits) <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light nis-mono fw-semibold" style="border-color:var(--nis-border-strong);color:var(--nis-green-dark);">NIS</span>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username', $username ?? '') }}"
                    class="form-control nis-mono fw-semibold"
                    required
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    minlength="5"
                    maxlength="5"
                    data-digits-only="5"
                    placeholder="e.g. 10001"
                >
            </div>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">New Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-input>
                <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password" aria-label="Toggle password visibility">
                    <i data-lucide="eye" style="width:16px;height:16px;"></i>
                </button>
            </div>
            <ul class="nis-pwd-checklist mt-2 mb-0" aria-live="polite">
                <li data-check="length">At least {{ $minLen }} characters</li>
                <li data-check="letter">Contains a letter (A–Z or a–z)</li>
                <li data-check="number">Contains a number (0–9)</li>
                <li data-check="symbol">Contains a special character (!@#$%^&amp;*)</li>
            </ul>
        </div>
        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="{{ $minLen }}" autocomplete="new-password" data-policy-confirm>
                <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="password_confirmation" aria-label="Toggle password visibility">
                    <i data-lucide="eye" style="width:16px;height:16px;"></i>
                </button>
            </div>
            <div class="nis-pwd-match small mt-1" data-policy-match></div>
        </div>

        <button type="submit" class="btn-nis-primary w-100">Reset Password</button>
    </form>
@endsection
