<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FIN-014: halaman data perusahaan (jurnal, akun, laporan, periode, dll.) wajib punya konteks perusahaan.
 *
 * Super Admin yang belum "masuk" ke satu perusahaan berjalan tanpa konteks; TenantScope lalu tidak menyaring
 * apa pun sehingga data semua perusahaan tercampur. Middleware ini menolak permintaan seperti itu:
 * web diarahkan ke daftar perusahaan, API dijawab 409. Pengguna biasa tidak terpengaruh.
 */
class EnsureCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isSuperAdmin() && TenantContext::id() === null) {
            $message = 'Pilih perusahaan dulu (buka perusahaannya di daftar, lalu klik "Kelola Perusahaan Ini") sebelum membuka data keuangan.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 409);
            }

            return redirect()->route('platform.tenants.index')->with('warning', $message);
        }

        return $next($request);
    }
}
