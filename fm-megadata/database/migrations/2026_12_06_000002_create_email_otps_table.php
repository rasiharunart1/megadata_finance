<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode OTP yang dikirim lewat email (daftar perusahaan, lupa password).
 *
 * Kode tidak disimpan apa adanya, hanya HMAC-nya. Payload (data pendaftaran yang menunggu
 * verifikasi) disimpan terenkripsi. Tabel ini tidak punya tenant_id: OTP terjadi sebelum
 * pengguna masuk ke perusahaan mana pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('purpose', 30);
            $table->string('code_hash', 64);
            $table->text('payload')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['email', 'purpose']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_otps');
    }
};
