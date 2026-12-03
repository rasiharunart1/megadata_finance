<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Perlindungan klik ganda / kirim ulang (FIN-012).
 *
 * Setiap form pembuat dokumen membawa token sekali pakai (`submission_token`); klien API boleh mengirim header
 * `Idempotency-Key`. Token diklaim secara atomik (Cache::add, aman untuk simpan bersamaan) per perusahaan,
 * pengguna, dan jenis aksi. Permintaan kedua dengan token yang sama tidak membuat data baru:
 * - bila permintaan pertama sudah selesai, kembalikan ID hasilnya (pemanggil mengarahkan ke data itu);
 * - bila masih diproses, laporkan sedang diproses.
 * Bila permintaan pertama gagal (mis. validasi), klaim dilepas sehingga pengguna bisa memperbaiki lalu kirim lagi.
 * Tanpa token, perilaku lama berlaku (tidak ada perlindungan), agar klien lama tetap jalan.
 */
class IdempotencyGuard
{
    public const PENDING = 'pending';

    private const TTL_SECONDS = 86400;

    /**
     * @template T of object
     *
     * @param  Closure(): T  $action  membuat data; hasilnya harus punya properti `id`
     * @return array{0: 'created'|'replayed'|'pending', 1: T|int|null}
     */
    public function run(string $scope, ?string $key, Closure $action): array
    {
        $key = $this->normalize($key);
        if ($key === null) {
            return ['created', $action()];
        }

        $cacheKey = $this->cacheKey($scope, $key);
        if (! Cache::add($cacheKey, self::PENDING, self::TTL_SECONDS)) {
            $stored = Cache::get($cacheKey);

            return $stored === self::PENDING || $stored === null ? ['pending', null] : ['replayed', (int) $stored];
        }

        try {
            $result = $action();
        } catch (Throwable $e) {
            Cache::forget($cacheKey);
            throw $e;
        }

        Cache::put($cacheKey, (string) $result->id, self::TTL_SECONDS);

        return ['created', $result];
    }

    private function normalize(?string $key): ?string
    {
        $key = trim((string) $key);

        return $key === '' ? null : mb_substr($key, 0, 100);
    }

    private function cacheKey(string $scope, string $key): string
    {
        return 'idempotency:'.(TenantContext::id() ?? 0).':'.(auth()->id() ?? 0).':'.$scope.':'.hash('sha256', $key);
    }
}
