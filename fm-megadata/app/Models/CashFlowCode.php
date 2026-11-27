<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kode Arus Kas (mis. OPR-001 Penerimaan Pelanggan). Dipasang di baris jurnal akun kas/bank dan
 * menentukan kelompok Laporan Arus Kas lewat `activity`. Tabel ini terpisah dari nomor dokumen,
 * sehingga kode INV-001 (Investasi) tidak pernah tertukar dengan nomor invoice INV-2026-08-009.
 */
#[Fillable(['code', 'name', 'activity', 'is_active', 'sort_order'])]
class CashFlowCode extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * Aktivitas arus kas. `internal` = mutasi antar akun kas/bank (mis. setor tunai Kas ke Bank):
     * total kas tidak berubah, jadi tidak masuk tiga kelompok laporan.
     */
    public const ACTIVITY_LABELS = [
        'operasi' => 'Operasi',
        'investasi' => 'Investasi',
        'pendanaan' => 'Pendanaan',
        'internal' => 'Mutasi Internal',
    ];

    /** Kode bawaan: 9 kode dari template Excel + 1 kode mutasi internal. @var list<array{0: string, 1: string, 2: string}> */
    public const DEFAULTS = [
        ['OPR-001', 'Penerimaan Pelanggan', 'operasi'],
        ['OPR-002', 'Pembayaran Pemasok', 'operasi'],
        ['OPR-003', 'Pembayaran Gaji Karyawan', 'operasi'],
        ['OPR-004', 'Pembayaran Operasional', 'operasi'],
        ['OPR-005', 'Pembayaran Pajak', 'operasi'],
        ['INV-001', 'Pembelian Peralatan', 'investasi'],
        ['INV-002', 'Pembelian Kendaraan', 'investasi'],
        ['FIN-001', 'Setoran modal pemilik', 'pendanaan'],
        ['FIN-002', 'Pembagian Dividen', 'pendanaan'],
        ['TRF-001', 'Mutasi antar Kas/Bank', 'internal'],
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Pasang kode bawaan untuk perusahaan aktif. Idempotent: kode yang sudah ada tidak diubah
     * (perusahaan bisa saja sudah mengganti namanya).
     */
    public static function seedDefaults(): int
    {
        $created = 0;
        foreach (self::DEFAULTS as $i => [$code, $name, $activity]) {
            $row = static::firstOrCreate(['code' => $code], [
                'name' => $name,
                'activity' => $activity,
                'is_active' => true,
                'sort_order' => ($i + 1) * 10,
            ]);
            $created += $row->wasRecentlyCreated ? 1 : 0;
        }

        return $created;
    }

    /**
     * ID kode aktif pertama untuk satu aktivitas, untuk jurnal yang dibuat sistem (mis. hasil penjualan
     * aset → Investasi). Perusahaan yang belum punya kode sama sekali diberi kode bawaan dulu.
     */
    public static function defaultIdFor(string $activity): ?int
    {
        if (! static::query()->exists()) {
            static::seedDefaults();
        }

        return static::active()->where('activity', $activity)->ordered()->value('id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('code');
    }

    public function activityLabel(): string
    {
        return self::ACTIVITY_LABELS[$this->activity] ?? $this->activity;
    }
}
