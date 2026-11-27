<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * FIN-002: kolom tax_rates.rate memakai SATU satuan = pecahan (0.11 untuk 11%).
     *
     * Dulu form mengisi persen (11) dan seeder mengisi pecahan (0.11); pembaca menebak dengan "> 1".
     * Baris dengan nilai > 1 jelas persen (pecahan > 100% mustahil) dan dibagi 100.
     * Baris dengan nilai 0.2–1 TIDAK diubah karena ambigu (mis. "0.5" bisa 0,5% yang diketik di form
     * atau 50% pecahan); baris itu dicatat di log sebagai peringatan untuk dicek manual lewat menu Pajak.
     * Nilai lama dicatat di log agar bisa dipulihkan. Backup database tetap wajib sebelum migrate.
     */
    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('tax_rates')->where('rate', '>', 1)->orderBy('id')->get() as $row) {
                $new = bcdiv((string) $row->rate, '100', 6);
                DB::table('tax_rates')->where('id', $row->id)->update(['rate' => $new, 'updated_at' => now()]);

                Log::info('FIN-002 tarif pajak dinormalkan ke pecahan', [
                    'id' => $row->id, 'tenant_id' => $row->tenant_id ?? null, 'name' => $row->name,
                    'sebelum' => (string) $row->rate, 'sesudah' => $new,
                ]);
            }

            foreach (DB::table('tax_rates')->where('rate', '>=', 0.2)->where('rate', '<=', 1)->orderBy('id')->get() as $row) {
                Log::warning('FIN-002 tarif pajak ambigu (0.2–1), cek manual di menu Pajak: nilai tersimpan = pecahan', [
                    'id' => $row->id, 'tenant_id' => $row->tenant_id ?? null, 'name' => $row->name, 'rate' => (string) $row->rate,
                ]);
            }
        });
    }

    /**
     * Tidak dapat dibalik otomatis (tidak diketahui baris mana yang tadinya persen).
     * Pulihkan dari backup atau dari log "FIN-002 tarif pajak dinormalkan ke pecahan".
     */
    public function down(): void {}
};
