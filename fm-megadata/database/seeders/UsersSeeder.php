<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        // Master admin platform (SaaS): tanpa tenant, mengelola semua tenant.
        User::updateOrCreate(
            ['email' => 'master@megadata.local'],
            [
                'name' => 'Master Admin Platform',
                'password' => Hash::make($this->password('master', 'Megadata#2025!Master')),
                'role' => 'master_admin',
                'is_active' => true,
                'tenant_id' => null,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'superadmin@megadata.local'],
            [
                'name' => 'Super Admin Megadata',
                'password' => Hash::make($this->password('super_admin', 'Megadata#2025!SuperAdmin')),
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@megadata.local'],
            [
                'name' => 'Admin Keuangan Megadata',
                'password' => Hash::make($this->password('admin', 'Megadata#2025!Admin')),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'operator@megadata.local'],
            [
                'name' => 'Operator Keuangan Megadata',
                'password' => Hash::make($this->password('operator', 'Megadata#2025!Operator')),
                'role' => 'operator',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info('UsersSeeder: 4 user (master_admin, super_admin, admin, operator) dibuat.');
    }

    /**
     * Ambil password seeding dari environment. Pada environment production,
     * password wajib di-set eksplisit — menolak membuat akun dengan password
     * default yang terlanjur ter-commit di source code.
     */
    protected function password(string $key, string $devDefault): string
    {
        $configured = config("seed.passwords.{$key}");

        if ($configured !== null && $configured !== '') {
            return $configured;
        }

        if (app()->isProduction()) {
            throw new RuntimeException(
                "Variabel environment SEED_PASSWORD_".strtoupper($key)
                .' wajib di-set pada production. '
                .'Jangan menjalankan seeder dengan password default.'
            );
        }

        return $devDefault;
    }
}
