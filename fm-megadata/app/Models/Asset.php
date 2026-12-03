<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code', 'name', 'quantity', 'unit', 'unit_price', 'asset_account_id', 'accumulated_depreciation_account_id',
    'expense_account_id', 'acquisition_cost', 'acquisition_date',
    'useful_life_months', 'salvage_value', 'method', 'monthly_depreciation',
    'depreciation_start_date', 'is_active', 'disposed_at', 'disposal_proceeds', 'disposal_journal_id', 'notes',
])]
class Asset extends Model
{
    use BelongsToTenant, HasFactory;

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'acquisition_cost' => 'decimal:2',
        'acquisition_date' => 'date',
        'useful_life_months' => 'integer',
        'salvage_value' => 'decimal:2',
        'monthly_depreciation' => 'decimal:2',
        'depreciation_start_date' => 'date',
        'is_active' => 'boolean',
        'disposed_at' => 'date',
        'disposal_proceeds' => 'decimal:2',
    ];

    public function isDisposed(): bool
    {
        return $this->disposed_at !== null;
    }

    public function assetAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'asset_account_id');
    }

    public function accumulatedDepreciationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'accumulated_depreciation_account_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    /**
     * Penyusutan bulanan garis lurus: (cost - salvage) / umur bulan.
     */
    public function straightLineMonthly(): float
    {
        return Money::toFloat($this->straightLineMonthlyAmount());
    }

    /** FIN-007: versi tepat (string desimal) dari straightLineMonthly. */
    public function straightLineMonthlyAmount(): string
    {
        $months = max(1, (int) $this->useful_life_months);

        return Money::div(Money::sub($this->acquisition_cost, $this->salvage_value), $months);
    }

    public const METHODS = [
        'straight_line' => 'Garis Lurus',
        'declining_balance' => 'Saldo Menurun (2x)',
    ];

    /**
     * Penyusutan bulan berikutnya menurut metode aset.
     *
     * Garis lurus: nominal manual (monthly_depreciation) atau (cost - residu) / umur.
     * Saldo menurun ganda: nilai buku (draft + approved) x 2 / umur bulan, lalu beralih ke
     * garis lurus atas sisa bila hasilnya lebih besar, supaya nilai residu tepat tercapai.
     * Hasil tidak pernah melebihi sisa yang boleh disusutkan.
     */
    public function nextMonthlyDepreciation(): float
    {
        return Money::toFloat($this->nextMonthlyDepreciationAmount());
    }

    /** FIN-007: versi tepat (string desimal) dari nextMonthlyDepreciation. */
    public function nextMonthlyDepreciationAmount(): string
    {
        if ($this->method !== 'declining_balance') {
            return $this->monthly_depreciation !== null
                ? Money::normalize((string) $this->monthly_depreciation)
                : $this->straightLineMonthlyAmount();
        }

        $accumulated = $this->accumulatedDepreciationAmount(null, ['draft', 'approved']);
        $remaining = Money::sub(Money::sub($this->acquisition_cost, $this->salvage_value), $accumulated);
        if (Money::cmp($remaining, '0') <= 0) {
            return '0.00';
        }

        $bookValue = Money::sub($this->acquisition_cost, $accumulated);
        $months = max(1, (int) $this->useful_life_months);
        $remainingMonths = max(1, $months - $this->depreciatedMonths());

        $decliningAmount = Money::div(Money::mul($bookValue, 2), $months);
        $straightLineAmount = Money::div($remaining, $remainingMonths);

        return Money::min($remaining, Money::max($decliningAmount, $straightLineAmount));
    }

    /**
     * Jumlah jurnal penyusutan (draft + approved) yang sudah dibuat untuk aset ini.
     */
    public function depreciatedMonths(): int
    {
        return (int) JournalLine::where('account_id', $this->accumulated_depreciation_account_id)
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('journals.status', ['draft', 'approved'])
            ->where('journals.type', 'depreciation')
            ->where('journals.asset_id', $this->id)
            ->count();
    }

    /**
     * Akumulasi penyusutan s.d. tanggal tertentu (approved jurnal penyusutan).
     */
    public function accumulatedDepreciation(?string $until = null, array $statuses = ['approved']): float
    {
        return Money::toFloat($this->accumulatedDepreciationAmount($until, $statuses));
    }

    /** FIN-007: versi tepat (string desimal) dari accumulatedDepreciation, dijumlah di database. */
    public function accumulatedDepreciationAmount(?string $until = null, array $statuses = ['approved']): string
    {
        $q = JournalLine::where('account_id', $this->accumulated_depreciation_account_id)
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('journals.status', $statuses)
            ->where('journals.type', 'depreciation')
            ->where('journals.asset_id', $this->id);

        if ($until) {
            $q->where('journals.transaction_date', '<=', $until);
        }

        return Money::normalize((string) ($q->sum('journal_lines.credit') ?: '0'));
    }

    /**
     * Nilai buku: cost - akumulasi penyusutan.
     */
    public function bookValue(?string $until = null): float
    {
        return Money::toFloat($this->bookValueAmount($until));
    }

    public function bookValueAmount(?string $until = null): string
    {
        return Money::sub($this->acquisition_cost, $this->accumulatedDepreciationAmount($until));
    }
}
