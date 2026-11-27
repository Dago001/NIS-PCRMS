<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MfaController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditService $audit
    ) {}

    public function showSetup(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $secret = $request->session()->get('mfa_pending_secret') ?? $this->totp->generateSecret();
        $request->session()->put('mfa_pending_secret', $secret);

        $uri = $this->totp->getProvisioningUri('NIS-PCRMS', $user->service_number, $secret);
        $qrSvg = (string) QrCode::format('svg')->size(200)->margin(1)->generate($uri);

        return view('auth.mfa-setup', [
            'user' => $user,
            'secret' => $secret,
            'qrSvg' => $qrSvg,
            'recoveryCodes' => $request->session()->get('mfa_new_recovery_codes'),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $secret = $request->session()->get('mfa_pending_secret');
        if (! $secret || ! $this->totp->verifyCode($secret, $validated['code'])) {
            return back()->withErrors(['code' => 'The 6-digit authenticator verification code is invalid.']);
        }

        /** @var User $user */
        $user = $request->user();
        $recoveryCodes = $this->totp->generateRecoveryCodes(8);

        $user->update([
            'mfa_enabled' => true,
            'mfa_secret' => $secret,
            'mfa_recovery_codes' => $recoveryCodes,
            'mfa_confirmed_at' => now(),
        ]);

        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_verified', true);
        $request->session()->flash('mfa_new_recovery_codes', $recoveryCodes);

        $this->audit->log(
            category: 'auth',
            action: 'mfa_enabled',
            description: "Officer {$user->display_identity} enrolled and verified TOTP Multi-Factor Authentication.",
            auditable: $user,
            actor: $user
        );

        return redirect()->route('mfa.setup')->with('success', 'Multi-Factor Authentication is now active. Store your one-time recovery codes securely.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->requiresMfa() && config('nis.security.enforce_mfa')) {
            return back()->withErrors(['current_password' => 'MFA is mandatory for your role and cannot be disabled.']);
        }

        $user->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_confirmed_at' => null,
        ]);

        $this->audit->log(
            category: 'auth',
            action: 'mfa_disabled',
            description: "Officer {$user->display_identity} disabled TOTP Multi-Factor Authentication.",
            auditable: $user,
            actor: $user
        );

        return redirect()->route('mfa.setup')->with('status', 'Multi-Factor Authentication has been disabled.');
    }

    public function showChallenge(): View
    {
        return view('auth.mfa-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $input = strtoupper(trim($validated['code']));

        $verified = false;
        if ($user->mfa_secret && $this->totp->verifyCode($user->mfa_secret, $input)) {
            $verified = true;
        } elseif (is_array($user->mfa_recovery_codes) && in_array($input, $user->mfa_recovery_codes, true)) {
            $verified = true;
            $remaining = array_values(array_diff($user->mfa_recovery_codes, [$input]));
            $user->update(['mfa_recovery_codes' => $remaining]);
        }

        if (! $verified) {
            LoginHistory::create([
                'user_id' => $user->id,
                'identifier_attempted' => $user->service_number,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'status' => 'mfa_failed',
                'failure_reason' => 'Invalid TOTP / recovery code',
                'occurred_at' => now(),
            ]);

            $this->audit->log(
                category: 'auth',
                action: 'mfa_failed',
                description: "Failed MFA challenge attempt for officer {$user->display_identity}.",
                auditable: $user,
                actor: $user
            );

            return back()->withErrors(['code' => 'Invalid authentication or recovery code.']);
        }

        $request->session()->put('mfa_verified', true);
        $request->session()->regenerate();

        $this->audit->log(
            category: 'auth',
            action: 'mfa_verified',
            description: "Officer {$user->display_identity} passed MFA verification.",
            auditable: $user,
            actor: $user
        );

        return redirect()->intended(route('dashboard'));
    }
}
