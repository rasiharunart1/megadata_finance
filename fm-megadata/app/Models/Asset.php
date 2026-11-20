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
