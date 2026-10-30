<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pejabat tanda tangan laporan (NERACA r59-64, LABA RUGI r123-128)
        Schema::create('signatories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('position');
            $table->enum('role_type', ['maker', 'approver']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Catatan per baris laporan (LABA RUGI kolom K)
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('report_note')->nullable()->after('is_active');
        });

        // Sub-referensi baris jurnal (Jurnal kolom F, mis. 1-10002-1)
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->string('ref', 30)->nullable()->after('description');
        });

        // Kuantitas aset (JURNAL PUSKO kolom H-J: 53 km backbone, 7 km homepass)
        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('quantity', 12, 2)->default(1)->after('name');
            $table->string('unit', 20)->nullable()->after('quantity');
            $table->decimal('unit_price', 15, 2)->nullable()->after('unit');
        });

        // Rekonsiliasi dana belum konfirmasi (NERACA DISESUAIKAN kolom L-N, akun 2-20601)
        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_account_id')->nullable()->constrained('accounts');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // Penyesuaian versi BUMDes (LABA RUGI kolom G, NERACA kolom N/O)
        Schema::create('bumdes_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->decimal('adjustment', 15, 2);
            $table->string('note')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bumdes_adjustments');
        Schema::dropIfExists('reconciliations');
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'unit', 'unit_price']);
        });
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->dropColumn('ref');
        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('report_note');
        });
        Schema::dropIfExists('signatories');
    }
};
