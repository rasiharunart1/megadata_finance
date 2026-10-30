<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorsSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = json_decode(
            file_get_contents(database_path('seeders/json/vendors.json')),
            true
        );

        foreach ($vendors as $vendor) {
            $payableId = null;
            if (! empty($vendor['payable_account_code'])) {
                $account = Account::where('code', $vendor['payable_account_code'])->first();
                if (! $account) {
                    throw new \RuntimeException("Akun payable [{$vendor['payable_account_code']}] tidak ditemukan");
                }
                $payableId = $account->id;
            }

            Vendor::updateOrCreate(
                ['name' => $vendor['name']],
                [
                    'type' => $vendor['type'],
                    'payable_account_id' => $payableId,
                    'is_active' => true,
                ]
            );
        }

        $this->command?->info('VendorsSeeder: '.count($vendors).' vendor.');
    }
}
