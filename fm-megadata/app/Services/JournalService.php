<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class JournalService
{
    /**
     * Generate nomor jurnal berikutnya: J-YYYY-NNNN per tahun.
     */
    public function nextJournalNumber(int $year): string
    {
        $last = Journal::where('journal_no', 'like', "J-{$year}-%")
            ->orderByDesc('journal_no')
            ->lockForUpdate()
            ->first();

        // journal_no bisa bersuffix tipe (mis. J-2025-0002-ADJ) — ambil segmen angka setelah tahun.
        $seq = 1;
        if ($last && preg_match('/^J-(\d{4})-(\d+)/', $last->journal_no, $m)) {
            $seq = (int) $m[2] + 1;
        }

        return sprintf('J-%d-%04d', $year, $seq);
    }

    /**
     * Validasi + simpan jurnal multi-baris dalam satu transaction.
     *
     * @param  array  $lines  [['account_id' => int, 'debit' => numeric, 'credit' => numeric], ...]
     */
    public function create(array $data, int $userId): Journal
    {
        return \DB::transaction(function () use ($data, $userId) {
            if (! app(PlanLimitService::class)->canCreateJournal()) {
                throw ValidationException::withMessages([
                    'month' => 'Limit jurnal bulan ini sudah tercapai sesuai paket langganan. Upgrade paket untuk melanjutkan.',
                ]);
            }

            $period = Period::where('year', (int) $data['year'])
                ->where('month', (int) $data['month'])
                ->first();

            if (! $period) {
                throw ValidationException::withMessages([
                    'month' => 'Periode belum dibuat. Buat periode dulu di menu Periode Akuntansi.',
                ]);
            }

            if (! in_array($period->status, ['open', 'adjustment'])) {
                throw ValidationException::withMessages([
                    'month' => 'Periode sudah '.$period->status.'. Jurnal tidak bisa diinput.',
                ]);
            }

            $this->validateDateInPeriod($data['transaction_date'], $period);

            $lines = $this->normalizeLines($data['lines'] ?? []);

            $this->validateBalanced($lines);

            $journal = Journal::create([
                'journal_no' => $this->nextJournalNumber($period->year),
                'period_id' => $period->id,
                'transaction_date' => $data['transaction_date'],
                'type' => $data['type'] ?? 'transaction',
                'description' => $data['description'] ?? null,
                'status' => 'draft',
                'total_debit' => collect($lines)->sum('debit'),
                'total_credit' => collect($lines)->sum('credit'),
                'created_by' => $userId,
            ]);

            foreach ($lines as $i => $line) {
                $journal->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'ref' => $line['ref'] ?? null,
                    'line_order' => $i + 1,
                ]);
            }

            return $journal;
        });
    }

    /**
     * Tanggal transaksi harus jatuh di bulan periode jurnal. Laporan berbasis tanggal (buku besar,
     * laba rugi, neraca) dan berbasis periode (dashboard, tutup buku) akan berbeda bila tidak.
     */
    private function validateDateInPeriod(string $date, Period $period): void
    {
        $transactionDate = Carbon::parse($date);

        if ($transactionDate->year !== (int) $period->year || $transactionDate->month !== (int) $period->month) {
            $label = Carbon::create($period->year, $period->month, 1)->locale('id')->translatedFormat('F Y');

            throw ValidationException::withMessages([
                'transaction_date' => "Tanggal transaksi harus berada di periode {$label}.",
            ]);
        }
    }

    /**
     * Update jurnal draft (lines di-replace).
     */
    public function updateDraft(Journal $journal, array $data): Journal
    {
        return \DB::transaction(function () use ($journal, $data) {
            $this->validateDateInPeriod($data['transaction_date'], $journal->period);

            $lines = $this->normalizeLines($data['lines'] ?? []);
            $this->validateBalanced($lines);

            $journal->update([
                'transaction_date' => $data['transaction_date'],
                'type' => $data['type'] ?? $journal->type,
                'description' => $data['description'] ?? null,
                'total_debit' => collect($lines)->sum('debit'),
                'total_credit' => collect($lines)->sum('credit'),
            ]);

            $journal->lines()->delete();
            foreach ($lines as $i => $line) {
                $journal->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'ref' => $line['ref'] ?? null,
                    'line_order' => $i + 1,
                ]);
            }

            return $journal->fresh();
        });
    }

    /**
     * Buat jurnal pembalik (reversal) untuk jurnal approved.
     * Baris dibalik: debit <-> kredit. Tipe = adjustment.
     */
    public function reverse(Journal $journal, int $userId, ?string $reason = null): Journal
    {
        return \DB::transaction(function () use ($journal, $userId, $reason) {
            if ($journal->status !== 'approved') {
                throw ValidationException::withMessages([
                    'reversal' => 'Hanya jurnal approved yang bisa dibalik.',
                ]);
            }

            if ($journal->reversed_journal_id !== null) {
                throw ValidationException::withMessages([
                    'reversal' => 'Jurnal ini adalah reversal, tidak bisa dibalik lagi.',
                ]);
            }

            if (Journal::where('reversed_journal_id', $journal->id)->whereIn('status', ['draft', 'approved'])->exists()) {
                throw ValidationException::withMessages([
                    'reversal' => 'Jurnal ini sudah memiliki reversal yang masih berlaku.',
                ]);
            }

            $period = $journal->period;
            if (! in_array($period->status, ['open', 'adjustment'])) {
                throw ValidationException::withMessages([
                    'reversal' => 'Periode jurnal asli sudah '.$period->status.'. Reversal tidak bisa dibuat.',
                ]);
            }

            $lines = $journal->lines->map(fn ($l) => [
                'account_id' => $l->account_id,
                'debit' => (float) $l->credit,
                'credit' => (float) $l->debit,
            ])->toArray();

            $reversal = Journal::create([
                'journal_no' => $this->nextJournalNumber($period->year),
                'period_id' => $period->id,
                'transaction_date' => $this->reversalDate($period),
                'type' => 'adjustment',
                'status' => 'draft',
                'description' => 'Reversal '.$journal->journal_no.($reason ? ' - '.$reason : ''),
                'total_debit' => $journal->total_credit,
                'total_credit' => $journal->total_debit,
                'created_by' => $userId,
                'reversed_journal_id' => $journal->id,
            ]);

            foreach ($lines as $i => $line) {
                $reversal->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'ref' => $line['ref'] ?? null,
                    'line_order' => $i + 1,
                ]);
            }

            // Jurnal asli TETAP approved dan tetap dihitung. Pengaruhnya baru hilang ketika
            // reversal ini di-approve (keduanya saling meniadakan). Bila reversal ditolak,
            // jurnal asli tidak terpengaruh sama sekali.

            return $reversal;
        });
    }

    /**
     * Tanggal reversal selalu di dalam bulan periode jurnal asli: hari ini bila masih di bulan itu,
     * selain itu tanggal akhir bulan periode. Laporan per tanggal dan per periode jadi konsisten.
     */
    private function reversalDate(Period $period): string
    {
        $start = Carbon::create($period->year, $period->month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        return now()->between($start, $end) ? now()->toDateString() : $end->toDateString();
    }

    /**
     * Bersihkan baris: buang baris kosong, pastikan account valid.
     */
    private function normalizeLines(array $raw): array
    {
        $lines = [];
        foreach ($raw as $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $debit = (float) ($row['debit'] ?: 0);
            $credit = (float) ($row['credit'] ?: 0);

            if ($accountId === 0 && $debit === 0.0 && $credit === 0.0) {
                continue;
            }

            if (! Account::where('id', $accountId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'lines' => 'Akun tidak valid atau tidak aktif.',
                ]);
            }

            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Nominal debit/kredit tidak boleh negatif. Untuk membalik, pindahkan nilainya ke sisi seberang.',
                ]);
            }

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Satu baris hanya boleh debit ATAU kredit, tidak keduanya.',
                ]);
            }

            if ($debit === 0.0 && $credit === 0.0) {
                throw ValidationException::withMessages([
                    'lines' => 'Baris jurnal harus punya nilai debit atau kredit.',
                ]);
            }

            $lines[] = ['account_id' => $accountId, 'debit' => $debit, 'credit' => $credit, 'ref' => trim((string) ($row['ref'] ?? '')) ?: null];
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'Jurnal minimal 2 baris (double entry).',
            ]);
        }

        return $lines;
    }

    private function validateBalanced(array $lines): void
    {
        $debit = collect($lines)->sum('debit');
        $credit = collect($lines)->sum('credit');

        if (abs($debit - $credit) > 0.005) {
            throw ValidationException::withMessages([
                'lines' => sprintf('Jurnal tidak balance: debit Rp %s vs kredit Rp %s.', number_format($debit, 2), number_format($credit, 2)),
            ]);
        }
    }
}
