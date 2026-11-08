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
            $tenantId = $request->session()->get('tenant_context_id');
            TenantContext::set(is_numeric($tenantId) ? (int) $tenantId : null);
        } elseif ($user?->tenant_id) {
            TenantContext::set((int) $user->tenant_id);
        } else {
            TenantContext::set(null);
        }

        return $next($request);
    }
}
