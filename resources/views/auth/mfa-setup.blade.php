@php
    $onboarding = ($isOnboarding ?? false) || (! empty($recoveryCodes) && ! session('mfa_setup_completed_before'));
@endphp

@if($isOnboarding ?? false)
    @extends('layouts.guest')

    @section('title', 'Link Google Authenticator — Step 2 of 2')

    @section('content')
        <div class="nis-onboarding-steps mb-3" aria-label="First-time login steps">
            <div class="nis-onboarding-step is-done">
                <span class="nis-step-num">✓</span>
                <span>Password Set</span>
            </div>
            <div class="nis-onboarding-step is-active">
                <span class="nis-step-num">2</span>
                <span>Google Authenticator</span>
            </div>
        </div>

        <h1 class="h5 fw-bold mb-1">Link Google Authenticator</h1>
        <p class="small mb-3" style="color:var(--nis-text-secondary);">
            Scan the QR code below with the <strong>Google Authenticator</strong> app on your phone, then enter the 6-digit code to activate your account.
        </p>

        @if($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <div class="text-center p-3 bg-light border rounded mb-3">
            <div class="d-inline-block p-2 bg-white border rounded">{!! $qrSvg !!}</div>
            <div class="nis-dl-label mt-2">Or enter this setup key manually</div>
            <div class="nis-mono small fw-semibold user-select-all text-break">{{ $secret }}</div>
        </div>

        <form method="POST" action="{{ route('mfa.enable') }}" data-prevent-double-submit>
            @csrf
            <div class="mb-3">
                <label for="code" class="form-label">6-Digit Google Authenticator Code <span class="text-danger">*</span></label>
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
                <div class="form-text">Digits 0–9 only, 6 digits from Google Authenticator.</div>
            </div>
            <button type="submit" class="btn-nis-primary w-100">
                <i data-lucide="shield-check" style="width:16px;height:16px;"></i>
                <span>Verify &amp; Activate Google Authenticator</span>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">Cancel and Sign Out</button>
        </form>
    @endsection
@else
    @extends('layouts.app')

    @section('title', 'Google Authenticator Security')
    @section('page_title', 'Google Authenticator (MFA)')

    @section('content')
        <x-page-header title="Google Authenticator (TOTP MFA)" subtitle="Mandatory two-factor protection for all Nigeria Immigration Service officer accounts." />

        @if(!empty($recoveryCodes))
            <x-alert type="warning" title="Store Your One-Time Recovery Codes Securely">
                <p class="mb-2 small">These codes are shown once. Save them offline in case your Google Authenticator device is unavailable:</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach($recoveryCodes as $rc)
                        <span class="nis-mono px-2 py-1 bg-white border rounded fw-semibold">{{ $rc }}</span>
                    @endforeach
                </div>
                <a href="{{ route('dashboard') }}" class="btn-nis-primary btn-nis-sm">
                    <i data-lucide="arrow-right-circle" style="width:15px;height:15px;"></i>
                    <span>Continue to NIS-PCRMS Dashboard</span>
                </a>
            </x-alert>
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-7">
                <x-panel title="Google Authenticator Status" icon="shield-check">
                    @if($user->mfa_enabled)
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <x-status-badge variant="success">GOOGLE AUTHENTICATOR ACTIVE</x-status-badge>
                            <span class="small text-muted">Confirmed {{ $user->mfa_confirmed_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="small mb-3">Every sign-in requires your 5-digit NIS Service Number, password, and a 6-digit code from Google Authenticator.</p>

                        @if(!config('nis.security.enforce_mfa', true))
                            <form method="POST" action="{{ route('mfa.disable') }}" class="border-top pt-3">
                                @csrf
                                <div class="mb-3" style="max-width:340px;">
                                    <label for="current_password" class="form-label">Confirm Current Password to Disable</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn-nis-danger btn-nis-sm">Disable Google Authenticator</button>
                            </form>
                        @else
                            <div class="small text-muted border-top pt-2">
                                Mandatory Institutional Policy: Google Authenticator cannot be disabled on active NIS accounts.
                            </div>
                        @endif
                    @else
                        <p class="small mb-3">Scan this QR code with <strong>Google Authenticator</strong>, then enter the generated 6-digit code to activate MFA.</p>

                        <div class="d-flex flex-column flex-sm-row align-items-start gap-4 mb-3">
                            <div class="p-2 bg-white border rounded">{!! $qrSvg !!}</div>
                            <div>
                                <div class="nis-dl-label">Manual Entry Secret Key</div>
                                <div class="nis-mono p-2 bg-light border rounded mb-3 user-select-all">{{ $secret }}</div>
                                <form method="POST" action="{{ route('mfa.enable') }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="code" class="form-label">6-Digit Google Authenticator Code</label>
                                        <input type="text" id="code" name="code" class="form-control nis-mono" maxlength="6" minlength="6" pattern="[0-9]{6}" inputmode="numeric" data-digits-only="6" required placeholder="000000">
                                    </div>
                                    <button type="submit" class="btn-nis-primary">
                                        <i data-lucide="shield-check" style="width:16px;height:16px;"></i>
                                        <span>Verify &amp; Enable Google Authenticator</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </x-panel>
            </div>
        </div>
    @endsection
@endif
