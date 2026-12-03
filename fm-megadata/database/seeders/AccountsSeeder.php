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

        // Peran pajak workbook ISP (FIN-013): kalkulator pajak mencari akun lewat peran, bukan kode.
        foreach (['1-10500' => 'ppn_in', '2-20500' => 'ppn_out', '2-20400' => 'bhp_payable', '9-90000' => 'bhp_expense'] as $code => $role) {
            Account::where('code', $code)->update(['tax_role' => $role]);
        }

        $this->command?->info('AccountsSeeder: '.count($accounts).' akun.');
    }
}
