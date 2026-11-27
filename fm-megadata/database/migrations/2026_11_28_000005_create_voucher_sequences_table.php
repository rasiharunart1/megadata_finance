<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penghitung nomor voucher per (perusahaan, awalan, periode reset). Baris dikunci (lockForUpdate)
 * saat nomor diambil sehingga dua permintaan bersamaan tidak mendapat nomor sama.
 * period_key = "2026" (reset tahunan, default) atau "2026-08" (reset bulanan, config finance.voucher_reset).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('prefix', 10);
            $table->string('period_key', 7);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'prefix', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_sequences');
    }
};
