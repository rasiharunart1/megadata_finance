<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paket langganan SaaS
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->unsignedInteger('max_users')->nullable(); // null = unlimited
            $table->unsignedInteger('max_journals_per_month')->nullable(); // null = unlimited
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Tenant (organisasi BUMDes/ISP pelanggan)
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Kolom tenant_id di tabel domain (nullable = data platform / belum di-assign)
        $domainTables = [
            'users', 'accounts', 'periods', 'journals', 'journal_lines',
            'tax_rates', 'vendors', 'journal_templates', 'journal_template_lines',
            'assets', 'signatories', 'reconciliations',
        ];

        foreach ($domainTables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                $table->index(['tenant_id']);
            });
        }

        // activity_log (spatie) — tambah tenant_id untuk filter audit per tenant
        Schema::table('activity_log', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->index(['tenant_id']);
        });

        // Role users: varchar + check constraint harus di-recreate (PostgreSQL only)
                // Hanya super_admin (SaaS), admin, dan operator yang valid per tenant.
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check");
                    DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['super_admin'::character varying, 'admin'::character varying, 'operator'::character varying]::text[]))");
                }

        // Default plans
        $now = now();
        DB::table('plans')->insert([
            ['name' => 'Trial', 'slug' => 'trial', 'price_monthly' => 0, 'max_users' => 3, 'max_journals_per_month' => 50, 'is_active' => true, 'description' => 'Paket uji coba gratis 30 hari.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Business', 'slug' => 'business', 'price_monthly' => 149000, 'max_users' => 10, 'max_journals_per_month' => 500, 'is_active' => true, 'description' => 'Paket standar untuk BUMDes aktif.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pro', 'slug' => 'pro', 'price_monthly' => 349000, 'max_users' => null, 'max_journals_per_month' => null, 'is_active' => true, 'description' => 'Paket tanpa batas pengguna dan jurnal.', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Backfill data existing ke tenant MEGADATA (hanya production; test pakai RefreshDatabase)
        if (DB::table('users')->count() > 0) {
                    $seedPassword = config('seed.passwords.super_admin');
                    if (empty($seedPassword) && app()->isProduction()) {
                        throw new \RuntimeException(
                                                'Variabel environment SEED_PASSWORD_SUPER_ADMIN wajib di-set pada production '
                            .'sebelum menjalankan migrasi SaaS.'
                        );
                    }
                                        $masterPassword = $seedPassword ?: 'Megadata#2025!SuperAdmin';

                    $tenantId = DB::table('tenants')->insertGetId([
                        'name' => 'MEGADATA PUSKO ISP',
                        'slug' => 'megadata',
                        'plan_id' => DB::table('plans')->where('slug', 'pro')->value('id'),
                        'is_active' => true,
                        'contact_email' => 'superadmin@megadata.local',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    foreach ($domainTables as $table) {
                        DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
                    }
                    DB::table('activity_log')->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);

                    // Super Admin SaaS platform (tidak terikat tenant)
                    DB::table('users')->insert([
                                            'name' => 'Super Admin SaaS',
                        'email' => 'master@megadata.local',
                        'password' => bcrypt($masterPassword),
                                            'role' => 'super_admin',
                        'is_active' => true,
                        'email_verified_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['super_admin'::character varying, 'admin'::character varying, 'operator'::character varying]::text[]))");
        }

        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
        });

        $domainTables = [
            'users', 'accounts', 'periods', 'journals', 'journal_lines',
            'tax_rates', 'vendors', 'journal_templates', 'journal_template_lines',
            'assets', 'signatories', 'reconciliations',
        ];
        foreach (array_reverse($domainTables) as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }

        Schema::dropIfExists('tenants');
        Schema::dropIfExists('plans');
    }
};
