<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'position', 'role_type', 'is_active'])]
class Signatory extends Model
{
    use BelongsToTenant, HasFactory;

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeMakers($query)
    {
        return $query->active()->where('role_type', 'maker');
    }

    public function scopeApprovers($query)
    {
        return $query->active()->where('role_type', 'approver');
    }
}
