<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            $user->refresh();
            $version = (int) ($user->auth_version ?? 1);
            $sessionVersion = $request->session()->get('auth.security_version');
            $persistedLogin = $request->session()->has(Auth::guard('web')->getName());
            $sessionUser = $request->session()->get('auth.security_user');
            // An explicitly supplied non-session identity (e.g. Auth::once) is fresh authentication.
            // Persisted web/remember logins must never adopt a changed epoch or another user's tuple.
            $freshIdentity = ! $persistedLogin && ($sessionVersion === null || ($sessionUser !== null && (string) $sessionUser !== (string) $user->id));
            if (! $user->accountReady() || (! $freshIdentity && $sessionVersion !== null && (int) $sessionVersion !== $version)
                || ($sessionVersion === null && $version > 1 && $persistedLogin)
                || ($persistedLogin && $sessionUser !== null && (string) $sessionUser !== (string) $user->id)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->route('login');
            }
            $request->session()->put('auth.security_version', $version);
            $request->session()->put('auth.security_user', $user->id);
        }

        return $next($request);
    }
}
