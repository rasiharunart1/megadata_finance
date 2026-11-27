<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\VoucherSequence;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Nomor voucher PREFIX-YYYY-MM-NNN (contoh BKM-2026-08-014, INV-2026-08-009).
 *
 * Penghitung disimpan per (perusahaan, awalan, periode reset) di voucher_sequences dan barisnya
 * dikunci dengan lockForUpdate, sehingga permintaan bersamaan mendapat nomor berbeda dan berurutan.
 * Default reset tahunan: bulan hanya bagian teks nomor (INV-2026-08-009 lalu INV-2026-09-010).
 * Lebar angka minimal 3 digit dan bertambah sendiri setelah 999.
 *
 * Wajib dipanggil di dalam DB::transaction milik pemanggil agar kunci bertahan sampai jurnal tersimpan.
 */
class VoucherNumberGenerator
{
    public const PREFIXES = ['JU', 'BKM', 'BKK', 'AJP', 'INV'];

    public function next(string $prefix, CarbonInterface|string $date): string
    {
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $periodKey = $this->periodKey($date);

        $sequence = $this->lockedSequence($prefix, $periodKey, $date);
        $number = $sequence->last_number;

        do {
            $number++;
            $candidate = $this->format($prefix, $date, $number);
        } while (Journal::where('journal_no', $candidate)->exists());

        $sequence->update(['last_number' => $number]);

        return $candidate;
    }

    public function format(string $prefix, CarbonInterface $date, int $number): string
    {
        return sprintf('%s-%04d-%02d-%03d', $prefix, $date->year, $date->month, $number);
    }

    private function periodKey(CarbonInterface $date): string
    {
        return config('finance.voucher_reset') === 'monthly' ? $date->format('Y-m') : $date->format('Y');
    }

    private function lockedSequence(string $prefix, string $periodKey, CarbonInterface $date): VoucherSequence
    {
        $find = fn () => VoucherSequence::where('prefix', $prefix)->where('period_key', $periodKey)->lockForUpdate()->first();

        $sequence = $find();
        if ($sequence !== null) {
            return $sequence;
        }

        // Baris pertama untuk periode ini. Dua proses bisa sama-sama sampai di sini; yang kalah
        // kena unique constraint (savepoint dibatalkan) lalu memakai baris milik pemenang.
        try {
            DB::transaction(fn () => VoucherSequence::create([
                'prefix' => $prefix,
                'period_key' => $periodKey,
                'last_number' => $this->highestExisting($prefix, $periodKey),
            ]));
        } catch (UniqueConstraintViolationException) {
            // dibuat proses lain
        }

        return $find();
    }

    /**
     * Angka terbesar yang sudah terpakai untuk awalan & periode ini (bila tabel penghitung baru
     * dibuat atau dikosongkan), agar nomor tidak pernah dipakai ulang.
     */
    private function highestExisting(string $prefix, string $periodKey): int
    {
        // "BKM-2026-%" (tahunan) atau "BKM-2026-08-%" (bulanan).
        return Journal::where('journal_no', 'like', "{$prefix}-{$periodKey}-%")->pluck('journal_no')
            ->map(fn (string $no) => preg_match('/^[A-Z]+-\d{4}-\d{2}-(\d+)/', $no, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;
    }
}
