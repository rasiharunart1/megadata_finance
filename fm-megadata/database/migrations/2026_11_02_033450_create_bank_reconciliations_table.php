<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('bank_balance', 20, 2)->comment('Saldo per mutasi/statement bank');
            $table->decimal('book_balance', 20, 2)->comment('Saldo per buku besar app (snapshot)');
            $table->decimal('difference', 20, 2)->comment('bank_balance - book_balance');
            $table->enum('status', ['draft', 'confirmed'])->default('draft');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'account_id', 'year', 'month']);
        });

        Schema::create('bank_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('bank_reconciliation_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['outstanding_check', 'deposit_in_transit', 'bank_charge', 'bank_interest', 'book_error', 'bank_error', 'other']);
            $table->string('description');
            $table->decimal('amount', 20, 2);
            $table->enum('side', ['add_to_book', 'subtract_from_book', 'add_to_bank', 'subtract_from_bank']);
            $table->foreignId('journal_line_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliation_items');
        Schema::dropIfExists('bank_reconciliations');
    }
};
