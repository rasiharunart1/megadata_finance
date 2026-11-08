<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jurnal saldo awal migrasi dari Excel.
 *
 * Saldo awal tersimpan SIGNED (D positif, K negatif) di JSON.
 * Konversi: nilai positif -> baris debit, nilai negatif -> baris kredit (abs).
 * Plug account 3-31999 menyerap residu floating-point Excel (2023: -0.51, 2025: +0.09).
 */
class OpeningBalancesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::where('role', 'super_admin')->first();

        $this->seedOpening(
            jsonFile: 'opening_balances_2023.json',
            journalNo: 'J-2023-0001-OB',
            period: ['year' => 2023, 'month' => 7],
            date: '2023-07-01',
            description: 'Saldo Awal Migrasi Excel (per 01 Juli 2023)',
            adminId: $admin?->id,
        );

        $this->seedOpening(
            jsonFile: 'opening_balances_2025.json',
            journalNo: 'J-2025-0001-OB',
            period: ['year' => 2025, 'month' => 10],
            date: '2025-10-01',
            description: 'Saldo Awal Migrasi Excel (per 01 Oktober 2025)',
            adminId: $admin?->id,
        );
    }

    private function seedOpening(string $jsonFile, string $journalNo, array $period, string $date, string $description, ?int $adminId): void
    {
        $entries = json_decode(file_get_contents(database_path('seeders/json/'.$jsonFile)), true);

        $periodModel = Period::where('year', $period['year'])->where('month', $period['month'])->firstOrFail();

        $journal = Journal::updateOrCreate(
            ['journal_no' => $journalNo],
            [
                'period_id' => $periodModel->id,
                'transaction_date' => $date,
                'type' => 'opening',
                'status' => 'approved',
                'description' => $description,
                'created_by' => $adminId,
                'approved_by' => $adminId,
            ]
        );

        $journal->lines()->delete();

        $totalDebit = '0';
        $totalCredit = '0';
        $order = 0;

        foreach ($entries as $entry) {
            $account = Account::where('code', $entry['code'])->first();
            if (! $account) {
                throw new \RuntimeException("Akun [{$entry['code']}] tidak ditemukan ({$jsonFile})");
            }

            $signed = (string) $entry['balance'];
            $isDebit = bccomp($signed, '0', 2) >= 0;
            $amount = ltrim(bcmul($signed, $isDebit ? '1' : '-1', 2), '-');

            if (bccomp($amount, '0', 2) === 0) {
                continue;
            }

            JournalLine::create([
                'journal_id' => $journal->id,
                'account_id' => $account->id,
                'description' => 'Saldo awal '.$account->name,
                'debit' => $isDebit ? $amount : '0',
                'credit' => $isDebit ? '0' : $amount,
                'line_order' => ++$order,
            ]);

            $totalDebit = bcadd($totalDebit, $isDebit ? $amount : '0', 2);
            $totalCredit = bcadd($totalCredit, $isDebit ? '0' : $amount, 2);
        }

        $journal->update(['total_debit' => $totalDebit, 'total_credit' => $totalCredit]);

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new \RuntimeException("Jurnal {$journalNo} tidak balance: D={$totalDebit} K={$totalCredit}");
        }

        $this->command?->info("OpeningBalancesSeeder: {$journalNo} — {$order} baris, D=K={$totalDebit}");
    }
}
