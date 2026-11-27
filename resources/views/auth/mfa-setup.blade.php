@extends('layouts.app')

@section('title', 'Google Authenticator')
@section('page_title', 'Google Authenticator')

@section('content')
    <x-page-header title="Google Authenticator" />

    @if(!empty($recoveryCodes))
        <x-alert type="warning" title="Save Your Recovery Codes">
            <p class="mb-2 small">These codes are shown once. Save them offline in case you lose access to your device:</p>
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($recoveryCodes as $rc)
                    <span class="nis-mono px-2 py-1 bg-white border rounded fw-semibold">{{ $rc }}</span>
                @endforeach
            </div>
            <a href="{{ route('dashboard') }}" class="btn-nis-primary btn-nis-sm">
                <span>Continue to Dashboard</span>
            </a>
        </x-alert>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-panel title="Authenticator Status">
                @if($user->mfa_enabled)
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <x-status-badge variant="success">ACTIVE</x-status-badge>
                        <span class="small text-muted">Confirmed {{ $user->mfa_confirmed_at?->format('d M Y H:i') }}</span>
                    </div>
                    <p class="small mb-0">Google Authenticator is linked to your account.</p>

                    @if(!config('nis.security.enforce_mfa', true))
                        <form method="POST" action="{{ route('mfa.disable') }}" class="border-top mt-3 pt-3">
                            @csrf
                            <div class="mb-3" style="max-width:340px;">
                                <label for="current_password" class="form-label">Confirm Current Password to Disable</label>
                                <input type="password" id="current_password" name="current_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn-nis-danger btn-nis-sm">Disable Google Authenticator</button>
                        </form>
                    @endif
                @else
                    <p class="small mb-3">Scan this QR code with <strong>Google Authenticator</strong>, then enter the generated 6-digit code to activate MFA.</p>

                    <div class="d-flex flex-column flex-sm-row align-items-start gap-4 mb-3">
                        <div class="p-2 bg-white border rounded">{!! $qrSvg !!}</div>
                        <div>
                            <div class="nis-dl-label">Setup Key</div>
                            <div class="nis-mono p-2 bg-light border rounded mb-3 user-select-all">{{ $secret }}</div>
                            <form method="POST" action="{{ route('mfa.enable') }}">
                                @csrf
                                <div class="mb-3">
                                    <label for="code" class="form-label">Verification Code</label>
                                    <input type="text" id="code" name="code" class="form-control nis-mono" maxlength="6" minlength="6" pattern="[0-9]{6}" inputmode="numeric" data-digits-only="6" required placeholder="000000">
                                </div>
                                <button type="submit" class="btn-nis-primary">
                                    <span>Verify &amp; Activate</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
@endsection
