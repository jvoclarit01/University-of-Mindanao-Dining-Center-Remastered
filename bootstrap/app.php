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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Live-session check: log out any user whose is_active flag was
        // cleared after their session was created. Ref: UMDC-ISP-2026-02 §4.10.d.2.
        //
        // ScopedIdleTimeout: per-role idle cap (cashier 15 min, others 30 min).
        // Ref: §4.10.e. Must run after EnsureUserIsActive so a deactivated user
        // is kicked first; before SecureHeaders so the redirect still gets headers.
        //
        // SecureHeaders: emit X-Frame-Options / X-Content-Type-Options / CSP /
        // HSTS (on HTTPS only) on every web response. Ref: §4.11.1.
        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\PasswordRotationNeeded::class,
            \App\Http\Middleware\ScopedIdleTimeout::class,
            \App\Http\Middleware\SecureHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
