<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public static function apply(Response $response, Request $request): Response
    {
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', $request->is('forgot-password', 'reset-password', 'reset-password/*') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        // Preserve stricter image/email policies. Do not break Alpine's existing inline/eval usage.
        if (! $h->has('Content-Security-Policy')) {
            $h->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'");
        }
        $h->set('Content-Security-Policy-Report-Only', "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://unpkg.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net https://unpkg.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https://images.unsplash.com https://i.ytimg.com https://www.google-analytics.com; font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net https://cdnjs.cloudflare.com; connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://www.googletagmanager.com; frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com https://player.vimeo.com; media-src 'self'; worker-src 'self' blob:");
        if (app()->isProduction() && $request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->is('admin', 'admin/*', 'login', 'register', 'forgot-password', 'reset-password', 'reset-password/*', 'profile', 'confirm-password', 'verify-email', 'verify-email/*', 'email/verification-notification')) {
            $h->set('Cache-Control', 'no-store, private');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->is('photographs/*')) {
            $h->set('Cache-Control', 'no-store, max-age=0');
            $h->set('Surrogate-Control', 'no-store');
        }

        return $response;
    }
}
