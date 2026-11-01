<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur Penyesuaian BUMDes dihapus — fokus pada transformasi
     * inti pengolahan data (COA, Jurnal, Buku Besar, Neraca,
     * Laba Rugi) sesuai workbook Excel sumber.
     */
    public function up(): void
    {
        Schema::dropIfExists('bumdes_adjustments');
    }

    public function down(): void
    {
        // Tidak perlu recreate — fitur dihapus permanen.
    }
};
