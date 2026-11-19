<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penimpa aktivitas Laporan Arus Kas per akun (operasi/investasi/pendanaan).
     * Kosong = ikut kategori akun. Dipakai agar pinjaman jangka panjang masuk Pendanaan.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('cash_flow_activity', 16)->nullable()->after('is_cash');
        });

        DB::table('accounts')
            ->where('category', 'hutang')
            ->where(function ($q) {
                foreach (['pinjaman', 'kredit bank', 'leasing', 'hutang bank', 'jangka panjang', 'pemegang saham'] as $keyword) {
                    $q->orWhereRaw('LOWER(name) LIKE ?', ["%{$keyword}%"]);
                }
            })
            ->update(['cash_flow_activity' => 'pendanaan']);
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('cash_flow_activity');
        });
    }
};
