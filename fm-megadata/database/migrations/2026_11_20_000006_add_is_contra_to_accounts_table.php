<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kategori yang saldo normalnya Debit; kategori lain Kredit (lihat Account::normalBalanceFor). */
    private const DEBIT_CATEGORIES = ['aset_lancar', 'aset_tidak_lancar', 'biaya_produksi', 'biaya_operasional', 'beban_lain'];

    /**
     * Penanda akun pengurang (contra): saldo normalnya sengaja berlawanan dengan kategorinya,
     * mis. Akumulasi Penyusutan (aset, saldo normal Kredit). Data lama yang sudah berlawanan
     * ditandai otomatis agar tetap valid.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_contra')->default(false)->after('normal_balance');
        });

        DB::table('accounts')->where('normal_balance', 'K')->whereIn('category', self::DEBIT_CATEGORIES)->update(['is_contra' => true]);
        DB::table('accounts')->where('normal_balance', 'D')->whereNotIn('category', self::DEBIT_CATEGORIES)->update(['is_contra' => true]);
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('is_contra');
        });
    }
};
