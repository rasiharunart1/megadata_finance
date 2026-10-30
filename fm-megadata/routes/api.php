<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JournalApiController;
use App\Http\Controllers\Api\ReportApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Publik: login token (throttle ketat)
    Route::post('/auth/token', [AuthController::class, 'issueToken'])
        ->middleware('throttle:10,5');

    // Terproteksi token Sanctum
    Route::middleware(['auth:sanctum', \App\Http\Middleware\SetTenantContext::class, \App\Http\Middleware\EnsureTenantActive::class])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::delete('/auth/token', [AuthController::class, 'revokeToken']);

        // Jurnal: semua role bisa lihat & buat draft
        Route::get('/journals', [JournalApiController::class, 'index']);
        Route::get('/journals/meta', [JournalApiController::class, 'meta']);
        Route::post('/journals', [JournalApiController::class, 'store']);
        Route::get('/journals/{journal}', [JournalApiController::class, 'show']);

        // Approval: hanya admin & super_admin
        Route::post('/journals/{journal}/approve', [JournalApiController::class, 'approve'])
            ->middleware('role:admin,super_admin');
        Route::post('/journals/{journal}/reject', [JournalApiController::class, 'reject'])
            ->middleware('role:admin,super_admin');
        Route::post('/journals/{journal}/reverse', [JournalApiController::class, 'reverse'])
            ->middleware('role:admin,super_admin');

        // Laporan ringkas
        Route::get('/reports/summary', [ReportApiController::class, 'summary']);
        Route::get('/reports/income-statement', [ReportApiController::class, 'incomeStatement']);
        Route::get('/reports/balance-sheet', [ReportApiController::class, 'balanceSheet']);
    });
});
