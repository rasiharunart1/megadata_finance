<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE vendors DROP CONSTRAINT IF EXISTS vendors_type_check');
            DB::statement('ALTER TABLE vendors ALTER COLUMN type TYPE VARCHAR(20)');
            DB::statement("ALTER TABLE vendors ALTER COLUMN type SET DEFAULT 'lainnya'");
            DB::statement("ALTER TABLE vendors ADD CONSTRAINT vendors_type_check CHECK (type IN ('upstream','downstream','operasional','karyawan','pajak','lainnya'))");
        }
        // sqlite (tests): enum sudah diperbarui di create migration
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE vendors SET type = 'lainnya' WHERE type NOT IN ('upstream','supplier','payment_gateway','lainnya')");
            DB::statement('ALTER TABLE vendors DROP CONSTRAINT IF EXISTS vendors_type_check');
            DB::statement("ALTER TABLE vendors ADD CONSTRAINT vendors_type_check CHECK (type IN ('upstream','supplier','payment_gateway','lainnya'))");
        }
    }
};
