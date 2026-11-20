# 01 — System Overview

Audit date: 2026-11-20 · Scope: repository `fm-megadata` (branch `main`) · Method: read-only code inspection, read-only queries on the dev database, automated tests on an in-memory SQLite test database.

> Naming: the master prompt calls the product "MEGADATA Finance Management". In the code it is branded **NHMedia Finance** (platform brand) and serves many companies (tenants). The prompt assumed MySQL/MariaDB; the actual database is **PostgreSQL**.

## 1. Technology stack (verified)

| Layer | Actual | Evidence |
|---|---|---|
| Language | PHP 8.3.31 | `php -v` |
| Framework | Laravel 13.38.0 | `php artisan --version` |
| Database (dev) | PostgreSQL (`DB_CONNECTION=pgsql`) | `.env` (values not reproduced) |
| Database (tests) | SQLite in-memory | `phpunit.xml` lines 28–29 |
| Session / cache / queue | `database` driver | `.env` |
| Frontend | Blade + Alpine.js + Tailwind CSS 3, Vite build, Chart.js on dashboard | `resources/views`, `resources/js`, `package.json` |
| Livewire | **Not used** | no `app/Livewire` |
| PDF | barryvdh/laravel-dompdf (DomPDF) | `ExportController` |
| Excel | maatwebsite/excel 4 (PhpSpreadsheet) | `app/Exports` |
| Audit log | spatie/laravel-activitylog | `activity()` calls, `activity_log` table |
| API auth | Laravel Sanctum (personal access tokens) | `routes/api.php` |
| Tests | Pest (on PHPUnit) — 549 tests | `tests/` |

## 2. Architecture

```
Browser ──► web routes (routes/web.php, 171 routes total incl. API)
             │  middleware: auth → SetTenantContext → EnsureTenantActive →
             │  RequirePasswordChange → RequireTwoFactorSetup → role:<min-role>
             ▼
        Controllers (app/Http/Controllers, 26 + Api/3)
             │
             ├─► Services (app/Services, 17): JournalService, LedgerService,
             │   CashFlowService, EquityChangeService, ClosingService,
             │   DepreciationService, AssetDisposalService, OpeningBalanceService,
             │   TaxCalculationService, Tenant* services, security services
             ▼
        Eloquent models (app/Models, 16) with BelongsToTenant global scope
             ▼
        PostgreSQL (row-level security commands exist: rls:enable / rls:disable)
```

* **Multi-tenancy:** one database, `tenant_id` column on tenant data, `BelongsToTenant` global scope plus `SetTenantContext` middleware. Postgres row-level security can be switched on via `php artisan rls:enable` (`app/Console/Commands/RlsEnable.php`). Tests: `TenantIsolationTest`, `RowLevelSecurityTest`, `SeoAndCompanyIsolationTest`.
* **Single entry point for transactions:** every financial movement is a **journal** (`journals` + `journal_lines`). Assets, depreciation, disposal, opening balances and period closing all generate journals. There is no separate "cash transaction" table.
* **Reports are computed on demand** from approved journal lines; there are no stored balance tables.

## 3. Authentication & authorization

* Login with rate limit (5 attempts, `app/Http/Requests/Auth/LoginRequest.php`), optional 2FA (feature switch), forced password change, password-reset *requests* processed by the platform super admin.
* Roles (hierarchy in `app/Http/Middleware/EnsureRole.php`): `super_admin` (0) > `admin` (1) > `owner` (2). A platform super admin without tenant passes every role check.
  * `owner`: read-only (reports, ledger, journal list/detail).
  * `admin`: all bookkeeping writes (journals, approve/reject/reverse, CoA, periods, assets, templates, tax rates, signatories, audit log).
  * `super_admin`: user management, platform pages (tenants, plans, platform logs, password requests), platform branding.
* API (`/api/v1`): Sanctum token + tenant context; write/approve endpoints require `role:admin`.

## 4. Scheduled jobs, queues, integrations

* Scheduler (`routes/console.php`): `logs:archive`, `logs:verify`, `sanctum:prune-expired --hours=24` (daily).
* No custom Jobs, Events, Listeners or Notifications classes (`app/Jobs` etc. absent).
* External integrations: none for finance (no bank feeds, payment gateways or tax e-filing). Leaflet is loaded from unpkg on the company profile map.

## 5. Tests

549 Pest tests (545 pass, 4 skipped = confirmed defects, see `07-TEST-RESULTS.md`). Coverage is feature-level (HTTP + service); no browser/Dusk suite in the repo (manual Playwright checks were done during development, not automated).

## 6. Main concerns (detail in 05, 08, 09, 11)

1. Income statement totals ignore contra entries (ACC-01, critical by the audit rubric).
2. Deactivating an account with a balance unbalances the trial balance / balance sheet (ACC-02).
3. Transaction date is not validated against the chosen period (ACC-03).
4. Maker-checker is effectively off: every approver may approve own journals (CTL-01).
