<?php

use App\Models\Account;
use App\Models\Asset;
use App\Models\User;

beforeEach(function () {
    enterCompanyAsSuperAdmin(); // FIN-014: super admin harus masuk ke satu perusahaan
    $this->superAdmin = User::factory()->create(['role' => 'super_admin']);

    $this->assetAccount = Account::create(['code' => '1-13100', 'name' => 'Peralatan', 'category' => 'aset_lancar', 'normal_balance' => 'D']);
    $this->accumAccount = Account::create(['code' => '1-13900', 'name' => 'Akum. Penyusutan', 'category' => 'aset_lancar', 'normal_balance' => 'K']);
    $this->expenseAccount = Account::create(['code' => '6-11100', 'name' => 'Beban Penyusutan', 'category' => 'biaya_operasional', 'normal_balance' => 'D']);
});

test('asset quantity fields are stored', function () {
    $this->actingAs($this->superAdmin)
        ->post('/assets', [
            'code' => 'AST-001',
            'name' => 'Router Core',
            'asset_account_id' => $this->assetAccount->id,
            'accumulated_depreciation_account_id' => $this->accumAccount->id,
            'expense_account_id' => $this->expenseAccount->id,
            'acquisition_cost' => 15000000,
            'quantity' => 5,
            'unit' => 'unit',
            'unit_price' => 3000000,
            'acquisition_date' => '2025-01-15',
            'useful_life_months' => 60,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('assets', [
        'code' => 'AST-001',
        'quantity' => 5,
        'unit' => 'unit',
        'unit_price' => 3000000,
    ]);
});

test('asset bulk with quantity columns', function () {
    $data = "AST-002\tSwitch 24 Port\t1-13100\t1-13900\t6-11100\t15.000.000\t5\tunit\t3.000.000\t15/01/2025\t60";

    $response = $this->actingAs($this->superAdmin)->postJson('/assets/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('assets', [
        'code' => 'AST-002',
        'quantity' => 5,
        'unit' => 'unit',
        'unit_price' => 3000000,
        'acquisition_cost' => 15000000,
    ]);
});

test('asset bulk legacy format without quantity still works', function () {
    $data = "AST-003\tServer Rack\t1-13100\t1-13900\t6-11100\t15.000.000\t15/01/2025\t60\t500.000";

    $response = $this->actingAs($this->superAdmin)->postJson('/assets/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('assets', [
        'code' => 'AST-003',
        'acquisition_cost' => 15000000,
        'acquisition_date' => '2025-01-15 00:00:00',
        'useful_life_months' => 60,
        'salvage_value' => 500000,
    ]);
});

test('asset quantity shows on index page', function () {
    Asset::create([
        'code' => 'AST-004',
        'name' => 'OLT',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 8000000,
        'quantity' => 2,
        'unit' => 'unit',
        'unit_price' => 4000000,
        'acquisition_date' => '2025-01-15',
        'useful_life_months' => 48,
    ]);

    $response = $this->actingAs($this->superAdmin)->get('/assets');

    $response->assertOk();
    $response->assertSee('AST-004');
    $response->assertSee('2 unit');
});
