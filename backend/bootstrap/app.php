<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
        |--------------------------------------------------------------------------
        | CUSTOM MIDDLEWARE ALIASES
        |--------------------------------------------------------------------------
        */

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        /*
         * Dashboard web (sesi login petugas) memanggil /api/* yang sama
         * dengan aplikasi mobile. Permintaan dari domain stateful Sanctum
         * diautentikasi lewat cookie sesi + CSRF; aplikasi mobile tetap
         * memakai Bearer token — termasuk versi web-nya di /app (lihat
         * EnsureDashboardRequestsAreStateful).
         */
        $middleware->api(prepend: [
            \App\Http\Middleware\EnsureDashboardRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
        |--------------------------------------------------------------------------
        | API JSON RESPONSES
        |--------------------------------------------------------------------------
        */

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->create();
