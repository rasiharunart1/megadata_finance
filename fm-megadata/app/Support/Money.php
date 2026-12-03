<?php

namespace App\Support;

/**
 * Format Rupiah untuk tampilan, PDF, dan Excel: "Rp 1.234.567", desimal hanya bila ada sen
 * ("Rp 1.234.567,50"), negatif dalam kurung "(Rp 110.000)". Input string desimal atau angka;
 * dihitung dengan BCMath, tanpa float.
 */
class Money
{
    public static function format(string|int|float|null $amount, bool $withSymbol = true): string
    {
        $value = self::normalize($amount);
        $negative = bccomp($value, '0', 2) < 0;
        $absolute = ltrim($value, '-');

        [$whole, $cents] = explode('.', $absolute);
        $text = number_format((int) $whole, 0, ',', '.');
        // number_format memakai int; aman sampai 9,2 kuintiliun (PHP_INT_MAX), jauh di atas DECIMAL(18,2).
        if ($cents !== '00') {
            $text .= ','.$cents;
        }

        if ($withSymbol) {
            $text = 'Rp '.$text;
        }

        return $negative ? '('.$text.')' : $text;
    }

    // ---------------------------------------------------------------------------------------------
    // Aritmetika uang tanpa float (FIN-007). Semua hasil string desimal 2 digit, dibulatkan setengah
    // menjauhi nol (sama dengan round() PHP), jadi angka golden lama tidak bergeser.
    // ---------------------------------------------------------------------------------------------

    public static function add(string|int|float|null ...$values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = bcadd($total, self::exact($value), 10);
        }

        return self::round($total);
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::round(bcsub(self::exact($a), self::exact($b), 10));
    }

    /** Perkalian (mis. nilai × tarif 0,11) dibulatkan ke sen. */
    public static function mul(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::round(bcmul(self::exact($a), self::exact($b), 10));
    }

    /** Pembagian (mis. nilai ÷ 1,11 atau ÷ umur bulan) dibulatkan ke sen. */
    public static function div(string|int|float|null $a, string|int|float|null $b): string
    {
        $divisor = self::exact($b);
        if (bccomp($divisor, '0', 10) === 0) {
            throw new \DivisionByZeroError('Pembagi uang tidak boleh nol.');
        }

        return self::round(bcdiv(self::exact($a), $divisor, 10));
    }

    public static function cmp(string|int|float|null $a, string|int|float|null $b): int
    {
        return bccomp(self::exact($a), self::exact($b), 2);
    }

    public static function isZero(string|int|float|null $value): bool
    {
        return self::cmp($value, '0') === 0;
    }

    public static function min(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::cmp($a, $b) <= 0 ? self::round(self::exact($a)) : self::round(self::exact($b));
    }

    public static function max(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::cmp($a, $b) >= 0 ? self::round(self::exact($a)) : self::round(self::exact($b));
    }

    public static function abs(string|int|float|null $value): string
    {
        return ltrim(self::round(self::exact($value)), '-');
    }

    /** Pembulatan setengah menjauhi nol ke $scale desimal. */
    public static function round(string $value, int $scale = 2): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';
        $rounded = bccomp($value, '0', 10) < 0 ? bcsub($value, $half, $scale) : bcadd($value, $half, $scale);

        return bccomp($rounded, '0', $scale) === 0 ? bcadd('0', '0', $scale) : $rounded;
    }

    /**
     * Konversi ke float HANYA untuk batas keluaran lama (JSON/tampilan/test lama). Nilai 2 desimal di bawah
     * ±90 triliun kembali utuh; jangan dipakai untuk menghitung lagi.
     */
    public static function toFloat(string|int|float|null $value): float
    {
        return (float) self::round(self::exact($value));
    }

    /** Nilai apa adanya sebagai string desimal (tanpa membulatkan ke 2 digit), untuk tarif dan perantara. */
    private static function exact(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }
        if (is_float($value)) {
            // Float hanya datang dari kode lama/konfigurasi (mis. tarif 0.11); 10 desimal cukup dan membuang noise biner.
            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.') ?: '0';
        }

        return bcadd(trim((string) $value), '0', 10);
    }

    /** Ubah input menjadi string desimal 2 digit ("1234.50"). Float dibulatkan lewat sprintf. */
    public static function normalize(string|int|float|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '0.00';
        }

        $string = is_float($amount) ? sprintf('%.2f', $amount) : trim((string) $amount);

        return bcadd($string, '0', 2);
    }
}
