<?php

namespace App\Support;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Definisi menu tunggal untuk sidebar, layout platform, breadcrumb, dan command menu (Ctrl+K),
 * sehingga hak akses menu tidak ditulis ganda di banyak view.
 */
class Navigation
{
    /**
     * @return list<array{title: string, key: string, default: bool, items: list<array{label: string, href: string, icon: string, active: bool, badge: int|null}>}>
     */
    /**
     * Super Admin SaaS yang tidak sedang mengelola satu perusahaan: halaman bersama (profil, 2FA,
     * manajemen user, branding platform) memakai navigasi platform, bukan menu fitur perusahaan.
     * Sama dengan syarat DashboardController mengarahkan super admin ke dashboard platform.
     */
    public static function isPlatformMode(?User $user): bool
    {
        return $user !== null
            && $user->isSuperAdmin()
            && $user->tenant_id === null
            && ! session('tenant_context_id');
    }

    public static function groups(User $user, bool $platform = false): array
    {
        $groups = [];

        if ($user->isSuperAdmin() && ($platform || ! session('tenant_context_id'))) {
            $pending = PasswordResetRequest::openCount();
            $groups[] = self::group('Platform', 'platform', true, [
                self::item('Dashboard Platform', 'platform.dashboard', 'layout-dashboard', ['platform.dashboard']),
                self::item('Perusahaan', 'platform.tenants.index', 'building-2', ['platform.tenants.*']),
                self::item('Paket Langganan', 'platform.plans.index', 'credit-card', ['platform.plans.*']),
                self::item('Log Aktivitas', 'platform.activity-logs.index', 'history', ['platform.activity-logs.*']),
                self::item('Permintaan Reset Password', 'platform.password-requests.index', 'key-round', ['platform.password-requests.*'], $pending),
                self::item('Manajemen User', 'users.index', 'users', ['users.*']),
                self::item('Branding Platform', 'settings.platform-branding', 'palette', ['settings.platform-branding*']),
            ]);
        }

        if ($platform) {
            return $groups;
        }

        $groups[] = self::group('Transaksi', 'transaksi', true, [
            self::item('Jurnal', 'journals.index', 'book-open', ['journals.*']),
            self::item('Invoice', 'invoices.index', 'file-text', ['invoices.*']),
            self::item('Template Jurnal', 'journal-templates.index', 'layers', ['journal-templates.*']),
        ]);

        $groups[] = self::group('Laporan', 'laporan', true, [
            self::item('Ringkasan Laporan', 'reports.index', 'bar-chart', ['reports.index']),
            self::item('Jurnal Transaksi', 'reports.journal', 'book-open', ['reports.journal']),
            self::item('Buku Besar', 'reports.general-ledger', 'file-text', ['reports.general-ledger']),
            self::item('Buku Besar Semua Akun', 'ledger.index', 'file-text', ['ledger.index', 'ledger.account']),
            self::item('Neraca Saldo', 'ledger.trial-balance', 'scale', ['ledger.trial-balance']),
            self::item('Laba Rugi', 'reports.income-statement', 'bar-chart', ['reports.income-statement']),
            self::item('Perubahan Modal', 'reports.equity-changes', 'layers', ['reports.equity-changes']),
            self::item('Neraca', 'reports.balance-sheet', 'scale', ['reports.balance-sheet']),
            self::item('Arus Kas', 'reports.cash-flow', 'wallet', ['reports.cash-flow']),
            self::item('Kertas Kerja', 'reports.worksheet', 'table', ['reports.worksheet']),
        ]);

        $groups[] = self::group('Master Data', 'master', false, [
            self::item('Chart of Accounts', 'accounts.index', 'list', ['accounts.*']),
            self::item('Saldo Awal', 'opening-balances.index', 'scale', ['opening-balances.*']),
            self::item('Kode Arus Kas', 'cash-flow-codes.index', 'wallet', ['cash-flow-codes.*']),
            $user->isAdmin() && ! $user->isSuperAdmin() ? self::item('Profil Perusahaan', 'settings.branding', 'building-2', ['settings.branding*']) : null,
            self::item('Tarif Pajak', 'tax-rates.index', 'percent', ['tax-rates.*']),
            self::item('Periode', 'periods.index', 'calendar', ['periods.*']),
            $user->isAdmin() ? self::item('Aset & Penyusutan', 'assets.index', 'package', ['assets.*']) : null,
        ]);

        if ($user->isAdmin()) {
            $groups[] = self::group('Administrasi', 'administrasi', false, [
                $user->isSuperAdmin() ? self::item('Manajemen User', 'users.index', 'users', ['users.*']) : null,
                $user->isSuperAdmin() ? self::item('Branding Platform', 'settings.platform-branding', 'palette', ['settings.platform-branding*']) : null,
                self::item('Pejabat TTD', 'signatories.index', 'pen-line', ['signatories.*']),
                ! $user->isSuperAdmin() ? self::item('Manajemen Data', 'data-management.index', 'database', ['data-management.*']) : null,
                self::item('Log Aktivitas', 'audit-logs.index', 'history', ['audit-logs.*']),
            ]);
        }

        return array_values(array_filter($groups, fn (array $group) => $group['items'] !== []));
    }

    /**
     * Item "Dashboard" tingkat atas (di luar grup), kecuali saat super admin berada di mode platform.
     *
     * @return array{label: string, href: string, icon: string, active: bool, badge: int|null}|null
     */
    public static function dashboard(User $user, bool $platform = false): ?array
    {
        return $platform ? null : self::item('Dashboard', 'dashboard', 'layout-dashboard', ['dashboard']);
    }

    /**
     * Cari grup + item halaman yang sedang aktif untuk breadcrumb.
     *
     * @return array{group: string|null, groupHref: string|null, label: string|null, href: string|null}
     */
    public static function current(User $user, bool $platform = false): array
    {
        foreach (self::groups($user, $platform) as $group) {
            foreach ($group['items'] as $item) {
                if ($item['active']) {
                    return [
                        'group' => $group['title'],
                        'groupHref' => $group['items'][0]['href'],
                        'label' => $item['label'],
                        'href' => $item['href'],
                    ];
                }
            }
        }

        return ['group' => null, 'groupHref' => null, 'label' => null, 'href' => null];
    }

    /**
     * @param  list<array{label: string, href: string, icon: string, active: bool, badge: int|null}|null>  $items
     * @return array{title: string, key: string, default: bool, items: list<array{label: string, href: string, icon: string, active: bool, badge: int|null}>}
     */
    private static function group(string $title, string $key, bool $default, array $items): array
    {
        return ['title' => $title, 'key' => $key, 'default' => $default, 'items' => array_values(array_filter($items))];
    }

    /**
     * @param  list<string>  $patterns
     * @return array{label: string, href: string, icon: string, active: bool, badge: int|null}|null
     */
    private static function item(string $label, string $route, string $icon, array $patterns, int $badge = 0): ?array
    {
        if (! Route::has($route)) {
            return null;
        }

        return [
            'label' => $label,
            'href' => route($route),
            'icon' => $icon,
            'active' => request()->routeIs(...$patterns),
            'badge' => $badge > 0 ? $badge : null,
        ];
    }
}
