<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda permanen log yang dihasilkan Super Admin SaaS / sistem platform.
     * Log bertanda is_platform tidak pernah ditampilkan ke sisi perusahaan.
     * Indeks tambahan mendukung filter per perusahaan dan penghapusan log lama.
     */
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->boolean('is_platform')->default(false)->after('log_name');
            $table->index('created_at', 'activity_log_created_at_index');
            $table->index(['tenant_id', 'is_platform', 'created_at'], 'activity_log_tenant_visibility_index');
        });

        $superAdminIds = DB::table('users')->where('role', 'super_admin')->pluck('id');

        DB::table('activity_log')
            ->where(function ($q) use ($superAdminIds) {
                $q->where('log_name', 'platform')
                    ->orWhere(fn ($w) => $w
                        ->where('causer_type', 'App\\Models\\User')
                        ->whereIn('causer_id', $superAdminIds));
            })
            ->update(['is_platform' => true]);
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex('activity_log_tenant_visibility_index');
            $table->dropIndex('activity_log_created_at_index');
            $table->dropColumn('is_platform');
        });
    }
};
