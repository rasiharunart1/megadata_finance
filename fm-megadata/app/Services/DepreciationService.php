<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Journal;
use App\Models\Period;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jurnal penyusutan bulanan per aset:
 *   Debit: akun beban penyusutan aset tsb
 *   Kredit: akun akumulasi penyusutan aset tsb
 * Deskripsi jurnal memuat [KODE-ASET] agar bisa dicek duplikasi per aset per bulan.
 */
class DepreciationService
{
    public function __construct(private readonly JournalService $journalService) {}

    /**
     * Buat jurnal penyusutan untuk satu aset pada periode tertentu.
     *
     * @param  int  $userId  pembuat jurnal
     */
    public function createMonthlyJournal(Asset $asset, Period $period, int $userId): Journal
    {
        return DB::transaction(function () use ($asset, $period, $userId) {
            if ($asset->isDisposed()) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} sudah dilepas.",
                ]);
            }

            if (! $asset->is_active) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} tidak aktif.",
                ]);
            }

            if (! in_array($period->status, ['open', 'adjustment'])) {
                throw ValidationException::withMessages([
                    'period' => 'Periode sudah '.$period->status.'. Jurnal tidak bisa dibuat.',
                ]);
            }

            $monthly = $asset->nextMonthlyDepreciationAmount();
            if (Money::cmp($monthly, '0') <= 0) {
                throw ValidationException::withMessages([
                    'asset' => "Penyusutan bulanan aset {$asset->code} nol. Periksa cost/salvage/umur.",
                ]);
            }

            $transactionDate = sprintf('%04d-%02d-01', $period->year, $period->month);
            $lastDay = Carbon::parse($transactionDate)->endOfMonth()->toDateString();

            // Penyusutan belum boleh dimulai sebelum tanggal mulai penyusutan
            if ($asset->depreciation_start_date !== null && $lastDay < $asset->depreciation_start_date->toDateString()) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} baru mulai disusutkan {$asset->depreciation_start_date->toDateString()}.",
                ]);
            }

            // Cek aset sudah disusutkan penuh (draft ikut dihitung agar tidak berlebih)
            $accumulated = $asset->accumulatedDepreciationAmount(null, ['draft', 'approved']);
            $remaining = Money::sub(Money::sub($asset->acquisition_cost, $asset->salvage_value), $accumulated);
            if (Money::cmp($remaining, '0') <= 0) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} sudah disusutkan penuh (akumulasi {$accumulated}).",
                ]);
            }

            // FIN-023: bulan terakhir umur ekonomis menyerap seluruh sisa (termasuk sisa pembulatan,
            // mis. 10.000.000 / 3 = 3.333.333,33 x 2 + 3.333.333,34), sehingga tidak ada bulan ke-(umur+1).
            $isLastMonth = $asset->depreciatedMonths() + 1 >= max(1, (int) $asset->useful_life_months);
            $amount = $isLastMonth ? $remaining : Money::min($monthly, $remaining);

            // Duplikasi: jurnal penyusutan aset ini pada periode ini sudah ada?
            $exists = Journal::where('period_id', $period->id)
                ->where('type', 'depreciation')
                ->where('asset_id', $asset->id)
                ->whereIn('status', ['draft', 'approved'])
                ->exists();
            if ($exists) {
                throw ValidationException::withMessages([
                    'asset' => "Penyusutan aset {$asset->code} untuk periode ini sudah ada.",
                ]);
            }

            $journal = $this->journalService->create([
                'transaction_date' => $lastDay,
                'type' => 'depreciation',
                'asset_id' => $asset->id,
                'description' => "Penyusutan aset [{$asset->code}] {$asset->name} periode ".sprintf('%04d-%02d', $period->year, $period->month),
                'year' => $period->year,
                'month' => $period->month,
                'lines' => [
                    ['account_id' => $asset->expense_account_id, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $asset->accumulated_depreciation_account_id, 'debit' => 0, 'credit' => $amount],
                ],
            ], $userId);

            return $journal;
        });
    }

    /**
     * Buat jurnal penyusutan untuk semua aset aktif pada periode (satu jurnal per aset).
     *
     * @return array{created: Journal[], skipped: string[]}
     */
    public function createMonthlyJournals(Period $period, int $userId): array
    {
        $created = [];
        $skipped = [];

        $assets = Asset::where('is_active', true)->orderBy('code')->get();
        foreach ($assets as $asset) {
            try {
                $created[] = $this->createMonthlyJournal($asset, $period, $userId);
            } catch (ValidationException $e) {
                $skipped[] = $asset->code.': '.collect($e->errors())->flatten()->first();
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
