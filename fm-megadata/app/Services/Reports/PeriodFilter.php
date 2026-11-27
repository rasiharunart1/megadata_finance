<?php

namespace App\Services\Reports;

use App\Models\Period;
use App\Support\IndoDate;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Filter periode laporan: tahun buku + bulan + mode (Bulanan / Tahunan).
 *
 * Template Excel memfilter hanya dengan MONTH() tanpa tahun (Agustus 2025 tercampur Agustus 2026);
 * di sini rentang selalu berupa tanggal lengkap.
 * - Bulanan: 1 s.d. akhir bulan terpilih.
 * - Tahunan: 1 Januari s.d. 31 Desember tahun buku (= YTD setahun penuh).
 * Laporan posisi (Neraca, Perubahan Modal) memakai asOf(): akhir bulan terpilih, atau 31 Desember untuk Tahunan.
 */
final class PeriodFilter
{
    public const MONTHLY = 'monthly';

    public const YEARLY = 'yearly';

    private function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly string $mode,
    ) {}

    public static function monthly(int $year, int $month): self
    {
        return new self($year, max(1, min(12, $month)), self::MONTHLY);
    }

    public static function yearly(int $year): self
    {
        return new self($year, 12, self::YEARLY);
    }

    /**
     * Dari query string: year, month, mode (monthly|yearly). Default: periode laporan bawaan aplikasi.
     */
    public static function fromRequest(Request $request): self
    {
        $default = Period::query()->exists() ? Period::defaultReportPeriod() : null;
        $year = (int) $request->input('year', $default?->year ?? now()->year);
        $month = (int) $request->input('month', $default?->month ?? now()->month);

        return $request->input('mode') === self::YEARLY ? self::yearly($year) : self::monthly($year, $month);
    }

    public function isYearly(): bool
    {
        return $this->mode === self::YEARLY;
    }

    /** Tanggal awal rentang (inklusif). */
    public function from(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year, $this->isYearly() ? 1 : $this->month, 1)->startOfDay();
    }

    /** Tanggal akhir rentang (inklusif). */
    public function to(): CarbonImmutable
    {
        return $this->isYearly()
            ? CarbonImmutable::create($this->year, 12, 31)->startOfDay()
            : CarbonImmutable::create($this->year, $this->month, 1)->endOfMonth()->startOfDay();
    }

    /** Tanggal posisi untuk Neraca / Perubahan Modal. */
    public function asOf(): CarbonImmutable
    {
        return $this->to();
    }

    public function yearStart(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year, 1, 1)->startOfDay();
    }

    /** Periode akuntansi akhir rentang (dipakai aturan buku archived). */
    public function targetPeriod(): ?Period
    {
        return Period::where('year', $this->year)->where('month', $this->to()->month)->first();
    }

    public function label(): string
    {
        return IndoDate::periodLabel($this->year, $this->isYearly() ? null : $this->month);
    }

    public function asOfLabel(): string
    {
        return IndoDate::asOfLabel($this->year, $this->to()->month);
    }

    /** @return array{year: int, month: int, mode: string} */
    public function toQuery(): array
    {
        return ['year' => $this->year, 'month' => $this->month, 'mode' => $this->mode];
    }

    public function slug(): string
    {
        return $this->isYearly() ? (string) $this->year : sprintf('%04d-%02d', $this->year, $this->month);
    }

    public static function parseDate(string $date): Carbon
    {
        return Carbon::parse($date)->startOfDay();
    }
}
