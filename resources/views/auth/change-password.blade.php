@php
    $isForced = $isForcedOnboarding ?? (bool) (auth()->user()?->must_change_password ?? false);
    $needsMfa = $needsMfaSetup ?? (bool) (! (auth()->user()?->mfa_enabled ?? false) && (auth()->user()?->requiresMfa() ?? false));
    $minLen = $passwordMinLength ?? \App\Support\NisValidation::passwordMinLength();
@endphp

@if($isForced)
    @extends('layouts.guest')

    @section('title', 'Set Personal Password — First-Time Login')

    @section('content')
        <div class="nis-onboarding-steps mb-3" aria-label="First-time login steps">
            <div class="nis-onboarding-step is-active">
                <span class="nis-step-num">1</span>
                <span>Change Password</span>
            </div>
            @if($needsMfa)
                <div class="nis-onboarding-step">
                    <span class="nis-step-num">2</span>
                    <span>Google Authenticator</span>
                </div>
            @endif
        </div>

        <h1 class="h5 fw-bold mb-1">First-Time Password Change Required</h1>
        <p class="small mb-3" style="color:var(--nis-text-secondary);">
            Welcome, <strong>{{ auth()->user()->name }}</strong> (NIS <span class="nis-mono">{{ auth()->user()->service_number }}</span>). Set your personal password before continuing{{ $needsMfa ? ' to Google Authenticator setup' : '' }}.
        </p>

        @if($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <form method="POST" action="{{ route('password.change.update') }}" data-prevent-double-submit data-password-policy data-min-length="{{ $minLen }}">
            @csrf
            <div class="mb-3">
                <label for="current_password" class="form-label">Current / Initial Password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                    <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="current_password" aria-label="Toggle password visibility">
                        <i data-lucide="eye" style="width:16px;height:16px;"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">New Personal Password <span class="text-danger">*</span></label>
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

            <button type="submit" class="btn-nis-primary w-100">
                <i data-lucide="save" style="width:16px;height:16px;"></i>
                <span>{{ $needsMfa ? 'Save Password & Setup Google Authenticator' : 'Update Password & Continue' }}</span>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">Cancel and Sign Out</button>
        </form>
    @endsection
@else
    @extends('layouts.app')

    @section('title', 'Change Password')
    @section('page_title', 'Change Password')

    @section('content')
        <x-page-header title="Change Officer Password" subtitle="Updating your password automatically invalidates all other active sessions." />

        <div class="row g-3 align-items-stretch">
            <div class="col-12 col-lg-6">
                <x-panel title="Password Policy & Update" icon="key-round" class="h-100 mb-0">
                    <p class="small mb-3" style="color:var(--nis-text-secondary);">
                        Password must be at least <strong>{{ $minLen }} characters</strong> and combine a <strong>letter</strong>, a <strong>number (0–9)</strong>, and a <strong>special character</strong>.
                    </p>

                    <form method="POST" action="{{ route('password.change.update') }}" data-prevent-double-submit data-password-policy data-min-length="{{ $minLen }}">
                        @csrf
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                                <button type="button" class="btn btn-outline-secondary nis-pwd-toggle" data-toggle-password="current_password" aria-label="Toggle password visibility">
                                    <i data-lucide="eye" style="width:16px;height:16px;"></i>
                                </button>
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
                        <button type="submit" class="btn-nis-primary">
                            <i data-lucide="save" style="width:16px;height:16px;"></i>
                            <span>Update Password</span>
                        </button>
                    </form>
                </x-panel>
            </div>

            <div class="col-12 col-lg-6">
                <div class="nis-panel h-100 mb-0 overflow-hidden">
                    <x-auth-showcase :compact="true" badge="Account Security & Credential Hygiene" />
                </div>
            </div>
        </div>
    @endsection
@endif
