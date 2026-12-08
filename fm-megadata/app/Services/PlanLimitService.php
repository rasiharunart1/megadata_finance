<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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

        $current = $this->usersOf($tenant);

        return $current < $max;
    }

    /**
     * Jurnal yang dihitung kuota paket (FIN-009): jurnal buatan pengguna bertipe transaksi/penyesuaian
     * (termasuk invoice) yang dibuat bulan ini. Jurnal sistem (saldo awal, penutup, penyusutan) dan
     * jurnal pembalik tidak dihitung, karena proses akhir bulan tidak boleh terhenti oleh kuota.
     */
    public const QUOTA_TYPES = ['transaction', 'adjustment'];

    /**
     * Apakah jurnal bertipe ini boleh dibuat? Jurnal sistem selalu boleh. Bila dipanggil di dalam
     * DB::transaction, baris perusahaan dikunci agar dua simpan bersamaan tidak sama-sama lolos kuota.
     */
    public function canCreateJournal(?Tenant $tenant = null, string $type = 'transaction'): bool
    {
        $tenant ??= TenantContext::tenant();

        if ($tenant === null || $tenant->plan_id === null || ! in_array($type, self::QUOTA_TYPES, true)) {
            return true;
        }

        $max = $tenant->plan?->max_journals_per_month;

        if ($max === null) {
            return true;
        }

        if (DB::transactionLevel() > 0) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->first();
        }

        return $this->journalsThisMonth($tenant) < $max;
    }

    /**
     * Hitungan selalu dijalankan di konteks perusahaan yang dihitung. Tanpa ini, Super Admin yang sedang
     * membuka perusahaan A dan menambah user untuk perusahaan B akan menghitung B lewat scope A (hasil 0),
     * sehingga batas paket B terlewati.
     */
    private function usersOf(Tenant $tenant): int
    {
        return TenantContext::runForTenant($tenant->id, fn () => User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'super_admin')
            ->count());
    }

    private function journalsThisMonth(Tenant $tenant): int
    {
        return TenantContext::runForTenant($tenant->id, fn () => Journal::where('tenant_id', $tenant->id)
            ->where('created_at', '>=', Carbon::now()->startOfMonth())
            ->whereIn('type', self::QUOTA_TYPES)
            ->whereNull('reversed_journal_id')
            ->count());
    }

    public function userUsage(Tenant $tenant): array
    {
        $max = $tenant->plan?->max_users;
        $current = $this->usersOf($tenant);

        return [
            'current' => $current,
            'max' => $max,
            'remaining' => $max === null ? null : max(0, $max - $current),
        ];
    }

    public function journalUsage(Tenant $tenant): array
    {
        $max = $tenant->plan?->max_journals_per_month;
        $current = $this->journalsThisMonth($tenant);

        return [
            'current' => $current,
            'max' => $max,
            'remaining' => $max === null ? null : max(0, $max - $current),
        ];
    }
}
