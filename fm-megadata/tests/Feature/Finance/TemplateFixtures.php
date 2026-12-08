<?php

namespace Tests\Feature\Finance;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ChartOfAccountsTemplateService;
use App\Services\TenantOnboardingService;
use App\Support\TenantContext;

/**
 * Perusahaan uji dengan COA template 39 akun dan Kode Arus Kas bawaan (seperti onboarding asli).
 * Data fiktif.
 */
final class TemplateFixtures
{
    /**
     * @return array{0: Tenant, 1: User}
     */
    public static function company(string $slug, bool $coaTemplate = true): array
    {
        $tenant = app(TenantOnboardingService::class)->createTenant([
            'name' => 'PT '.$slug,
            'company_name' => 'PT. Maju Mundur',
            'city' => 'Jakarta',
            'slug' => $slug,
            'plan_id' => null,
            'admin_name' => 'Admin '.$slug,
            'admin_email' => "admin@{$slug}.test",
            'admin_password' => 'Password#123',
        ]);

        // Onboarding tidak lagi memasang COA; fixture memasang template secara eksplisit.
        if ($coaTemplate) {
            TenantContext::set($tenant->id);
            try {
                app(ChartOfAccountsTemplateService::class)->install();
            } finally {
                TenantContext::forget();
            }
        }

        return [$tenant, User::where('email', "admin@{$slug}.test")->first()];
    }

    public static function within(Tenant $tenant, callable $callback): mixed
    {
        $previous = TenantContext::id();
        TenantContext::set($tenant->id);
        try {
            return $callback();
        } finally {
            TenantContext::set($previous);
        }
    }

    /** Pastikan periode bulan-bulan berikut ada dan terbuka. */
    public static function openPeriods(Tenant $tenant, int $year, array $months): void
    {
        self::within($tenant, function () use ($year, $months) {
            foreach ($months as $month) {
                Period::firstOrCreate(['year' => $year, 'month' => $month], ['status' => 'open']);
            }
        });
    }

    /** @return array<string, int> kode akun => id */
    public static function accountIds(Tenant $tenant): array
    {
        return self::within($tenant, fn () => Account::pluck('id', 'code')->all());
    }

    /** @return array<string, int> kode arus kas => id */
    public static function codeIds(Tenant $tenant): array
    {
        return self::within($tenant, fn () => CashFlowCode::pluck('id', 'code')->all());
    }
}
