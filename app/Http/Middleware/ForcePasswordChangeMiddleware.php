<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChangeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs(['password.change', 'password.change.update', 'logout'])) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'You must change your initial or temporary password before accessing the API.'], 403);
            }

            return redirect()->route('password.change')->with('warning', 'You must change your initial or temporary password before proceeding.');
        }

        return $next($request);
    }
}
