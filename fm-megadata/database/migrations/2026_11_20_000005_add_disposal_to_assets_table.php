<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda pelepasan (penjualan/penghapusan) aset beserta jurnalnya.
     */
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->date('disposed_at')->nullable()->after('is_active');
            $table->decimal('disposal_proceeds', 15, 2)->nullable()->after('disposed_at');
            $table->foreignId('disposal_journal_id')->nullable()->after('disposal_proceeds')->constrained('journals')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disposal_journal_id');
            $table->dropColumn(['disposed_at', 'disposal_proceeds']);
        });
    }
};
