<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = json_decode(
            file_get_contents(database_path('seeders/json/accounts.json')),
            true
        );

        foreach ($accounts as $acc) {
            Account::updateOrCreate(
                ['code' => $acc['code']],
                [
                    'name' => $acc['name'],
                    'category' => $acc['category'],
                    'normal_balance' => $acc['normal_balance'],
                    'is_active' => true,
                ]
            );
        }

        $this->command?->info('AccountsSeeder: '.count($accounts).' akun.');
    }
}
