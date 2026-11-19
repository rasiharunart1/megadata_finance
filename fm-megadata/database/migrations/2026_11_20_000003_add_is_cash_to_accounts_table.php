<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda akun kas/bank untuk Laporan Arus Kas. Data lama diisi dari nama akun.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_cash')->default(false)->after('is_retained_earnings');
        });

        DB::table('accounts')
            ->where('category', 'aset_lancar')
            ->where(function ($q) {
                foreach (['kas', 'bank', 'giro', 'bca', 'bri', 'bni', 'mandiri'] as $keyword) {
                    $q->orWhereRaw('LOWER(name) LIKE ?', ["%{$keyword}%"]);
                }
            })
            ->update(['is_cash' => true]);
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('is_cash');
        });
    }
};
