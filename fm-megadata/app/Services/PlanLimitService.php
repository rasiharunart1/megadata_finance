<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;

/**
 * Enforcement limit paket: max_users & max_journals_per_month.
 * Context null (platform mode / test) = unlimited.
 * Limit null di plan = unlimited.
 */
class PlanLimitService
{
    public function canAddUser(?Tenant $tenant = null): bool
    {
        $tenant ??= TenantContext::tenant();

        if ($tenant === null || $tenant->plan_id === null) {
            return true;
        }

        $max = $tenant->plan?->max_users;

        if ($max === null) {
            return true;
        }

        $current = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'master_admin')
            ->count();

        return $current < $max;
    }

    public function canCreateJournal(?Tenant $tenant = null): bool
    {
        $tenant ??= TenantContext::tenant();

        if ($tenant === null || $tenant->plan_id === null) {
            return true;
        }

        $max = $tenant->plan?->max_journals_per_month;

        if ($max === null) {
            return true;
        }

        $startOfMonth = Carbon::now()->startOfMonth();

        $current = Journal::where('tenant_id', $tenant->id)
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        return $current < $max;
    }

    public function userUsage(Tenant $tenant): array
    {
        $max = $tenant->plan?->max_users;
        $current = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'master_admin')
            ->count();

        return [
            'current' => $current,
            'max' => $max,
            'remaining' => $max === null ? null : max(0, $max - $current),
        ];
    }

    public function journalUsage(Tenant $tenant): array
    {
        $max = $tenant->plan?->max_journals_per_month;
        $startOfMonth = Carbon::now()->startOfMonth();
        $current = Journal::where('tenant_id', $tenant->id)
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        return [
            'current' => $current,
            'max' => $max,
            'remaining' => $max === null ? null : max(0, $max - $current),
        ];
    }
}
