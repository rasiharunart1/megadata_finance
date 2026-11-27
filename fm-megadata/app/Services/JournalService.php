<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class JournalService
{
    /**
     * Generate nomor jurnal berikutnya: J-YYYY-NNNN per tahun per perusahaan (FIN-006).
     *
     * Urutan dihitung NUMERIK, bukan urut teks: J-2026-9999 < J-2026-10000. Nomor bersuffix
     * (mis. J-2026-0001-OB) tetap dihitung agar tidak ada angka yang dipakai ulang. Di PostgreSQL,
     * kunci advisory per (perusahaan, tahun) menyerialkan pembuat nomor, termasuk jurnal pertama tahun
     * itu yang belum punya baris untuk dikunci. Wajib dipanggil di dalam DB::transaction.
     */
    public function nextJournalNumber(int $year): string
    {
        $this->lockNumbering($year);

        // Nomor polos "J-YYYY-N": panjang lalu teks = urut numerik (digit minimal 4, tanpa nol di depan tambahan).
        $plain = Journal::where('journal_no', 'like', "J-{$year}-%")
            ->where('journal_no', 'not like', "J-{$year}-%-%")
            ->orderByRaw('LENGTH(journal_no) DESC')
            ->orderByDesc('journal_no')
            ->value('journal_no');

        $seq = 0;
        $candidates = Journal::where('journal_no', 'like', "J-{$year}-%-%")->pluck('journal_no')->push($plain);
        foreach ($candidates as $number) {
            if ($number !== null && preg_match('/^J-\d{4}-(\d+)/', $number, $m)) {
                $seq = max($seq, (int) $m[1]);
            }
        }

        return sprintf('J-%d-%04d', $year, $seq + 1);
    }

    private function lockNumbering(int $year): void
    {
        if (\DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        \DB::select('select pg_advisory_xact_lock(?)', [crc32('journal-no:'.(TenantContext::id() ?? 0).':'.$year)]);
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
                'asset_id' => $data['asset_id'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => 'draft',
                'total_debit' => $this->sumSide($lines, 'debit'),
                'total_credit' => $this->sumSide($lines, 'credit'),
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
                'total_debit' => $this->sumSide($lines, 'debit'),
                'total_credit' => $this->sumSide($lines, 'credit'),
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
     * Bersihkan baris: buang baris kosong, pastikan account valid. Nominal diproses sebagai string desimal
     * (BCMath), bukan float, dan maksimal 2 angka di belakang koma sesuai kolom DECIMAL(18,2) (FIN-003).
     *
     * @return list<array{account_id: int, debit: string, credit: string, ref: ?string}>
     */
    private function normalizeLines(array $raw): array
    {
        $lines = [];
        foreach ($raw as $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $debit = $this->toMoneyString($row['debit'] ?? null);
            $credit = $this->toMoneyString($row['credit'] ?? null);

            if ($accountId === 0 && bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
                continue;
            }

            if (! Account::where('id', $accountId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'lines' => 'Akun tidak valid atau tidak aktif.',
                ]);
            }

            if (bccomp($debit, '0', 2) < 0 || bccomp($credit, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Nominal debit/kredit tidak boleh negatif. Untuk membalik, pindahkan nilainya ke sisi seberang.',
                ]);
            }

            if (bccomp($debit, '0', 2) > 0 && bccomp($credit, '0', 2) > 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Satu baris hanya boleh debit ATAU kredit, tidak keduanya.',
                ]);
            }

            if (bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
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

    /**
     * Ubah input nominal menjadi string desimal 2 angka. Lebih dari 2 angka di belakang koma ditolak
     * (tidak dibulatkan diam-diam). Float dari kode internal dinormalkan dulu agar noise biner
     * (mis. 0.30000000000000004) tidak dianggap angka ke-3.
     */
    private function toMoneyString(mixed $value): string
    {
        if ($value === null || $value === '' || $value === false) {
            return '0.00';
        }

        $string = is_string($value) ? trim($value) : (string) $value;

        if (! preg_match('/^-?\d+(\.\d+)?$/', $string)) {
            if (! is_numeric($value)) {
                throw ValidationException::withMessages(['lines' => 'Nominal debit/kredit harus berupa angka.']);
            }
            $string = rtrim(rtrim(sprintf('%.8F', (float) $value), '0'), '.');
        } elseif (is_float($value)) {
            $string = rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');
        }

        if (str_contains($string, '.') && strlen(explode('.', $string)[1]) > 2) {
            throw ValidationException::withMessages([
                'lines' => 'Nominal maksimal 2 angka di belakang koma (contoh 1500000.50).',
            ]);
        }

        return bcadd($string, '0', 2);
    }

    private function validateBalanced(array $lines): void
    {
        $debit = $credit = '0.00';
        foreach ($lines as $line) {
            $debit = bcadd($debit, $line['debit'], 2);
            $credit = bcadd($credit, $line['credit'], 2);
        }

        if (bccomp($debit, $credit, 2) !== 0) {
            throw ValidationException::withMessages([
                'lines' => sprintf('Jurnal tidak balance: debit Rp %s vs kredit Rp %s.', number_format((float) $debit, 2), number_format((float) $credit, 2)),
            ]);
        }
    }

    /**
     * @param  list<array{debit: string, credit: string}>  $lines
     */
    private function sumSide(array $lines, string $side): string
    {
        $total = '0.00';
        foreach ($lines as $line) {
            $total = bcadd($total, $line[$side], 2);
        }

        return $total;
    }
}
