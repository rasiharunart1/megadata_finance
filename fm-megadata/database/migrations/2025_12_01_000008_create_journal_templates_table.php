<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('journal_template_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_template_id')->constrained('journal_templates')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('description')->nullable();
            // 'debit' | 'credit' — posisi baris dalam template
            $table->enum('side', ['debit', 'credit']);
            // fixed = nominal rupiah tetap; ratio = persen dari total jurnal (0-100)
            $table->enum('amount_type', ['fixed', 'ratio']);
            $table->decimal('amount', 18, 2);
            $table->unsignedSmallInteger('line_order');
            $table->timestamps();

            $table->index(['journal_template_id', 'line_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_template_lines');
        Schema::dropIfExists('journal_templates');
    }
};
