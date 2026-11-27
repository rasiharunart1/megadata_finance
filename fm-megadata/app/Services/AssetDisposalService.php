<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Asset;
use App\Models\CashFlowCode;
use App\Models\Journal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pelepasan aset (jual / hapus). Membuat satu jurnal draft:
 *   Debit  Kas/Bank (hasil penjualan, bila > 0)
 *   Debit  Akumulasi penyusutan (seluruh jurnal penyusutan approved)
 *   Debit  Rugi pelepasan   | Kredit Laba pelepasan (selisih hasil + akumulasi - biaya perolehan)
 *   Kredit Akun aset (biaya perolehan)
 * Aset ditandai terlepas dan dinonaktifkan sehingga tidak disusutkan lagi.
 */
class AssetDisposalService
{
    public function __construct(private readonly JournalService $journalService) {}

    /**
     * @param  array{disposal_date: string, proceeds: numeric, cash_account_id?: int|null, cash_flow_code_id?: int|null, gain_loss_account_id?: int|null}  $data
     */
    public function dispose(Asset $asset, array $data, int $userId): Journal
    {
        return DB::transaction(function () use ($asset, $data, $userId) {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($asset->isDisposed()) {
                throw ValidationException::withMessages(['asset' => "Aset {$asset->code} sudah dilepas."]);
            }

            $date = Carbon::parse($data['disposal_date']);
            if ($date->lt($asset->acquisition_date)) {
                throw ValidationException::withMessages(['disposal_date' => 'Tanggal pelepasan tidak boleh sebelum tanggal perolehan.']);
            }

            $hasDraftDepreciation = $asset->accumulatedDepreciation(null, ['draft', 'approved'])
                > $asset->accumulatedDepreciation();
            if ($hasDraftDepreciation) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} masih punya jurnal penyusutan draft. Approve atau hapus dulu sebelum dilepas.",
                ]);
            }

            $cost = round((float) $asset->acquisition_cost, 2);
            $accumulated = round($asset->accumulatedDepreciation(), 2);
            $proceeds = round((float) ($data['proceeds'] ?? 0), 2);
            $difference = round($proceeds + $accumulated - $cost, 2);

            if ($proceeds > 0 && empty($data['cash_account_id'])) {
                throw ValidationException::withMessages(['cash_account_id' => 'Pilih akun kas/bank penerima hasil penjualan.']);
            }
            if ($difference != 0 && empty($data['gain_loss_account_id'])) {
                throw ValidationException::withMessages(['gain_loss_account_id' => 'Pilih akun laba/rugi pelepasan aset.']);
            }

            $lines = [];
            if ($proceeds > 0) {
                // Hasil penjualan aset = arus kas Investasi. Kode dari form, atau kode Investasi aktif pertama.
                $codeId = $data['cash_flow_code_id'] ?? CashFlowCode::defaultIdFor('investasi');
                $lines[] = ['account_id' => (int) $data['cash_account_id'], 'debit' => $proceeds, 'credit' => 0, 'cash_flow_code_id' => $codeId];
            }
            if ($accumulated > 0) {
                $lines[] = ['account_id' => $asset->accumulated_depreciation_account_id, 'debit' => $accumulated, 'credit' => 0];
            }
            if ($difference < 0) {
                $lines[] = ['account_id' => (int) $data['gain_loss_account_id'], 'debit' => abs($difference), 'credit' => 0];
            }
            $lines[] = ['account_id' => $asset->asset_account_id, 'debit' => 0, 'credit' => $cost];
            if ($difference > 0) {
                $lines[] = ['account_id' => (int) $data['gain_loss_account_id'], 'debit' => 0, 'credit' => $difference];
            }

            $label = $difference > 0 ? 'laba' : ($difference < 0 ? 'rugi' : 'tanpa laba/rugi');
            $journal = $this->journalService->create([
                'transaction_date' => $date->toDateString(),
                'type' => 'transaction',
                'description' => "Pelepasan aset [{$asset->code}] {$asset->name} ({$label})",
                'year' => $date->year,
                'month' => $date->month,
                'lines' => $lines,
            ], $userId);

            $asset->update([
                'is_active' => false,
                'disposed_at' => $date->toDateString(),
                'disposal_proceeds' => $proceeds,
                'disposal_journal_id' => $journal->id,
            ]);

            return $journal;
        });
    }

    /**
     * Akun yang boleh dipakai untuk laba/rugi pelepasan.
     */
    public static function gainLossAccounts()
    {
        return Account::whereIn('category', ['pendapatan_lain', 'beban_lain'])->where('is_active', true)->orderBy('code')->get();
    }
}
