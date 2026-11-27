<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;

function makeCompanyWithCash(string $name, string $code, string $accountName, int $amount): array
{
    $tenant = Tenant::create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'is_active' => true]);
    $admin = User::factory()->forTenant($tenant->id)->admin()->create();

    TenantContext::set($tenant->id);
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $cash = Account::create(['code' => $code, 'name' => $accountName, 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_cash' => true, 'is_active' => true]);
    $revenue = Account::create(['code' => '4-'.substr($code, 2), 'name' => 'Pendapatan '.$name, 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $journal = Journal::create([
        'journal_no' => 'J-2026-0001', 'period_id' => $period->id, 'transaction_date' => '2026-01-10',
        'type' => 'transaction', 'status' => 'approved', 'description' => 'Penjualan '.$name,
        'total_debit' => $amount, 'total_credit' => $amount, 'created_by' => $admin->id,
    ]);
    $journal->lines()->create(['account_id' => $cash->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1]);
    $journal->lines()->create(['account_id' => $revenue->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2]);
    TenantContext::forget();

    return [$tenant, $admin];
}

beforeEach(function () {
    [$this->tenantA, $this->adminA] = makeCompanyWithCash('Perusahaan Alfa', '1-10001', 'Kas Alfa Rahasia', 1111000);
    [$this->tenantB, $this->adminB] = makeCompanyWithCash('Perusahaan Beta', '1-10002', 'Kas Beta Rahasia', 7777000);
});

test('company admin only sees own accounts, journals and ledger', function () {
    $this->actingAs($this->adminA)->get('/accounts')
        ->assertOk()->assertSee('Kas Alfa Rahasia')->assertDontSee('Kas Beta Rahasia');

    $this->actingAs($this->adminA)->get('/journals')
        ->assertOk()->assertSee('Penjualan Perusahaan Alfa')->assertDontSee('Penjualan Perusahaan Beta');

    $this->actingAs($this->adminA)->get('/ledger?year=2026&month=1')
        ->assertOk()->assertSee('Kas Alfa Rahasia')->assertDontSee('Kas Beta Rahasia')->assertDontSee('7.777.000,00');
});

test('cash flow report never mixes in another company cash', function () {
    $response = $this->actingAs($this->adminA)->get('/reports/cash-flow?year=2026&month=1');

    $response->assertOk()->assertSee('Rp 1.111.000')->assertDontSee('7.777.000');
    expect($response->viewData('report')['ledgerCash'])->toBe('1111000.00');
});

test('worksheet and trial balance never include another company', function () {
    $this->actingAs($this->adminB)->get('/reports/worksheet?year=2026&month=1')
        ->assertOk()->assertSee('Kas Beta Rahasia')->assertDontSee('Kas Alfa Rahasia')->assertDontSee('1.111.000,00');

    $this->actingAs($this->adminB)->get('/ledger/trial-balance?year=2026&month=1')
        ->assertOk()->assertDontSee('Kas Alfa Rahasia');
});

test('company admin cannot open another company account ledger or journal', function () {
    TenantContext::set($this->tenantB->id);
    $foreignAccount = Account::where('code', '1-10002')->first();
    $foreignJournal = Journal::first();
    TenantContext::forget();

    $this->actingAs($this->adminA)->get("/ledger/accounts/{$foreignAccount->id}")->assertNotFound();
    $this->actingAs($this->adminA)->get("/journals/{$foreignJournal->id}")->assertNotFound();
    $this->actingAs($this->adminA)->get("/accounts/{$foreignAccount->id}/edit")->assertNotFound();
});

test('company admin cannot modify another company account', function () {
    TenantContext::set($this->tenantB->id);
    $foreignAccount = Account::where('code', '1-10002')->first();
    TenantContext::forget();

    $this->actingAs($this->adminA)->put("/accounts/{$foreignAccount->id}", [
        'code' => '1-10002', 'name' => 'Diretas', 'category' => 'aset_lancar', 'normal_balance' => 'D',
    ])->assertNotFound();

    $this->actingAs($this->adminA)->delete("/accounts/{$foreignAccount->id}")->assertNotFound();

    expect(Account::withoutGlobalScopes()->find($foreignAccount->id)->name)->toBe('Kas Beta Rahasia');
});

test('every response tells search engines not to index', function () {
    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', false);
});

test('guest login page is not indexable either', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('name="robots"', false);
});

test('robots txt disallows all crawling', function () {
    expect(file_get_contents(public_path('robots.txt')))->toContain('Disallow: /')
        ->and(file_get_contents(public_path('robots.txt')))->not->toMatch('/Disallow:\s*$/m');
});
