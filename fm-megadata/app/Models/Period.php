<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['year', 'month', 'status'])]
class Period extends Model
{
    use BelongsToTenant, HasFactory;

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function label(): string
    {
        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return ($months[(int) $this->month] ?? (string) $this->month).' '.$this->year;
    }

    /**
     * Periode default untuk halaman laporan: periode terbaru yang sudah
     * diproses (closed/adjustment/archived) dan berisi jurnal approved.
     * Fallback: periode apa pun berisi jurnal approved, lalu bulan berjalan.
     * Laporan biasanya dilihat untuk periode yang sudah selesai, bukan
     * bulan berjalan yang mungkin masih kosong.
     */
    public static function defaultReportPeriod(): self
    {
        $withApprovedJournals = fn ($query) => $query->whereHas(
            'journals',
            fn ($q) => $q->where('status', 'approved')
        );

        return static::query()
            ->where($withApprovedJournals)
            ->whereNotIn('status', ['open'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first()
            ?? static::query()
                ->where($withApprovedJournals)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->first()
            ?? static::query()
                ->where('year', now()->year)
                ->where('month', now()->month)
                ->first()
            ?? static::query()->orderByDesc('year')->orderByDesc('month')->firstOrFail();
    }
}
