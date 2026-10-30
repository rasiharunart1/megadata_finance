<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->enum('category', [
                'aset',
                'hutang',
                'ekuitas',
                'pendapatan',
                'biaya_produksi',
                'biaya_operasional',
                'pendapatan_lain',
                'beban_lain',
                'beban_bhp_uso',
            ]);
            $table->enum('normal_balance', ['D', 'K']);
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
