<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 142 transaksi Jurnal Pusko 2023 (Agustus-September) dari Excel.
 * Total D=K=1.952.139.040,00 (total Excel 3.904.278.080 adalah bug double-count).
 */
class JournalsSeeder extends Seeder
{
    public function run(): void
    {
        $journals = json_decode(
            file_get_contents(database_path('seeders/json/journals_2023.json')),
            true
        );

        $admin = User::where('role', 'admin')->first() ?? User::where('role', 'super_admin')->first();

        $periodByMonth = [];
        foreach ([8, 9] as $m) {
            $periodByMonth[$m] = Period::where('year', 2023)->where('month', $m)->firstOrFail();
        }

        $grandDebit = '0';
        $count = 0;

        foreach ($journals as $j) {
            $month = (int) substr($j['date'], 5, 2);
            $period = $periodByMonth[$month] ?? $periodByMonth[8];

            $journal = Journal::updateOrCreate(
                ['journal_no' => $j['journal_no']],
                [
                    'period_id' => $period->id,
                    'transaction_date' => $j['date'],
                    'type' => 'transaction',
                    'status' => 'approved',
                    'description' => $j['description'],
                    'created_by' => $admin?->id,
                    'approved_by' => $admin?->id,
                ]
            );

            $journal->lines()->delete();

            $totalDebit = '0';
            $totalCredit = '0';
            $order = 0;

            foreach ($j['lines'] as $line) {
                $account = Account::where('code', $line['code'])->first();
                if (! $account) {
                    throw new \RuntimeException("Akun [{$line['code']}] tidak ditemukan (jurnal {$j['journal_no']})");
                }

                JournalLine::create([
                    'journal_id' => $journal->id,
                    'account_id' => $account->id,
                    'description' => $line['description'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'line_order' => ++$order,
                ]);

                $totalDebit = bcadd($totalDebit, (string) $line['debit'], 2);
                $totalCredit = bcadd($totalCredit, (string) $line['credit'], 2);
            }

            $journal->update(['total_debit' => $totalDebit, 'total_credit' => $totalCredit]);

            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw new \RuntimeException("Jurnal {$j['journal_no']} tidak balance: D={$totalDebit} K={$totalCredit}");
            }

            $grandDebit = bcadd($grandDebit, $totalDebit, 2);
            $count++;
        }

        $this->command?->info("JournalsSeeder: {$count} jurnal 2023, total D=K={$grandDebit}");
    }
}
