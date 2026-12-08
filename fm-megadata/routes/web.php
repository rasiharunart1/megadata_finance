<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\CashFlowCodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataManagementController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\JournalTemplateController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\OpeningBalanceController;
use App\Http\Controllers\PasswordResetRequestAdminController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PlatformActivityLogController;
use App\Http\Controllers\PlatformBrandingController;
use App\Http\Controllers\PlatformDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SignatoryController;
use App\Http\Controllers\TaxRateController;
use App\Http\Controllers\TenantBrandingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorksheetController;
use App\Http\Middleware\EnsureTwoFactorFeature;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/dashboard/data', [DashboardController::class, 'data'])
    ->middleware(['auth', 'verified'])->name('dashboard.data');

Route::middleware('auth')->group(function () {
    Route::get('/password/change', [ForcePasswordChangeController::class, 'show'])->name('password.force');
    Route::post('/password/change', [ForcePasswordChangeController::class, 'update'])->middleware('throttle:10,1')->name('password.force.update');
});

Route::middleware(['auth', EnsureTwoFactorFeature::class])->prefix('two-factor')->name('two-factor.')->group(function () {
    Route::get('/', [TwoFactorController::class, 'show'])->name('show');
    Route::post('/start', [TwoFactorController::class, 'start'])->name('start');
    Route::post('/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('confirm');
    Route::post('/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->middleware('throttle:10,1')->name('recovery');
    Route::delete('/', [TwoFactorController::class, 'disable'])->middleware('throttle:10,1')->name('disable');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('user-password.update');
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::post('/users/bulk', [UserController::class, 'bulkStore'])->name('users.bulk');
    Route::post('/users/bulk-update', [UserController::class, 'bulkUpdate'])->name('users.bulk-update');
    Route::delete('/users/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('throttle:20,1')->name('users.reset-password');
    Route::post('/users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->middleware('throttle:20,1')->name('users.reset-two-factor');
    Route::resource('users', UserController::class)->except(['show']);

    Route::get('/settings/platform-branding', [PlatformBrandingController::class, 'edit'])->name('settings.platform-branding');
    Route::put('/settings/platform-branding', [PlatformBrandingController::class, 'update'])->name('settings.platform-branding.update');
});

Route::middleware(['auth', 'company', 'role:admin'])->group(function () {
    Route::post('/signatories/bulk', [SignatoryController::class, 'bulk'])->name('signatories.bulk');
    Route::delete('/signatories/bulk-destroy', [SignatoryController::class, 'bulkDestroy'])->name('signatories.bulk-destroy');
    Route::resource('signatories', SignatoryController::class)->except(['show', 'create', 'edit']);

    Route::get('/data-management', [DataManagementController::class, 'index'])->name('data-management.index');
    Route::post('/data-management/reset', [DataManagementController::class, 'reset'])->name('data-management.reset');
    Route::get('/data-management/backups/{filename}/download', [DataManagementController::class, 'downloadBackup'])->name('data-management.backups.download');

    Route::get('/settings/branding', [TenantBrandingController::class, 'edit'])->name('settings.branding');
    Route::put('/settings/branding', [TenantBrandingController::class, 'update'])->name('settings.branding.update');
});

Route::middleware(['auth', 'company'])->group(function () {
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('role:admin');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('role:admin');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit')->middleware('role:admin');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('role:admin');
    Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel')->middleware('role:admin');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/journals/{journal}/voucher.pdf', [JournalController::class, 'voucherPdf'])->name('journals.voucher-pdf');

    Route::get('/cash-flow-codes', [CashFlowCodeController::class, 'index'])->name('cash-flow-codes.index');
    Route::post('/cash-flow-codes', [CashFlowCodeController::class, 'store'])->name('cash-flow-codes.store')->middleware('role:admin');
    Route::put('/cash-flow-codes/{cashFlowCode}', [CashFlowCodeController::class, 'update'])->name('cash-flow-codes.update')->middleware('role:admin');
    Route::delete('/cash-flow-codes/{cashFlowCode}', [CashFlowCodeController::class, 'destroy'])->name('cash-flow-codes.destroy')->middleware('role:admin');

    Route::get('/opening-balances', [OpeningBalanceController::class, 'index'])->name('opening-balances.index');
    Route::put('/opening-balances', [OpeningBalanceController::class, 'update'])->name('opening-balances.update')->middleware('role:admin');
    // (routes akun lainnya di bawah)
    Route::post('/accounts/bulk', [AccountController::class, 'bulkStore'])->name('accounts.bulk')->middleware('role:admin');
    Route::post('/accounts/bulk-update', [AccountController::class, 'bulkUpdate'])->name('accounts.bulk-update')->middleware('role:admin');
    Route::delete('/accounts/bulk-destroy', [AccountController::class, 'bulkDestroy'])->name('accounts.bulk-destroy')->middleware('role:admin');
    Route::post('/accounts/install-template', [AccountController::class, 'installTemplate'])->name('accounts.install-template')->middleware('role:admin');
    Route::get('/accounts/next-code', [AccountController::class, 'nextCode'])->name('accounts.next-code')->middleware('role:admin');
    Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create')->middleware('role:admin');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store')->middleware('role:admin');
    Route::get('/accounts/{account}/edit', [AccountController::class, 'edit'])->name('accounts.edit')->middleware('role:admin');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update')->middleware('role:admin');
    Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy')->middleware('role:admin');
});

Route::middleware(['auth', 'company'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    // Laporan format template Excel (web + PDF + Excel dari data yang sama).
    Route::get('/reports/income-statement', [FinancialReportController::class, 'incomeStatement'])->name('reports.income-statement');
    Route::get('/reports/balance-sheet', [FinancialReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
    Route::get('/reports/equity-changes', [FinancialReportController::class, 'equityChanges'])->name('reports.equity-changes');
    Route::get('/reports/cash-flow', [FinancialReportController::class, 'cashFlow'])->name('reports.cash-flow');
    Route::get('/reports/general-ledger', [FinancialReportController::class, 'generalLedger'])->name('reports.general-ledger');
    Route::get('/reports/journal', [FinancialReportController::class, 'journal'])->name('reports.journal');
    Route::get('/reports/{report}/export/{format}', [FinancialReportController::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->name('reports.export');
    // Alamat PDF lama tetap berlaku.
    Route::get('/exports/equity-changes.pdf', [FinancialReportController::class, 'pdf'])->defaults('report', 'equity-changes')->name('exports.equity-changes');
    Route::get('/exports/journals.xlsx', [ExportController::class, 'journalsExcel'])->name('exports.journals');
    Route::get('/exports/trial-balance.xlsx', [ExportController::class, 'trialBalanceExcel'])->name('exports.trial-balance');
    Route::get('/exports/ledger.xlsx', [ExportController::class, 'ledgerExcel'])->name('exports.ledger');
    Route::get('/exports/ledger.pdf', [ExportController::class, 'ledgerPdf'])->name('exports.ledger-pdf');
    Route::get('/exports/income-statement.pdf', [FinancialReportController::class, 'pdf'])->defaults('report', 'income-statement')->name('exports.income-statement');
    Route::get('/exports/balance-sheet.pdf', [FinancialReportController::class, 'pdf'])->defaults('report', 'balance-sheet')->name('exports.balance-sheet');
    Route::get('/reports/worksheet', [WorksheetController::class, 'index'])->name('reports.worksheet');
    Route::get('/exports/worksheet.xlsx', [ExportController::class, 'worksheetExcel'])->name('exports.worksheet');

    Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');
    Route::get('/ledger/accounts/{account}', [LedgerController::class, 'accountLedger'])->name('ledger.account');
    Route::get('/ledger/trial-balance', [LedgerController::class, 'trialBalance'])->name('ledger.trial-balance');

    // Owner hanya boleh melihat jurnal; seluruh aksi tulis khusus admin.
    Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/journals/tax-config', [JournalController::class, 'taxConfig'])->name('journals.tax-config')->middleware('role:admin');

    Route::middleware('role:admin')->group(function () {
        Route::post('/journals/bulk-approve', [JournalController::class, 'bulkApprove'])->name('journals.bulk-approve');
        Route::post('/journals/bulk-reject', [JournalController::class, 'bulkReject'])->name('journals.bulk-reject');
        Route::delete('/journals/bulk-destroy', [JournalController::class, 'bulkDestroy'])->name('journals.bulk-destroy');
        Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
        Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
        Route::get('/journals/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
        Route::put('/journals/{journal}', [JournalController::class, 'update'])->name('journals.update');
        Route::delete('/journals/{journal}', [JournalController::class, 'destroy'])->name('journals.destroy');
        Route::post('/journals/calculate', [JournalController::class, 'calculate'])->name('journals.calculate');
        Route::post('/journals/{journal}/approve', [JournalController::class, 'approve'])->name('journals.approve');
        Route::post('/journals/{journal}/reject', [JournalController::class, 'reject'])->name('journals.reject');
        Route::post('/journals/{journal}/revise', [JournalController::class, 'revise'])->name('journals.revise');
        Route::post('/journals/{journal}/reverse', [JournalController::class, 'reverse'])->name('journals.reverse');
    });

    Route::get('/journals/{journal}', [JournalController::class, 'show'])->name('journals.show');
});

Route::middleware(['auth', 'company', 'role:admin'])->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/{activity}', [AuditLogController::class, 'show'])->name('audit-logs.show');

    Route::delete('/journal-templates/bulk-destroy', [JournalTemplateController::class, 'bulkDestroy'])->name('journal-templates.bulk-destroy');
    Route::resource('journal-templates', JournalTemplateController::class)->except(['show']);
    Route::post('/journal-templates/bulk-update', [JournalTemplateController::class, 'bulkUpdate'])->name('journal-templates.bulk-update');
    Route::delete('/tax-rates/bulk-destroy', [TaxRateController::class, 'bulkDestroy'])->name('tax-rates.bulk-destroy');
    Route::resource('tax-rates', TaxRateController::class)->except(['show']);
    Route::post('/tax-rates/bulk', [TaxRateController::class, 'bulkStore'])->name('tax-rates.bulk');
    Route::post('/tax-rates/bulk-update', [TaxRateController::class, 'bulkUpdate'])->name('tax-rates.bulk-update');
    Route::delete('/assets/bulk-destroy', [AssetController::class, 'bulkDestroy'])->name('assets.bulk-destroy');
    Route::resource('assets', AssetController::class)->except(['show']);
    Route::post('/assets/bulk', [AssetController::class, 'bulkStore'])->name('assets.bulk');
    Route::post('/assets/bulk-update', [AssetController::class, 'bulkUpdate'])->name('assets.bulk-update');
    Route::get('/assets/{asset}/dispose', [AssetController::class, 'disposeForm'])->name('assets.dispose.form');
    Route::post('/assets/{asset}/dispose', [AssetController::class, 'dispose'])->name('assets.dispose');
    Route::post('/assets/generate-depreciation', [AssetController::class, 'generateDepreciation'])->name('assets.generate-depreciation');

    Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
    Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
    Route::post('/periods/{period}/adjustment', [PeriodController::class, 'setAdjustment'])->name('periods.adjustment');
    Route::post('/periods/{period}/close', [PeriodController::class, 'close'])->name('periods.close');
    Route::post('/periods/{period}/close-book', [PeriodController::class, 'closeBook'])->name('periods.close-book');
    Route::post('/periods/close-year', [PeriodController::class, 'closeYear'])->name('periods.close-year');
    Route::post('/periods/reopen-year', [PeriodController::class, 'reopenYear'])->name('periods.reopen-year');
    Route::post('/periods/{period}/archive', [PeriodController::class, 'archive'])->name('periods.archive');
    Route::post('/periods/{period}/reopen', [PeriodController::class, 'reopen'])->name('periods.reopen');
});

// Platform SaaS: khusus super admin SaaS
Route::middleware(['auth', 'role:super_admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
    Route::get('/tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
    Route::put('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
    Route::post('/tenants/{tenant}/switch', [TenantController::class, 'switch'])->name('tenants.switch');
    Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/approve', [TenantController::class, 'approve'])->name('tenants.approve');
    Route::post('/tenants/{tenant}/reject', [TenantController::class, 'reject'])->name('tenants.reject');
    Route::post('/tenants/{tenant}/confirm-payment', [TenantController::class, 'confirmPayment'])->name('tenants.confirm-payment');
    Route::post('/tenants/bulk-update', [TenantController::class, 'bulkUpdate'])->name('tenants.bulk-update');
    Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
    Route::post('/tenants/{tenant}/reset', [TenantController::class, 'reset'])->name('tenants.reset');
    Route::get('/tenants/{tenant}/backups', [TenantController::class, 'backups'])->name('tenants.backups');
    Route::get('/tenants/{tenant}/backups/{filename}/download', [TenantController::class, 'downloadBackup'])->name('tenants.backups.download');
    Route::post('/exit', [TenantController::class, 'exit'])->name('exit');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
    Route::post('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');

    Route::get('/password-requests', [PasswordResetRequestAdminController::class, 'index'])->name('password-requests.index');
    Route::post('/password-requests/{passwordRequest}/process', [PasswordResetRequestAdminController::class, 'process'])->middleware('throttle:30,1')->name('password-requests.process');
    Route::post('/password-requests/{passwordRequest}/reject', [PasswordResetRequestAdminController::class, 'reject'])->middleware('throttle:30,1')->name('password-requests.reject');

    Route::get('/activity-logs', [PlatformActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('/activity-logs/{id}', [PlatformActivityLogController::class, 'show'])->name('activity-logs.show');
});

if (app()->environment('local', 'testing') || config('app.debug')) {
    Route::get('/errors/{code}', function (string $code) {
        $allowed = ['400', '401', '402', '403', '404', '419', '429', '500', '503'];
        if (! in_array($code, $allowed)) {
            abort(404);
        }

        $messages = [
            '400' => 'Permintaan tidak valid atau parameter formulir tidak lengkap.',
            '401' => 'Sesi Anda belum terautentikasi.',
            '402' => 'Batas kuota jurnal bulanan atau pengguna paket aktif telah tercapai.',
            '403' => 'Anda tidak memiliki hak wewenang untuk mengakses halaman ini.',
            '404' => 'Halaman atau berkas keuangan yang dicari tidak ditemukan.',
            '419' => 'Token keamanan formulir kedaluwarsa karena tidak ada aktivitas.',
            '429' => 'Terlalu banyak permintaan dalam waktu singkat (rate limit).',
            '500' => 'Kesalahan internal server saat memproses jurnal transaksi.',
            '503' => 'Sistem sedang menjalani pemeliharaan rutin terjadwal.',
        ];

        $exception = new HttpException(
            (int) $code,
            $messages[$code] ?? ''
        );

        return response()->view("errors.{$code}", [
            'exception' => $exception,
        ], (int) $code);
    })->name('errors.preview');
}

require __DIR__.'/auth.php';
