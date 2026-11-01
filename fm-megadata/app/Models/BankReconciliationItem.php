<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bank_reconciliation_id', 'type', 'description', 'amount', 'side', 'journal_line_id',
])]
class BankReconciliationItem extends Model
{
    use BelongsToTenant;

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function bankReconciliation(): BelongsTo
    {
        return $this->belongsTo(BankReconciliation::class);
    }

    public function journalLine(): BelongsTo
    {
        return $this->belongsTo(JournalLine::class);
    }

    public static function typeLabels(): array
    {
        return [
            'outstanding_check' => 'Cek Beredar',
            'deposit_in_transit' => 'Setoran Dalam Perjalanan',
            'bank_charge' => 'Biaya Bank',
            'bank_interest' => 'Bunga Bank',
            'book_error' => 'Koreksi Buku',
            'bank_error' => 'Koreksi Bank',
            'other' => 'Lainnya',
        ];
    }

    public static function sideLabels(): array
    {
        return [
            'add_to_book' => 'Tambah ke Saldo Buku',
            'subtract_from_book' => 'Kurangi dari Saldo Buku',
            'add_to_bank' => 'Tambah ke Saldo Bank',
            'subtract_from_bank' => 'Kurangi dari Saldo Bank',
        ];
    }
}
