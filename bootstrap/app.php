<?php

use App\Http\Middleware\BrowserSecurity;
use App\Http\Middleware\SitePublicResponse;
use App\Support\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\AdminAuthorization::class);
        $middleware->append(BrowserSecurity::class);
        $middleware->web(append: [AuthenticateSession::class, SitePublicResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(fn ($response) => SecurityHeaders::apply($response, request()));
    })->create();
