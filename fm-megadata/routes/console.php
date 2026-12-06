<?php

use App\Services\EmailOtpService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Arsip log aktivitas: aktif hanya bila ARCHIVE_ENABLED=true (lihat config/archive.php).
Schedule::command('logs:archive')
    ->monthlyOn(2, '02:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->when(fn () => (bool) config('archive.enabled'));

Schedule::command('logs:verify')
    ->weeklyOn(0, '03:30')
    ->withoutOverlapping()
    ->when(fn () => (bool) config('archive.enabled'));

Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Hapus kode OTP email yang sudah kedaluwarsa lebih dari sehari.
Schedule::call(fn () => app(EmailOtpService::class)->prune())
    ->name('email-otp:prune')
    ->dailyAt('03:15')
    ->onOneServer();
