<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->foreignId('asset_account_id')->constrained('accounts');
            $table->foreignId('accumulated_depreciation_account_id')->constrained('accounts');
            $table->foreignId('expense_account_id')->constrained('accounts');
            $table->decimal('acquisition_cost', 15, 2);
            $table->date('acquisition_date');
            $table->unsignedInteger('useful_life_months');
            $table->decimal('salvage_value', 15, 2)->default(0);
            $table->string('method', 20)->default('straight_line');
            $table->decimal('monthly_depreciation', 15, 2)->nullable();
            $table->date('depreciation_start_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
