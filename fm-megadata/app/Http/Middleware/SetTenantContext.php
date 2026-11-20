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
        // Super Admin SaaS terkunci ke satu perusahaan saat sedang "masuk" ke perusahaan itu.
        // API token tidak punya session: super admin lewat API tanpa konteks perusahaan.
        $selectedTenantId = $request->hasSession() ? $request->session()->get('tenant_context_id') : null;

        TenantContext::applyForUser($request->user(), is_numeric($selectedTenantId) ? (int) $selectedTenantId : null);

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
