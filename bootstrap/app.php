<?php

use App\Http\Middleware\AdminAuthorization;
use App\Http\Middleware\BrowserSecurity;
use App\Http\Middleware\EnsureActiveSession;
use App\Http\Middleware\SitePublicResponse;
use App\Support\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(SubstituteBindings::class, AdminAuthorization::class);
        $middleware->prependToPriorityList(AdminAuthorization::class, EnsureActiveSession::class);
        $middleware->append(BrowserSecurity::class);
        $middleware->web(append: [EnsureActiveSession::class, AuthenticateSession::class, SitePublicResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(fn ($response) => SecurityHeaders::apply($response, request()));
    })->create();
