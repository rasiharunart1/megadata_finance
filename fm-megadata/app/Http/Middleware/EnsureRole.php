<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * Hirarki role: master_admin > super_admin > admin > operator.
     * Route menetapkan level minimum (role paling rendah yang boleh masuk);
     * semua role di atasnya otomatis lolos.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Role yang diizinkan (level minimum = role tertinggi di daftar)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Master admin punya akses penuh ke semua fitur tenant.
        if ($user?->isMasterAdmin()) {
            return $next($request);
        }

        if (! $user) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Level hirarki: makin kecil makin tinggi wewenang.
        $levels = [
            'master_admin' => 0,
            'super_admin' => 1,
            'admin' => 2,
            'operator' => 3,
        ];

        // Bar minimum = role dengan wewenang terendah di daftar yang diizinkan.
        $required = max(array_map(
            fn (string $role) => $levels[$role] ?? 99,
            $roles
        ));

        $userLevel = $levels[$user->role] ?? 99;

        if ($userLevel > $required) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
