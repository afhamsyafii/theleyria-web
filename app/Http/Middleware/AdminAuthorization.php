<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminAuthorization
{
    public function handle(Request $request, Closure $next)
    {
        // Authorize fixed route capabilities before implicit private-model lookup can reveal existence.
        foreach ($request->route()->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'can:') && ! str_contains($middleware, ',')) {
                Gate::authorize(substr($middleware, 4));
            }
        }

        return $next($request);
    }
}
