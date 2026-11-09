<?php

use App\Models\Account;
use App\Models\Asset;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;

beforeEach(function () {
    $this->superAdmin = User::factory()->superAdmin()->create();
});

// ---------- ACCOUNTS BULK ----------

test('bulk accounts creates valid rows', function () {
    $data = "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\n2-20100\tHutang Usaha\thutang\tK";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('ok', true)->assertJsonPath('created', 3);
    $this->assertDatabaseHas('accounts', ['code' => '1-10100', 'name' => 'Kas']);
    $this->assertDatabaseHas('accounts', ['code' => '2-20100', 'name' => 'Hutang Usaha']);
});

test('bulk accounts skips header row', function () {
    $data = "Kode\tNama\tKategori\n1-10100\tKas\taset";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('accounts', ['code' => '1-10100']);
});

test('bulk accounts rejects invalid rows without saving anything', function () {
    $data = "1-10100\tKas\taset\n9-99999\tSalah Kategori\taset";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422)->assertJsonPath('ok', false);
    $this->assertDatabaseMissing('accounts', ['code' => '1-10100']);
});

test('bulk accounts detects duplicate within batch', function () {
    $data = "1-10100\tKas\taset\n1-10100\tKas Lagi\taset";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['code' => '1-10100']);
});

test('bulk accounts detects duplicate against database', function () {
    Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D']);

    $data = "1-10100\tKas Baru\taset";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['name' => 'Kas Baru']);
});

test('bulk accounts accepts category label and derives normal balance', function () {
    $data = "4-40100\tPendapatan Internet\tPendapatan";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', [
        'code' => '4-40100',
        'category' => 'pendapatan',
        'normal_balance' => 'K',
    ]);
});

test('bulk accounts accepts generic Biaya and resolves to biaya_produksi for prefix 5', function () {
    $data = "5-10100\tBeban Pokok Bandwidth\tBiaya";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', [
        'code' => '5-10100',
        'name' => 'Beban Pokok Bandwidth',
        'category' => 'biaya_produksi',
        'normal_balance' => 'D',
    ]);
});

test('bulk accounts accepts generic Biaya and resolves to biaya_operasional for prefix 6', function () {
    $data = "6-10100\tBeban Gaji Karyawan\tBiaya";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', [
        'code' => '6-10100',
        'name' => 'Beban Gaji Karyawan',
        'category' => 'biaya_operasional',
        'normal_balance' => 'D',
    ]);
});

test('bulk accounts accepts generic Beban and resolves to beban_lain for prefix 8', function () {
    $data = "8-10100\tBeban Administrasi Bank\tBeban";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', [
        'code' => '8-10100',
        'name' => 'Beban Administrasi Bank',
        'category' => 'beban_lain',
        'normal_balance' => 'D',
    ]);
});

test('bulk accounts accepts common accounting aliases like HPP, Aktiva, Kewajiban, and Modal', function () {
    $data = "1-10001\tKas Kasir\tAktiva\n2-10001\tHutang Vendor\tKewajiban\n3-10001\tModal Disetor\tModal\n5-10002\tFiber Optic Cost\tHPP";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', ['code' => '1-10001', 'category' => 'aset']);
    $this->assertDatabaseHas('accounts', ['code' => '2-10001', 'category' => 'hutang']);
    $this->assertDatabaseHas('accounts', ['code' => '3-10001', 'category' => 'ekuitas']);
    $this->assertDatabaseHas('accounts', ['code' => '5-10002', 'category' => 'biaya_produksi']);
});

test('bulk accounts rejects generic Biaya when code prefix is not expense-related', function () {
    $data = "1-10100\tKas Nyasar\tBiaya";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['code' => '1-10100']);
});

test('bulk accounts resolves parent code', function () {
    $parent = Account::create(['code' => '1-10000', 'name' => 'Aset Lancar', 'category' => 'aset', 'normal_balance' => 'D']);

    $data = "1-10100\tKas\taset\tD\t1-10000";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('accounts', ['code' => '1-10100', 'parent_id' => $parent->id]);
});

test('bulk accounts accepts dot notation in code', function () {
    $data = "4-40000.1\tPendapatan Jasa 1\tpendapatan\n5-50202.1\tBiaya Maintenance 1\tbiaya";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 2);
    $this->assertDatabaseHas('accounts', ['code' => '4-40000.1', 'name' => 'Pendapatan Jasa 1']);
    $this->assertDatabaseHas('accounts', ['code' => '5-50202.1', 'category' => 'biaya_produksi']);
});

