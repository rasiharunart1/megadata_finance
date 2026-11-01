<?php

use App\Models\Account;
use App\Models\Asset;
use App\Models\BumdesAdjustment;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\Period;
use App\Models\Plan;
use App\Models\Signatory;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use App\Support\TenantContext;

beforeEach(function () {
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->admin = User::factory()->admin()->create();
    $this->operator = User::factory()->create();

    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->revenue = Account::create([
        'code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);
});

function makeDraftJournal($period, $cash, $revenue, $userId, $no = 'J-2026-0001')
{
    $journal = Journal::create([
        'journal_no' => $no,
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'Nota penjualan',
        'total_debit' => 100000,
        'total_credit' => 100000,
        'created_by' => $userId,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $cash->id, 'debit' => 100000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 100000, 'line_order' => 2],
    ]);

    return $journal;
}

// ---------- JOURNALS BULK ----------

test('bulk approve journals as admin', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');
    $j2 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0002');

    $response = $this->actingAs($this->admin)->post('/journals/bulk-approve', [
        'ids' => [$j1->id, $j2->id],
    ]);

    $response->assertRedirect();
    expect($j1->fresh()->status)->toBe('approved');
    expect($j2->fresh()->status)->toBe('approved');
});

test('bulk approve journals skips non-draft', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');
    $j2 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0002');
    $j2->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $response = $this->actingAs($this->admin)->post('/journals/bulk-approve', [
        'ids' => [$j1->id, $j2->id],
    ]);

    $response->assertRedirect();
    expect($j1->fresh()->status)->toBe('approved');
    expect($j2->fresh()->approved_by)->toBe($this->admin->id); // tidak diubah
});

test('operator cannot bulk approve journals', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');

    $response = $this->actingAs($this->operator)->post('/journals/bulk-approve', [
        'ids' => [$j1->id],
    ]);

    $response->assertForbidden();
    expect($j1->fresh()->status)->toBe('draft');
});

test('bulk reject journals requires reason', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');

    $response = $this->actingAs($this->admin)->post('/journals/bulk-reject', [
        'ids' => [$j1->id],
    ]);

    $response->assertSessionHasErrors('rejection_reason');
    expect($j1->fresh()->status)->toBe('draft');
});

test('bulk reject journals with reason', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');
    $j2 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0002');

    $response = $this->actingAs($this->admin)->post('/journals/bulk-reject', [
        'ids' => [$j1->id, $j2->id],
        'rejection_reason' => 'Bukti tidak lengkap',
    ]);

    $response->assertRedirect();
    expect($j1->fresh()->status)->toBe('rejected');
    expect($j1->fresh()->rejection_reason)->toBe('Bukti tidak lengkap');
    expect($j2->fresh()->status)->toBe('rejected');
});

test('bulk destroy journals only deletes drafts', function () {
    $j1 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');
    $j2 = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0002');
    $j2->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $response = $this->actingAs($this->admin)->delete('/journals/bulk-destroy', [
        'ids' => [$j1->id, $j2->id],
    ]);

    $response->assertRedirect();
    expect(Journal::find($j1->id))->toBeNull();
    expect(Journal::find($j2->id))->not->toBeNull();
    expect($j2->fresh()->status)->toBe('approved');
});

test('bulk journals requires ids', function () {
    $response = $this->actingAs($this->admin)->post('/journals/bulk-approve', []);

    $response->assertSessionHasErrors('ids');
});

// ---------- ACCOUNTS BULK ----------

