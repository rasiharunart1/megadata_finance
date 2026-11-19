<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Memeriksa integritas seluruh arsip log: hash dan ukuran tiap berkas dicocokkan dengan manifest-nya,
 * dan jumlah baris dihitung ulang dari isi berkas. Jalankan berkala (mis. mingguan) dan minimal sekali setahun.
 */
class VerifyArchivedLogs extends Command
{
    protected $signature = 'logs:verify {--scope= : Batasi ke satu cakupan, mis. platform atau tenant-12}';

    protected $description = 'Verifikasi hash dan jumlah baris seluruh arsip log aktivitas terhadap manifest';

    public function handle(): int
    {
        $disk = Storage::disk(config('archive.disk'));
        $manifests = collect($disk->allFiles(config('archive.path')))
            ->filter(fn (string $file) => str_ends_with($file, '.manifest.json'))
            ->sort()
            ->values();

        if ($manifests->isEmpty()) {
            $this->info('Belum ada arsip.');

            return self::SUCCESS;
        }

        $problems = 0;
        $checked = 0;

        foreach ($manifests as $manifestPath) {
            $manifest = json_decode((string) $disk->get($manifestPath), true);
            $dataPath = substr($manifestPath, 0, -strlen('.manifest.json'));

            if ($this->option('scope') && ($manifest['scope'] ?? null) !== $this->option('scope')) {
                continue;
            }

            $checked++;

            if (! is_array($manifest) || ! $disk->exists($dataPath)) {
                $this->error("HILANG    {$dataPath}");
                $problems++;

                continue;
            }

            [$sha, $rows, $bytes] = $this->inspect($disk, $dataPath);

            if (! hash_equals((string) $manifest['sha256'], $sha) || (int) $manifest['bytes'] !== $bytes) {
                $this->error("HASH BEDA {$dataPath}");
                $problems++;
            } elseif ((int) $manifest['rows'] !== $rows) {
                $this->error("BARIS BEDA {$dataPath} (manifest {$manifest['rows']}, isi {$rows})");
                $problems++;
            } else {
                $this->line("OK        {$dataPath} ({$rows} baris)");
            }
        }

        $this->newLine();
        $this->{$problems > 0 ? 'error' : 'info'}("{$checked} berkas diperiksa, {$problems} bermasalah.");

        return $problems > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: int, 2: int} sha256, jumlah baris, ukuran byte
     */
    private function inspect($disk, string $path): array
    {
        $temp = tempnam(sys_get_temp_dir(), 'logver');

        try {
            $read = $disk->readStream($path);
            $write = fopen($temp, 'wb');
            stream_copy_to_stream($read, $write);
            fclose($write);
            if (is_resource($read)) {
                fclose($read);
            }

            $sha = hash_file('sha256', $temp);
            $bytes = filesize($temp);
            $rows = 0;

            $gz = @gzopen($temp, 'rb');
            if ($gz !== false) {
                while (! gzeof($gz)) {
                    $line = gzgets($gz);
                    if ($line !== false && trim($line) !== '') {
                        $rows++;
                    }
                }
                gzclose($gz);
            }

            return [$sha, $rows, $bytes];
        } finally {
            @unlink($temp);
        }
    }
}
