<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * google_id          : identitas Google (claim `sub`) yang terhubung ke akun, diisi saat login Google pertama.
     * must_change_password: akun dengan password sementara/awal dari admin wajib menggantinya saat login berikutnya.
     * password_changed_at : kapan password terakhir diganti oleh pemiliknya.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique()->after('email');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'must_change_password', 'password_changed_at']);
        });
    }
};
