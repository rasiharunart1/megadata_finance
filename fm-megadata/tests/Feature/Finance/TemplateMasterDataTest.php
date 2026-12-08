<?php

/**
 * Fase 1 penyelarasan template Excel: COA template, Kode Arus Kas, Saldo Awal, Laba Periode Berjalan.
 * Data fiktif.
 */

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ChartOfAccountsTemplateService;
use App\Services\OpeningBalanceService;
use App\Services\TenantOnboardingService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

function makeTemplateTenant(string $slug, bool $coaTemplate = true): array
{
    $tenant = app(TenantOnboardingService::class)->createTenant([
        'name' => 'PT '.$slug,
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

function inTenant(Tenant $tenant, callable $callback): mixed
{
    TenantContext::set($tenant->id);
    try {
        return $callback();
    } finally {
        TenantContext::forget();
    }
}

test('COA template memasang 39 akun beserta penandanya', function () {
    [$tenant] = makeTemplateTenant('maju-mundur');

    inTenant($tenant, function () {
        expect(Account::count())->toBe(39);

        $byCode = Account::get()->keyBy('code');
        expect($byCode['111001']->is_cash)->toBeTrue()
            ->and($byCode['112001']->is_cash)->toBeTrue()
            ->and($byCode['113001']->is_cash)->toBeFalse()
            ->and($byCode['121001']->category)->toBe('aset_tidak_lancar')
            ->and($byCode['220001']->category)->toBe('hutang')
            ->and($byCode['300003']->is_contra)->toBeTrue()
            ->and($byCode['300003']->normal_balance)->toBe('D')
            ->and($byCode['300004']->is_retained_earnings)->toBeTrue()
            ->and($byCode['300005']->is_current_earnings)->toBeTrue()
            ->and($byCode['400003']->is_contra)->toBeTrue()
            ->and($byCode['400004']->is_contra)->toBeTrue()
            ->and($byCode['600014']->category)->toBe('biaya_operasional')
            ->and($byCode['800002']->category)->toBe('beban_lain');

        expect($byCode['111001']->typeLabel())->toBe('Cash/Bank')
            ->and($byCode['113001']->typeLabel())->toBe('Piutang')
            ->and($byCode['121004']->typeLabel())->toBe('Aktiva Tetap')
            ->and($byCode['300005']->typeLabel())->toBe('Laba')
            ->and(Account::currentEarnings()->code)->toBe('300005')
            ->and(Account::retainedEarnings()->code)->toBe('300004');

        // Kategori setiap akun template sama dengan yang ditebak dari kodenya.
        foreach ($byCode as $code => $account) {
            expect(Account::categoryForCode($code))->toBe($account->category);
        }
    });
});

test('onboarding tanpa COA template tidak membuat akun, tetapi Kode Arus Kas bawaan tetap dipasang', function () {
    [$tenant] = makeTemplateTenant('kosong', coaTemplate: false);

    inTenant($tenant, function () {
        expect(Account::count())->toBe(0)
            ->and(CashFlowCode::count())->toBe(10)
            ->and(CashFlowCode::where('code', 'OPR-001')->value('activity'))->toBe('operasi')
            ->and(CashFlowCode::where('code', 'INV-001')->value('activity'))->toBe('investasi')
            ->and(CashFlowCode::where('code', 'FIN-001')->value('activity'))->toBe('pendanaan')
            ->and(CashFlowCode::where('code', 'TRF-001')->value('activity'))->toBe('internal');
    });
});

test('template idempotent dan menolak dipasang di atas COA yang sudah berisi', function () {
    [$tenant] = makeTemplateTenant('idem');

    inTenant($tenant, function () {
        $service = app(ChartOfAccountsTemplateService::class);
        expect($service->apply())->toBe(0)
            ->and(Account::count())->toBe(39)
            ->and(CashFlowCode::seedDefaults())->toBe(0);

        expect(fn () => $service->install())->toThrow(ValidationException::class);
    });
});

test('admin bisa memasang COA template dari halaman COA kosong; owner tidak bisa', function () {
    [$tenant, $admin] = makeTemplateTenant('tombol', coaTemplate: false);
    $owner = User::factory()->forTenant($tenant->id)->owner()->create();

    $this->actingAs($admin)->get('/accounts')->assertOk()->assertSee('Pasang COA template');
    $this->actingAs($owner)->post('/accounts/install-template')->assertForbidden();

    $this->actingAs($admin)->post('/accounts/install-template')->assertRedirect('/accounts');
    inTenant($tenant, fn () => expect(Account::count())->toBe(39));

    $this->actingAs($admin)->get('/accounts')->assertOk()->assertDontSee('Pasang COA template (39 akun)');
});

test('usulan kode akun mengikuti format 6 digit template', function () {
    [$tenant, $admin] = makeTemplateTenant('kode6');

    $this->actingAs($admin)->getJson('/accounts/next-code?category=biaya_operasional')->assertJson(['code' => '600015']);
    $this->actingAs($admin)->getJson('/accounts/next-code?category=aset_tidak_lancar')->assertJson(['code' => '121005']);
});

test('kode arus kas: admin CRUD, kode unik per perusahaan, owner hanya melihat', function () {
    [$tenantA, $adminA] = makeTemplateTenant('arus-a');
    [$tenantB] = makeTemplateTenant('arus-b');
    $owner = User::factory()->forTenant($tenantA->id)->owner()->create();

    $this->actingAs($owner)->get('/cash-flow-codes')->assertOk()->assertSee('OPR-001')->assertDontSee('+ Kode Baru');
    $this->actingAs($owner)->postJson('/cash-flow-codes', ['code' => 'OPR-009', 'name' => 'X', 'activity' => 'operasi'])->assertForbidden();

    $this->actingAs($adminA)->postJson('/cash-flow-codes', ['code' => 'opr-006', 'name' => 'Penerimaan Bunga', 'activity' => 'operasi'])
        ->assertOk()->assertJson(['ok' => true]);
    $this->actingAs($adminA)->postJson('/cash-flow-codes', ['code' => 'OPR-006', 'name' => 'Duplikat', 'activity' => 'operasi'])
        ->assertStatus(422)->assertJsonValidationErrors('code');
    $this->actingAs($adminA)->postJson('/cash-flow-codes', ['code' => 'OPR-007', 'name' => 'Salah', 'activity' => 'lainnya'])
        ->assertStatus(422)->assertJsonValidationErrors('activity');

    $code = inTenant($tenantA, fn () => CashFlowCode::where('code', 'OPR-006')->first());
    expect($code->is_active)->toBeTrue();

    $this->actingAs($adminA)->putJson("/cash-flow-codes/{$code->id}", ['code' => 'OPR-006', 'name' => 'Penerimaan Bunga Bank', 'activity' => 'operasi'])
        ->assertOk();
    expect($code->fresh()->name)->toBe('Penerimaan Bunga Bank')
        ->and($code->fresh()->is_active)->toBeFalse(); // checkbox tidak dicentang = nonaktif

    // Perusahaan lain punya OPR-001 sendiri dan tidak melihat OPR-006 milik A.
    inTenant($tenantB, fn () => expect(CashFlowCode::where('code', 'OPR-006')->exists())->toBeFalse()
        ->and(CashFlowCode::where('code', 'OPR-001')->exists())->toBeTrue());

    $this->actingAs($adminA)->delete("/cash-flow-codes/{$code->id}")->assertRedirect('/cash-flow-codes');
    inTenant($tenantA, fn () => expect(CashFlowCode::where('code', 'OPR-006')->exists())->toBeFalse());
});

test('saldo awal seimbang: Kas 1.000.000 dan Modal Awal 1.000.000 → BALANCE, Laba Ditahan nol', function () {
    [$tenant, $admin] = makeTemplateTenant('saldo-ok');
    $ids = inTenant($tenant, fn () => Account::pluck('id', 'code'));

    $this->actingAs($admin)->put('/opening-balances', ['balances' => [
        $ids['111001'] => '1000000',
        $ids['300001'] => '1000000',
    ]])->assertRedirect('/opening-balances');

    inTenant($tenant, function () {
        $summary = app(OpeningBalanceService::class)->summary();
        expect($summary)->toMatchArray(['debit' => '1000000.00', 'credit' => '1000000.00', 'difference' => '0.00', 'balanced' => true])
            ->and((string) Account::retainedEarnings()->opening_balance)->toBe('0.00');
    });

    $this->actingAs($admin)->get('/opening-balances')->assertOk()->assertSee('BALANCE')->assertDontSee('CEK ULANG');
});

test('saldo awal tidak seimbang: selisih diserap Laba Ditahan dan diperingatkan', function () {
    [$tenant, $admin] = makeTemplateTenant('saldo-selisih');
    $ids = inTenant($tenant, fn () => Account::pluck('id', 'code'));

    $this->actingAs($admin)->put('/opening-balances', ['balances' => [$ids['111001'] => '1000000']])
        ->assertRedirect('/opening-balances');

    inTenant($tenant, function () {
        $summary = app(OpeningBalanceService::class)->summary();
        expect($summary['difference'])->toBe('1000000.00')
            ->and($summary['balanced'])->toBeFalse()
            ->and((string) Account::retainedEarnings()->opening_balance)->toBe('1000000.00');
    });

    $this->actingAs($admin)->get('/opening-balances')->assertOk()
        ->assertSee('CEK ULANG')
        ->assertSee('Saldo awal tidak seimbang')
        ->assertSee('Rp 1.000.000');
});

test('Prive sebagai kontra-ekuitas: Modal 1.000.000 = Kas 800.000 + Prive 200.000 → seimbang', function () {
    [$tenant, $admin] = makeTemplateTenant('prive');
    $ids = inTenant($tenant, fn () => Account::pluck('id', 'code'));

    $this->actingAs($admin)->put('/opening-balances', ['balances' => [
        $ids['111001'] => '800000',
        $ids['300003'] => '200000',
        $ids['300001'] => '1000000',
    ]])->assertRedirect();

    inTenant($tenant, fn () => expect(app(OpeningBalanceService::class)->summary()['balanced'])->toBeTrue());
});

test('saldo awal: lebih dari 2 desimal ditolak, owner tidak boleh menyimpan, terkunci setelah periode ditutup', function () {
    [$tenant, $admin] = makeTemplateTenant('saldo-kunci');
    $owner = User::factory()->forTenant($tenant->id)->owner()->create();
    $ids = inTenant($tenant, fn () => Account::pluck('id', 'code'));

    $this->actingAs($admin)->put('/opening-balances', ['balances' => [$ids['111001'] => '10.555']])
        ->assertSessionHasErrors('balances.'.$ids['111001']);
    $this->actingAs($owner)->put('/opening-balances', ['balances' => [$ids['111001'] => '10']])->assertForbidden();
    $this->actingAs($owner)->get('/opening-balances')->assertOk()->assertDontSee('Simpan Saldo Awal');

    inTenant($tenant, fn () => Period::query()->update(['status' => 'closed']));

    $this->actingAs($admin)->put('/opening-balances', ['balances' => [$ids['111001'] => '5000']])
        ->assertSessionHasErrors('opening_balance');
    inTenant($tenant, fn () => expect((string) Account::find($ids['111001'])->opening_balance)->toBe('0.00'));
    $this->actingAs($admin)->get('/opening-balances')->assertOk()->assertSee('Saldo awal terkunci');
});

test('hanya satu akun Laba Periode Berjalan per perusahaan', function () {
    [$tenant, $admin] = makeTemplateTenant('laba-berjalan');
    $other = inTenant($tenant, fn () => Account::where('code', '300002')->first());

    $this->actingAs($admin)->put("/accounts/{$other->id}", [
        'code' => '300002', 'name' => 'Tambahan Modal disetor', 'category' => 'ekuitas',
        'normal_balance' => 'K', 'is_active' => '1', 'is_current_earnings' => '1',
    ])->assertRedirect('/accounts');

    inTenant($tenant, function () {
        expect(Account::where('is_current_earnings', true)->pluck('code')->all())->toBe(['300002']);
    });
});
