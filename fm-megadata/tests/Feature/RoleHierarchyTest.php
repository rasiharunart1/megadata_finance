<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeTenantUser(Tenant $tenant, string $role, string $email): User
{
    return User::create([
        'name' => ucfirst($role).' '.uniqid(),
        'email' => $email,
        'password' => Hash::make('password123'),
        'role' => $role,
        'is_active' => true,
        'tenant_id' => $tenant->id,
        'email_verified_at' => now(),
    ]);
}

beforeEach(function () {
    $this->tenant = Tenant::create([
        'name' => 'Tenant Guard Test',
        'slug' => 'tenant-guard-test',
        'is_active' => true,
    ]);

    $this->superAdmin = makeTenantUser($this->tenant, 'super_admin', 'guard-super@test.local');
    $this->admin = makeTenantUser($this->tenant, 'admin', 'guard-admin@test.local');
    $this->operator = makeTenantUser($this->tenant, 'operator', 'guard-operator@test.local');
        $this->masterAdmin = User::factory()->masterAdmin()->create();
    });

test('super admin terakhir tidak boleh di-demote', function () {
    $this->actingAs($this->masterAdmin)
        ->from("/users/{$this->superAdmin->id}/edit")
        ->put("/users/{$this->superAdmin->id}", [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'admin',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect("/users/{$this->superAdmin->id}/edit");

    expect($this->superAdmin->fresh()->role)->toBe('super_admin');
});

test('super admin terakhir tidak boleh di-nonaktifkan', function () {
    $this->actingAs($this->masterAdmin)
        ->from("/users/{$this->superAdmin->id}/edit")
        ->put("/users/{$this->superAdmin->id}", [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'super_admin',
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect("/users/{$this->superAdmin->id}/edit");

    expect($this->superAdmin->fresh()->is_active)->toBeTrue();
});

test('super admin terakhir tidak boleh dihapus', function () {
    $this->actingAs($this->masterAdmin)
        ->from('/users')
        ->delete("/users/{$this->superAdmin->id}")
        ->assertRedirect('/users');

    expect($this->superAdmin->fresh())->not->toBeNull();
});

test('super admin boleh di-demote jika ada super admin aktif lain', function () {
    makeTenantUser($this->tenant, 'super_admin', 'guard-super2@test.local');

        $this->actingAs($this->masterAdmin)
        ->from("/users/{$this->superAdmin->id}/edit")
        ->put("/users/{$this->superAdmin->id}", [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'admin',
            'is_active' => true,
                    'tenant_id' => $this->tenant->id,
                ])->assertRedirect('/users');

    expect($this->superAdmin->fresh()->role)->toBe('admin');
});

test('admin tidak dapat mengubah super admin', function () {
    // Route /users dilindungi role:super_admin, jadi admin ditolak middleware (403)
    // sebelum sampai controller. Guard canManage() diuji langsung di level model.
    expect($this->admin->canManage($this->superAdmin))->toBeFalse();
});

test('admin tidak dapat menghapus super admin', function () {
    expect($this->admin->canManage($this->superAdmin))->toBeFalse();
});

test('admin tidak dapat menetapkan role super_admin saat membuat user', function () {
    expect($this->admin->canAssignRole('super_admin'))->toBeFalse();
});

test('operator tidak dapat mengubah admin', function () {
    expect($this->operator->canManage($this->admin))->toBeFalse();
});

test('operator mendapat 403 di route khusus super admin', function () {
    $this->actingAs($this->operator)
        ->get('/users')
        ->assertForbidden();
});

test('admin mendapat 403 di route khusus super admin', function () {
    $this->actingAs($this->admin)
        ->get('/users')
        ->assertForbidden();
});

test('super admin tidak lolos di route manajemen user (khusus master admin)', function () {
    $this->actingAs($this->superAdmin)
        ->get('/users')
        ->assertForbidden();
});

test('operator mendapat 403 di route manajemen (accounts create)', function () {
    $this->actingAs($this->operator)
        ->get('/accounts/create')
        ->assertForbidden();
});

test('admin lolos di route manajemen (accounts create)', function () {
    $this->actingAs($this->admin)
        ->get('/accounts/create')
        ->assertOk();
});

test('master admin bypass semua role check', function () {
    $master = User::create([
        'name' => 'Master Admin',
        'email' => 'master-guard@test.local',
        'password' => Hash::make('password123'),
        'role' => 'master_admin',
        'is_active' => true,
        'tenant_id' => null,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($master)
        ->get('/users')
        ->assertOk();
});
