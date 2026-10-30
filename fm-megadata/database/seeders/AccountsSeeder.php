<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = json_decode(
            file_get_contents(database_path('seeders/json/accounts.json')),
            true
        );

        $idByCode = [];

        // Pass 1: insert semua akun (tanpa parent dulu)
        foreach ($accounts as $acc) {
            $model = Account::updateOrCreate(
                ['code' => $acc['code']],
                [
                    'name' => $acc['name'],
                    'category' => $acc['category'],
                    'normal_balance' => $acc['normal_balance'],
                    'is_active' => true,
                ]
            );
            $idByCode[$acc['code']] = $model->id;
        }

        // Pass 2: link parent_id dari parent_code
        $linked = 0;
        foreach ($accounts as $acc) {
            if (! empty($acc['parent_code'])) {
                if (! isset($idByCode[$acc['parent_code']])) {
                    throw new \RuntimeException("Parent code [{$acc['parent_code']}] tidak ditemukan untuk akun {$acc['code']}");
                }
                Account::where('code', $acc['code'])->update(['parent_id' => $idByCode[$acc['parent_code']]]);
                $linked++;
            }
        }

        $this->command?->info('AccountsSeeder: '.count($accounts).' akun, '.$linked.' parent link.');
    }
}
