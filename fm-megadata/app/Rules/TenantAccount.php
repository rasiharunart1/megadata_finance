<?php

namespace App\Rules;

use App\Models\Account;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * FIN-018: akun harus milik perusahaan aktif. Pengganti `exists:accounts,id`, yang memeriksa seluruh tabel
 * tanpa filter perusahaan sehingga ID akun perusahaan lain lolos validasi (dan bisa tersimpan di aset/template).
 * Query lewat model Account sehingga global scope perusahaan berlaku.
 */
class TenantAccount implements ValidationRule
{
    public function __construct(private readonly bool $activeOnly = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = is_numeric($value) && Account::query()
            ->whereKey((int) $value)
            ->when($this->activeOnly, fn ($q) => $q->where('is_active', true))
            ->exists();

        if (! $exists) {
            $fail('Akun tidak ditemukan di perusahaan ini.');
        }
    }
}
