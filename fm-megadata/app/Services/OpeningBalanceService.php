<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyinkronkan kolom accounts.opening_balance (saldo neraca saldo awal yang
 * diinput saat membuat/mengubah COA) menjadi satu jurnal saldo awal
 * (type=opening) per perusahaan. Selisih D/K diserap akun Laba Ditahan.
 *
 * FIN-005: bila isi jurnal saldo awal akan berubah, ditolak jika sudah ada periode closed/archived
 * (atau periode jurnal saldo awal tidak lagi open/adjustment). Perubahan yang diizinkan dicatat
 * sebelum/sesudah di log jurnal. Pemanggil harus membungkus perubahan akun + sync() dalam satu
 * DB::transaction agar penolakan membatalkan perubahan saldo awal akun juga.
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
                    $this->guardChangeAllowed($journal);
                    $this->logChange($journal, $this->snapshotExisting($journal), [], $userId, 'Menghapus jurnal saldo awal (semua saldo awal akun nol)');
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

            $names = $accounts->push($retained)->keyBy('id');
            $newSnapshot = collect($lines)
                ->map(fn ($l) => $this->snapshotLine($names[$l['account_id']], $l['debit'], $l['credit']))
                ->sortBy('akun')->values()->all();

            $oldSnapshot = [];
            if ($journal !== null) {
                $oldSnapshot = $this->snapshotExisting($journal);
                if ($oldSnapshot === $newSnapshot) {
                    return $journal; // isi tidak berubah (mis. hanya ganti nama akun): jangan sentuh jurnal
                }
            }

            $this->guardChangeAllowed($journal);

            $attributes = [
                'period_id' => $period->id,
                'transaction_date' => sprintf('%04d-%02d-01', $period->year, $period->month),
                'type' => 'opening',
                'voucher_type' => 'JU',
                'status' => 'approved',
                'description' => self::DESCRIPTION,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'approved_by' => $userId,
                'approved_at' => now(),
            ];

            if ($journal === null) {
                $journal = Journal::create($attributes + [
                    'journal_no' => $this->journalService->nextJournalNumber('JU', $attributes['transaction_date']),
                    'created_by' => $userId,
                ]);
            } else {
                $journal->update($attributes);
                $journal->lines()->delete();
                $this->logChange($journal, $oldSnapshot, $newSnapshot, $userId, 'Mengubah jurnal saldo awal');
            }

            foreach ($lines as $i => $line) {
                JournalLine::create($line + ['journal_id' => $journal->id, 'line_order' => $i + 1]);
            }

            return $journal;
        });
    }

    /**
     * Ringkasan saldo awal untuk halaman Saldo Awal: total sisi debit dan kredit dari input akun
     * (tanpa akun Laba Ditahan), serta selisih yang diserap Laba Ditahan saat sync().
     * Saldo negatif pindah sisi: Kas -500.000 (normal D) dihitung sebagai kredit 500.000.
     *
     * Contoh: Kas 1.000.000 (D) dan Modal Awal 600.000 (K) → debit 1.000.000, kredit 600.000,
     * selisih 400.000 dicatat sebagai saldo awal Laba Ditahan (kredit).
     *
     * @return array{debit: string, credit: string, difference: string, balanced: bool}
     */
    public function summary(): array
    {
        $debit = '0.00';
        $credit = '0.00';

        $accounts = Account::where('is_active', true)
            ->where('is_retained_earnings', false)
            ->where('opening_balance', '!=', 0)
            ->get(['normal_balance', 'opening_balance']);

        foreach ($accounts as $account) {
            $amount = (string) $account->opening_balance;
            $isDebit = $account->normal_balance === 'D';
            if (bccomp($amount, '0', 2) < 0) {
                $isDebit = ! $isDebit;
                $amount = ltrim($amount, '-');
            }

            if ($isDebit) {
                $debit = bcadd($debit, $amount, 2);
            } else {
                $credit = bcadd($credit, $amount, 2);
            }
        }

        $difference = bcsub($debit, $credit, 2);

        return [
            'debit' => $debit,
            'credit' => $credit,
            'difference' => $difference,
            'balanced' => bccomp($difference, '0', 2) === 0,
        ];
    }

    /** Apakah saldo awal masih boleh diubah (belum ada periode ditutup)? */
    public function isEditable(): bool
    {
        $journal = Journal::where('type', 'opening')->where('description', self::DESCRIPTION)->first();

        return ! Period::whereIn('status', ['closed', 'archived'])->exists()
            && ($journal === null || in_array($journal->period?->status, ['open', 'adjustment'], true));
    }

    /**
     * Tolak perubahan saldo awal bila sudah ada periode ditutup (Q2: saldo awal tidak ditulis ulang
     * setelah buku ditutup; koreksi lewat jurnal penyesuaian atau buka kembali periode).
     */
    private function guardChangeAllowed(?Journal $journal): void
    {
        $locked = Period::whereIn('status', ['closed', 'archived'])->exists()
            || ($journal !== null && ! in_array($journal->period?->status, ['open', 'adjustment'], true));

        if ($locked) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Saldo awal tidak bisa diubah karena sudah ada periode yang ditutup. Buka kembali periode terkait atau buat jurnal penyesuaian.',
            ]);
        }
    }

    /**
     * @return array{akun: string, debit: string, kredit: string}
     */
    private function snapshotLine(Account $account, string|float $debit, string|float $credit): array
    {
        return [
            'akun' => trim($account->code.' '.$account->name),
            'debit' => bcadd((string) $debit, '0', 2),
            'kredit' => bcadd((string) $credit, '0', 2),
        ];
    }

    /**
     * @return list<array{akun: string, debit: string, kredit: string}>
     */
    private function snapshotExisting(Journal $journal): array
    {
        return $journal->lines()->with('account:id,code,name')->get()
            ->map(fn ($l) => $this->snapshotLine($l->account, (string) $l->debit, (string) $l->credit))
            ->sortBy('akun')->values()->all();
    }

    private function logChange(Journal $journal, array $before, array $after, ?int $userId, string $message): void
    {
        activity('jurnal')
            ->performedOn($journal)
            ->causedBy($userId ? User::find($userId) : null)
            ->withProperties(['journal_no' => $journal->journal_no, 'sebelum' => $before, 'sesudah' => $after])
            ->log($message);
    }
}
