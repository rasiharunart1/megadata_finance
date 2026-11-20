<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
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
        $months = max(1, $this->useful_life_months);
        $depreciable = (float) $this->acquisition_cost - (float) $this->salvage_value;

        return round($depreciable / $months, 2);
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
        if ($this->method !== 'declining_balance') {
            return (float) ($this->monthly_depreciation ?? $this->straightLineMonthly());
        }

        $accumulated = $this->accumulatedDepreciation(null, ['draft', 'approved']);
        $remaining = round((float) $this->acquisition_cost - (float) $this->salvage_value - $accumulated, 2);
        if ($remaining <= 0) {
            return 0.0;
        }

        $bookValue = (float) $this->acquisition_cost - $accumulated;
        $months = max(1, $this->useful_life_months);
        $remainingMonths = max(1, $months - $this->depreciatedMonths());

        $decliningAmount = $bookValue * 2 / $months;
        $straightLineAmount = $remaining / $remainingMonths;

        return round(min($remaining, max($decliningAmount, $straightLineAmount)), 2);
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
            ->where('journals.description', 'like', '%['.$this->code.']%')
            ->count();
    }

    /**
     * Akumulasi penyusutan s.d. tanggal tertentu (approved jurnal penyusutan).
     */
    public function accumulatedDepreciation(?string $until = null, array $statuses = ['approved']): float
    {
        $q = JournalLine::where('account_id', $this->accumulated_depreciation_account_id)
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('journals.status', $statuses)
            ->where('journals.type', 'depreciation')
            ->where('journals.description', 'like', '%['.$this->code.']%');

        if ($until) {
            $q->where('journals.transaction_date', '<=', $until);
        }

        return (float) $q->sum('journal_lines.credit');
    }

    /**
     * Nilai buku: cost - akumulasi penyusutan.
     */
    public function bookValue(?string $until = null): float
    {
        return (float) $this->acquisition_cost - $this->accumulatedDepreciation($until);
    }
}