test('bulk update accounts deactivates', function () {
    $a1 = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D']);
    $a2 = Account::create(['code' => '1-10110', 'name' => 'Bank', 'category' => 'aset', 'normal_balance' => 'D']);

    $response = $this->actingAs($this->admin)->post('/accounts/bulk-update', [
        'ids' => [$a1->id, $a2->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($a1->fresh()->is_active)->toBeFalsy();
    expect($a2->fresh()->is_active)->toBeFalsy();
});

test('bulk update accounts skips parent with active children', function () {
    $parent = Account::create(['code' => '1-10000', 'name' => 'Aset Lancar', 'category' => 'aset', 'normal_balance' => 'D']);
    $child = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D', 'parent_id' => $parent->id]);

    $response = $this->actingAs($this->admin)->post('/accounts/bulk-update', [
        'ids' => [$parent->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($parent->fresh()->is_active)->toBeTruthy(); // dilewati karena child aktif
});

test('bulk destroy accounts deletes leaf without journal lines', function () {
    $a1 = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D']);

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$a1->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($a1->id))->toBeNull();
});

test('bulk destroy accounts deactivates account with journal lines', function () {
    $j = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$this->cash->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($this->cash->id))->not->toBeNull();
    expect($this->cash->fresh()->is_active)->toBeFalsy(); // dinonaktifkan, bukan dihapus
});

test('bulk destroy accounts skips parent with children', function () {
    $parent = Account::create(['code' => '1-10000', 'name' => 'Aset Lancar', 'category' => 'aset', 'normal_balance' => 'D']);
    $child = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D', 'parent_id' => $parent->id]);

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$parent->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($parent->id))->not->toBeNull();
});

test('bulk destroy accounts deactivates account referenced by journal template line', function () {
    $template = JournalTemplate::create(['name' => 'Template Penjualan', 'description' => 'Pendapatan bulanan', 'is_active' => true]);
    $template->lines()->create([
        'account_id' => $this->revenue->id,
        'description' => 'Pendapatan internet',
        'side' => 'credit',
        'amount_type' => 'fixed',
        'amount' => 100000,
        'line_order' => 1,
    ]);

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$this->revenue->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($this->revenue->id))->not->toBeNull();
    expect($this->revenue->fresh()->is_active)->toBeFalsy(); // dinonaktifkan, FK template terjaga
});

test('single destroy deactivates account referenced by journal template line', function () {
    $template = JournalTemplate::create(['name' => 'Template Penjualan', 'description' => 'Pendapatan bulanan', 'is_active' => true]);
    $template->lines()->create([
        'account_id' => $this->revenue->id,
        'description' => 'Pendapatan internet',
        'side' => 'credit',
        'amount_type' => 'fixed',
        'amount' => 100000,
        'line_order' => 1,
    ]);

    $response = $this->actingAs($this->admin)->delete("/accounts/{$this->revenue->id}");

    $response->assertRedirect();
    expect(Account::find($this->revenue->id))->not->toBeNull();
    expect($this->revenue->fresh()->is_active)->toBeFalsy();
});

test('bulk destroy accounts deactivates account referenced by asset', function () {
    $depAccount = Account::create(['code' => '1090', 'name' => 'Akumulasi Penyusutan', 'category' => 'aset', 'normal_balance' => 'K']);
    $expenseAccount = Account::create(['code' => '6010', 'name' => 'Beban Penyusutan', 'category' => 'beban', 'normal_balance' => 'D']);

    Asset::create([
        'code' => 'AST-001', 'name' => 'Backbone Fiber',
        'asset_account_id' => $this->cash->id,
        'accumulated_depreciation_account_id' => $depAccount->id,
        'expense_account_id' => $expenseAccount->id,
        'acquisition_cost' => 500000000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 120,
    ]);

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$this->cash->id, $depAccount->id, $expenseAccount->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($this->cash->id))->not->toBeNull();
    expect($this->cash->fresh()->is_active)->toBeFalsy();
    expect($depAccount->fresh()->is_active)->toBeFalsy();
    expect($expenseAccount->fresh()->is_active)->toBeFalsy();
});

test('bulk destroy accounts deactivates account referenced by reconciliation target', function () {
    $journal = makeDraftJournal($this->period, $this->cash, $this->revenue, $this->operator->id, 'J-2026-0001');
    $line = $journal->lines()->first();

    \App\Models\Reconciliation::create([
        'journal_line_id' => $line->id,
        'target_account_id' => $this->cash->id,
        'status' => 'pending',
        'note' => 'Dana belum dikonfirmasi',
    ]);

    $response = $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', [
        'ids' => [$this->cash->id],
    ]);

    $response->assertRedirect();
    expect(Account::find($this->cash->id))->not->toBeNull();
    expect($this->cash->fresh()->is_active)->toBeFalsy();
});

// ---------- USERS BULK ----------

