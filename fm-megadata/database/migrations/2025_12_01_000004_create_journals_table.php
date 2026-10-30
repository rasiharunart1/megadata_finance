<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('journal_no', 30)->unique();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->date('transaction_date');
            // opening = jurnal saldo awal migrasi; closing = jurnal penutup ( Tutup Buku)
            $table->enum('type', ['opening', 'transaction', 'adjustment', 'closing', 'depreciation'])->default('transaction');
            $table->enum('status', ['draft', 'approved', 'rejected', 'reversed'])->default('draft');
            $table->text('description')->nullable();
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_credit', 18, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->timestamps();

            $table->index(['period_id', 'status']);
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
