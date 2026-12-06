<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan perusahaan yang mendaftar sendiri.
 *
 * Perusahaan yang dibuat Super Admin langsung "approved". Perusahaan dari form daftar mandiri
 * mulai "pending" dan baru bisa memakai aplikasi setelah disetujui Super Admin.
 * Perusahaan yang sudah ada otomatis "approved" lewat nilai default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->after('is_active');
            $table->boolean('self_registered')->default(false)->after('approval_status');
            $table->timestamp('approved_at')->nullable()->after('self_registered');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('approved_by');
            $table->text('rejection_reason')->nullable()->after('rejected_at');

            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_status', 'self_registered', 'approved_at', 'rejected_at', 'rejection_reason']);
        });
    }
};
