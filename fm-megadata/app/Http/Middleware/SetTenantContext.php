<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Set tenant context per request:
 * - super_admin SaaS: pakai session tenant_context_id (tenant yang dipilih via switcher)
 * - user biasa: pakai user->tenant_id
 * Context null = platform mode (super admin SaaS belum pilih tenant) atau user tanpa tenant.
 */
class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuperAdmin() && $user->tenant_id === null) {
            // Super Admin SaaS: boleh lintas perusahaan di platform mode (RLS bypass),
            // tetapi terkunci ke satu perusahaan saat sedang "masuk" ke perusahaan itu.
            TenantContext::allowPlatformAccess(true);
            // API token tidak punya session: super admin lewat API tanpa konteks perusahaan.
            $tenantId = $request->hasSession() ? $request->session()->get('tenant_context_id') : null;
            TenantContext::set(is_numeric($tenantId) ? (int) $tenantId : null);
        } elseif ($user?->tenant_id) {
            TenantContext::allowPlatformAccess(false);
            TenantContext::set((int) $user->tenant_id);
        } else {
            // Tamu atau pengguna tanpa perusahaan: tanpa konteks, database menolak baris bertenant.
            TenantContext::allowPlatformAccess(false);
            TenantContext::set(null);
        }

        return $next($request);
    }

    /**
     * Setelah respons terkirim, kembalikan koneksi ke kondisi aman agar konteks tidak terbawa
     * ke request berikutnya (koneksi persisten / pooling).
     */
    public function terminate(Request $request, Response $response): void
    {
        if (config('security.rls.enabled')) {
            TenantContext::reset();
        }
    }
}
