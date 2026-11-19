<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*', headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);

        // Production answers only to its own host name (no Host-header poisoning).
        // Read from config at request time, so it also works with cached config.
        $middleware->trustHosts(at: fn() => app()->environment('production')
            ? array_filter([parse_url((string) config('app.url'), PHP_URL_HOST)])
            : [], subdomains: false);

        // After TrustProxies (appended, not prepended), so X-Forwarded-Proto from the
        // host's load balancer is honoured and HTTPS requests are not redirected in a loop.
        $middleware->append(\App\Http\Middleware\ForceHttps::class);

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\LogSlowRequests::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();