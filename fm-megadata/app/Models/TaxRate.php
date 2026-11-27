<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'rate', 'effective_from', 'is_active'])]
class TaxRate extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * Satuan tunggal kolom `rate` = PECAHAN (0.11 untuk 11%) — FIN-002.
     * Form/bulk memakai persen; konversi hanya lewat helper ini.
     */
    public static function percentToFraction(string|int|float $percent): string
    {
        return bcdiv(number_format((float) $percent, 4, '.', ''), '100', 6);
    }

    /** Tarif dalam persen untuk tampilan/form (0.110000 -> "11"; 0.0175 -> "1.75"). */
    public function getRatePercentAttribute(): string
    {
        $percent = bcmul((string) $this->attributes['rate'], '100', 4);

        return str_contains($percent, '.') ? rtrim(rtrim($percent, '0'), '.') : $percent;
    }

    protected $casts = [
        'rate' => 'decimal:6',
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];
}
