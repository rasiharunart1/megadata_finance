<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unique constraint domain harus per-tenant (composite dengan tenant_id),
 * bukan global — dua tenant harus bisa punya kode akun / periode / nomor
 * jurnal yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periods', function (Blueprint $table) {
            $table->dropUnique('periods_year_month_unique');
            $table->unique(['tenant_id', 'year', 'month']);
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique('accounts_code_unique');
            $table->unique(['tenant_id', 'code']);
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropUnique('journals_journal_no_unique');
            $table->unique(['tenant_id', 'journal_no']);
        });

        Schema::table('tax_rates', function (Blueprint $table) {
            $table->dropUnique('tax_rates_name_effective_from_unique');
            $table->unique(['tenant_id', 'name', 'effective_from']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique('assets_code_unique');
            $table->unique(['tenant_id', 'code']);
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique('vendors_name_unique');
            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('periods', function (Blueprint $table) {
            $table->dropUnique('periods_tenant_id_year_month_unique');
            $table->unique(['year', 'month']);
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique('accounts_tenant_id_code_unique');
            $table->unique('code');
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropUnique('journals_tenant_id_journal_no_unique');
            $table->unique('journal_no');
        });

        Schema::table('tax_rates', function (Blueprint $table) {
            $table->dropUnique('tax_rates_tenant_id_name_effective_from_unique');
            $table->unique(['name', 'effective_from']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique('assets_tenant_id_code_unique');
            $table->unique('code');
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique('vendors_tenant_id_name_unique');
            $table->unique('name');
        });
    }
};
