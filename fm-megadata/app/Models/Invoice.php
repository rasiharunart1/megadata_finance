<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Invoice penjualan/tagihan (template Excel, sheet Invoice). Dibuat lewat InvoiceService yang sekaligus
 * membuat jurnal INV: Debit Piutang sebesar total, Kredit akun per item (pendapatan atau kewajiban,
 * mis. Deposit Pelanggan). Nomor invoice = nomor jurnalnya (INV-2026-08-009).
 */
#[Fillable(['invoice_no', 'order_no', 'invoice_date', 'customer_name', 'customer_address', 'receivable_account_id', 'total', 'notes', 'status', 'journal_id', 'created_by'])]
class Invoice extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('line_order');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function receivableAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'receivable_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Bukti Kas Masuk yang merujuk invoice ini (pelunasan). */
    public function payments(): HasMany
    {
        return $this->hasMany(Journal::class, 'invoice_id');
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /** Status untuk tampilan: Dibatalkan, atau status jurnalnya (Draft/Disetujui/Ditolak). */
    public function statusLabel(): string
    {
        if ($this->isCancelled()) {
            return 'Dibatalkan';
        }

        return match ($this->journal?->status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'draft' => 'Draft',
            default => 'Tanpa jurnal',
        };
    }
}
