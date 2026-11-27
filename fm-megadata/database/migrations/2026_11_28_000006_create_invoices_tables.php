<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoice (template Excel, sheet Invoice) + item. Setiap invoice membuat satu jurnal INV
 * (D Piutang / K akun per item). journals.invoice_id = invoice yang dirujuk Bukti Kas Masuk pelunasan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('invoice_no', 30);
            $table->string('order_no', 60)->nullable();
            $table->date('invoice_date');
            $table->string('customer_name', 150);
            $table->text('customer_address')->nullable();
            $table->foreignId('receivable_account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('total', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('active'); // active | cancelled
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'invoice_no']);
            $table->index(['tenant_id', 'invoice_date']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_order');
            $table->string('description', 255);
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('amount', 18, 2);
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->timestamps();

            $table->index('invoice_id');
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('counterparty')->constrained('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
