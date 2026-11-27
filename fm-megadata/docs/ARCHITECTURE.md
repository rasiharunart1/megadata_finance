# Arsitektur

> Status: ditulis dari pembacaan kode pada 2026-11-24 (Fase 0–1 audit). Hal yang belum diverifikasi ditandai ⏳.

## 1. Gambaran umum
Monolit Laravel 13 (server-rendered Blade + Alpine.js) dengan API REST kecil (`/api/v1`, Sanctum). Satu database, banyak tenant (perusahaan) dipisah kolom `tenant_id`.

```
Browser ──► routes/web.php ──► middleware (auth, role, SetTenantContext, EnsureTenantActive)
                                   │
                                   ▼
                            Controller (tipis)
                                   │
                                   ▼
                         Service (logika finance)  ──► Model (BelongsToTenant → TenantScope)
                                   │                          │
                                   ▼                          ▼
                          activity log (spatie)        PostgreSQL (+ RLS opsional)
```

Mobile/integrasi: `routes/api.php` → `Api/*ApiController` → service yang sama.

## 2. Lapisan
| Lapisan | Lokasi | Catatan |
|---|---|---|
| Routing | `routes/web.php`, `routes/api.php`, `routes/auth.php` | Role dijaga `role:xxx` |
| Controller | `app/Http/Controllers/` | `AccountController`, `JournalController`, `AssetController`, `ReportController` terbesar |
| Service | `app/Services/` | Jurnal, buku besar, laba rugi, arus kas, tutup buku, penyusutan, pajak, saldo awal, backup, dll |
| Model | `app/Models/` | `Journal`, `JournalLine`, `Account`, `Period`, `Asset`, `TaxRate`, `Tenant`, `User`, dst |
| Support | `app/Support/` | `TenantContext`, `RowLevelSecurity`, `Totp`, `BulkParser`, `Navigation` |
| Export | `app/Exports/` | Excel (Jurnal, Buku Besar, Neraca Saldo, Worksheet); PDF via dompdf di `ExportController` |
| View | `resources/views/` | Blade + komponen `components/` (modal, toaster, command-menu, dst) |

## 3. Multi-tenancy
- **Single database, kolom `tenant_id`** pada tabel domain (users, accounts, periods, journals, journal_lines, tax_rates, journal_templates(+lines), assets, signatories, activity_log).
- `BelongsToTenant` memasang `TenantScope` (global scope `WHERE tenant_id = ?`) dan mengisi `tenant_id` saat `creating`.
- `SetTenantContext` mengatur `TenantContext` per request:
  - user biasa → `user->tenant_id`;
  - `super_admin` tanpa tenant → mode platform; bila "masuk" ke satu perusahaan → terkunci ke tenant itu (session `tenant_context_id`).
- ⚠️ **TenantScope tidak memfilter bila konteks `null`.** Konteks `null` berarti platform mode / console / test. Karena itu ada lapisan kedua:
- **PostgreSQL Row Level Security** (opsional, `config/security.php`, `php artisan rls:enable|check|disable`). Tanpa konteks dan tanpa izin platform, database menolak semua baris bertenant. Perlu role DB non-superuser (lihat `docs/deploy/`).
- Keunikan per tenant: `(tenant_id, code)` akun, `(tenant_id, journal_no)` jurnal, `(tenant_id, year, month)` periode, dst.
- ⏳ Fase 2-K akan memeriksa apakah ada job/console/export yang berjalan tanpa konteks.

## 4. Role & akses
`super_admin` (platform SaaS) > `admin` (tenant) > `owner` (hanya lihat jurnal/laporan). `EnsureRole` memakai level minimum. Detail alur: `docs/finance-audit/` dan README.

> Catatan: README lama masih menyebut role `operator`; migrasi `2026_11_20_000002` sudah menggantinya menjadi `owner`.

## 5. Alur data: transaksi → jurnal → laporan
Tidak ada modul invoice/bill. **Semua transaksi masuk lewat Jurnal** (satu pintu), termasuk lewat *template jurnal* dan kalkulator pajak.

```mermaid
flowchart TD
    A[Form Jurnal / Template / API POST] --> B[JournalService::create]
    P[Aset: generate penyusutan] --> B
    R[Reversal] --> B
    B -->|validasi: periode open, tanggal di bulan periode,<br/>akun aktif, D=K, satu sisi| C[(journals + journal_lines<br/>status = draft)]
    C -->|approve oleh admin| D[status = approved]
    D --> E[LedgerService: Buku Besar & Neraca Saldo]
    D --> F[IncomeStatementService: Laba Rugi]
    D --> G[ReportController: Neraca]
    D --> H[CashFlowService: Arus Kas]
    D --> I[EquityChangeService: Perubahan Ekuitas]
    J[Tutup buku: ClosingService] -->|jurnal penutup type=closing| D
    D -.->|dicatat| L[(activity_log)]
```

Hanya jurnal **approved** yang dihitung di laporan. Jurnal milik periode `archived` dikecualikan dari saldo berjalan (`Journal::applyBookBoundary`).

## 6. Siklus status
- **Jurnal:** `draft → approved` · `draft → rejected → (revisi) → draft`. Koreksi lewat jurnal pembalik (reversal) yang berstatus draft lalu approved; **jurnal asli tetap `approved`** (status `reversed` ada di enum tetapi tidak pernah di-set, lihat FIN-017). Jurnal approved boleh diedit saat periode `open/adjustment` (dengan log sebelum/sesudah).
- **Periode:** `open → adjustment → closed → archived` (`reopen` tersedia untuk admin).
- **Tipe jurnal:** `opening`, `transaction`, `adjustment`, `closing`, `depreciation`.

## 7. Keamanan lintas-modul
2FA (TOTP, wajib untuk super_admin), throttle login/API, `SecurityHeaders`, paksa ganti password, reset password lewat permintaan ke super admin, backup JSON wajib sebelum reset tenant, batas paket (`PlanLimitService`: max user & jurnal/bulan).

## 8. Titik perluasan (untuk enterprise & modul kustom)
Saat ini **belum ada** mekanisme modul/plugin. Penambahan fitur dilakukan dengan menambah service + controller + route + `Navigation`. Rencana arah ada di `docs/ROADMAP.md` (bagian "Fondasi modul").
