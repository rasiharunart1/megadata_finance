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
