<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FIN-004: jurnal penyusutan ditautkan ke asetnya lewat kolom journals.asset_id (sebelumnya hanya
     * lewat teks "[KODE]" di keterangan, sehingga mengedit keterangan mengubah akumulasi penyusutan).
     *
     * Hanya MENAMBAH kolom nullable; tidak ada kolom/angka uang yang diubah. Backfill: jurnal bertipe
     * depreciation dalam tenant yang sama ditautkan bila "[KODE]" cocok dengan TEPAT SATU aset.
     * Yang tidak cocok atau ambigu dibiarkan (asset_id kosong) dan dicatat di log untuk dicek manual.
     * Backup database wajib sebelum migrate; bandingkan akumulasi penyusutan per aset sebelum/sesudah.
     */
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->after('type')->constrained('assets')->nullOnDelete();
            $table->index('asset_id');
        });

        DB::transaction(function () {
            $assetsByTenant = DB::table('assets')->select('id', 'tenant_id', 'code')->get()->groupBy('tenant_id');

            DB::table('journals')->where('type', 'depreciation')->whereNull('asset_id')
                ->orderBy('id')->select('id', 'tenant_id', 'journal_no', 'description')
                ->chunkById(500, function ($journals) use ($assetsByTenant) {
                    foreach ($journals as $journal) {
                        $matches = ($assetsByTenant[$journal->tenant_id] ?? collect())
                            ->filter(fn ($asset) => str_contains((string) $journal->description, '['.$asset->code.']'))
                            ->values();

                        if ($matches->count() === 1) {
                            DB::table('journals')->where('id', $journal->id)->update(['asset_id' => $matches[0]->id]);

                            continue;
                        }

                        Log::warning('FIN-004 jurnal penyusutan tidak ditautkan ke aset (cek manual)', [
                            'journal_id' => $journal->id, 'journal_no' => $journal->journal_no,
                            'tenant_id' => $journal->tenant_id, 'jumlah_aset_cocok' => $matches->count(),
                        ]);
                    }
                });
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropIndex(['asset_id']);
            $table->dropConstrainedForeignId('asset_id');
        });
    }
};
