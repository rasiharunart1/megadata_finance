<?php

use App\Models\User;
use Database\Seeders\UsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('users seeder hanya membuat 1 akun superadmin saas di environment non-production', function () {
    $seeder = new UsersSeeder;
    $seeder->run();

    expect(User::count())->toBe(1);
    expect(User::where('role', 'super_admin')->whereNull('tenant_id')->exists())->toBeTrue();
    expect(User::where('role', 'admin')->exists())->toBeFalse();
    expect(User::where('role', 'owner')->exists())->toBeFalse();
});

test('users seeder melempar RuntimeException pada production jika variabel SEED_PASSWORD belum di-set', function () {
    app()['env'] = 'production';
    config(['seed.passwords.super_admin' => null]);

    $seeder = new UsersSeeder;

    expect(fn () => $seeder->run())
        ->toThrow(RuntimeException::class, 'Variabel environment SEED_PASSWORD_SUPER_ADMIN wajib di-set pada production');
});

test('users seeder berhasil berjalan pada production jika variabel SEED_PASSWORD_SUPER_ADMIN sudah di-set', function () {
    app()['env'] = 'production';
    config([
        'seed.passwords.super_admin' => 'ProdPassword123!',
    ]);

    $seeder = new UsersSeeder;
    $seeder->run();

    $superAdmin = User::where('role', 'super_admin')->first();
    expect($superAdmin)->not->toBeNull();
    expect(Hash::check('ProdPassword123!', $superAdmin->password))->toBeTrue();
});
