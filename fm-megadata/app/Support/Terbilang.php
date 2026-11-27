<?php

namespace App\Support;

/**
 * Angka menjadi kalimat Rupiah berbahasa Indonesia (pengganti fungsi TERBILANG di template Google Sheets).
 * Contoh: 59.471.969 → "Lima Puluh Sembilan Juta Empat Ratus Tujuh Puluh Satu Ribu Sembilan Ratus Enam Puluh Sembilan Rupiah".
 * Sen ikut disebut bila ada: 1.500,50 → "Seribu Lima Ratus Rupiah Lima Puluh Sen". Input string desimal (BCMath).
 */
class Terbilang
{
    private const DIGITS = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    /** Skala ribuan: indeks = kelompok 3 digit dari kanan. */
    private const SCALES = ['', 'ribu', 'juta', 'miliar', 'triliun', 'kuadriliun'];

    public static function rupiah(string|int|float|null $amount): string
    {
        $value = Money::normalize($amount);
        $negative = bccomp($value, '0', 2) < 0;
        [$whole, $cents] = explode('.', ltrim($value, '-'));

        $text = self::words($whole).' rupiah';
        if ((int) $cents > 0) {
            $text .= ' '.self::words(ltrim($cents, '0')).' sen';
        }
        if ($negative) {
            $text = 'minus '.$text;
        }

        return self::titleCase($text);
    }

    /**
     * Bilangan bulat non-negatif (string digit) menjadi kata huruf kecil. "0" → "nol".
     */
    public static function words(string $number): string
    {
        $number = ltrim($number, '0');
        if ($number === '') {
            return 'nol';
        }

        $groups = str_split(str_pad($number, (int) ceil(strlen($number) / 3) * 3, '0', STR_PAD_LEFT), 3);
        $groups = array_reverse($groups);

        $parts = [];
        foreach ($groups as $scale => $group) {
            $value = (int) $group;
            if ($value === 0) {
                continue;
            }

            // "seribu", bukan "satu ribu"; skala lain tetap "satu juta", "satu miliar".
            $words = ($scale === 1 && $value === 1) ? 'se' : self::belowThousand($value).' ';
            $parts[] = trim($words.(self::SCALES[$scale] ?? ''));
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', array_reverse($parts))));
    }

    private static function belowThousand(int $value): string
    {
        $hundreds = intdiv($value, 100);
        $rest = $value % 100;

        $text = match (true) {
            $hundreds === 0 => '',
            $hundreds === 1 => 'seratus',
            default => self::DIGITS[$hundreds].' ratus',
        };

        $restText = match (true) {
            $rest === 0 => '',
            $rest < 12 => self::DIGITS[$rest],
            $rest < 20 => self::DIGITS[$rest - 10].' belas',
            default => self::DIGITS[intdiv($rest, 10)].' puluh'.($rest % 10 ? ' '.self::DIGITS[$rest % 10] : ''),
        };

        return trim($text.' '.$restText);
    }

    private static function titleCase(string $text): string
    {
        return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
    }
}
