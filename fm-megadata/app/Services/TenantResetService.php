<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Safe reset tenant: backup WAJIB dulu (file JSON di disk, survive
 * DB wipe), lalu hapus semua data tenant dan re-seed data default.
 *
 * Urutan wipe mengikuti constraint FK:
 * journal_lines → journals → assets → journal_template_lines →
 * journal_templates → signatories → tax_rates →
 * accounts → periods → personal_access_tokens → activity_log →
 * sessions → users.
 */
class TenantResetService
{
    public function __construct(
        protected TenantBackupService $backups,
        protected TenantOnboardingService $onboarding,
    ) {}

    /**
     * Reset penuh tenant.
     *
     * @param  array{admin_name: string, admin_email: string, admin_password: string}  $newAdmin
     * @return array{backup: array, counts: array<string, int>}
     */
    public function reset(Tenant $tenant, array $newAdmin, ?User $actor = null): array
    {
        // 1. Backup wajib — jika gagal, reset dibatalkan total.
        $backup = $this->backups->create($tenant);

        // 2. Wipe + re-seed dalam satu transaction.
        DB::transaction(function () use ($tenant, $newAdmin) {
            $this->wipe($tenant);

            $this->onboarding->seedDefaults($tenant, $newAdmin);
        });

        // 3. Audit log SETELAH transaction — log di dalam transaction
        //    ikut ter-wipe, jadi harus dicatat setelah commit.
        activity('platform')
            ->performedOn($tenant)
            ->causedBy($actor)
            ->withProperties([
                'backup_file' => $backup['filename'],
                'backup_counts' => $backup['counts'],
            ])
            ->log('Tenant direset: '.$tenant->name);

        return [
            'backup' => $backup,
            'counts' => $backup['counts'],
        ];
    }

    /**
     * Hapus semua baris data milik tenant, pakai query builder
     * (bypass TenantScope/BelongsToTenant) dengan where tenant_id
     * eksplisit sesuai urutan FK.
     */
    protected function wipe(Tenant $tenant): void
    {
        $id = $tenant->id;

        DB::table('invoices')->where('tenant_id', $id)->update(['journal_id' => null]);
        DB::table('journal_lines')->where('tenant_id', $id)->delete();
        DB::table('journals')->where('tenant_id', $id)->delete();
        DB::table('invoice_items')->where('tenant_id', $id)->delete();
        DB::table('invoices')->where('tenant_id', $id)->delete();
        DB::table('voucher_sequences')->where('tenant_id', $id)->delete();
        DB::table('assets')->where('tenant_id', $id)->delete();
        DB::table('journal_template_lines')->where('tenant_id', $id)->delete();
        DB::table('journal_templates')->where('tenant_id', $id)->delete();
        DB::table('signatories')->where('tenant_id', $id)->delete();
        DB::table('tax_rates')->where('tenant_id', $id)->delete();
        DB::table('cash_flow_codes')->where('tenant_id', $id)->delete();
        DB::table('accounts')->where('tenant_id', $id)->delete();
        DB::table('periods')->where('tenant_id', $id)->delete();

        // personal_access_tokens tidak punya tenant_id — cari via tokenable.
        $userIds = DB::table('users')->where('tenant_id', $id)->pluck('id');
        DB::table('personal_access_tokens')
            ->where('tokenable_type', (new User)->getMorphClass())
            ->whereIn('tokenable_id', $userIds)
            ->delete();

        DB::table('activity_log')->where('tenant_id', $id)->delete();

        // sessions tidak punya FK ke users — hapus via user_id.
        DB::table('sessions')->whereIn('user_id', $userIds)->delete();

        DB::table('users')->where('tenant_id', $id)->delete();
    }
}
