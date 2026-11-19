<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna dengan role yang diwajibkan 2FA (config security.two_factor.required_roles)
 * diarahkan ke halaman pengaturan 2FA sampai selesai mengaktifkannya.
 */
class RequireTwoFactorSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->requiresTwoFactor() || $user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Aktifkan autentikasi dua faktor terlebih dahulu.');
        }

        return redirect()->route('two-factor.show')
            ->with('error', 'Role Anda wajib memakai autentikasi dua faktor. Selesaikan pengaturan berikut untuk melanjutkan.');
    }
}
