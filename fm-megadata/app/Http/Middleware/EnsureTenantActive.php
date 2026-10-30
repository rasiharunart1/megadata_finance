<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokir user tenant yang suspended (tenant is_active = false).
 * Master admin selalu lolos (butuh akses untuk reaktivasi).
 */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isMasterAdmin() && $user->tenant_id) {
            $tenant = \App\Models\Tenant::find($user->tenant_id);

            if ($tenant && $tenant->isSuspended()) {
                abort(403, 'Akun organisasi Anda sedang dinonaktifkan. Hubungi administrator platform.');
            }
        }

        return $next($request);
    }
}
