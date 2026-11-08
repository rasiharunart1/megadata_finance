<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Jurnal penyesuaian Oktober 2025 dari sheet JURNAL PUSKO (kolom E/F Penyesuaian).
 *
 * - Hanya baris non-zero yang di-seed (61 dari 151).
 * - Baris 1-10200 memiliki credit NEGATIF (-750.000) persis seperti Excel;
 *   dipertahankan agar total D=K=2.544.208.065,82 sesuai sumber.
 * - Kolom system_debit/system_credit di JSON bersifat INFORMASIONAL saja
 *   (tidak memengaruhi saldo; tidak ada sheet neraca yang mengonsumsinya).
 */
class AdjustmentJournalsSeeder extends Seeder
{
    public function run(): void
    {
        $entries = json_decode(
            file_get_contents(database_path('seeders/json/adjustments_2025.json')),
            true
        );

        $admin = User::where('role', 'admin')->first() ?? User::where('role', 'super_admin')->first();
        $period = Period::where('year', 2025)->where('month', 10)->firstOrFail();

        $journal = Journal::updateOrCreate(
            ['journal_no' => 'J-2025-0002-ADJ'],
            [
                'period_id' => $period->id,
                'transaction_date' => '2025-10-31',
                'type' => 'adjustment',
                'status' => 'approved',
                'description' => 'Jurnal Penyesuaian Oktober 2025 (migrasi Excel JURNAL PUSKO)',
                'created_by' => $admin?->id,
                'approved_by' => $admin?->id,
            ]
        );

        $journal->lines()->delete();

        $totalDebit = '0';
        $totalCredit = '0';
        $order = 0;

        foreach ($entries as $entry) {
            $debit = (string) $entry['debit'];
            $credit = (string) $entry['credit'];

            if (bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
                continue;
            }

            $account = Account::where('code', $entry['code'])->first();
            if (! $account) {
                throw new \RuntimeException("Akun [{$entry['code']}] tidak ditemukan (adjustments_2025)");
            }

            JournalLine::create([
                'journal_id' => $journal->id,
                'account_id' => $account->id,
                'description' => 'Penyesuaian '.$account->name,
                'debit' => $debit,
                'credit' => $credit,
                'line_order' => ++$order,
            ]);

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
        }

        $journal->update(['total_debit' => $totalDebit, 'total_credit' => $totalCredit]);

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new \RuntimeException("Jurnal penyesuaian 2025 tidak balance: D={$totalDebit} K={$totalCredit}");
        }

        $this->command?->info("AdjustmentJournalsSeeder: {$order} baris, D=K={$totalDebit}");
    }
}
