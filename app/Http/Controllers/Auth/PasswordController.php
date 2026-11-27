<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showChangeForm(): View
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $minLength = max(12, (int) config('nis.security.password_min_length', 12));

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min($minLength)->mixedCase()->numbers()->symbols()],
        ]);

        /** @var User $user */
        $user = $request->user();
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

        return redirect()->route('dashboard')->with('success', 'Your password has been updated securely and other sessions were invalidated.');
    }

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->where('account_status', 'active')->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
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
        return back()->with('status', 'If a matching active NIS officer email exists, a secure expiring reset instruction has been issued.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $minLength = max(12, (int) config('nis.security.password_min_length', 12));

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min($minLength)->mixedCase()->numbers()->symbols()],
        ]);

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($validated['token'], $record->token) || now()->diffInMinutes($record->created_at) > 30) {
            return back()->withErrors(['email' => 'This password reset token is invalid or has expired.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Unable to reset password for this account.']);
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

        return redirect()->route('login')->with('status', 'Password has been reset successfully. Sign in with your new password.');
    }
}
