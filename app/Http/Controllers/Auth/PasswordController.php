<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Support\NisValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showChangeForm(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isForcedOnboarding = (bool) $user->must_change_password
            || ($user->requiresMfa() && (! $user->mfa_enabled || ! $request->session()->get('mfa_verified', false)));

        $view = $isForcedOnboarding
            ? 'auth.change-password-onboarding'
            : 'auth.change-password';

        return view($view, [
            'isForcedOnboarding' => $isForcedOnboarding,
            'needsMfaSetup' => ! $user->mfa_enabled && $user->requiresMfa(),
            'passwordMinLength' => NisValidation::passwordMinLength(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => NisValidation::passwordRules(confirmed: true, differentFromCurrent: true),
        ], NisValidation::messages());

        /** @var User $user */
        $user = $request->user();
        $wasFirstTime = (bool) $user->must_change_password;

        $user->update([
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
            'must_change_password' => false,
        ]);

        // Invalidate all other sessions and regenerate current session after password change
        Auth::logoutOtherDevices($validated['password']);
        $request->session()->regenerate();

        $this->audit->log(
            category: 'auth',
            action: 'password_changed',
            description: "Officer {$user->display_identity} changed their password and invalidated other active sessions.",
            auditable: $user,
            actor: $user
        );

        // First-time onboarding Step 2: mandatory Google Authenticator enrolment
        if (! $user->mfa_enabled && $user->requiresMfa()) {
            return redirect()->route('mfa.setup')
                ->with('success', 'Step 1 complete: password updated. Now complete Step 2 by linking Google Authenticator.');
        }

        // Returning user whose MFA challenge is still pending
        if ($user->mfa_enabled && ! $request->session()->get('mfa_verified', false)) {
            return redirect()->route('mfa.challenge')
                ->with('success', 'Password updated. Enter your 6-digit Google Authenticator code to continue.');
        }

        return redirect()->route('dashboard')->with('success', $wasFirstTime
            ? 'Your password has been set securely. Welcome to NIS-PCRMS.'
            : 'Your password has been updated securely and other sessions were invalidated.');
    }

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => NisValidation::nisNumberRules(required: true),
        ], NisValidation::messages());

        $nisNumber = trim($validated['username']);
        $user = User::where('service_number', $nisNumber)->where('account_status', 'active')->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => strtolower($user->email)],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            $this->audit->log(
                category: 'auth',
                action: 'password_reset_requested',
                description: "Password reset token issued for officer {$user->service_number} (expires in 30 minutes).",
                auditable: $user,
                actor: $user
            );
        }

        // Uniform response to prevent account enumeration
        return back()->with('status', 'If a matching active 5-digit NIS service number exists, a secure expiring reset instruction has been issued to the officer\'s registered email.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'username' => $request->query('username', ''),
            'passwordMinLength' => NisValidation::passwordMinLength(),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'username' => NisValidation::nisNumberRules(required: true),
            'password' => NisValidation::passwordRules(confirmed: true),
        ], NisValidation::messages());

        $nisNumber = trim($validated['username']);
        $user = User::where('service_number', $nisNumber)->first();

        if (! $user) {
            return back()->withErrors(['username' => 'This password reset token is invalid or has expired.'])->onlyInput('username');
        }

        $email = strtolower($user->email);
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($validated['token'], $record->token) || now()->diffInMinutes($record->created_at) > 30) {
            return back()->withErrors(['username' => 'This password reset token is invalid or has expired.'])->onlyInput('username');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
            'must_change_password' => false,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        $this->audit->log(
            category: 'auth',
            action: 'password_reset_completed',
            description: "Officer {$user->display_identity} completed password reset using expiring token.",
            auditable: $user,
            actor: $user
        );

        return redirect()->route('login')->with('status', 'Password has been reset successfully. Sign in with your 5-digit NIS number and new password.');
    }
}
