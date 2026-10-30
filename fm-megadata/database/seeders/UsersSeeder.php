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
                'password' => Hash::make('Megadata#2025!Master'),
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
                'password' => Hash::make('Megadata#2025!SuperAdmin'),
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@megadata.local'],
            [
                'name' => 'Admin Keuangan Megadata',
                'password' => Hash::make('Megadata#2025!Admin'),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'operator@megadata.local'],
            [
                'name' => 'Operator Keuangan Megadata',
                'password' => Hash::make('Megadata#2025!Operator'),
                'role' => 'operator',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info('UsersSeeder: 4 user (master_admin, super_admin, admin, operator). GANTI PASSWORD SEBELUM PRODUCTION.');
    }
}
