<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'rate', 'effective_from', 'is_active'])]
class TaxRate extends Model
{
    use BelongsToTenant, HasFactory;

    protected $casts = [
        'rate' => 'decimal:6',
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];
}
