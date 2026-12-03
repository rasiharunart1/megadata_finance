<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'category', 'normal_balance', 'is_contra', 'opening_balance', 'is_retained_earnings', 'is_current_earnings', 'is_cash', 'cash_flow_activity', 'tax_role', 'is_active', 'report_note'])]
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

    /**
     * Peran pajak akun (FIN-013): dipakai kalkulator pajak di form Jurnal. Satu akun per peran per perusahaan.
     * Kategori yang wajar untuk tiap peran ikut divalidasi agar sisi debit/kredit jurnal pajak tidak terbalik.
     *
     * @var array<string, array{label: string, categories: list<string>}>
     */
    public const TAX_ROLES = [
        'ppn_in' => ['label' => 'PPN Masukan', 'categories' => ['aset_lancar']],
        'ppn_out' => ['label' => 'PPN Keluaran', 'categories' => ['hutang']],
        'bhp_payable' => ['label' => 'Hutang BHP USO', 'categories' => ['hutang']],
        'bhp_expense' => ['label' => 'Beban BHP USO', 'categories' => ['biaya_operasional', 'beban_lain', 'biaya_produksi']],
    ];

    /** Label Tipe Akun per kategori (istilah template Excel). */
    public const TYPE_LABEL = [
        'aset_lancar' => 'Aset Lancar',
        'aset_tidak_lancar' => 'Aktiva Tetap',
        'hutang' => 'Kewajiban',
        'ekuitas' => 'Ekuitas',
        'pendapatan' => 'Pendapatan',
        'biaya_produksi' => 'Beban',
        'biaya_operasional' => 'Beban',
        'pendapatan_lain' => 'Pendapatan',
        'beban_lain' => 'Beban',
    ];

    /** Penimpa aktivitas Laporan Arus Kas (kosong = ikut kategori). */
    public const CASH_FLOW_ACTIVITIES = ['operasi', 'investasi', 'pendanaan'];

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
            'is_current_earnings' => 'boolean',
            'is_cash' => 'boolean',
            'is_contra' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Tebakan akun kas/bank dari nama, dipakai saat bulk import (tanpa kolom penanda). */
    public static function looksLikeCash(string $name, string $category): bool
    {
        return $category === 'aset_lancar'
            && (bool) preg_match('/\b(kas|bank|giro|bca|bri|bni|mandiri)\b/i', $name);
    }

    /**
     * Usulan kode akun berikutnya untuk sebuah kategori: kode terbesar berformat
     * "{awalan}-{angka}" di kategori itu + 1 (lebar angka mengikuti yang sudah ada).
     * Bila kategori memakai kode 6 digit polos (COA template), usulan = kode terbesar + 1.
     * Kategori yang masih kosong mulai dari {awalan}-{awalan}0001 (aset tidak lancar: 1-20001).
     * Kode yang sudah dipakai akun lain di perusahaan ini dilewati.
     */
    public static function suggestNextCode(string $category): string
    {
        $prefix = self::CATEGORY_PREFIX[$category] ?? throw new \InvalidArgumentException("Kategori tidak dikenal: {$category}");

        // Format 6 digit tanpa tanda hubung (COA template, mis. 600014 → 600015).
        $plainCodes = static::where('category', $category)->pluck('code')
            ->filter(fn ($code) => preg_match('/^'.preg_quote($prefix, '/').'\d{5}$/', $code));
        if ($plainCodes->isNotEmpty()) {
            $taken = static::pluck('code')->flip();
            $next = (int) $plainCodes->max() + 1;
            while ($taken->has((string) $next)) {
                $next++;
            }

            return (string) $next;
        }

        $max = 0;
        $width = 5;
        foreach (static::where('category', $category)->pluck('code') as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', $code, $m) && (int) $m[1] > $max) {
                $max = (int) $m[1];
                $width = strlen($m[1]);
            }
        }

        $next = $max > 0 ? $max + 1 : ($category === 'aset_tidak_lancar' ? 20001 : (int) ($prefix.'0001'));
        $taken = static::pluck('code')->flip();

        do {
            $candidate = $prefix.'-'.str_pad((string) $next, $width, '0', STR_PAD_LEFT);
            $next++;
        } while ($taken->has($candidate));

        return $candidate;
    }

    /** Kode dikunci setelah akun dipakai di jurnal (menjaga kestabilan laporan dan ekspor). */
    public function isCodeLocked(): bool
    {
        return $this->journalLines()->exists();
    }

    /**
     * Saldo bersih (debit - kredit) akun di buku berjalan dari seluruh jurnal approved.
     */
    public function bookBalance(): float
    {
        return Money::toFloat($this->bookBalanceAmount());
    }

    /** FIN-007: versi tepat (string desimal) dari bookBalance. */
    public function bookBalanceAmount(): string
    {
        $query = $this->journalLines()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved');
        Journal::applyBookBoundary($query, null);
        $row = $query->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')->first();

        return Money::sub(Money::normalize((string) ($row?->debit ?? '0')), Money::normalize((string) ($row?->credit ?? '0')));
    }

    /**
     * Akun bersaldo tidak boleh dinonaktifkan: laporan hanya memuat akun aktif, sehingga saldonya
     * akan hilang dan Neraca Saldo/Neraca menjadi tidak seimbang. Saldo awal COA juga dihitung.
     */
    public function canBeDeactivated(): bool
    {
        return Money::isZero((string) $this->opening_balance) && Money::isZero($this->bookBalanceAmount());
    }

    /**
     * Kategori (= grup laporan) default dari awalan kode akun. Digit pertama menentukan kelompok;
     * untuk aset, digit kedua 2 ke atas berarti aset tidak lancar. Contoh: 111001 Kas dan 1-10100
     * → aset_lancar; 121001 Tanah dan 1-20001 → aset_tidak_lancar; 800001 → beban_lain.
     */
    public static function categoryForCode(string $code): ?string
    {
        $digits = preg_replace('/\D/', '', $code);
        if ($digits === '') {
            return null;
        }

        if ($digits[0] === '1') {
            return isset($digits[1]) && (int) $digits[1] >= 2 ? 'aset_tidak_lancar' : 'aset_lancar';
        }

        foreach (self::CATEGORY_PREFIX as $category => $prefix) {
            if ($prefix === $digits[0]) {
                return $category;
            }
        }

        return null;
    }

    /**
     * Label "Tipe Akun" seperti di template (Cash/Bank, Piutang, Aktiva Tetap, ...). Diturunkan dari
     * is_cash dan category agar tidak ada dua sumber kebenaran.
     */
    public function typeLabel(): string
    {
        return match (true) {
            $this->is_cash => 'Cash/Bank',
            $this->is_retained_earnings, $this->is_current_earnings => 'Laba',
            $this->category === 'aset_lancar' && str_starts_with(mb_strtolower((string) $this->name), 'piutang') => 'Piutang',
            default => self::TYPE_LABEL[$this->category] ?? $this->category,
        };
    }

    /** Akun aktif yang ditandai untuk peran pajak tertentu di perusahaan aktif. */
    public static function forTaxRole(string $role): ?self
    {
        return static::where('tax_role', $role)->where('is_active', true)->first();
    }

    /** Akun Laba Periode Berjalan perusahaan aktif (null bila belum ditandai). */
    public static function currentEarnings(): ?self
    {
        return static::where('is_current_earnings', true)->first();
    }

    /**
     * Apakah saldo bersih (debit - kredit) tidak wajar menurut saldo normal akun?
     * Saldo normal Debit seharusnya >= 0, saldo normal Kredit seharusnya <= 0.
     * Selisih di bawah Rp1 diabaikan (sisa pembulatan).
     */
    public function hasAbnormalBalance(float|string $debitMinusCredit): bool
    {
        // FIN-007: perbandingan tepat; string desimal (dari laporan) maupun float (pemanggil lama) diterima.
        return $this->normal_balance === 'D'
            ? Money::cmp($debitMinusCredit, '-1') < 0
            : Money::cmp($debitMinusCredit, '1') > 0;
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

    /**
     * Akun masih direferensikan master data lain (template jurnal, aset) — FK restrict sehingga tidak boleh dihapus permanen.
     * Semantik: dinonaktifkan agar referensi tetap utuh.
     */
    public function isReferencedByMasterData(): bool
    {
        return $this->journalTemplateLines()->exists()
            || $this->assets()->exists()
            || $this->depreciationAssets()->exists()
            || $this->expenseAssets()->exists();
    }
}
