<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis voucher (JU/BKM/BKK/AJP/INV) dan pihak terkait ("Pembayaran dari" / "Dibayarkan kepada").
 * Nullable: jurnal lama dibiarkan apa adanya; tampilannya diturunkan dari kolom `type`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->string('voucher_type', 5)->nullable()->after('type');
            $table->string('counterparty', 150)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['voucher_type', 'counterparty']);
        });
    }
};
