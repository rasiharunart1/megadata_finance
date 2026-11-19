<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role per perusahaan hanya dua: owner (hanya lihat) dan admin (CRUD + approval).
     * Role operator lama dipetakan ke owner.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE varchar(20)');
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'owner'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('owner')->change();
            });
        }

        DB::table('users')->where('role', 'operator')->update(['role' => 'owner']);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['super_admin'::character varying, 'admin'::character varying, 'owner'::character varying]::text[]))");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        }

        DB::table('users')->where('role', 'owner')->update(['role' => 'operator']);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'operator'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['super_admin'::character varying, 'admin'::character varying, 'operator'::character varying]::text[]))");
        }
    }
};
