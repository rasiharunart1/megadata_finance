<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Memindahkan log aktivitas lama ke arsip JSONL.gz yang terverifikasi.
 *
 * Alur per (bulan, cakupan): tulis berkas sementara -> unggah ke disk arsip ->
 * baca ulang dan cocokkan hash -> tulis manifest -> baru hapus baris dari database.
 * Cakupan 'platform' memuat log is_platform atau tanpa perusahaan; sisanya per perusahaan,
 * sehingga isolasi log Super Admin tetap terjaga di arsip.
 */
class ArchiveActivityLogs extends Command
{
    protected $signature = 'logs:archive
                            {--months= : Simpan sekian bulan terakhir di database (default config archive.keep_months)}
                            {--dry-run : Hanya tampilkan rencana, tidak menulis atau menghapus apa pun}';

    protected $description = 'Arsipkan log aktivitas lama ke berkas JSONL.gz terverifikasi lalu hapus dari database';

    public function handle(): int
    {
        $keepMonths = max(1, (int) ($this->option('months') ?: config('archive.keep_months')));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = Carbon::now()->startOfMonth()->subMonths($keepMonths);

        $oldest = DB::table('activity_log')->where('created_at', '<', $cutoff)->min('created_at');
        if ($oldest === null) {
            $this->info('Tidak ada log yang perlu diarsipkan.');

            return self::SUCCESS;
        }

        $disk = Storage::disk(config('archive.disk'));
        $archived = 0;
        $failed = 0;

        for ($month = Carbon::parse($oldest)->startOfMonth(); $month->lt($cutoff); $month->addMonth()) {
            $start = $month->copy();
            $end = $month->copy()->addMonth();

            foreach ($this->scopesFor($start, $end) as $scope) {
                $count = $this->scopeQuery($scope, $start, $end)->count();
                if ($count === 0) {
                    continue;
                }

                $label = sprintf('%s %s (%d baris)', $start->format('Y-m'), $scope, $count);

                if ($dryRun) {
                    $this->line("[dry-run] Akan mengarsipkan {$label}");

                    continue;
                }

                try {
                    $this->archiveScope($disk, $scope, $start, $end);
                    $this->info("Diarsipkan {$label}");
                    $archived++;
                } catch (\Throwable $e) {
                    $this->error("GAGAL {$label}: {$e->getMessage()}");
                    $failed++;
                }
            }
        }

        $this->newLine();
        $this->info($dryRun ? 'Dry-run selesai.' : "Selesai: {$archived} berkas diarsipkan, {$failed} gagal.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array<int, string> 'platform' dan/atau 'tenant-{id}'
     */
    private function scopesFor(Carbon $start, Carbon $end): array
    {
        $scopes = [];

        $hasPlatform = DB::table('activity_log')
            ->whereBetween('created_at', [$start, $end->copy()->subSecond()])
            ->where(fn ($q) => $q->where('is_platform', true)->orWhereNull('tenant_id'))
            ->exists();
        if ($hasPlatform) {
            $scopes[] = 'platform';
        }

        $tenantIds = DB::table('activity_log')
            ->whereBetween('created_at', [$start, $end->copy()->subSecond()])
            ->where('is_platform', false)
            ->whereNotNull('tenant_id')
            ->distinct()
            ->pluck('tenant_id');

        foreach ($tenantIds as $tenantId) {
            $scopes[] = 'tenant-'.$tenantId;
        }

        return $scopes;
    }

    private function scopeQuery(string $scope, Carbon $start, Carbon $end): Builder
    {
        $query = DB::table('activity_log')->whereBetween('created_at', [$start, $end->copy()->subSecond()]);

        if ($scope === 'platform') {
            return $query->where(fn ($q) => $q->where('is_platform', true)->orWhereNull('tenant_id'));
        }

        return $query->where('is_platform', false)->where('tenant_id', (int) substr($scope, 7));
    }

    private function archiveScope($disk, string $scope, Carbon $start, Carbon $end): void
    {
        $directory = sprintf('%s/%s/%s', config('archive.path'), $start->format('Y'), $start->format('m'));
        $part = 1;
        while ($disk->exists(sprintf('%s/%s.part-%d.jsonl.gz', $directory, $scope, $part))) {
            $part++;
        }
        $path = sprintf('%s/%s.part-%d.jsonl.gz', $directory, $scope, $part);

        $temp = tempnam(sys_get_temp_dir(), 'logarc');
        $handle = gzopen($temp, 'wb9');
        if ($handle === false) {
            throw new \RuntimeException('Tidak bisa membuat berkas sementara.');
        }

        $rows = 0;
        $minId = null;
        $maxId = null;

        try {
            $this->scopeQuery($scope, $start, $end)->orderBy('id')->chunkById(config('archive.chunk'), function ($chunk) use ($handle, &$rows, &$minId, &$maxId) {
                foreach ($chunk as $row) {
                    gzwrite($handle, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
                    $rows++;
                    $minId ??= $row->id;
                    $maxId = $row->id;
                }
            });
            gzclose($handle);

            $sha = hash_file('sha256', $temp);
            $bytes = filesize($temp);

            $stream = fopen($temp, 'rb');
            $disk->writeStream($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            $this->assertStoredCopyMatches($disk, $path, $sha, $bytes);

            $manifest = [
                'file' => basename($path),
                'scope' => $scope,
                'month' => $start->format('Y-m'),
                'part' => $part,
                'rows' => $rows,
                'min_id' => $minId,
                'max_id' => $maxId,
                'sha256' => $sha,
                'bytes' => $bytes,
                'schema_version' => config('archive.schema_version'),
                'created_at' => now()->toIso8601String(),
            ];
            $disk->put($path.'.manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } finally {
            if (is_resource($handle)) {
                gzclose($handle);
            }
            @unlink($temp);
        }

        // Verifikasi lolos: baru hapus baris yang sudah diarsipkan (per potongan id).
        $this->scopeQuery($scope, $start, $end)->whereBetween('id', [$minId, $maxId])->orderBy('id')->select('id')->chunkById(config('archive.chunk'), function ($chunk) {
            DB::table('activity_log')->whereIn('id', $chunk->pluck('id'))->delete();
        });
    }

    private function assertStoredCopyMatches($disk, string $path, string $sha, int $bytes): void
    {
        if ($disk->size($path) !== $bytes) {
            throw new \RuntimeException('Ukuran berkas arsip tidak cocok setelah diunggah.');
        }

        $read = $disk->readStream($path);
        $context = hash_init('sha256');
        hash_update_stream($context, $read);
        if (is_resource($read)) {
            fclose($read);
        }

        if (! hash_equals($sha, hash_final($context))) {
            throw new \RuntimeException('Hash berkas arsip tidak cocok setelah diunggah.');
        }
    }
}
