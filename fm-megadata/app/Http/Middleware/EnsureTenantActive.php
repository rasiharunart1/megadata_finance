<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokir pengguna perusahaan yang belum boleh memakai aplikasi:
 * - perusahaan disuspend (is_active = false): 403;
 * - perusahaan daftar mandiri yang menunggu persetujuan atau ditolak: diarahkan ke halaman status;
 * - perusahaan yang masa coba gratisnya habis: diarahkan ke halaman status sampai pembayaran dikonfirmasi.
 * Super Admin SaaS selalu lolos (butuh akses untuk menyetujui/reaktivasi).
 */
class EnsureTenantActive
{
    /** Rute yang tetap boleh dibuka saat perusahaan belum disetujui atau trial-nya habis. */
    private const PENDING_ALLOWED_ROUTES = ['registration.status', 'logout', 'profile.edit', 'profile.update', 'password.update'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isSuperAdmin() && $user->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);

            if ($tenant && $tenant->isSuspended()) {
                abort(403, 'Akun organisasi Anda sedang dinonaktifkan. Hubungi administrator platform.');
            }

            if ($tenant && ! $tenant->isApproved() && ! $request->routeIs(...self::PENDING_ALLOWED_ROUTES)) {
                if ($request->expectsJson()) {
                    abort(403, 'Perusahaan Anda belum disetujui administrator platform.');
                }

                return redirect()->route('registration.status');
            }

            if ($tenant && $tenant->isTrialExpired() && ! $request->routeIs(...self::PENDING_ALLOWED_ROUTES)) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    abort(403, 'Masa coba gratis perusahaan Anda sudah berakhir. Hubungi administrator platform untuk pembayaran paket.');
                }

                return redirect()->route('registration.status');
            }
        }

        return $next($request);
    }
}
