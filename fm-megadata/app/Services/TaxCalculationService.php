<?php

namespace App\Services;

use App\Models\Account;
use App\Models\TaxRate;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Kalkulasi pajak otomatis by system — padanan formula Excel:
 *   DPP dari nilai termasuk PPN : L59 = F59 / 1.11
 *   Gross-up PPN                : M21 = L21 * 1.11
 *   BHP USO                     : K59 = I58 * 0.0175, K60 = I58 * 0.005
 *
 * Rate dibaca dari tabel tax_rates (date-aware, fraksi decimal:6).
 */
class TaxCalculationService
{
    /**
     * Rate aktif untuk nama pajak pada tanggal transaksi (date-aware).
     * Rate disimpan sebagai pecahan (0.11 = 11%); tidak ada tebakan satuan (FIN-002).
     */
    public function rateFor(string $name, ?Carbon $date = null): ?float
    {
        $date ??= now();

        $rate = TaxRate::where('name', $name)
            ->where('is_active', true)
            ->where('effective_from', '<=', $date->toDateString())
            ->orderByDesc('effective_from')
            ->value('rate');

        if ($rate === null) {
            return null;
        }

        return (float) $rate;
    }

    /**
     * Nota termasuk PPN: pecah nilai total menjadi DPP + PPN.
     * Padanan Excel: L59 = F59 / 1.11 lalu PPN = F59 - L59.
     */
    public function splitInclusive(float $amount, float $rate): array
    {
        $dpp = round($amount / (1 + $rate), 2);
        $tax = round($amount - $dpp, 2);

        return ['dpp' => $dpp, 'tax' => $tax, 'total' => round($amount, 2)];
    }

    /**
     * Nota belum termasuk PPN: hitung PPN di atas nilai dasar.
     * Padanan Excel: M21 = L21 * 1.11.
     */
    public function addExclusive(float $amount, float $rate): array
    {
        $tax = round($amount * $rate, 2);
        $total = round($amount + $tax, 2);

        return ['dpp' => round($amount, 2), 'tax' => $tax, 'total' => $total];
    }

    /**
     * BHP + USO dari pendapatan kena pajak.
     * Padanan Excel: K59 = I58 * tarif BHP, K60 = I58 * tarif USO, K61 = K59 + K60.
     * FIN-013: tarif WAJIB terdaftar di menu Pajak pada tanggal transaksi; tidak ada nilai cadangan
     * (dulu 1,75% dan 0,5% dipakai diam-diam). Tarif perlu diverifikasi konsultan pajak.
     */
    public function bhpUso(float $revenue, ?Carbon $date = null): array
    {
        $bhpRate = $this->requiredRate('BHP USO', $date);
        $usoRate = $this->requiredRate('USO', $date);

        $bhp = round($revenue * $bhpRate, 2);
        $uso = round($revenue * $usoRate, 2);

        return [
            'bhp' => $bhp,
            'uso' => $uso,
            'total' => round($bhp + $uso, 2),
            'bhp_rate' => $bhpRate,
            'uso_rate' => $usoRate,
        ];
    }

    /**
     * Tarif yang wajib ada; tanpa tarif terdaftar perhitungan ditolak dengan pesan jelas.
     */
    private function requiredRate(string $name, ?Carbon $date): float
    {
        $rate = $this->rateFor($name, $date);
        if ($rate === null) {
            $label = ($date ?? now())->locale('id')->translatedFormat('j F Y');
            throw ValidationException::withMessages([
                'rate' => "Tarif {$name} yang berlaku pada {$label} belum terdaftar. Tambahkan di menu Tarif Pajak.",
            ]);
        }

        return $rate;
    }

    /**
     * Konfigurasi rate aktif saat ini untuk preview client-side.
     */
    public function activeRates(?Carbon $date = null): array
    {
        return [
            'ppn' => $this->rateFor('PPN', $date),
            'bhp_uso' => $this->rateFor('BHP USO', $date),
            'uso' => $this->rateFor('USO', $date),
        ];
    }

    /**
     * Akun untuk peran pajak (FIN-013). Peran ditandai per perusahaan di Chart of Accounts (kolom Peran Pajak);
     * tidak ada lagi kode akun yang ditulis di kode program.
     */
    public function accountIdForRole(string $role): int
    {
        $account = Account::forTaxRole($role);
        if ($account === null) {
            $label = Account::TAX_ROLES[$role]['label'] ?? $role;
            throw ValidationException::withMessages([
                'mode' => "Belum ada akun dengan peran pajak \"{$label}\". Tandai akunnya di Chart of Accounts (Edit Akun > Peran Pajak).",
            ]);
        }

        return $account->id;
    }

    /**
     * Kalkulasi lengkap + baris jurnal yang disarankan sistem.
     *
     * Mode:
     *  - ppn_inclusive : nota termasuk PPN (belanja/penjualan)
     *  - ppn_exclusive : nilai dasar belum termasuk PPN
     *  - bhp_uso       : beban BHP + USO dari pendapatan
     */
    public function calculate(string $mode, float $amount, ?Carbon $date, string $direction, int $mainAccountId, ?int $paymentAccountId): array
    {
        $date ??= now();

        $result = [
            'mode' => $mode,
            'amount' => round($amount, 2),
            'breakdown' => [],
            'lines' => [],
        ];

        if ($mode === 'bhp_uso') {
            $breakdown = $this->bhpUso($amount, $date);
            $expenseId = $this->accountIdForRole('bhp_expense');
            $payableId = $this->accountIdForRole('bhp_payable');

            $result['breakdown'] = $breakdown;
            $result['lines'] = [
                ['account_id' => $expenseId, 'debit' => $breakdown['total'], 'credit' => 0],
                ['account_id' => $payableId, 'debit' => 0, 'credit' => $breakdown['total']],
            ];

            return $result;
        }

        $rate = $this->rateFor('PPN', $date);
        if ($rate === null) {
            throw ValidationException::withMessages([
                'mode' => 'Rate PPN belum dikonfigurasi di menu Pajak.',
            ]);
        }

        $breakdown = $mode === 'ppn_inclusive'
            ? $this->splitInclusive($amount, $rate)
            : $this->addExclusive($amount, $rate);

        $result['breakdown'] = $breakdown + ['rate' => $rate];

        if ($direction === 'masukan') {
            // Nota belanja: PPN Masukan (aset), lawan akun kas/bank/hutang.
            $taxAccountId = $this->accountIdForRole('ppn_in');

            $result['lines'] = [
                ['account_id' => $mainAccountId, 'debit' => $breakdown['dpp'], 'credit' => 0],
                ['account_id' => $taxAccountId, 'debit' => $breakdown['tax'], 'credit' => 0],
                ['account_id' => $paymentAccountId, 'debit' => 0, 'credit' => $breakdown['total']],
            ];
        } else {
            // Nota penjualan: PPN Keluaran (hutang), lawan akun kas/bank/piutang.
            $taxAccountId = $this->accountIdForRole('ppn_out');

            $result['lines'] = [
                ['account_id' => $paymentAccountId, 'debit' => $breakdown['total'], 'credit' => 0],
                ['account_id' => $mainAccountId, 'debit' => 0, 'credit' => $breakdown['dpp']],
                ['account_id' => $taxAccountId, 'debit' => 0, 'credit' => $breakdown['tax']],
            ];
        }

        return $result;
    }
}
