<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun dengan password sementara/awal dari administrator harus mengganti password lebih dulu.
 */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('password.force', 'password.force.update', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Anda harus mengganti password terlebih dahulu.');
        }

        return redirect()->route('password.force')
            ->with('error', 'Demi keamanan, ganti password sementara Anda sebelum melanjutkan.');
    }
}
