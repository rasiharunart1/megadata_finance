<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutup buku: buat jurnal penutup (type=closing) yang memindahkan
 * saldo semua akun nominal (pendapatan & beban) ke akun ekuitas laba ditahan,
 * lalu set periode menjadi closed.
 */
class ClosingService
{
    public function __construct(private readonly JournalService $journalService) {}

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
                    'period' => 'Periode sudah '.$period->status.'.',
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

            $problems = $this->integrityProblems($period);
            if ($problems !== []) {
                throw ValidationException::withMessages([
                    'period' => 'Tutup buku dibatalkan karena pemeriksaan data gagal: '.implode(' ', $problems),
                ]);
            }

            $retainedAccount = $this->resolveRetainedEarningsAccount($retainedEarningsAccountId);

            // Saldo akun nominal s.d. akhir periode ini (approved)
            $until = sprintf('%04d-%02d-01', $period->year, $period->month);
            $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');

            $nominalAccounts = Account::where('is_active', true)
                ->whereIn('category', Account::NOMINAL_CATEGORIES)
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
                'transaction_date' => Carbon::parse($until)->endOfMonth()->toDateString(), // tanggal terakhir periode
                'type' => 'closing',
                'description' => 'Jurnal penutup periode '.sprintf('%04d-%02d', $period->year, $period->month),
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

    /**
     * Pemeriksaan sebelum tutup buku. Periode yang ditutup menjadi dasar laporan resmi, jadi data yang
     * membuat laporan saling tidak cocok harus dibereskan dulu.
     *
     * @return list<string> daftar masalah (kosong = lolos)
     */
    public function integrityProblems(Period $period): array
    {
        $problems = [];
        $nextMonth = Carbon::create($period->year, $period->month, 1)->addMonth()->format('Y-m-d');

        // 1. Neraca saldo s.d. akhir periode harus seimbang.
        $totals = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->first();
        $difference = (float) $totals->debit - (float) $totals->credit;
        if (abs($difference) > 0.005) {
            $problems[] = 'Neraca saldo tidak seimbang (selisih '.number_format($difference, 2, ',', '.').').';
        }

        // 2. Total jurnal periode ini harus sama dengan jumlah barisnya dan seimbang.
        $mismatched = Journal::where('period_id', $period->id)
            ->where('status', 'approved')
            ->withSum('lines as lines_debit', 'debit')
            ->withSum('lines as lines_credit', 'credit')
            ->get()
            ->filter(fn (Journal $j) => abs((float) $j->lines_debit - (float) $j->lines_credit) > 0.005
                || abs((float) $j->lines_debit - (float) $j->total_debit) > 0.005)
            ->pluck('journal_no');
        if ($mismatched->isNotEmpty()) {
            $problems[] = 'Jurnal tidak seimbang atau totalnya tidak cocok dengan barisnya: '.$mismatched->implode(', ').'.';
        }

        // 3. Tanggal jurnal harus di dalam periodenya.
        $outside = Journal::where('period_id', $period->id)
            ->where('status', 'approved')
            ->where(fn ($q) => $q
                ->where('transaction_date', '<', sprintf('%04d-%02d-01', $period->year, $period->month))
                ->orWhere('transaction_date', '>=', $nextMonth))
            ->pluck('journal_no');
        if ($outside->isNotEmpty()) {
            $problems[] = 'Tanggal jurnal di luar periode: '.$outside->implode(', ').'.';
        }

        // 4. Akun nonaktif tidak boleh bersaldo (laporan hanya memuat akun aktif).
        $inactive = Account::where('is_active', false)->get()
            ->reject(fn (Account $a) => $a->canBeDeactivated())
            ->map(fn (Account $a) => $a->code.' '.$a->name);
        if ($inactive->isNotEmpty()) {
            $problems[] = 'Akun nonaktif masih bersaldo: '.$inactive->implode(', ').'. Aktifkan lagi lalu nolkan saldonya.';
        }

        return $problems;
    }

    private function resolveRetainedEarningsAccount(?int $accountId): Account
    {
        if ($accountId) {
            $account = Account::find($accountId);
            if ($account && $account->category === 'ekuitas') {
                return $account;
            }
        }

        $account = Account::retainedEarnings();

        return $account;
    }
}
