<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'journal_no', 'period_id', 'transaction_date', 'type', 'status',
    'description', 'rejection_reason', 'total_debit', 'total_credit',
    'created_by', 'updated_by', 'approved_by', 'approved_at', 'reversed_journal_id',
])]
class Journal extends Model
{
    use BelongsToTenant, HasFactory;

    /** Label tipe jurnal untuk tampilan dan dokumen. */
    public const TYPE_LABELS = [
        'opening' => 'Saldo Awal',
        'transaction' => 'Transaksi',
        'adjustment' => 'Penyesuaian',
        'closing' => 'Penutup',
        'depreciation' => 'Penyusutan',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'approved_at' => 'datetime',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('line_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reversedJournal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_journal_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversed_journal_id');
    }

    /**
     * Reversal yang masih berlaku (draft menunggu approval atau sudah approved).
     * Reversal yang ditolak tidak dihitung sehingga jurnal asli bisa dibalik ulang.
     */
    public function activeReversal(): ?self
    {
        return $this->reversals->first(fn (self $reversal) => in_array($reversal->status, ['draft', 'approved'], true));
    }

    public function isBalanced(): bool
    {
        return bccomp((string) $this->total_debit, (string) $this->total_credit, 2) === 0;
    }

    /**
     * ID semua periode berstatus archived (buku historis, dikecualikan dari saldo berjalan).
     * Di-query setiap panggilan (tanpa cache statis) agar tetap benar antar test dalam satu proses.
     */
    public static function archivedPeriodIds(): array
    {
        return Period::where('status', 'archived')->pluck('id')->all();
    }

    /**
     * Batasi query (yang sudah join journals) ke buku berjalan: kecualikan jurnal milik
     * periode archived. Bila periode target sendiri archived (melihat buku historis),
     * boundary tidak diterapkan — filter tanggal sudah cukup membatasi ke buku tsb.
     * Target null (periode belum ada, mis. kolom YoY tahun lalu) tetap dikecualikan
     * karena saldo buku berjalan tidak pernah memuat buku archived.
     */
    public static function applyBookBoundary($query, ?Period $target): void
    {
        if ($target !== null && $target->status === 'archived') {
            return;
        }

        $archivedIds = static::archivedPeriodIds();
        if ($archivedIds !== []) {
            $query->whereNotIn('journals.period_id', $archivedIds);
        }
    }
}
