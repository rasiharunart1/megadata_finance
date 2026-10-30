<?php

namespace App\Support;

/**
 * Parser untuk fitur bulk input: teks yang di-paste dari Excel
 * (satu baris = satu entitas, kolom dipisah tab/titik-koma/koma).
 */
class BulkParser
{
    /**
     * Parse teks mentah menjadi array baris (array kolom).
     * Auto-detect delimiter: tab > titik-koma > koma.
     *
     * @return array<int, array<int, string>>
     */
    public static function parse(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') {
            return [];
        }

        $lines = array_filter(explode("\n", $text), fn ($l) => trim($l) !== '');

        $delimiter = self::detectDelimiter($lines);

        $rows = [];
        foreach ($lines as $line) {
            $cols = array_map(fn ($c) => trim($c), str_getcsv($line, $delimiter));
            // Buang kolom kosong trailing
            while (count($cols) > 0 && end($cols) === '') {
                array_pop($cols);
            }
            if (count($cols) > 0) {
                $rows[] = $cols;
            }
        }

        return $rows;
    }

    /**
     * Buang baris pertama jika terlihat seperti header (bukan data).
     * Deteksi: kolom pertama mengandung kata kunci header umum.
     */
    public static function skipHeader(array $rows, array $keywords = ['kode', 'code', 'nama', 'name', 'no', 'email', 'tipe', 'type']): array
    {
        if (count($rows) === 0) {
            return $rows;
        }

        $first = mb_strtolower(implode(' ', $rows[0]));
        foreach ($keywords as $kw) {
            if (str_contains($first, $kw)) {
                array_shift($rows);
                break;
            }
        }

        return $rows;
    }

    /**
     * Normalisasi angka format Indonesia / internasional:
     * "1.500.000,50" -> 1500000.50 ; "1,500,000.50" -> 1500000.50
     * "11" -> 11 ; "0,5" -> 0.5 ; "1.500" -> 1500 (konvensi ID).
     */
    public static function normalizeNumber(string $value): ?float
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Buang simbol mata uang dan spasi
        $value = str_replace(['Rp', ' ', "\u{00A0}"], '', $value);

        $hasDot = str_contains($value, '.');
        $hasComma = str_contains($value, ',');

        if ($hasDot && $hasComma) {
            // Yang muncul terakhir = pemisah desimal
            if (strrpos($value, ',') > strrpos($value, '.')) {
                // Format ID: titik ribuan, koma desimal
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                // Format US: koma ribuan, titik desimal
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            $count = substr_count($value, ',');
            $lastPart = substr($value, strrpos($value, ',') + 1);
            if ($count === 1 && strlen($lastPart) <= 2) {
                // Koma desimal: "0,5" atau "150000,25"
                $value = str_replace(',', '.', $value);
            } else {
                // Koma ribuan: "1,500,000"
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasDot) {
            $count = substr_count($value, '.');
            if ($count > 1) {
                // Titik berantai = ribuan: "15.000.000" -> 15000000
                $value = str_replace('.', '', $value);
            } elseif (! str_starts_with($value, '0.')) {
                $lastPart = substr($value, strrpos($value, '.') + 1);
                if (strlen($lastPart) === 3) {
                    // "500.000" / "1.500" = pemisah ribuan (konvensi ID)
                    $value = str_replace('.', '', $value);
                }
                // else: titik desimal biasa "1.50"
            }
            // "0.5" = desimal, biarkan
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    /**
     * Normalisasi tanggal: "2025-01-31" as-is; "31/01/2025" atau
     * "31-01-2025" -> "2025-01-31". Return null jika tidak valid.
     */
    public static function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // ISO sudah benar
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        // DD/MM/YYYY atau DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $value, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $date = "{$m[3]}-{$month}-{$day}";
            if (strtotime($date) !== false) {
                return $date;
            }
        }

        // YYYY/MM/DD
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $value, $m)) {
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $day = str_pad($m[3], 2, '0', STR_PAD_LEFT);
            $date = "{$m[1]}-{$month}-{$day}";
            if (strtotime($date) !== false) {
                return $date;
            }
        }

        return null;
    }

    private static function detectDelimiter(array $lines): string
    {
        $sample = implode("\n", array_slice($lines, 0, 5));

        $tab = substr_count($sample, "\t");
        $semicolon = substr_count($sample, ';');
        $comma = substr_count($sample, ',');

        if ($tab > 0) {
            return "\t";
        }
        if ($semicolon > 0) {
            return ';';
        }
        if ($comma > 0) {
            return ',';
        }

        return "\t";
    }
}
