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

    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->admin = makeTenantUser($this->tenant, 'admin', 'guard-admin@test.local');
    $this->operator = makeTenantUser($this->tenant, 'owner', 'guard-operator@test.local');
});

test('admin terakhir tidak boleh di-demote', function () {
    $this->actingAs($this->superAdmin)
        ->from("/users/{$this->admin->id}/edit")
        ->put("/users/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'owner',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect("/users/{$this->admin->id}/edit");

    expect($this->admin->fresh()->role)->toBe('admin');
});

test('admin terakhir tidak boleh di-nonaktifkan', function () {
    $this->actingAs($this->superAdmin)
        ->from("/users/{$this->admin->id}/edit")
        ->put("/users/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'admin',
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect("/users/{$this->admin->id}/edit");

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

test('admin terakhir tidak boleh dihapus', function () {
    $this->actingAs($this->superAdmin)
        ->from('/users')
        ->delete("/users/{$this->admin->id}")
        ->assertRedirect('/users');

    expect($this->admin->fresh())->not->toBeNull();
});

test('admin boleh di-demote jika ada admin aktif lain', function () {
    makeTenantUser($this->tenant, 'admin', 'guard-admin2@test.local');

    $this->actingAs($this->superAdmin)
        ->from("/users/{$this->admin->id}/edit")
        ->put("/users/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'owner',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect('/users');

    expect($this->admin->fresh()->role)->toBe('owner');
});

test('admin tidak dapat mengubah super admin SaaS', function () {
    // Route /users dilindungi role:super_admin, jadi admin ditolak middleware (403)
    // sebelum sampai controller. Guard canManage() diuji langsung di level model.
    expect($this->admin->canManage($this->superAdmin))->toBeFalse();
});

test('admin tidak dapat menghapus super admin SaaS', function () {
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

test('super admin SaaS lolos di route manajemen user', function () {
    $this->actingAs($this->superAdmin)
        ->get('/users')
        ->assertOk();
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

test('super admin SaaS bypass semua role check', function () {
    enterCompanyAsSuperAdmin(); // FIN-014
    $this->actingAs($this->superAdmin)
        ->get('/users')
        ->assertOk();

    $this->actingAs($this->superAdmin)
        ->get('/accounts/create')
        ->assertOk();
});
