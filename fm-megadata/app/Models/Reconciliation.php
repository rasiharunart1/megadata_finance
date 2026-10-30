<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'journal_line_id', 'target_account_id', 'journal_entry_id', 'status',
    'confirmed_by', 'confirmed_at', 'note',
])]
class Reconciliation extends Model
{
    use BelongsToTenant, HasFactory;

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    public function journalLine(): BelongsTo
    {
        return $this->belongsTo(JournalLine::class);
    }

    public function targetAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'target_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_entry_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'confirmed_by');
    }
}
