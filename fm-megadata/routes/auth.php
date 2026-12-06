<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordOtpController;
use App\Http\Controllers\Auth\PasswordResetRequestController;
use App\Http\Controllers\Auth\TenantRegistrationController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\RegistrationStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.challenge');

    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store']);

    // Daftar perusahaan mandiri: form -> OTP email -> menunggu persetujuan Super Admin.
    Route::get('register', [TenantRegistrationController::class, 'create'])->name('register');
    Route::post('register', [TenantRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
    Route::get('register/verify', [TenantRegistrationController::class, 'verifyForm'])->name('register.verify');
    Route::post('register/verify', [TenantRegistrationController::class, 'verify'])->middleware('throttle:10,1')->name('register.verify.store');
    Route::post('register/resend', [TenantRegistrationController::class, 'resend'])->middleware('throttle:5,1')->name('register.resend');
    Route::post('register/restart', [TenantRegistrationController::class, 'restart'])->name('register.restart');

    // Lupa password lewat kode OTP ke email.
    Route::get('forgot-password/email', [PasswordOtpController::class, 'create'])->name('password.otp');
    Route::post('forgot-password/email', [PasswordOtpController::class, 'store'])->middleware('throttle:5,1')->name('password.otp.store');
    Route::get('forgot-password/email/verify', [PasswordOtpController::class, 'verifyForm'])->name('password.otp.verify');
    Route::post('forgot-password/email/verify', [PasswordOtpController::class, 'update'])->middleware('throttle:10,1')->name('password.otp.update');
    Route::post('forgot-password/email/resend', [PasswordOtpController::class, 'resend'])->middleware('throttle:5,1')->name('password.otp.resend');

    // Cadangan lupa password: pengguna mengajukan permintaan ke Super Admin SaaS (tanpa email).
    Route::get('forgot-password', [PasswordResetRequestController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetRequestController::class, 'store'])
        ->name('password.request.store');
});

Route::middleware('auth')->group(function () {
    Route::get('registration/status', [RegistrationStatusController::class, 'show'])->name('registration.status');

    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
