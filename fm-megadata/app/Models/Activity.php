<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return array_merge(parent::casts(), ['is_platform' => 'boolean']);
    }

    /**
     * Isolasi log platform:
     * - saat log dibuat, tandai is_platform bila pelakunya Super Admin SaaS atau modul 'platform';
     * - setiap query oleh pengguna non-Super Admin otomatis hanya melihat log non-platform,
     *   sehingga admin/owner perusahaan tidak bisa melacak aktivitas Super Admin lewat halaman mana pun.
     * Super Admin (dan proses tanpa pengguna login, mis. console) tidak dibatasi.
     */
    protected static function booted(): void
    {
        static::creating(function (self $activity) {
            $activity->properties = static::slimProperties($activity->properties?->toArray() ?? []);

            if (! $activity->is_platform) {
                $activity->is_platform = $activity->log_name === 'platform' || static::causerIsSuperAdmin($activity);
            }
        });

        static::addGlobalScope('hide_platform_actor', function (Builder $builder) {
            $viewer = auth()->user();

            if ($viewer !== null && ! $viewer->isSuperAdmin()) {
                $builder->where($builder->getModel()->getTable().'.is_platform', false);
            }
        });
    }

    public const MAX_STRING_LENGTH = 500;

    public const MAX_ARRAY_ITEMS = 50;

    public const MAX_PROPERTIES_BYTES = 16000;

    /**
     * Mencegah tabel log membengkak: teks panjang dipotong, daftar besar dipangkas,
     * dan payload yang masih terlalu besar diringkas menjadi daftar kunci saja.
     *
     * @param  array<string|int, mixed>  $properties
     * @return array<string|int, mixed>
     */
    public static function slimProperties(array $properties): array
    {
        $slim = static::slimValue($properties);

        if (strlen((string) json_encode($slim)) > self::MAX_PROPERTIES_BYTES) {
            return ['_dipotong' => true, 'kunci' => array_slice(array_keys($properties), 0, self::MAX_ARRAY_ITEMS)];
        }

        return $slim;
    }

    private static function slimValue(mixed $value): mixed
    {
        if (is_string($value) && mb_strlen($value) > self::MAX_STRING_LENGTH) {
            return mb_substr($value, 0, self::MAX_STRING_LENGTH).'…[dipotong]';
        }

        if (is_array($value)) {
            $total = count($value);
            $items = array_slice($value, 0, self::MAX_ARRAY_ITEMS, true);
            $items = array_map(fn ($item) => static::slimValue($item), $items);

            if ($total > self::MAX_ARRAY_ITEMS) {
                $items['_dipotong'] = $total - self::MAX_ARRAY_ITEMS;
            }

            return $items;
        }

        return $value;
    }

    protected static function causerIsSuperAdmin(self $activity): bool
    {
        if ($activity->causer_type !== User::class || $activity->causer_id === null) {
            return false;
        }

        $viewer = auth()->user();
        if ($viewer !== null && (int) $viewer->getAuthIdentifier() === (int) $activity->causer_id) {
            return $viewer->isSuperAdmin();
        }

        return User::withoutGlobalScopes()->whereKey($activity->causer_id)->value('role') === 'super_admin';
    }

    /**
     * Scope eksplisit (defense-in-depth) untuk menyembunyikan log platform dari log perusahaan.
     */
    public function scopeHideSuperAdmin(Builder $query): Builder
    {
        return $query->where($this->getTable().'.is_platform', false);
    }

    /**
     * Filter berdasarkan role pengguna pelaku (causer).
     */
    public function scopeByCauserRole(Builder $query, ?string $role): Builder
    {
        if (! in_array($role, ['super_admin', 'admin', 'owner'], true)) {
            return $query;
        }

        $ids = User::withoutGlobalScopes()->where('role', $role)->pluck('id');

        return $query->where('causer_type', User::class)->whereIn('causer_id', $ids);
    }

    /**
     * Filter rentang waktu. Nilai berupa tanggal (Y-m-d) mencakup seluruh hari;
     * nilai berupa tanggal-jam (datetime-local) dipakai persis.
     */
    public function scopeBetweenTimestamps(Builder $query, ?string $from, ?string $to): Builder
    {
        $parse = function (?string $value, bool $end): ?Carbon {
            if ($value === null || trim($value) === '') {
                return null;
            }

            try {
                $date = Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }

            $dateOnly = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value));

            return $dateOnly ? ($end ? $date->endOfDay() : $date->startOfDay()) : $date;
        };

        if ($start = $parse($from, false)) {
            $query->where('created_at', '>=', $start);
        }
        if ($stop = $parse($to, true)) {
            $query->where('created_at', '<=', $stop);
        }

        return $query;
    }

    /**
     * Scope untuk mengambil log platform SaaS (tanpa tenant).
     */
    public function scopePlatformOnly(Builder $query): Builder
    {
        return $query->whereNull('tenant_id');
    }

    /**
     * Scope untuk mengambil log tenant spesifik atau semua tenant.
     */
    public function scopeForTenant(Builder $query, ?int $tenantId = null): Builder
    {
        if ($tenantId === null) {
            return $query->whereNotNull('tenant_id');
        }

        return $query->where('tenant_id', $tenantId);
    }
}
