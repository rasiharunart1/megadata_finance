<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'journal_no', 'period_id', 'transaction_date', 'type', 'voucher_type', 'asset_id', 'status',
    'description', 'counterparty', 'invoice_id', 'rejection_reason', 'total_debit', 'total_credit',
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

    /** Tipe yang boleh dipilih user lewat form/API. `opening` dan `closing` hanya dibuat sistem (FIN-001). */
    public const MANUAL_TYPES = ['transaction', 'adjustment', 'depreciation'];

    /** Tipe yang hanya dibuat oleh OpeningBalanceService dan ClosingService. */
    public const SYSTEM_TYPES = ['opening', 'closing'];

    /**
     * Jenis voucher (template Excel). JU/BKM/BKK/AJP dipilih di form Jurnal yang sama (satu pintu input);
     * INV dibuat dari halaman Invoice. Menentukan awalan nomor jurnal.
     */
    public const VOUCHER_TYPES = [
        'JU' => 'Jurnal Umum',
        'BKM' => 'Bukti Kas Masuk',
        'BKK' => 'Bukti Kas Keluar',
        'AJP' => 'Ayat Jurnal Penyesuaian',
        'INV' => 'Invoice',
    ];

    /** Jenis voucher yang bisa dipilih langsung di form Jurnal/API. */
    public const MANUAL_VOUCHER_TYPES = ['JU', 'BKM', 'BKK', 'AJP'];

    /** Jenis voucher efektif: kolom voucher_type, atau diturunkan dari tipe untuk jurnal lama. */
    public function voucherType(): string
    {
        return $this->voucher_type ?? ($this->type === 'adjustment' ? 'AJP' : 'JU');
    }

    public function voucherLabel(): string
    {
        return self::VOUCHER_TYPES[$this->voucherType()] ?? $this->voucherType();
    }

    protected $casts = [
        'transaction_date' => 'date',
        'approved_at' => 'datetime',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
    ];

    /**
     * FIN-008: aset ditandai "dilepas" saat jurnal pelepasan masih draft. Bila jurnal itu ditolak atau
     * draft-nya dihapus, tanda dilepas dicabut agar aset tidak macet (tidak aktif tapi tidak ada jurnalnya).
     * Lewat event model agar jalur web, bulk, dan API tercakup.
     */
    protected static function booted(): void
    {
        static::updated(function (self $journal) {
            if ($journal->wasChanged('status') && $journal->status === 'rejected') {
                static::releaseDisposedAsset($journal);
            }
        });

        static::deleting(function (self $journal) {
            static::releaseDisposedAsset($journal);
        });
    }

    private static function releaseDisposedAsset(self $journal): void
    {
        $asset = Asset::where('disposal_journal_id', $journal->id)->first();
        if ($asset === null) {
            return;
        }

        $asset->update([
            'is_active' => true,
            'disposed_at' => null,
            'disposal_proceeds' => null,
            'disposal_journal_id' => null,
        ]);

        activity('jurnal')
            ->performedOn($asset)
            ->withProperties(['journal_no' => $journal->journal_no, 'aset' => $asset->code])
            ->log("Status dilepas aset {$asset->code} dicabut karena jurnal pelepasan {$journal->journal_no} ".($journal->status === 'rejected' ? 'ditolak' : 'dihapus'));
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /** Invoice yang dirujuk jurnal ini (mis. Bukti Kas Masuk pelunasan piutang). */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** Invoice yang membuat jurnal ini (jurnal INV). Jurnal seperti ini dikelola lewat halaman Invoice. */
    public function sourceInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'journal_id');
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
