<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutup buku: buat jurnal penutup (type=closing) yang memindahkan
 * saldo semua akun nominal (pendapatan & beban) ke akun ekuitas laba ditahan,
 * lalu set periode menjadi closed.
 */
class ClosingService
{
    public function __construct(private readonly JournalService $journalService)
    {
    }

    /**
     * @param  int  $userId  user super admin yang mengeksekusi
     * @param  int|null  $retainedEarningsAccountId  akun ekuitas tujuan (default: akun ekuitas laba ditahan / akun ekuitas pertama)
     * @return Journal|null Jurnal penutup, atau null bila periode ditutup tanpa jurnal penutup (tidak ada akun nominal bersaldo)
     */
    public function closePeriod(Period $period, int $userId, ?int $retainedEarningsAccountId = null): ?Journal
    {
        return DB::transaction(function () use ($period, $userId, $retainedEarningsAccountId) {
            if ($period->status === 'closed' || $period->status === 'archived') {
                throw ValidationException::withMessages([
                    'period' => 'Periode sudah ' . $period->status . '.',
                ]);
            }

            $blocking = Journal::where('period_id', $period->id)
                ->whereIn('status', ['draft', 'rejected'])
                ->count();
            if ($blocking > 0) {
                throw ValidationException::withMessages([
                    'period' => "Masih ada {$blocking} jurnal draft/rejected. Selesaikan dulu sebelum tutup buku.",
                ]);
            }

            // Sudah pernah ditutup?
            $existingClosing = Journal::where('period_id', $period->id)
                ->where('type', 'closing')
                ->where('status', 'approved')
                ->exists();
            if ($existingClosing) {
                throw ValidationException::withMessages([
                    'period' => 'Periode ini sudah memiliki jurnal penutup.',
                ]);
            }

            $retainedAccount = $this->resolveRetainedEarningsAccount($retainedEarningsAccountId);

            // Saldo akun nominal s.d. akhir periode ini (approved)
            $until = sprintf('%04d-%02d-01', $period->year, $period->month);
            $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');

            $nominalAccounts = Account::where('is_active', true)
                ->whereIn('category', ['pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso'])
                ->withSum(['journalLines as total_debit' => fn ($q) => $q
                    ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                    ->where('journals.status', 'approved')
                    ->where('journals.transaction_date', '<', $nextMonth)
                    ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
                    'debit')
                ->withSum(['journalLines as total_credit' => fn ($q) => $q
                    ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                    ->where('journals.status', 'approved')
                    ->where('journals.transaction_date', '<', $nextMonth)
                    ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
                    'credit')
                ->orderBy('code')
                ->get();

            $lines = [];
            foreach ($nominalAccounts as $account) {
                $net = (float) $account->total_debit - (float) $account->total_credit;
                if (abs($net) <= 0.005) {
                    continue;
                }

                // Akun pendapatan (saldo kredit) -> debit untuk menutup
                // Akun beban (saldo debit) -> kredit untuk menutup
                $lines[] = [
                    'account_id' => $account->id,
                    'debit' => $net < 0 ? abs($net) : 0,   // tutup pendapatan (saldo kredit)
                    'credit' => $net > 0 ? $net : 0,       // tutup beban (saldo debit)
                ];
            }

            $netProfit = $nominalAccounts->sum(fn ($a) => (float) $a->total_credit - (float) $a->total_debit);

            if (abs($netProfit) > 0.005) {
                // Laba (netProfit > 0) -> kredit ekuitas; rugi -> debit ekuitas
                $lines[] = [
                    'account_id' => $retainedAccount->id,
                    'debit' => $netProfit < 0 ? abs($netProfit) : 0,
                    'credit' => $netProfit > 0 ? $netProfit : 0,
                ];
            }

            if (count($lines) < 2) {
                // Tidak ada akun nominal bersaldo: tutup periode tanpa jurnal penutup.
                // (Tanpa throw — throw di dalam transaction akan me-rollback update status.)
                $period->update(['status' => 'closed']);

                return null;
            }

            $journal = $this->journalService->create([
                'transaction_date' => \Carbon\Carbon::parse($until)->endOfMonth()->toDateString(), // tanggal terakhir periode
                'type' => 'closing',
                'description' => 'Jurnal penutup periode ' . sprintf('%04d-%02d', $period->year, $period->month),
                'year' => $period->year,
                'month' => $period->month,
                'lines' => $lines,
            ], $userId);

            // Jurnal penutup langsung approved (dieksekusi super admin)
            $journal->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            $period->update(['status' => 'closed']);

            return $journal->fresh();
        });
    }

    private function resolveRetainedEarningsAccount(?int $accountId): Account
    {
        if ($accountId) {
            $account = Account::find($accountId);
            if ($account && $account->category === 'ekuitas') {
                return $account;
            }
        }

        // Cari akun laba ditahan berdasar nama, fallback akun ekuitas pertama
        $account = Account::where('category', 'ekuitas')
            ->where(fn ($q) => $q->where('name', 'like', '%laba ditahan%')->orWhere('name', 'like', '%laba tahun%'))
            ->first();

        if ($account === null) {
            $account = Account::where('category', 'ekuitas')->where('is_active', true)->orderBy('code')->first();
        }

        if ($account === null) {
            throw ValidationException::withMessages([
                'period' => 'Belum ada akun ekuitas. Buat akun ekuitas (misalnya Laba Ditahan) di Chart of Accounts sebelum tutup buku.',
            ]);
        }

        return $account;
    }
}
