<?php

use App\Models\Account;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    enterCompanyAsSuperAdmin(); // FIN-014: super admin harus masuk ke satu perusahaan
    $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

test('admin can manage signatories', function () {
    $this->actingAs($this->admin)->get('/signatories')->assertOk();
});

test('super admin can create signatory', function () {
    $this->actingAs($this->superAdmin)
        ->postJson('/signatories', [
            'name' => 'Budi Santoso',
            'position' => 'PJ Accounting',
            'role_type' => 'maker',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true);

    $this->assertDatabaseHas('signatories', [
        'name' => 'Budi Santoso',
        'position' => 'PJ Accounting',
        'role_type' => 'maker',
        'is_active' => true,
    ]);
});

test('signatory appears in income statement signature block', function () {
    $this->actingAs($this->superAdmin)
        ->postJson('/signatories', [
            'name' => 'Sari Dewi',
            'position' => 'Manager Bisnis & Operasional',
            'role_type' => 'approver',
        ]);

    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);

    $response = $this->actingAs($this->superAdmin)->get('/reports/income-statement?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('Sari Dewi');
    $response->assertSee('Manager Bisnis & Operasional');
    $response->assertSee('Menyetujui');
    $response->assertSee('Dibuat oleh');
});

test('inactive signatory is excluded from reports', function () {
    $this->actingAs($this->superAdmin)
        ->postJson('/signatories', [
            'name' => 'Tidak Aktif',
            'position' => 'Old',
            'role_type' => 'approver',
            'is_active' => false,
        ]);

    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $response = $this->actingAs($this->superAdmin)->get('/reports/income-statement?year=2026&month=1');

    $response->assertOk();
    $response->assertDontSee('Tidak Aktif');
});
