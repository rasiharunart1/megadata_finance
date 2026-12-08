<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\JournalService;
use App\Services\PlanLimitService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->plan = Plan::create([
        'name' => 'Limited Plan',
        'slug' => 'limited-plan',
        'max_users' => 2,
        'max_journals_per_month' => 2,
        'price_monthly' => 50000,
        'is_active' => true,
    ]);

    $this->tenant = Tenant::create([
        'name' => 'Limited Co',
        'slug' => 'limited-co',
        'plan_id' => $this->plan->id,
        'is_active' => true,
    ]);

    $this->admin = User::factory()->forTenant($this->tenant->id)->admin()->create();
});

test('user limit blocks adding beyond max', function () {
    TenantContext::set($this->tenant->id);

    $service = app(PlanLimitService::class);

    // 1 admin sudah ada, max 2 → masih bisa 1 lagi
    expect($service->canAddUser())->toBeTrue();

    User::factory()->forTenant($this->tenant->id)->create();

    // Sekarang 2 user, max 2 → penuh
    expect($service->canAddUser())->toBeFalse();

    TenantContext::forget();
});

test('journal limit blocks creating beyond max per month', function () {
    TenantContext::set($this->tenant->id);

    $period = Period::create(['year' => 2026, 'month' => 10, 'status' => 'open']);
    $cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $revenue = Account::create([
        'code' => '4010', 'name' => 'Pendapatan', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);

    $service = app(JournalService::class);
    $data = [
        'year' => 2026,
        'month' => 10,
        'transaction_date' => '2026-10-15',
        'type' => 'transaction',
        'description' => 'Test',
        'lines' => [
            ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 1000],
        ],
    ];

    // 2 jurnal pertama OK (limit 2)
    $service->create($data, $this->admin->id);
    $service->create($data, $this->admin->id);

    // Jurnal ke-3 harus ditolak
    try {
        $service->create($data, $this->admin->id);
        $this->fail('ValidationException seharisnya dilempar.');
    } catch (ValidationException $e) {
        expect($e->getMessage())->toContain('Limit jurnal');
    }

    expect(Journal::count())->toBe(2);

    TenantContext::forget();
});

test('null plan limit means unlimited', function () {
    $unlimitedPlan = Plan::create([
        'name' => 'Unlimited',
        'slug' => 'unlimited',
        'max_users' => null,
        'max_journals_per_month' => null,
        'price_monthly' => 999999,
        'is_active' => true,
    ]);
    $this->tenant->update(['plan_id' => $unlimitedPlan->id]);

    TenantContext::set($this->tenant->id);

    $service = app(PlanLimitService::class);
    expect($service->canAddUser())->toBeTrue();
    expect($service->canCreateJournal())->toBeTrue();

    TenantContext::forget();
});

test('super admin di mode platform tidak bisa menambah user melewati batas paket perusahaan tujuan', function () {
    User::factory()->forTenant($this->tenant->id)->owner()->create(); // 2 dari maks 2
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->post('/users', [
        'name' => 'Kelebihan',
        'email' => 'kelebihan@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'owner',
        'is_active' => true,
        'tenant_id' => $this->tenant->id,
    ]);

    $response->assertRedirect(route('users.create', absolute: false));
    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('users', ['email' => 'kelebihan@example.com']);
});

test('batas paket dicek ke perusahaan tujuan, bukan perusahaan yang sedang dibuka super admin', function () {
    User::factory()->forTenant($this->tenant->id)->owner()->create(); // tujuan penuh
    $other = Tenant::create(['name' => 'Lega Co', 'slug' => 'lega-co', 'is_active' => true]);
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)
        ->withSession(['tenant_context_id' => $other->id])
        ->post('/users', [
            'name' => 'Kelebihan',
            'email' => 'kelebihan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('users', ['email' => 'kelebihan@example.com']);
});

test('tambah user massal dicek ke perusahaan tujuan walau super admin sedang membuka perusahaan lain', function () {
    User::factory()->forTenant($this->tenant->id)->owner()->create(); // tujuan penuh
    $other = Tenant::create(['name' => 'Lega Co', 'slug' => 'lega-co', 'is_active' => true]);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->withSession(['tenant_context_id' => $other->id])
        ->postJson('/users/bulk', ['data' => "Kelebihan\tkelebihan@example.com\towner", 'tenant_id' => $this->tenant->id])
        ->assertStatus(422);

    $this->assertDatabaseMissing('users', ['email' => 'kelebihan@example.com']);
});

test('memindahkan user ke perusahaan yang batas penggunanya penuh ditolak', function () {
    User::factory()->forTenant($this->tenant->id)->owner()->create(); // tujuan penuh
    $other = Tenant::create(['name' => 'Asal Co', 'slug' => 'asal-co', 'is_active' => true]);
    User::factory()->forTenant($other->id)->admin()->create();
    $moving = User::factory()->forTenant($other->id)->owner()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->put("/users/{$moving->id}", [
        'name' => $moving->name,
        'email' => $moving->email,
        'role' => 'owner',
        'is_active' => true,
        'tenant_id' => $this->tenant->id,
    ]);

    $response->assertSessionHas('error');
    expect($moving->fresh()->tenant_id)->toBe($other->id);
});

test('mengubah user di perusahaannya sendiri tetap boleh walau batas paket penuh', function () {
    $owner = User::factory()->forTenant($this->tenant->id)->owner()->create(); // 2 dari maks 2
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->put("/users/{$owner->id}", [
        'name' => 'Nama Baru',
        'email' => $owner->email,
        'role' => 'owner',
        'is_active' => true,
        'tenant_id' => $this->tenant->id,
    ]);

    $response->assertRedirect(route('users.index', absolute: false));
    expect($owner->fresh()->name)->toBe('Nama Baru');
});

test('null context means unlimited (platform mode)', function () {
    TenantContext::forget();

    $service = app(PlanLimitService::class);
    expect($service->canAddUser())->toBeTrue();
    expect($service->canCreateJournal())->toBeTrue();
});
