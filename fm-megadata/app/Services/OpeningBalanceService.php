<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Illuminate\Support\Facades\DB;

/**
 * Menyinkronkan kolom accounts.opening_balance (saldo neraca saldo awal yang
 * diinput saat membuat/mengubah COA) menjadi satu jurnal saldo awal
 * (type=opening) per perusahaan. Selisih D/K diserap akun Laba Ditahan.
 */
class OpeningBalanceService
{
    public const DESCRIPTION = 'Saldo Awal (input Chart of Accounts)';

    public function __construct(private readonly JournalService $journalService) {}

    public function sync(?int $userId = null): ?Journal
    {
        return DB::transaction(function () use ($userId) {
            $journal = Journal::where('type', 'opening')
                ->where('description', self::DESCRIPTION)
                ->first();

            $retained = Account::where('is_retained_earnings', true)->first();

            $accounts = Account::where('is_active', true)
                ->where('opening_balance', '!=', 0)
                ->when($retained, fn ($q) => $q->where('id', '!=', $retained->id))
                ->orderBy('code')
                ->get();

            if ($accounts->isEmpty()) {
                if ($journal !== null) {
                    $journal->lines()->delete();
                    $journal->delete();
                }
                $retained?->update(['opening_balance' => 0]);

                return null;
            }

            $retained ??= Account::retainedEarnings();
            $period = Period::orderBy('year')->orderBy('month')->first()
                ?? Period::create(['year' => now()->year, 'month' => now()->month, 'status' => 'open']);

            $lines = [];
            $totalDebit = '0';
            $totalCredit = '0';

            foreach ($accounts as $account) {
                $amount = (string) $account->opening_balance;
                $isDebit = $account->normal_balance === 'D';
                if (bccomp($amount, '0', 2) < 0) {
                    $isDebit = ! $isDebit;
                    $amount = ltrim($amount, '-');
                }

                $lines[] = [
                    'account_id' => $account->id,
                    'description' => 'Saldo awal '.$account->name,
                    'debit' => $isDebit ? $amount : '0',
                    'credit' => $isDebit ? '0' : $amount,
                ];
                $totalDebit = bcadd($totalDebit, $isDebit ? $amount : '0', 2);
                $totalCredit = bcadd($totalCredit, $isDebit ? '0' : $amount, 2);
            }

            // Laba Ditahan menyeimbangkan saldo awal (normal balance K: kredit - debit).
            $difference = bcsub($totalDebit, $totalCredit, 2);
            if (bccomp($difference, '0', 2) !== 0) {
                $plugIsCredit = bccomp($difference, '0', 2) > 0;
                $plug = ltrim($difference, '-');
                $lines[] = [
                    'account_id' => $retained->id,
                    'description' => 'Saldo awal '.$retained->name.' (penyeimbang)',
                    'debit' => $plugIsCredit ? '0' : $plug,
                    'credit' => $plugIsCredit ? $plug : '0',
                ];
                $totalDebit = bcadd($totalDebit, $plugIsCredit ? '0' : $plug, 2);
                $totalCredit = bcadd($totalCredit, $plugIsCredit ? $plug : '0', 2);
            }
            $retained->update(['opening_balance' => $difference]);

            $attributes = [
                'period_id' => $period->id,
                'transaction_date' => sprintf('%04d-%02d-01', $period->year, $period->month),
                'type' => 'opening',
                'status' => 'approved',
                'description' => self::DESCRIPTION,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'approved_by' => $userId,
                'approved_at' => now(),
            ];

            if ($journal === null) {
                $journal = Journal::create($attributes + [
                    'journal_no' => $this->journalService->nextJournalNumber($period->year).'-OB',
                    'created_by' => $userId,
                ]);
            } else {
                $journal->update($attributes);
                $journal->lines()->delete();
            }

            foreach ($lines as $i => $line) {
                JournalLine::create($line + ['journal_id' => $journal->id, 'line_order' => $i + 1]);
            }

            return $journal;
        });
    }
}
