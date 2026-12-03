<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutup buku (keputusan pemilik Q2, 2026-11-28: TAHUNAN).
 *
 * - Tutup bulan (closePeriod): pemeriksaan integritas lalu periode dikunci (closed). TIDAK ada jurnal penutup,
 *   sehingga Laba Periode Berjalan menumpuk sepanjang tahun seperti template Excel.
 * - Tutup Buku Tahun X (closeYear): satu jurnal penutup bertanggal 31 Desember yang menolkan semua akun
 *   pendapatan & beban tahun itu dan memindahkan labanya ke Laba Ditahan, lalu semua periode tahun itu
 *   ditutup. Karena laporan bersifat kumulatif, saldo akhir tahun X otomatis menjadi saldo awal tahun X+1
 *   (akun neraca terbawa, akun pendapatan/beban mulai dari nol).
 * - Batal tutup buku tahun (reopenYear): jurnal penutup tahunan dihapus dan Desember dibuka lagi.
 * Jurnal penutup bulanan lama (sebelum keputusan Q2) tetap sah; tutup tahunan hanya menutup sisanya.
 */
class ClosingService
{
    public const YEAR_CLOSING_DESCRIPTION = 'Tutup Buku Tahun ';

    public function __construct(private readonly JournalService $journalService) {}

    /**
     * Tutup bulan: periksa data lalu kunci periode. Tidak membuat jurnal penutup (tutup buku tahunan).
     *
     * @param  int  $userId  pengguna yang mengeksekusi
     * @param  int|null  $retainedEarningsAccountId  tidak dipakai lagi (dipertahankan agar pemanggil lama tetap jalan)
     * @return Journal|null selalu null sejak tutup buku tahunan
     */
    public function closePeriod(Period $period, int $userId, ?int $retainedEarningsAccountId = null): ?Journal
    {
        return DB::transaction(function () use ($period) {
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

            $problems = $this->integrityProblems($period);
            if ($problems !== []) {
                throw ValidationException::withMessages([
                    'period' => 'Tutup buku dibatalkan karena pemeriksaan data gagal: '.implode(' ', $problems),
                ]);
            }

            $period->update(['status' => 'closed']);

            return null;
        });
    }

    /** Jurnal penutup tahunan yang berlaku untuk tahun tertentu (null bila tahun belum ditutup). */
    public function yearClosingJournal(int $year): ?Journal
    {
        return Journal::where('type', 'closing')
            ->where('description', self::YEAR_CLOSING_DESCRIPTION.$year)
            ->whereYear('transaction_date', $year)
            ->first();
    }

