<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: suite tes memakai RefreshDatabase (migrate:fresh) sehingga TIDAK BOLEH menyentuh database
     * selain SQLite di memori. Jika konfigurasi di-cache (php artisan config:cache/optimize) atau variabel
     * lingkungan menimpa phpunit.xml, tes berhenti sebelum satu query pun dijalankan.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $default = (string) config('database.default');
        $database = (string) config("database.connections.{$default}.database");

        if ($default !== 'sqlite' || $database !== ':memory:') {
            throw new \RuntimeException(
                "Tes dihentikan: koneksi database '{$default}' ({$database}) bukan sqlite :memory:. "
                .'Jalankan `php artisan config:clear` dan pastikan DB_CONNECTION/DB_DATABASE dari phpunit.xml tidak tertimpa. '
                .'Menjalankan tes pada database lain akan menghapus datanya.'
            );
        }
    }
}
