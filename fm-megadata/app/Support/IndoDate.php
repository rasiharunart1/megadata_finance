<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Tanggal dan label periode berbahasa Indonesia (template Excel, sheet Setup kolom E):
 * "22 Agustus 2026", "Periode : 01 Agustus 2026 - 31 Agustus 2026", "Per 31 Agustus 2026".
 */
class IndoDate
{
    public const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function format(CarbonInterface|string $date, bool $padDay = false): string
    {
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $day = $padDay ? $date->format('d') : (string) $date->day;

        return $day.' '.self::MONTHS[$date->month].' '.$date->year;
    }

    /**
     * Label periode laporan. Bulan null = satu tahun buku penuh (YTD/Tahunan).
     */
    public static function periodLabel(int $year, ?int $month = null): string
    {
        $start = Carbon::create($year, $month ?? 1, 1);
        $end = $month === null ? Carbon::create($year, 12, 31) : $start->copy()->endOfMonth();

        return 'Periode : '.self::format($start, true).' - '.self::format($end, true);
    }

    /** Label posisi akhir bulan untuk Neraca dan Perubahan Modal: "Per 31 Agustus 2026". */
    public static function asOfLabel(int $year, int $month): string
    {
        return 'Per '.self::format(Carbon::create($year, $month, 1)->endOfMonth(), true);
    }
}
