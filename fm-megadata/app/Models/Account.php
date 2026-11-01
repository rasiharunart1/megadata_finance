<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'category', 'normal_balance', 'parent_id', 'is_active', 'report_note'])]
class Account extends Model
{
    use BelongsToTenant, HasFactory;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function journalTemplateLines(): HasMany
    {
        return $this->hasMany(JournalTemplateLine::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'asset_account_id');
    }

    public function depreciationAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'accumulated_depreciation_account_id');
    }

    public function expenseAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'expense_account_id');
    }

    public function reconciliationTargets(): HasMany
    {
        return $this->hasMany(Reconciliation::class, 'target_account_id');
    }

    /**
     * Akun masih direferensikan master data lain (template jurnal, aset,
     * rekonsiliasi) — FK restrict sehingga tidak boleh dihapus permanen.
     * Semantik: dinonaktifkan agar referensi tetap utuh.
     */
    public function isReferencedByMasterData(): bool
    {
        return $this->journalTemplateLines()->exists()
            || $this->assets()->exists()
            || $this->depreciationAssets()->exists()
            || $this->expenseAssets()->exists()
            || $this->reconciliationTargets()->exists();
    }
}
