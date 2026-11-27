<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Support\NisValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => NisValidation::nisNumberRules(required: true),
            'password' => ['required', 'string', 'max:200'],
        ], NisValidation::messages());

        $nisNumber = trim($validated['username']);
        $throttleKey = Str::transliterate($nisNumber.'|'.$request->ip());

        $maxAttempts = max(3, (int) SystemSetting::getValue('max_login_attempts', config('nis.security.max_login_attempts', 5)));
        $lockoutMinutes = max(5, (int) SystemSetting::getValue('lockout_minutes', config('nis.security.lockout_minutes', 15)));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->recordLoginAttempt(null, $nisNumber, $request, 'locked', 'IP/NIS number rate limit exceeded');

            return back()->withErrors([
                'username' => "Too many failed sign-in attempts. Please wait {$seconds} seconds before trying again.",
            ])->onlyInput('username');
        }

        // Strict authentication by individual 5-digit NIS Service Number only
        $user = User::query()
            ->where('service_number', $nisNumber)
            ->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);
            $this->recordLoginAttempt(null, $nisNumber, $request, 'failed', 'Invalid credentials');

            return back()->withErrors([
                'username' => 'The provided NIS number or password does not match our officer records.',
            ])->onlyInput('username');
        }

        if ($user->isLocked()) {
            $until = $user->locked_until?->diffForHumans() ?? 'administrator review';
            $this->recordLoginAttempt($user, $nisNumber, $request, 'locked', 'Account currently locked');

            return back()->withErrors([
                'username' => "This officer account is temporarily locked ({$until}). Contact the System Administrator if assistance is required.",
            ])->onlyInput('username');
        }

        if (! $user->isActive()) {
            $this->recordLoginAttempt($user, $nisNumber, $request, 'failed', "Account status is {$user->account_status}");

            return back()->withErrors([
                'username' => 'This officer account is inactive or suspended. Contact the System Administrator.',
            ])->onlyInput('username');
        }

        if (! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);
            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes($lockoutMinutes);
            }
            $user->update($updates);

            $this->recordLoginAttempt($user, $nisNumber, $request, $attempts >= $maxAttempts ? 'locked' : 'failed', 'Incorrect password');

            $this->audit->log(
                category: 'auth',
                action: $attempts >= $maxAttempts ? 'account_locked' : 'login_failed',
                description: "Failed authentication attempt ({$attempts}/{$maxAttempts}) for officer {$user->service_number}.",
                auditable: $user,
                metadata: ['attempts' => $attempts, 'ip' => $request->ip()],
                actor: $user
            );

            return back()->withErrors([
                'username' => 'The provided NIS number or password does not match our officer records.',
            ])->onlyInput('username');
        }

        // Successful primary authentication
        RateLimiter::clear($throttleKey);
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        Auth::login($user, false); // No persistent remember-me cookies on government records terminal
        $request->session()->regenerate();
        $request->session()->put('mfa_verified', ! $user->mfa_enabled && ! $user->requiresMfa());

        $this->recordLoginAttempt($user, $nisNumber, $request, 'success', null);

        $this->audit->log(
            category: 'auth',
            action: 'login_success',
            description: "Officer {$user->display_identity} passed primary authentication.",
            auditable: $user,
            metadata: ['mfa_enabled' => $user->mfa_enabled, 'must_change_password' => $user->must_change_password],
            actor: $user
        );

        // First-time onboarding: Step 1 (Change Initial Password) -> Step 2 (Google Authenticator Enrolment)
        if ($user->must_change_password && ! $user->mfa_enabled) {
            return redirect()->route('password.change')
                ->with('warning', 'First-time sign-in: please set your personal password first, then link Google Authenticator.');
        }

        // Returning officer with Google Authenticator enrolled -> require 6-digit TOTP verification before dashboard
        if ($user->mfa_enabled) {
            return redirect()->route('mfa.challenge');
        }

        // Officer not yet enrolled in mandatory Google Authenticator
        if ($user->requiresMfa()) {
            return redirect()->route('mfa.setup')
                ->with('warning', 'Please link Google Authenticator to complete your account security setup.');
        }

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->recordLoginAttempt($user, $user->service_number, $request, 'logout', null);
            $this->audit->log(
                category: 'auth',
                action: 'logout',
                description: "Officer {$user->display_identity} signed out.",
                auditable: $user,
                actor: $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out securely.');
    }

    private function recordLoginAttempt(?User $user, string $identifier, Request $request, string $status, ?string $reason): void
    {
        LoginHistory::create([
            'user_id' => $user?->id,
            'identifier_attempted' => mb_substr($identifier, 0, 160),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'status' => $status,
            'failure_reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