test('bulk accounts resolves Pendapatan with prefix 7 to pendapatan_lain', function () {
    $data = "7-70000\tPendapatan Bunga Bank\tPendapatan\n7-70001\tPendapatan Giro\tincome";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 2);
    $this->assertDatabaseHas('accounts', [
        'code' => '7-70000',
        'category' => 'pendapatan_lain',
        'normal_balance' => 'K',
    ]);
    $this->assertDatabaseHas('accounts', [
        'code' => '7-70001',
        'category' => 'pendapatan_lain',
        'normal_balance' => 'K',
    ]);
});

test('bulk accounts reactivates inactive account without journal history', function () {
    $inactive = Account::create([
        'code' => '1-10001',
        'name' => 'Kas Lama Nonaktif',
        'category' => 'aset',
        'normal_balance' => 'D',
        'is_active' => false,
    ]);

    $data = "1-10001\tKas Utama Baru\taset\tD";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('accounts', [
        'id' => $inactive->id,
        'code' => '1-10001',
        'name' => 'Kas Utama Baru',
        'is_active' => true,
    ]);
});

test('bulk accounts rejects inactive account if it has journal transaction history', function () {
    $inactive = Account::create([
        'code' => '1-10001',
        'name' => 'Kas Historis',
        'category' => 'aset',
        'normal_balance' => 'D',
        'is_active' => false,
    ]);

    // Create period, journal, and journal line
    $period = \App\Models\Period::create([
        'year' => 2026,
        'month' => 1,
        'status' => 'open',
    ]);
    $journal = \App\Models\Journal::create([
        'period_id' => $period->id,
        'journal_no' => 'JU-001',
        'transaction_date' => '2026-01-01',
        'description' => 'Test Transaction',
        'status' => 'posted',
        'created_by' => $this->superAdmin->id,
    ]);
    \App\Models\JournalLine::create([
        'journal_id' => $journal->id,
        'account_id' => $inactive->id,
        'debit' => 100000,
        'credit' => 0,
        'line_order' => 1,
    ]);

    $data = "1-10001\tKas Timpa\taset\tD";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['name' => 'Kas Timpa']);
});

test('bulk accounts resolves parent-child even when child appears before parent in batch', function () {
    $data = "1-10110\tBank BCA Child\taset\tD\t1-10100\n1-10100\tKas Induk Parent\taset\tD";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 2);
    $parent = Account::where('code', '1-10100')->first();
    $child = Account::where('code', '1-10110')->first();
    expect($child->parent_id)->toBe($parent->id);
});

test('bulk accounts rejects unknown parent code', function () {
    $data = "1-10100\tKas\taset\tD\t9-99999";

    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['code' => '1-10100']);
});

test('operator cannot bulk create accounts', function () {
    $operator = User::factory()->create();

    $response = $this->actingAs($operator)->postJson('/accounts/bulk', ['data' => "1-10100\tKas\taset"]);

    $response->assertForbidden();
});

// ---------- VENDORS BULK ----------

