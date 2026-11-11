<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    use BelongsToTenant;

    /**
     * Scope untuk menyembunyikan aktivitas super admin dan log platform dari log tenant.
     */
    public function scopeHideSuperAdmin(Builder $query): Builder
    {
        $superAdminIds = User::withoutGlobalScopes()
            ->where('role', 'super_admin')
            ->pluck('id');

        return $query->where('log_name', '!=', 'platform')
            ->where(function ($q) use ($superAdminIds) {
                $q->whereNull('causer_id')
                    ->orWhere('causer_type', '!=', User::class)
                    ->orWhereNotIn('causer_id', $superAdminIds);
            });
    }

    /**
     * Scope untuk mengambil log platform SaaS (tanpa tenant).
     */
    public function scopePlatformOnly(Builder $query): Builder
    {
        return $query->whereNull('tenant_id');
    }

    /**
     * Scope untuk mengambil log tenant spesifik atau semua tenant.
     */
    public function scopeForTenant(Builder $query, ?int $tenantId = null): Builder
    {
        if ($tenantId === null) {
            return $query->whereNotNull('tenant_id');
        }

        return $query->where('tenant_id', $tenantId);
    }
}

