<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode Arus Kas per baris jurnal. Wajib untuk baris akun Kas/Bank, dilarang untuk baris lain
 * (ditegakkan JournalService). Nullable karena jurnal lama belum punya kode (lihat command
 * finance:backfill-cash-flow-codes) dan jurnal saldo awal/penutup memang tanpa kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->foreignId('cash_flow_code_id')->nullable()->after('account_id')
                ->constrained('cash_flow_codes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_flow_code_id');
        });
    }
};
