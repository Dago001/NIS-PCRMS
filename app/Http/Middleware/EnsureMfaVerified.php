<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $exemptRoutes = ['mfa.challenge', 'mfa.verify', 'mfa.setup', 'mfa.enable', 'logout', 'password.change', 'password.change.update'];
        if ($request->routeIs($exemptRoutes)) {
            return $next($request);
        }

        if ($user->mfa_enabled && ! $request->session()->get('mfa_verified', false)) {
            return redirect()->route('mfa.challenge');
        }

        if (! $user->mfa_enabled && $user->requiresMfa()) {
            return redirect()->route('mfa.setup')->with('warning', 'Multi-factor authentication is mandatory for your role. Please complete MFA enrolment.');
        }

        return $next($request);
    }
}
