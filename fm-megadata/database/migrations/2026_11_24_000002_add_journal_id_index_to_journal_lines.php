<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PERF-01: baris jurnal hampir selalu dibaca per jurnal (detail, edit, approve, join laporan).
     * Indeks gabungan (account_id, journal_id) tidak bisa dipakai untuk pencarian berdasarkan journal_id saja.
     */
    public function up(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->index('journal_id', 'journal_lines_journal_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->dropIndex('journal_lines_journal_id_index');
        });
    }
};
