<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Asset;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Support\Money;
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

            $hasDraftDepreciation = Money::cmp($asset->accumulatedDepreciationAmount(null, ['draft', 'approved']), $asset->accumulatedDepreciationAmount()) > 0;
            if ($hasDraftDepreciation) {
                throw ValidationException::withMessages([
                    'asset' => "Aset {$asset->code} masih punya jurnal penyusutan draft. Approve atau hapus dulu sebelum dilepas.",
                ]);
            }

            // FIN-007: nominal pelepasan dihitung tepat (BCMath).
            $cost = Money::normalize((string) $asset->acquisition_cost);
            $accumulated = $asset->accumulatedDepreciationAmount();
            $proceeds = Money::normalize($data['proceeds'] ?? 0);
            $difference = Money::sub(Money::add($proceeds, $accumulated), $cost);

            if (Money::cmp($proceeds, '0') > 0 && empty($data['cash_account_id'])) {
                throw ValidationException::withMessages(['cash_account_id' => 'Pilih akun kas/bank penerima hasil penjualan.']);
            }
            if (! Money::isZero($difference) && empty($data['gain_loss_account_id'])) {
                throw ValidationException::withMessages(['gain_loss_account_id' => 'Pilih akun laba/rugi pelepasan aset.']);
            }

            $lines = [];
            if (Money::cmp($proceeds, '0') > 0) {
                // Hasil penjualan aset = arus kas Investasi. Kode dari form, atau kode Investasi aktif pertama.
                $codeId = $data['cash_flow_code_id'] ?? CashFlowCode::defaultIdFor('investasi');
                $lines[] = ['account_id' => (int) $data['cash_account_id'], 'debit' => $proceeds, 'credit' => 0, 'cash_flow_code_id' => $codeId];
            }
            if (Money::cmp($accumulated, '0') > 0) {
                $lines[] = ['account_id' => $asset->accumulated_depreciation_account_id, 'debit' => $accumulated, 'credit' => 0];
            }
            if (Money::cmp($difference, '0') < 0) {
                $lines[] = ['account_id' => (int) $data['gain_loss_account_id'], 'debit' => Money::abs($difference), 'credit' => 0];
            }
            $lines[] = ['account_id' => $asset->asset_account_id, 'debit' => 0, 'credit' => $cost];
            if (Money::cmp($difference, '0') > 0) {
                $lines[] = ['account_id' => (int) $data['gain_loss_account_id'], 'debit' => 0, 'credit' => $difference];
            }

            $label = match (Money::cmp($difference, '0')) {
                1 => 'laba', -1 => 'rugi', default => 'tanpa laba/rugi'
            };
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
