<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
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
            'identifier' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $identifier = trim($validated['identifier']);
        $throttleKey = Str::transliterate(strtolower($identifier).'|'.$request->ip());

        $maxAttempts = max(3, (int) SystemSetting::getValue('max_login_attempts', config('nis.security.max_login_attempts', 5)));
        $lockoutMinutes = max(5, (int) SystemSetting::getValue('lockout_minutes', config('nis.security.lockout_minutes', 15)));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->recordLoginAttempt(null, $identifier, $request, 'locked', 'IP/identifier rate limit exceeded');

            return back()->withErrors([
                'identifier' => "Too many failed sign-in attempts. Please wait {$seconds} seconds before trying again.",
            ])->onlyInput('identifier');
        }

        // Allow login by official email OR NIS service number (always individual officer account)
        $user = User::query()
            ->where('email', strtolower($identifier))
            ->orWhere('service_number', strtoupper($identifier))
            ->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);
            $this->recordLoginAttempt(null, $identifier, $request, 'failed', 'Invalid credentials');

            return back()->withErrors([
                'identifier' => 'The provided credentials do not match our officer records.',
            ])->onlyInput('identifier');
        }

        if ($user->isLocked()) {
            $until = $user->locked_until?->diffForHumans() ?? 'administrator review';
            $this->recordLoginAttempt($user, $identifier, $request, 'locked', 'Account currently locked');

            return back()->withErrors([
                'identifier' => "This officer account is temporarily locked ({$until}). Contact the System Administrator if assistance is required.",
            ])->onlyInput('identifier');
        }

        if (! $user->isActive()) {
            $this->recordLoginAttempt($user, $identifier, $request, 'failed', "Account status is {$user->account_status}");

            return back()->withErrors([
                'identifier' => 'This officer account is inactive or suspended. Contact the System Administrator.',
            ])->onlyInput('identifier');
        }

        if (! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);
            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes($lockoutMinutes);
            }
            $user->update($updates);

            $this->recordLoginAttempt($user, $identifier, $request, $attempts >= $maxAttempts ? 'locked' : 'failed', 'Incorrect password');

            $this->audit->log(
                category: 'auth',
                action: $attempts >= $maxAttempts ? 'account_locked' : 'login_failed',
                description: "Failed authentication attempt ({$attempts}/{$maxAttempts}) for officer {$user->service_number}.",
                auditable: $user,
                metadata: ['attempts' => $attempts, 'ip' => $request->ip()],
                actor: $user
            );

            return back()->withErrors([
                'identifier' => 'The provided credentials do not match our officer records.',
            ])->onlyInput('identifier');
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
        $request->session()->put('mfa_verified', ! $user->mfa_enabled);

        $this->recordLoginAttempt($user, $identifier, $request, 'success', null);

        $this->audit->log(
            category: 'auth',
            action: 'login_success',
            description: "Officer {$user->display_identity} signed in.",
            auditable: $user,
            metadata: ['mfa_enabled' => $user->mfa_enabled],
            actor: $user
        );

        if ($user->mfa_enabled) {
            return redirect()->route('mfa.challenge');
        }

        if ($user->requiresMfa()) {
            return redirect()->route('mfa.setup');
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
            $this->recordLoginAttempt($user, $user->email, $request, 'logout', null);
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
