<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'account_id', 'year', 'month', 'bank_balance', 'book_balance',
    'difference', 'status', 'note', 'created_by', 'confirmed_by', 'confirmed_at',
])]
class BankReconciliation extends Model
{
    use BelongsToTenant;

    protected $casts = [
        'bank_balance' => 'decimal:2',
        'book_balance' => 'decimal:2',
        'difference' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BankReconciliationItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function periodLabel(): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$this->month] ?? $this->month) . ' ' . $this->year;
    }

    /** Hitung ulang difference dari bank_balance, book_balance, dan items. */
    public function recalculate(): void
    {
        $adjustedBook = (float) $this->book_balance;
        $adjustedBank = (float) $this->bank_balance;

        foreach ($this->items as $item) {
            $amt = (float) $item->amount;
            match ($item->side) {
                'add_to_book' => $adjustedBook += $amt,
                'subtract_from_book' => $adjustedBook -= $amt,
                'add_to_bank' => $adjustedBank += $amt,
                'subtract_from_bank' => $adjustedBank -= $amt,
            };
        }

        $this->difference = $adjustedBank - $adjustedBook;
    }
}
