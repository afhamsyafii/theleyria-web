<?php

namespace App\Http\Middleware;

use App\Support\SecurityHeaders;
use Closure;
use Illuminate\Http\Request;

class BrowserSecurity
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->isProduction() && strtolower($request->getHost()) !== strtolower((string) parse_url(config('app.url'), PHP_URL_HOST))) {
            abort(400);
        }

        return SecurityHeaders::apply($next($request), $request);
    }
}