test('bulk update users activates', function () {
    $u1 = User::factory()->create(['is_active' => false]);
    $u2 = User::factory()->create(['is_active' => false]);

    $response = $this->actingAs($this->superAdmin)->post('/users/bulk-update', [
        'ids' => [$u1->id, $u2->id],
        'action' => 'activate',
    ]);

    $response->assertRedirect();
    expect($u1->fresh()->is_active)->toBeTruthy();
    expect($u2->fresh()->is_active)->toBeTruthy();
});

test('bulk update users skips self', function () {
    $response = $this->actingAs($this->superAdmin)->post('/users/bulk-update', [
        'ids' => [$this->superAdmin->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($this->superAdmin->fresh()->is_active)->toBeTruthy(); // self selalu dilewati
});

test('bulk destroy users skips self and last super admin', function () {
    $u1 = User::factory()->create();

    $response = $this->actingAs($this->superAdmin)->delete('/users/bulk-destroy', [
        'ids' => [$this->superAdmin->id, $u1->id],
    ]);

    $response->assertRedirect();
    expect(User::find($this->superAdmin->id))->not->toBeNull(); // self dilewati
    expect(User::find($u1->id))->toBeNull(); // user biasa dihapus
});

test('operator cannot bulk update users', function () {
    $u1 = User::factory()->create();

    $response = $this->actingAs($this->operator)->post('/users/bulk-update', [
        'ids' => [$u1->id],
        'action' => 'activate',
    ]);

    $response->assertForbidden();
});

// ---------- ASSETS BULK ----------

test('bulk update assets deactivates', function () {
    $a1 = Asset::create([
        'code' => 'AST-001', 'name' => 'Router', 'quantity' => 1, 'unit' => 'unit',
        'asset_account_id' => $this->cash->id,
        'accumulated_depreciation_account_id' => $this->cash->id,
        'expense_account_id' => $this->revenue->id,
        'unit_price' => 1000000, 'acquisition_cost' => 1000000, 'acquisition_date' => '2026-01-01',
        'useful_life_months' => 48, 'salvage_value' => 0, 'method' => 'straight_line',
        'monthly_depreciation' => 20833.33, 'is_active' => true,
    ]);
    $a2 = Asset::create([
        'code' => 'AST-002', 'name' => 'Server', 'quantity' => 1, 'unit' => 'unit',
        'asset_account_id' => $this->cash->id,
        'accumulated_depreciation_account_id' => $this->cash->id,
        'expense_account_id' => $this->revenue->id,
        'unit_price' => 5000000, 'acquisition_cost' => 5000000, 'acquisition_date' => '2026-01-01',
        'useful_life_months' => 60, 'salvage_value' => 0, 'method' => 'straight_line',
        'monthly_depreciation' => 83333.33, 'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->post('/assets/bulk-update', [
        'ids' => [$a1->id, $a2->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($a1->fresh()->is_active)->toBeFalsy();
    expect($a2->fresh()->is_active)->toBeFalsy();
});

// ---------- VENDORS BULK ----------

test('bulk update vendors deactivates', function () {
    $v1 = Vendor::create(['name' => 'Vendor A', 'type' => 'supplier', 'is_active' => true]);
    $v2 = Vendor::create(['name' => 'Vendor B', 'type' => 'supplier', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->post('/vendors/bulk-update', [
        'ids' => [$v1->id, $v2->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($v1->fresh()->is_active)->toBeFalsy();
    expect($v2->fresh()->is_active)->toBeFalsy();
});

// ---------- TAX RATES BULK ----------

test('bulk update tax rates deactivates', function () {
    $t1 = TaxRate::create(['name' => 'PPN 11%', 'rate' => 11, 'effective_from' => '2025-01-01', 'is_active' => true]);
    $t2 = TaxRate::create(['name' => 'PPN 12%', 'rate' => 12, 'effective_from' => '2025-01-01', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->post('/tax-rates/bulk-update', [
        'ids' => [$t1->id, $t2->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($t1->fresh()->is_active)->toBeFalsy();
    expect($t2->fresh()->is_active)->toBeFalsy();
});

// ---------- JOURNAL TEMPLATES BULK ----------

test('bulk update journal templates deactivates', function () {
    $t1 = JournalTemplate::create(['name' => 'Template A', 'description' => 'Desc', 'is_active' => true]);
    $t2 = JournalTemplate::create(['name' => 'Template B', 'description' => 'Desc', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->post('/journal-templates/bulk-update', [
        'ids' => [$t1->id, $t2->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();
    expect($t1->fresh()->is_active)->toBeFalsy();
    expect($t2->fresh()->is_active)->toBeFalsy();
});

// ---------- SIGNATORIES BULK ----------

test('bulk destroy signatories as super admin', function () {
    $s1 = Signatory::create(['name' => 'Penyusun A', 'position' => 'Operator', 'role_type' => 'maker', 'is_active' => true]);
    $s2 = Signatory::create(['name' => 'Pemeriksa A', 'position' => 'Admin', 'role_type' => 'reviewer', 'is_active' => true]);

    $response = $this->actingAs($this->superAdmin)->delete('/signatories/bulk-destroy', [
        'ids' => [$s1->id, $s2->id],
    ]);

    $response->assertRedirect();
    expect(Signatory::find($s1->id))->toBeNull();
    expect(Signatory::find($s2->id))->toBeNull();
});

test('admin cannot bulk destroy signatories', function () {
    $s1 = Signatory::create(['name' => 'Penyusun A', 'position' => 'Operator', 'role_type' => 'maker', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete('/signatories/bulk-destroy', [
        'ids' => [$s1->id],
    ]);

    $response->assertForbidden();
});

// ---------- BUMDES ADJUSTMENTS BULK ----------

test('bulk destroy bumdes adjustments as super admin', function () {
    $b1 = BumdesAdjustment::create(['account_id' => $this->cash->id, 'adjustment' => 50000, 'note' => 'Koreksi', 'year' => 2026, 'month' => 1, 'is_active' => true]);
    $b2 = BumdesAdjustment::create(['account_id' => $this->revenue->id, 'adjustment' => -30000, 'note' => 'Koreksi', 'year' => 2026, 'month' => 1, 'is_active' => true]);

    $response = $this->actingAs($this->superAdmin)->delete('/bumdes-adjustments/bulk-destroy', [
        'ids' => [$b1->id, $b2->id],
    ]);

    $response->assertRedirect();
    expect(BumdesAdjustment::find($b1->id))->toBeNull();
    expect(BumdesAdjustment::find($b2->id))->toBeNull();
});

test('operator cannot bulk destroy bumdes adjustments', function () {
    $b1 = BumdesAdjustment::create(['account_id' => $this->cash->id, 'adjustment' => 50000, 'note' => 'Koreksi', 'year' => 2026, 'month' => 1, 'is_active' => true]);

    $response = $this->actingAs($this->operator)->delete('/bumdes-adjustments/bulk-destroy', [
        'ids' => [$b1->id],
    ]);

    $response->assertForbidden();
    expect(BumdesAdjustment::find($b1->id))->not->toBeNull();
});

// ---------- PLATFORM TENANTS BULK ----------

test('master admin can bulk suspend tenants', function () {
    $master = User::factory()->masterAdmin()->create();
    $plan = Plan::create(['name' => 'P', 'slug' => 'p', 'max_users' => 5, 'max_journals_per_month' => 10, 'price_monthly' => 0, 'is_active' => true]);
    $t1 = Tenant::create(['name' => 'T1', 'slug' => 't1', 'plan_id' => $plan->id, 'is_active' => true]);
    $t2 = Tenant::create(['name' => 'T2', 'slug' => 't2', 'plan_id' => $plan->id, 'is_active' => true]);

    $response = $this->actingAs($master)->post('/platform/tenants/bulk-update', [
        'ids' => [$t1->id, $t2->id],
        'action' => 'suspend',
    ]);

    $response->assertRedirect();
    expect($t1->fresh()->is_active)->toBeFalsy();
    expect($t2->fresh()->is_active)->toBeFalsy();
});

test('super admin cannot bulk update tenants', function () {
    $plan = Plan::create(['name' => 'P', 'slug' => 'p', 'max_users' => 5, 'max_journals_per_month' => 10, 'price_monthly' => 0, 'is_active' => true]);
    $t1 = Tenant::create(['name' => 'T1', 'slug' => 't1', 'plan_id' => $plan->id, 'is_active' => true]);

    $response = $this->actingAs($this->superAdmin)->post('/platform/tenants/bulk-update', [
        'ids' => [$t1->id],
        'action' => 'suspend',
    ]);

    $response->assertForbidden();
});

// ---------- TENANT ISOLATION ----------

test('bulk actions are scoped to current tenant', function () {
    $plan = Plan::create(['name' => 'P', 'slug' => 'p', 'max_users' => 5, 'max_journals_per_month' => 10, 'price_monthly' => 0, 'is_active' => true]);
    $tenantA = Tenant::create(['name' => 'A', 'slug' => 'a', 'plan_id' => $plan->id, 'is_active' => true]);
    $tenantB = Tenant::create(['name' => 'B', 'slug' => 'b', 'plan_id' => $plan->id, 'is_active' => true]);

    TenantContext::set($tenantA->id);
    $a1 = Account::create(['code' => '1-10100', 'name' => 'Kas A', 'category' => 'aset', 'normal_balance' => 'D']);

    TenantContext::set($tenantB->id);
    $b1 = Account::create(['code' => '1-10100', 'name' => 'Kas B', 'category' => 'aset', 'normal_balance' => 'D']);
    $adminB = User::factory()->forTenant($tenantB->id)->admin()->create();

    // Admin tenant B mencoba bulk-deactivate id milik tenant A
    $response = $this->actingAs($adminB)->post('/accounts/bulk-update', [
        'ids' => [$a1->id],
        'action' => 'deactivate',
    ]);

    $response->assertRedirect();

    TenantContext::set($tenantA->id);
    expect($a1->fresh()->is_active)->toBeTruthy(); // tidak tersentuh
    TenantContext::forget();
});

// ---------- VALIDATION ----------

test('bulk ids max 500', function () {
    $ids = range(1, 501);

    $response = $this->actingAs($this->admin)->post('/accounts/bulk-update', [
        'ids' => $ids,
        'action' => 'deactivate',
    ]);

    $response->assertSessionHasErrors('ids');
});

test('bulk ids must be integers', function () {
    $response = $this->actingAs($this->admin)->post('/accounts/bulk-update', [
        'ids' => ['abc'],
        'action' => 'deactivate',
    ]);

    $response->assertSessionHasErrors(['ids.0']);
});

// ---------- BROWSER FORM SPOOFING (regression: bulk-destroy 405) ----------
// Form HTML hanya bisa POST — bulkSubmit() mengirim _method=DELETE.
// Test ini mensimulasikan request browser asli, bukan $this->delete().

test('browser form spoofing reaches bulk destroy routes', function (string $url, string $guard) {
    $user = $guard === 'super_admin' ? $this->superAdmin : $this->admin;

    $response = $this->actingAs($user)->post($url, [
        '_method' => 'DELETE',
        'ids' => [999999],
    ]);

    // Route ter-reach (bukan 405 Method Not Allowed) — id tidak ada → redirect sukses.
    $response->assertRedirect();
})->with([
    'accounts' => ['/accounts/bulk-destroy', 'admin'],
    'journals' => ['/journals/bulk-destroy', 'admin'],
    'users' => ['/users/bulk-destroy', 'super_admin'],
    'signatories' => ['/signatories/bulk-destroy', 'super_admin'],
    'bumdes-adjustments' => ['/bumdes-adjustments/bulk-destroy', 'admin'],
]);

// ---------- JOURNAL TEMPLATES DELETE (permanen) ----------

test('delete journal template permanently removes template and lines', function () {
    $template = JournalTemplate::create(['name' => 'Template Kas', 'description' => 'Uji', 'is_active' => true]);
    $template->lines()->createMany([
        ['account_id' => $this->cash->id, 'side' => 'debit', 'amount_type' => 'fixed', 'amount' => 100000, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'side' => 'credit', 'amount_type' => 'fixed', 'amount' => 100000, 'line_order' => 2],
    ]);

    $response = $this->actingAs($this->admin)->delete("/journal-templates/{$template->id}");

    $response->assertRedirect();
    expect(JournalTemplate::find($template->id))->toBeNull();
    expect(\App\Models\JournalTemplateLine::where('journal_template_id', $template->id)->count())->toBe(0);
});

test('bulk destroy journal templates as admin', function () {
    $t1 = JournalTemplate::create(['name' => 'Template A', 'description' => 'Uji', 'is_active' => true]);
    $t2 = JournalTemplate::create(['name' => 'Template B', 'description' => 'Uji', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete('/journal-templates/bulk-destroy', [
        'ids' => [$t1->id, $t2->id],
    ]);

    $response->assertRedirect();
    expect(JournalTemplate::find($t1->id))->toBeNull();
    expect(JournalTemplate::find($t2->id))->toBeNull();
});

test('operator cannot bulk destroy journal templates', function () {
    $t1 = JournalTemplate::create(['name' => 'Template A', 'description' => 'Uji', 'is_active' => true]);

    $response = $this->actingAs($this->operator)->delete('/journal-templates/bulk-destroy', [
        'ids' => [$t1->id],
    ]);

    $response->assertForbidden();
    expect(JournalTemplate::find($t1->id))->not->toBeNull();
});

// ---------- TAX RATES DELETE (permanen) ----------

test('delete tax rate permanently', function () {
    $taxRate = TaxRate::create(['name' => 'PPN', 'rate' => 11, 'effective_from' => '2026-01-01', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete("/tax-rates/{$taxRate->id}");

    $response->assertRedirect();
    expect(TaxRate::find($taxRate->id))->toBeNull();
});

test('bulk destroy tax rates as admin', function () {
    $t1 = TaxRate::create(['name' => 'PPN', 'rate' => 11, 'effective_from' => '2026-01-01', 'is_active' => true]);
    $t2 = TaxRate::create(['name' => 'PPh', 'rate' => 2, 'effective_from' => '2026-01-01', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete('/tax-rates/bulk-destroy', [
        'ids' => [$t1->id, $t2->id],
    ]);

    $response->assertRedirect();
    expect(TaxRate::find($t1->id))->toBeNull();
    expect(TaxRate::find($t2->id))->toBeNull();
});

test('operator cannot bulk destroy tax rates', function () {
    $t1 = TaxRate::create(['name' => 'PPN', 'rate' => 11, 'effective_from' => '2026-01-01', 'is_active' => true]);

    $response = $this->actingAs($this->operator)->delete('/tax-rates/bulk-destroy', [
        'ids' => [$t1->id],
    ]);

    $response->assertForbidden();
    expect(TaxRate::find($t1->id))->not->toBeNull();
});

// ---------- VENDORS DELETE (permanen) ----------

test('delete vendor permanently', function () {
    $vendor = Vendor::create(['name' => 'Vendor A', 'type' => 'supplier', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete("/vendors/{$vendor->id}");

    $response->assertRedirect();
    expect(Vendor::find($vendor->id))->toBeNull();
});

test('bulk destroy vendors as admin', function () {
    $v1 = Vendor::create(['name' => 'Vendor A', 'type' => 'supplier', 'is_active' => true]);
    $v2 = Vendor::create(['name' => 'Vendor B', 'type' => 'customer', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->delete('/vendors/bulk-destroy', [
        'ids' => [$v1->id, $v2->id],
    ]);

    $response->assertRedirect();
    expect(Vendor::find($v1->id))->toBeNull();
    expect(Vendor::find($v2->id))->toBeNull();
});

test('operator cannot bulk destroy vendors', function () {
    $v1 = Vendor::create(['name' => 'Vendor A', 'type' => 'supplier', 'is_active' => true]);

    $response = $this->actingAs($this->operator)->delete('/vendors/bulk-destroy', [
        'ids' => [$v1->id],
    ]);

    $response->assertForbidden();
    expect(Vendor::find($v1->id))->not->toBeNull();
});

// ---------- ASSETS DELETE (dinamis: histori penyusutan → nonaktif) ----------

function makeAsset($cash, $revenue, $code = 'AST-001')
{
    return Asset::create([
        'code' => $code,
        'name' => 'Aset Uji',
        'quantity' => 1,
        'unit' => 'unit',
        'asset_account_id' => $cash->id,
        'accumulated_depreciation_account_id' => $cash->id,
        'expense_account_id' => $revenue->id,
        'unit_price' => 1200000,
        'acquisition_cost' => 1200000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 60,
        'salvage_value' => 0,
        'method' => 'straight_line',
        'monthly_depreciation' => 20000,
        'is_active' => true,
    ]);
}

test('delete asset without depreciation history permanently', function () {
    $asset = makeAsset($this->cash, $this->revenue);

    $response = $this->actingAs($this->admin)->delete("/assets/{$asset->id}");

    $response->assertRedirect();
    expect(Asset::find($asset->id))->toBeNull();
});

test('delete asset with depreciation history deactivates instead', function () {
    $asset = makeAsset($this->cash, $this->revenue);

    // Jurnal penyusutan approved → aset punya histori.
    $journal = Journal::create([
        'journal_no' => 'J-2026-0099',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-31',
        'type' => 'depreciation',
        'status' => 'approved',
        'description' => "Penyusutan aset [{$asset->code}] Aset Uji periode 2026-01",
        'total_debit' => 20000,
        'total_credit' => 20000,
        'created_by' => $this->operator->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->revenue->id, 'debit' => 20000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 20000, 'line_order' => 2],
    ]);

    $response = $this->actingAs($this->admin)->delete("/assets/{$asset->id}");

    $response->assertRedirect();
    expect(Asset::find($asset->id))->not->toBeNull();
    expect($asset->fresh()->is_active)->toBeFalse();
});

test('bulk destroy assets as admin', function () {
    $a1 = makeAsset($this->cash, $this->revenue, 'AST-001');
    $a2 = makeAsset($this->cash, $this->revenue, 'AST-002');

    $response = $this->actingAs($this->admin)->delete('/assets/bulk-destroy', [
        'ids' => [$a1->id, $a2->id],
    ]);

    $response->assertRedirect();
    expect(Asset::find($a1->id))->toBeNull();
    expect(Asset::find($a2->id))->toBeNull();
});

test('bulk destroy assets with depreciation history deactivates instead', function () {
    $a1 = makeAsset($this->cash, $this->revenue, 'AST-001');
    $a2 = makeAsset($this->cash, $this->revenue, 'AST-002');

    $journal = Journal::create([
        'journal_no' => 'J-2026-0098',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-31',
        'type' => 'depreciation',
        'status' => 'approved',
        'description' => "Penyusutan aset [{$a1->code}] Aset Uji periode 2026-01",
        'total_debit' => 20000,
        'total_credit' => 20000,
        'created_by' => $this->operator->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->revenue->id, 'debit' => 20000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 20000, 'line_order' 	=> 2],
    ]);

    $response = $this->actingAs($this->admin)->delete('/assets/bulk-destroy', [
        'ids' => [$a1->id, $a2->id],
    ]);

    $response->assertRedirect();
    // a1 punya histori → dinonaktifkan; a2 tanpa histori → dihapus permanen.
    expect(Asset::find($a1->id))->not->toBeNull();
    expect($a1->fresh()->is_active)->toBeFalse();
    expect(Asset::find($a2->id))->toBeNull();
});

test('operator cannot bulk destroy assets', function () {
    $a1 = makeAsset($this->cash, $this->revenue);

    $response = $this->actingAs($this->operator)->delete('/assets/bulk-destroy', [
        'ids' => [$a1->id],
    ]);

    $response->assertForbidden();
    expect(Asset::find($a1->id))->not->toBeNull();
});

// ---------- BROWSER FORM SPOOFING (regression: bulk-destroy 405) — fitur hapus baru ----------

test('browser form spoofing reaches new bulk destroy routes', function (string $url, string $guard) {
    $user = $guard === 'super_admin' ? $this->superAdmin : $this->admin;

    $response = $this->actingAs($user)->post($url, [
        '_method' => 'DELETE',
        'ids' => [999999],
    ]);

    $response->assertRedirect();
})->with([
    'journal-templates' => ['/journal-templates/bulk-destroy', 'admin'],
    'tax-rates' => ['/tax-rates/bulk-destroy', 'admin'],
    'vendors' => ['/vendors/bulk-destroy', 'admin'],
    'assets' => ['/assets/bulk-destroy', 'admin'],
]);
