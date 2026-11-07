<?php

namespace App\Http\Middleware;

use App\Services\SiteContent;
use Closure;
use Illuminate\Http\Request;

class SitePublicResponse
{
    public function handle(Request $request, Closure $next)
    {
        app()->forgetInstance(SiteContent::class);
        $response = $next($request);
        $name = $request->route()?->getName();
        if ($request->isMethod('GET') && ($request->path() === '/' || in_array($name, ['about', 'experience', 'contact', 'portfolio', 'stories', 'services', 'packages', 'journal', 'faq', 'privacy', 'terms', 'cookies', 'sitemap'], true) || preg_match('/^(portfolio|stories|services|packages|journal)\.show$/', $name ?? ''))) {
            $response->headers->set('Cache-Control', 'no-store, max-age=0');
            $response->headers->set('Surrogate-Control', 'no-store');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
