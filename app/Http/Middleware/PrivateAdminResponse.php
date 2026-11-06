<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PrivateAdminResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        // Authenticated thumbnails/picker reads must not consume feedback for the next page.
        if (($request->isMethod('GET') || $request->isMethod('HEAD')) && $response->isSuccessful()
            && $request->hasSession() && ! str_contains(strtolower($response->headers->get('Content-Type', '')), 'text/html')) {
            $request->session()->reflash();
        }
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
