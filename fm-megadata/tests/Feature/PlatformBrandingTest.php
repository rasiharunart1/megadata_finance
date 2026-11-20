<?php

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->admin = User::factory()->admin()->create();
    $this->operator = User::factory()->owner()->create();
});

test('super admin can view platform branding page', function () {
    $this->actingAs($this->superAdmin)
        ->get('/settings/platform-branding')
        ->assertOk()
        ->assertSee('Branding Platform');
});

test('super admin can update platform name', function () {
    $this->actingAs($this->superAdmin)
        ->put('/settings/platform-branding', [
            'platform_name' => 'NHMedia Finance Test',
        ])
        ->assertRedirect(route('settings.platform-branding'))
        ->assertSessionHas('success');

    expect(PlatformSetting::platformName())->toBe('NHMedia Finance Test');
});

test('super admin can upload platform logo', function () {
    $logo = UploadedFile::fake()->image('platform-logo.png', 200, 200);

    $this->actingAs($this->superAdmin)
        ->put('/settings/platform-branding', [
            'logo' => $logo,
        ])
        ->assertRedirect(route('settings.platform-branding'));

    $logoPath = PlatformSetting::getValue('platform_logo');
    expect($logoPath)->not->toBeNull();
    Storage::disk('public')->assertExists($logoPath);
});

test('svg logos are rejected because they can carry scripts (SEC-01)', function () {
    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    $this->actingAs($this->superAdmin)
        ->put('/settings/platform-branding', ['logo' => $svg])
        ->assertSessionHasErrors('logo');

    expect(PlatformSetting::getValue('platform_logo'))->toBeNull();
});

test('super admin can remove platform logo', function () {
    // Upload dulu
    $logo = UploadedFile::fake()->image('platform-logo.png', 200, 200);
    $this->actingAs($this->superAdmin)
        ->put('/settings/platform-branding', ['logo' => $logo]);

    $oldPath = PlatformSetting::getValue('platform_logo');
    expect($oldPath)->not->toBeNull();

    // Hapus logo
    $this->actingAs($this->superAdmin)
        ->put('/settings/platform-branding', ['remove_logo' => '1'])
        ->assertRedirect(route('settings.platform-branding'));

    expect(PlatformSetting::getValue('platform_logo'))->toBeNull();
    Storage::disk('public')->assertMissing($oldPath);
});

test('platform name fallback to the default brand when empty', function () {
    expect(PlatformSetting::platformName())->toBe(config('brand.name'));

    PlatformSetting::setValue('platform_name', 'Custom Name');
    expect(PlatformSetting::platformName())->toBe('Custom Name');

    PlatformSetting::setValue('platform_name', null);
    expect(PlatformSetting::platformName())->toBe(config('brand.name'));
});

test('admin tenant cannot access platform branding', function () {
    $this->actingAs($this->admin)
        ->get('/settings/platform-branding')
        ->assertForbidden();
});

test('operator cannot access platform branding', function () {
    $this->actingAs($this->operator)
        ->get('/settings/platform-branding')
        ->assertForbidden();
});
