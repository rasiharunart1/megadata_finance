<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function () {
    $this->master = User::factory()->superAdmin()->create();
});

test('super admin sees plan list', function () {
    $this->actingAs($this->master)
        ->get(route('platform.plans.index'))
        ->assertOk()
        ->assertSee('Paket Langganan');
});

test('super admin creates plan with auto slug', function () {
    $this->actingAs($this->master)
        ->post(route('platform.plans.store'), [
            'name' => 'Usaha Mikro',
            'description' => 'Untuk warung dan toko kecil.',
            'price_monthly' => '79000',
            'max_users' => 2,
            'max_journals_per_month' => 200,
            'is_active' => '1',
        ])
        ->assertRedirect(route('platform.plans.index'))
        ->assertSessionHasNoErrors();

    $plan = Plan::where('slug', 'usaha-mikro')->firstOrFail();
    expect($plan->name)->toBe('Usaha Mikro')
        ->and((string) $plan->price_monthly)->toBe('79000.00')
        ->and($plan->max_users)->toBe(2)
        ->and($plan->is_active)->toBeTrue()
        ->and($plan->description)->toBe('Untuk warung dan toko kecil.');
});

test('create rejects duplicate slug and negative price', function () {
    $this->actingAs($this->master)
        ->post(route('platform.plans.store'), [
            'name' => 'Pro',
            'price_monthly' => '-1',
        ])
        ->assertSessionHasErrors(['slug', 'price_monthly']);
});

test('super admin updates plan without touching slug field', function () {
    $plan = Plan::create(['name' => 'Lama', 'slug' => 'lama', 'price_monthly' => 1000, 'max_users' => 1, 'is_active' => true]);

    $this->actingAs($this->master)
        ->put(route('platform.plans.update', $plan), [
            'name' => 'Baru',
            'slug' => 'lama',
            'price_monthly' => '250000',
            'max_users' => '',
            'max_journals_per_month' => '',
            'is_active' => '0',
        ])
        ->assertRedirect(route('platform.plans.index'))
        ->assertSessionHasNoErrors();

    $plan->refresh();
    expect($plan->name)->toBe('Baru')
        ->and((string) $plan->price_monthly)->toBe('250000.00')
        ->and($plan->max_users)->toBeNull()
        ->and($plan->is_active)->toBeFalse();
});

test('edit page renders with current values', function () {
    $plan = Plan::create(['name' => 'Tampil', 'slug' => 'tampil', 'price_monthly' => 5000, 'is_active' => true]);

    $this->actingAs($this->master)
        ->get(route('platform.plans.edit', $plan))
        ->assertOk()
        ->assertSee('value="tampil"', false);
});

test('unused plan can be deleted', function () {
    $plan = Plan::create(['name' => 'Hapus', 'slug' => 'hapus', 'price_monthly' => 0, 'is_active' => true]);

    $this->actingAs($this->master)
        ->delete(route('platform.plans.destroy', $plan))
        ->assertRedirect(route('platform.plans.index'));

    expect(Plan::find($plan->id))->toBeNull();
});

test('plan used by a tenant cannot be deleted', function () {
    $plan = Plan::create(['name' => 'Dipakai', 'slug' => 'dipakai', 'price_monthly' => 0, 'is_active' => true]);
    Tenant::create(['name' => 'PT A', 'slug' => 'pt-a', 'plan_id' => $plan->id, 'is_active' => true]);

    $this->actingAs($this->master)
        ->delete(route('platform.plans.destroy', $plan))
        ->assertSessionHas('error');

    expect(Plan::find($plan->id))->not->toBeNull();
});

test('non super admin cannot manage plans', function () {
    $tenant = Tenant::create(['name' => 'PT B', 'slug' => 'pt-b', 'is_active' => true]);
    $admin = User::factory()->forTenant($tenant->id)->admin()->create();
    $plan = Plan::first();

    $this->actingAs($admin)->get(route('platform.plans.index'))->assertForbidden();
    $this->actingAs($admin)->delete(route('platform.plans.destroy', $plan))->assertForbidden();
});

test('default trial plan cannot be deleted and keeps its slug', function () {
    $trial = Plan::where('slug', Plan::DEFAULT_SLUG)->firstOrFail();

    $this->actingAs($this->master)
        ->delete(route('platform.plans.destroy', $trial))
        ->assertSessionHas('error');
    expect(Plan::find($trial->id))->not->toBeNull();

    $this->actingAs($this->master)
        ->put(route('platform.plans.update', $trial), [
            'name' => 'Coba Gratis',
            'slug' => 'gratis',
            'price_monthly' => '0',
            'max_users' => 2,
            'max_journals_per_month' => 30,
            'is_active' => '1',
        ])
        ->assertSessionHasNoErrors();

    $trial->refresh();
    expect($trial->slug)->toBe(Plan::DEFAULT_SLUG)
        ->and($trial->name)->toBe('Coba Gratis')
        ->and($trial->max_users)->toBe(2);
});
