<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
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
     * Filter berdasarkan role pengguna pelaku (causer).
     */
    public function scopeByCauserRole(Builder $query, ?string $role): Builder
    {
        if (! in_array($role, ['super_admin', 'admin', 'owner'], true)) {
            return $query;
        }

        $ids = User::withoutGlobalScopes()->where('role', $role)->pluck('id');

        return $query->where('causer_type', User::class)->whereIn('causer_id', $ids);
    }

    /**
     * Filter rentang waktu. Nilai berupa tanggal (Y-m-d) mencakup seluruh hari;
     * nilai berupa tanggal-jam (datetime-local) dipakai persis.
     */
    public function scopeBetweenTimestamps(Builder $query, ?string $from, ?string $to): Builder
    {
        $parse = function (?string $value, bool $end): ?Carbon {
            if ($value === null || trim($value) === '') {
                return null;
            }

            try {
                $date = Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }

            $dateOnly = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value));

            return $dateOnly ? ($end ? $date->endOfDay() : $date->startOfDay()) : $date;
        };

        if ($start = $parse($from, false)) {
            $query->where('created_at', '>=', $start);
        }
        if ($stop = $parse($to, true)) {
            $query->where('created_at', '<=', $stop);
        }

        return $query;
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