    /**
     * Tutup Buku Tahun X: jurnal penutup 31 Desember (pendapatan & beban → Laba Ditahan) lalu semua
     * periode tahun itu ditutup.
     *
     * Contoh: laba 2026 = pendapatan 900.000 − beban 1.010.000 = −110.000 → D Pendapatan Jasa 900.000,
     * K Gaji 1.000.000, K Admin Bank 10.000, D Laba Ditahan 110.000.
     *
     * @return Journal|null jurnal penutup, atau null bila tidak ada akun pendapatan/beban bersaldo
     */
    public function closeYear(int $year, int $userId, ?int $retainedEarningsAccountId = null): ?Journal
    {
        return DB::transaction(function () use ($year, $userId, $retainedEarningsAccountId) {
            $periods = Period::where('year', $year)->orderBy('month')->lockForUpdate()->get();
            if ($periods->isEmpty()) {
                throw ValidationException::withMessages(['year' => "Belum ada periode tahun {$year}."]);
            }
            if ($this->yearClosingJournal($year) !== null) {
                throw ValidationException::withMessages(['year' => "Tahun {$year} sudah ditutup."]);
            }
            if ($periods->every(fn (Period $p) => $p->status === 'archived')) {
                throw ValidationException::withMessages(['year' => "Periode tahun {$year} sudah diarsipkan."]);
            }

            $blocking = Journal::whereIn('period_id', $periods->pluck('id'))->whereIn('status', ['draft', 'rejected'])->count();
            if ($blocking > 0) {
                throw ValidationException::withMessages([
                    'year' => "Masih ada {$blocking} jurnal draft/rejected di tahun {$year}. Selesaikan dulu sebelum tutup buku.",
                ]);
            }

            $problems = [];
            foreach ($periods->where('status', '!=', 'archived') as $period) {
                foreach ($this->integrityProblems($period) as $problem) {
                    $problems[] = $period->label().': '.$problem;
                }
            }
            if ($problems !== []) {
                throw ValidationException::withMessages([
                    'year' => 'Tutup buku tahun dibatalkan karena pemeriksaan data gagal: '.implode(' ', array_unique($problems)),
                ]);
            }

            $retained = $this->resolveRetainedEarningsAccount($retainedEarningsAccountId);
            $yearEnd = Carbon::create($year, 12, 31)->toDateString();
            $december = $periods->firstWhere('month', 12)
                ?? Period::create(['year' => $year, 'month' => 12, 'status' => 'open']);

            // Saldo neto akun pendapatan/beban selama tahun ini (termasuk jurnal penutup bulanan lama, sehingga
            // hanya sisa yang belum ditutup yang dipindah).
            $nominal = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.status', 'approved')
                ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES)
                ->where('journals.transaction_date', '>=', sprintf('%04d-01-01', $year))
                ->where('journals.transaction_date', '<', sprintf('%04d-01-01', $year + 1))
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $december))
                ->groupBy('journal_lines.account_id', 'accounts.code')
                ->orderBy('accounts.code')
                ->selectRaw('journal_lines.account_id, accounts.code, COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
                ->get();

            $lines = [];
            $profit = '0.00'; // kredit − debit seluruh akun nominal = laba bersih
            foreach ($nominal as $row) {
                $net = bcsub(bcadd((string) $row->debit, '0', 2), bcadd((string) $row->credit, '0', 2), 2); // debit − kredit
                if (bccomp($net, '0', 2) === 0) {
                    continue;
                }
                $profit = bcsub($profit, $net, 2);
                $isDebitBalance = bccomp($net, '0', 2) > 0;
                $lines[] = [
                    'account_id' => (int) $row->account_id,
                    'debit' => $isDebitBalance ? '0.00' : ltrim($net, '-'),
                    'credit' => $isDebitBalance ? $net : '0.00',
                    'description' => 'Penutupan saldo '.$row->code,
                ];
            }

            $journal = null;
            if ($lines !== []) {
                if (bccomp($profit, '0', 2) !== 0) {
                    $lines[] = [
                        'account_id' => $retained->id,
                        'debit' => bccomp($profit, '0', 2) < 0 ? ltrim($profit, '-') : '0.00',
                        'credit' => bccomp($profit, '0', 2) > 0 ? $profit : '0.00',
                        'description' => 'Laba/rugi tahun '.$year.' ke '.$retained->name,
                    ];
                }

                $total = '0.00';
                foreach ($lines as $line) {
                    $total = bcadd($total, $line['debit'], 2);
                }

                $journal = Journal::create([
                    'journal_no' => $this->journalService->nextJournalNumber('JU', $yearEnd),
                    'period_id' => $december->id,
                    'transaction_date' => $yearEnd,
                    'type' => 'closing',
                    'voucher_type' => 'JU',
                    'status' => 'approved',
                    'description' => self::YEAR_CLOSING_DESCRIPTION.$year,
                    'total_debit' => $total,
                    'total_credit' => $total,
                    'created_by' => $userId,
                    'approved_by' => $userId,
                    'approved_at' => now(),
                ]);
                foreach ($lines as $i => $line) {
                    $journal->lines()->create($line + ['line_order' => $i + 1]);
                }
            }

            Period::where('year', $year)->where('status', '!=', 'archived')->update(['status' => 'closed']);

            return $journal;
        });
    }

    /**
     * Batalkan tutup buku tahun X: hapus jurnal penutup tahunan dan buka kembali Desember.
     * Ditolak bila periode tahun berikutnya sudah ada yang ditutup (saldo awalnya bergantung pada tahun ini).
     */
    public function reopenYear(int $year): Journal
    {
        return DB::transaction(function () use ($year) {
            $journal = $this->yearClosingJournal($year);
            if ($journal === null) {
                throw ValidationException::withMessages(['year' => "Tahun {$year} belum ditutup dengan tutup buku tahunan."]);
            }
            if (Period::where('year', '>', $year)->whereIn('status', ['closed', 'archived'])->exists()) {
                throw ValidationException::withMessages(['year' => 'Periode tahun berikutnya sudah ditutup. Buka kembali tahun yang lebih baru dulu.']);
            }

            $snapshot = $journal->lines()->with('account:id,code,name')->get()
                ->map(fn ($l) => ['akun' => $l->account?->code.' '.$l->account?->name, 'debit' => (string) $l->debit, 'kredit' => (string) $l->credit])->all();
            $journal->lines()->delete();
            $journal->delete();
            Period::where('year', $year)->where('month', 12)->update(['status' => 'open']);

            $journal->setAttribute('deleted_lines', $snapshot);

            return $journal;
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
        $difference = Money::sub(Money::normalize((string) $totals->debit), Money::normalize((string) $totals->credit));
        if (! Money::isZero($difference)) {
            $problems[] = 'Neraca saldo tidak seimbang (selisih '.Money::format($difference).').';
        }

        // 2. Total jurnal periode ini harus sama dengan jumlah barisnya dan seimbang.
        $mismatched = Journal::where('period_id', $period->id)
            ->where('status', 'approved')
            ->withSum('lines as lines_debit', 'debit')
            ->withSum('lines as lines_credit', 'credit')
            ->get()
            ->filter(fn (Journal $j) => Money::cmp((string) ($j->lines_debit ?? '0'), (string) ($j->lines_credit ?? '0')) !== 0
                || Money::cmp((string) ($j->lines_debit ?? '0'), (string) $j->total_debit) !== 0)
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
