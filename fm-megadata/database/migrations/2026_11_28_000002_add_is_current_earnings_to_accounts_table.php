<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda akun "Laba Periode Berjalan" (template: 300005). Nilainya dihitung sistem dari akun
 * pendapatan & beban, tidak diinput lewat jurnal manual (diblokir di JournalService, Fase 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_current_earnings')->default(false)->after('is_retained_earnings');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('is_current_earnings');
        });
    }
};
