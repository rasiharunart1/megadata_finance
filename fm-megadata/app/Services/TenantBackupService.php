<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;

/**
 * Backup data tenant ke file JSON di storage/app/backups.
 * File backup sengaja disimpan di disk (bukan DB) supaya
 * tetap utuh saat data tenant di-wipe saat reset.
 */
class TenantBackupService
{
    /** Disk tempat backup disimpan. */
    protected string $disk = 'local';

    /**
     * Tabel tenant-scoped yang di-export, urut sesuai dependensi.
     * Kolom: [tabel, kolom FK ke tenant].
     */
    protected array $tables = [
        ['users', 'tenant_id'],
        ['accounts', 'tenant_id'],
        ['cash_flow_codes', 'tenant_id'],
        ['periods', 'tenant_id'],
        ['tax_rates', 'tenant_id'],
        ['journal_templates', 'tenant_id'],
        ['journal_template_lines', 'tenant_id'],
        ['journals', 'tenant_id'],
        ['journal_lines', 'tenant_id'],
        ['invoices', 'tenant_id'],
        ['invoice_items', 'tenant_id'],
        ['voucher_sequences', 'tenant_id'],
        ['assets', 'tenant_id'],
        ['signatories', 'tenant_id'],
        ['activity_log', 'tenant_id'],
    ];

    /**
     * Buat backup penuh tenant sekarang.
     *
     * @return array{filename: string, path: string, size: int, created_at: string, counts: array<string, int>}
     */
    public function create(Tenant $tenant): array
    {
        $filename = 'backup-'.now()->format('Y-m-d-His').'.json';
        $relative = "backups/tenant-{$tenant->id}/{$filename}";

        $payload = [
            'meta' => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'tenant_slug' => $tenant->slug,
                'created_at' => now()->toIso8601String(),
                'app_version' => config('app.version', '1.0'),
            ],
            'tables' => [],
        ];

        foreach ($this->tables as [$table, $column]) {
            $rows = \DB::table($table)->where($column, $tenant->id)->get();

            $payload['tables'][$table] = [
                'tenant_column' => $column,
                'count' => $rows->count(),
                'rows' => $rows->map(fn ($row) => (array) $row)->values()->all(),
            ];
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        if ($json === false) {
            throw new \RuntimeException('Gagal meng-encode backup tenant ke JSON.');
        }

        if (! Storage::disk($this->disk)->put($relative, $json)) {
            throw new \RuntimeException('Gagal menulis file backup ke disk.');
        }

        return [
            'filename' => $filename,
            'path' => $relative,
            'size' => strlen($json),
            'created_at' => now()->toIso8601String(),
            'counts' => collect($payload['tables'])
                ->map(fn ($t) => $t['count'])
                ->all(),
        ];
    }

    /**
     * Daftar backup yang tersedia untuk tenant, terbaru dulu.
     *
     * @return array<int, array{filename: string, size: int, modified: string}>
     */
    public function list(Tenant $tenant): array
    {
        $dir = "backups/tenant-{$tenant->id}";

        $files = Storage::disk($this->disk)->files($dir);

        return collect($files)
            ->map(function ($file) {
                $filename = basename($file);

                return [
                    'filename' => $filename,
                    'size' => Storage::disk($this->disk)->size($file),
                    'modified' => Storage::disk($this->disk)->lastModified($file),
                ];
            })
            ->sortByDesc('modified')
            ->values()
            ->all();
    }

    /**
     * Path absolut file backup — hanya jika filename valid
     * (proteksi path traversal: harus persis salah satu file di list()).
     */
    public function path(Tenant $tenant, string $filename): string
    {
        $valid = collect($this->list($tenant))
            ->pluck('filename')
            ->contains($filename);

        if (! $valid) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return Storage::disk($this->disk)->path("backups/tenant-{$tenant->id}/{$filename}");
    }
}
