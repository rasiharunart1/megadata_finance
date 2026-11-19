<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'category', 'normal_balance', 'opening_balance', 'is_retained_earnings', 'is_cash', 'is_active', 'report_note'])]
class Account extends Model
{
    use BelongsToTenant, HasFactory;

    /** Awalan kode akun per kategori. Aset lancar & tidak lancar sama-sama berawalan 1. */
    public const CATEGORY_PREFIX = [
        'aset_lancar' => '1',
        'aset_tidak_lancar' => '1',
        'hutang' => '2',
        'ekuitas' => '3',
        'pendapatan' => '4',
        'biaya_produksi' => '5',
        'biaya_operasional' => '6',
        'pendapatan_lain' => '7',
        'beban_lain' => '8',
    ];

    public const CATEGORY_LABEL = [
        'aset_lancar' => 'Aset Lancar',
        'aset_tidak_lancar' => 'Aset Tidak Lancar',
        'hutang' => 'Hutang',
        'ekuitas' => 'Ekuitas',
        'pendapatan' => 'Pendapatan',
        'biaya_produksi' => 'Biaya Produksi (HPP)',
        'biaya_operasional' => 'Biaya Operasional (Beban Usaha)',
        'pendapatan_lain' => 'Pendapatan Lain',
        'beban_lain' => 'Beban Lain',
    ];

    public const ASSET_CATEGORIES = ['aset_lancar', 'aset_tidak_lancar'];

    public const INCOME_CATEGORIES = ['pendapatan', 'pendapatan_lain'];

    public const EXPENSE_CATEGORIES = ['biaya_produksi', 'biaya_operasional', 'beban_lain'];

    /** Akun neraca (riil): saldo dibawa ke periode berikutnya. */
    public const BALANCE_CATEGORIES = ['aset_lancar', 'aset_tidak_lancar', 'hutang', 'ekuitas'];

    /** Akun laba rugi (nominal): ditutup ke laba ditahan saat tutup buku. */
    public const NOMINAL_CATEGORIES = ['pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain'];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_retained_earnings' => 'boolean',
            'is_cash' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Tebakan akun kas/bank dari nama, dipakai saat bulk import (tanpa kolom penanda). */
    public static function looksLikeCash(string $name, string $category): bool
    {
        return $category === 'aset_lancar'
            && (bool) preg_match('/\b(kas|bank|giro|bca|bri|bni|mandiri)\b/i', $name);
    }

    /** Kategori default dari awalan kode akun (aset → lancar). */
    public static function categoryForCode(string $code): ?string
    {
        $first = substr(ltrim($code), 0, 1);

        foreach (self::CATEGORY_PREFIX as $category => $prefix) {
            if ($prefix === $first) {
                return $category;
            }
        }

        return null;
    }

    /** Saldo normal default dari kategori: D untuk aset & biaya, K untuk sisanya. */
    public static function normalBalanceFor(string $category): string
    {
        return in_array($category, [...self::ASSET_CATEGORIES, ...self::EXPENSE_CATEGORIES], true) ? 'D' : 'K';
    }

    /**
     * Akun Laba Ditahan perusahaan aktif (akumulasi laba tahun-tahun sebelumnya
     * yang tidak diambil). Dibuat otomatis bila belum ada.
     */
    public static function retainedEarnings(): self
    {
        $account = static::where('is_retained_earnings', true)->first();

        if ($account !== null) {
            return $account;
        }

        $account = static::where('category', 'ekuitas')
            ->where('name', 'like', '%laba ditahan%')
            ->first();

        if ($account !== null) {
            $account->update(['is_retained_earnings' => true]);

            return $account;
        }

        $code = '3-30100';
        $suffix = 0;
        while (static::where('code', $code)->exists()) {
            $code = '3-301'.str_pad((string) (++$suffix), 2, '0', STR_PAD_LEFT);
        }

        return static::create([
            'code' => $code,
            'name' => 'Laba Ditahan',
            'category' => 'ekuitas',
            'normal_balance' => 'K',
            'is_retained_earnings' => true,
            'is_active' => true,
        ]);
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function journalTemplateLines(): HasMany
    {
        return $this->hasMany(JournalTemplateLine::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'asset_account_id');
    }

    public function depreciationAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'accumulated_depreciation_account_id');
    }

    public function expenseAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'expense_account_id');
    }

    public function reconciliationTargets(): HasMany
    {
        return $this->hasMany(Reconciliation::class, 'target_account_id');
    }

    /**
     * Akun masih direferensikan master data lain (template jurnal, aset,
     * rekonsiliasi) — FK restrict sehingga tidak boleh dihapus permanen.
     * Semantik: dinonaktifkan agar referensi tetap utuh.
     */
    public function isReferencedByMasterData(): bool
    {
        return $this->journalTemplateLines()->exists()
            || $this->assets()->exists()
            || $this->depreciationAssets()->exists()
            || $this->expenseAssets()->exists()
            || $this->reconciliationTargets()->exists();
    }
}
