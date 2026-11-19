<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman pengaturan 2FA hanya tersedia bila fitur dinyalakan (TWO_FACTOR_ENABLED=true).
 */
class EnsureTwoFactorFeature
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('security.two_factor.enabled'), 404);

        return $next($request);
    }
}
