<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE journals DROP CONSTRAINT IF EXISTS journals_type_check');
            DB::statement('ALTER TABLE journals ALTER COLUMN type TYPE VARCHAR(20)');
            DB::statement("ALTER TABLE journals ALTER COLUMN type SET DEFAULT 'transaction'");
            DB::statement("ALTER TABLE journals ADD CONSTRAINT journals_type_check CHECK (type IN ('opening','transaction','adjustment','closing','depreciation'))");
        } else {
            // sqlite (tests): enum stored as varchar with check constraint
            Schema::table('journals', function ($table) {
                // sqlite check constraint cannot be altered; recreate not needed for tests
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE journals SET type = 'transaction' WHERE type = 'depreciation'");
            DB::statement('ALTER TABLE journals DROP CONSTRAINT IF EXISTS journals_type_check');
            DB::statement("ALTER TABLE journals ADD CONSTRAINT journals_type_check CHECK (type IN ('opening','transaction','adjustment','closing'))");
        }
    }
};