test('bulk vendors creates valid rows', function () {
    $data = "PT Nirkabel\tupstream\nCV Teknologi\toperasional";

    $response = $this->actingAs($this->superAdmin)->postJson('/vendors/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 2);
    $this->assertDatabaseHas('vendors', ['name' => 'PT Nirkabel', 'type' => 'upstream']);
});

test('bulk vendors resolves payable account code', function () {
    $account = Account::create(['code' => '2-21000', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K']);

    $data = "PT Nirkabel\tupstream\t2-21000";

    $response = $this->actingAs($this->superAdmin)->postJson('/vendors/bulk', ['data' => $data]);

    $response->assertOk();
    $this->assertDatabaseHas('vendors', ['name' => 'PT Nirkabel', 'payable_account_id' => $account->id]);
});

test('bulk vendors rejects unknown type', function () {
    $data = "PT Nirkabel\ttipe-aneh";

    $response = $this->actingAs($this->superAdmin)->postJson('/vendors/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('vendors', ['name' => 'PT Nirkabel']);
});

// ---------- TAX RATES BULK ----------

test('bulk tax rates creates valid rows with ID number format', function () {
    $data = "PPN 11%\t11\t2025-01-01\nPPh 21\t2,5\t01/01/2025";

    $response = $this->actingAs($this->superAdmin)->postJson('/tax-rates/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 2);
    $this->assertDatabaseHas('tax_rates', ['name' => 'PPN 11%', 'rate' => 11]);
    $this->assertDatabaseHas('tax_rates', ['name' => 'PPh 21', 'rate' => 2.5, 'effective_from' => '2025-01-01 00:00:00']);
});

test('bulk tax rates rejects invalid rate', function () {
    $data = "Pajak Aneh\tabc\t2025-01-01";

    $response = $this->actingAs($this->superAdmin)->postJson('/tax-rates/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('tax_rates', ['name' => 'Pajak Aneh']);
});

// ---------- ASSETS BULK ----------

test('bulk assets creates valid rows with account codes', function () {
    $assetAccount = Account::create(['code' => '1-13100', 'name' => 'Peralatan', 'category' => 'aset', 'normal_balance' => 'D']);
    $accumAccount = Account::create(['code' => '1-13900', 'name' => 'Akum. Penyusutan', 'category' => 'aset', 'normal_balance' => 'K']);
    $expenseAccount = Account::create(['code' => '6-11100', 'name' => 'Beban Penyusutan', 'category' => 'biaya_operasional', 'normal_balance' => 'D']);

    $data = "AST-001\tRouter Core\t1-13100\t1-13900\t6-11100\t15.000.000\t15/01/2025\t60\t500.000";

    $response = $this->actingAs($this->superAdmin)->postJson('/assets/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('assets', [
        'code' => 'AST-001',
        'acquisition_cost' => 15000000,
        'acquisition_date' => '2025-01-15 00:00:00',
        'useful_life_months' => 60,
        'salvage_value' => 500000,
        'asset_account_id' => $assetAccount->id,
        'accumulated_depreciation_account_id' => $accumAccount->id,
        'expense_account_id' => $expenseAccount->id,
    ]);
});

test('bulk assets rejects unknown account code', function () {
    $data = "AST-001\tRouter Core\t9-99999\t9-99998\t9-99997\t15000000\t2025-01-15\t60";

    $response = $this->actingAs($this->superAdmin)->postJson('/assets/bulk', ['data' => $data]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('assets', ['code' => 'AST-001']);
});

// ---------- USERS BULK ----------

test('bulk users creates valid rows with default password', function () {
    $tenant = Tenant::create(['name' => 'Bulk Tenant', 'slug' => 'bulk-tenant', 'is_active' => true]);
    $data = "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025";

    $response = $this->actingAs($this->superAdmin)->postJson('/users/bulk', ['data' => $data, 'tenant_id' => $tenant->id]);

    $response->assertOk()->assertJsonPath('created', 2);
    $this->assertDatabaseHas('users', ['name' => 'Budi Santoso', 'email' => 'budi@megadata.local', 'role' => 'operator']);
    $this->assertDatabaseHas('users', ['name' => 'Sari Dewi', 'email' => 'sari@megadata.local', 'role' => 'admin']);

    $budi = User::where('email', 'budi@megadata.local')->first();
    expect(Hash::check('Megadata#2025', $budi->password))->toBeTrue();

    $sari = User::where('email', 'sari@megadata.local')->first();
    expect(Hash::check('SariKuat#2025', $sari->password))->toBeTrue();
});

test('bulk users rejects invalid email and role', function () {
    $tenant = Tenant::create(['name' => 'Bulk Tenant', 'slug' => 'bulk-tenant', 'is_active' => true]);
    $data = "Budi\tbukan-email\toperator";

    $response = $this->actingAs($this->superAdmin)->postJson('/users/bulk', ['data' => $data, 'tenant_id' => $tenant->id]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('users', ['name' => 'Budi']);
});

test('bulk users rejects short password', function () {
    $tenant = Tenant::create(['name' => 'Bulk Tenant', 'slug' => 'bulk-tenant', 'is_active' => true]);
    $data = "Budi\tbudi@megadata.local\toperator\tpendek";

    $response = $this->actingAs($this->superAdmin)->postJson('/users/bulk', ['data' => $data, 'tenant_id' => $tenant->id]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('users', ['email' => 'budi@megadata.local']);
});

test('admin cannot bulk create users', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->postJson('/users/bulk', ['data' => "Budi\tbudi@megadata.local\toperator"]);

    $response->assertForbidden();
});

// ---------- EMPTY INPUT ----------

test('bulk with empty data returns error', function () {
    $response = $this->actingAs($this->superAdmin)->postJson('/accounts/bulk', ['data' => '']);

    $response->assertStatus(422)->assertJsonPath('ok', false);
});
