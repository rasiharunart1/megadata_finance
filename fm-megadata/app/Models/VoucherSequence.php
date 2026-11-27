<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['prefix', 'period_key', 'last_number'])]
class VoucherSequence extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }
}
