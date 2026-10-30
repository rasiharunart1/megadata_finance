<?php

namespace Database\Seeders;

use App\Models\Signatory;
use Illuminate\Database\Seeder;

class SignatoriesSeeder extends Seeder
{
    /**
     * Pejabat TTD default sesuai blok tanda tangan file Excel
     * (NERACA r59-64 & LABA RUGI r123-128).
     */
    public function run(): void
    {
        $rows = [
            ['name' => 'Aji Taruno', 'position' => 'Manager Bisnis dan Operasional', 'role_type' => 'approver'],
            ['name' => 'Ali Mafruhi', 'position' => 'PJ Accounting', 'role_type' => 'maker'],
            ['name' => 'Destiana Kusumastuti', 'position' => 'Manager Bisnis dan Operasional', 'role_type' => 'approver'],
            ['name' => 'Novi Yulianingsih', 'position' => 'Accounting', 'role_type' => 'maker'],
        ];

        foreach ($rows as $row) {
            Signatory::firstOrCreate(
                ['name' => $row['name'], 'position' => $row['position']],
                array_merge($row, ['is_active' => true])
            );
        }

        $this->command?->info('SignatoriesSeeder: ' . Signatory::count() . ' pejabat TTD.');
    }
}
