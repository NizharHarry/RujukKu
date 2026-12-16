<?php

namespace App\Http\Middleware;

use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/**
 * Sama seperti middleware stateful Sanctum, tetapi hanya untuk dashboard web.
 *
 * Aplikasi pasien versi web (Flutter, disajikan di /app) berjalan di host
 * yang sama dengan dashboard, sehingga Sanctum akan menganggapnya "frontend
 * stateful" dan mewajibkan CSRF (HTTP 419). Aplikasi pasien memakai Bearer
 * token, jadi permintaan dari /app atau yang membawa Bearer token
 * diperlakukan sebagai permintaan API biasa.
 */
class EnsureDashboardRequestsAreStateful extends EnsureFrontendRequestsAreStateful
{
    public static function fromFrontend($request)
    {
        if ($request->bearerToken()) {
            return false;
        }

        $referer = (string) $request->headers->get('referer');
        $path = (string) parse_url($referer, PHP_URL_PATH);

        if ($path === '/app' || str_starts_with($path, '/app/')) {
            return false;
        }

        return parent::fromFrontend($request);
    }
}
