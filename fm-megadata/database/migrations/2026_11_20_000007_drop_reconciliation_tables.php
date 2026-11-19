<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur Rekonsiliasi Dana dan Rekonsiliasi Bank dihapus dari aplikasi:
     * keduanya bergantung pada kode akun khusus (2-20601, 1-100%) yang tidak
     * berlaku untuk semua jenis perusahaan.
     */
    public function up(): void
    {
        Schema::dropIfExists('bank_reconciliation_items');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('reconciliations');
    }

    public function down(): void
    {
        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('journal_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_account_id')->nullable()->constrained('accounts');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('confirmed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('bank_balance', 20, 2);
            $table->decimal('book_balance', 20, 2);
            $table->decimal('difference', 20, 2);
            $table->string('status', 20)->default('draft');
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
            $table->string('type', 30);
            $table->string('description');
            $table->decimal('amount', 20, 2);
            $table->string('side', 30);
            $table->foreignId('journal_line_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }
};
