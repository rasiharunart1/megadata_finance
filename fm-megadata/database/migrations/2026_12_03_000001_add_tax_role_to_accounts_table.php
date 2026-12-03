<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FIN-013: peran pajak per akun, menggantikan kode akun pajak yang ditulis di kode program.
 * Setiap perusahaan menandai sendiri akun PPN Masukan, PPN Keluaran, Hutang BHP USO, dan Beban BHP USO.
 *
 * Perusahaan lama yang memakai kode bawaan (1-10500, 2-20500, 2-20400, 9-90000) langsung ditandai,
 * sehingga kalkulator pajak mereka tetap berjalan tanpa pengaturan ulang.
 */
return new class extends Migration
{
    /** Salinan beku pemetaan lama TaxCalculationService per 2026-12-03. */
    private const LEGACY_CODES = [
        'ppn_in' => '1-10500',
        'ppn_out' => '2-20500',
        'bhp_payable' => '2-20400',
        'bhp_expense' => '9-90000',
    ];

    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('tax_role', 20)->nullable()->after('cash_flow_activity');
        });

        foreach (self::LEGACY_CODES as $role => $code) {
            // Kode akun unik per perusahaan, jadi paling banyak satu akun per perusahaan per peran.
            DB::table('accounts')->where('code', $code)->update(['tax_role' => $role]);
        }

        Schema::table('accounts', function (Blueprint $table) {
            $table->unique(['tenant_id', 'tax_role']);
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'tax_role']);
            $table->dropColumn('tax_role');
        });
    }
};
