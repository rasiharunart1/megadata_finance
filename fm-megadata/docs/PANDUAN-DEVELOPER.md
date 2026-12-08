# Panduan Developer: Cara Kerja Aplikasi dari Ujung ke Ujung

_Ditulis 2026-12-08 berdasarkan kode di commit `c1f1422`. Untuk pengembang aplikasi (fullstack, tanpa latar akuntansi)._

Dokumen ini adalah **peta**. Detail yang sudah ada di dokumen lain tidak diulang, hanya ditunjuk:
aturan & rumus finance di [FINANCE_RULES.md](FINANCE_RULES.md), istilah di [FINANCE_GLOSSARY.md](FINANCE_GLOSSARY.md),
tabel di [DATABASE.md](DATABASE.md), deploy di [deploy/SETUP-UBUNTU-AAPANEL.md](deploy/SETUP-UBUNTU-AAPANEL.md),
test di [TESTING.md](TESTING.md), dan aturan kerja AI/developer di [../CLAUDE.md](../CLAUDE.md).

---

## 1. Aplikasi ini apa, dalam satu paragraf

Aplikasi pembukuan SaaS **multi-perusahaan** (multi-tenant). Setiap perusahaan mencatat transaksi lewat **Jurnal**
(satu-satunya pintu input). Jurnal yang sudah **disetujui** (approved) dibaca oleh service laporan untuk membentuk
Buku Besar → Neraca Saldo → Laba Rugi, Neraca, Perubahan Modal, Arus Kas. Bentuk formulir dan laporannya meniru
template Excel "Suhajji Suryo" (lihat [AUDIT-PARITAS-TEMPLATE.md](AUDIT-PARITAS-TEMPLATE.md)). Satu akun
**super admin** mengelola platform: perusahaan, paket langganan, persetujuan pendaftaran, dan reset password.

## 2. Stack & cara menjalankan

| Bagian | Isi |
|---|---|
| Backend | PHP 8.3, Laravel 13, monolit server-rendered |
| Frontend | Blade + Alpine.js + Tailwind 3 (Vite 8), Chart.js untuk dashboard |
| DB | PostgreSQL (produksi), SQLite (dev cepat & **test wajib SQLite in-memory**) |
| Paket | Breeze (auth), Sanctum (API token), spatie/activitylog, dompdf (PDF), maatwebsite/excel, Pest 4 |
| Multi-tenant | Buatan sendiri: kolom `tenant_id` + global scope, RLS PostgreSQL opsional |

```bash
composer setup                       # install, .env, key, migrate, npm build
composer run dev                     # server + vite
php artisan db:seed                  # hanya akun super admin (password dari SEED_PASSWORD_SUPER_ADMIN)
php artisan test --compact           # seluruh test (>2 menit)
php artisan test --compact tests/Feature/Finance   # test finance saja
vendor/bin/pint --dirty --format agent
```

> ⚠️ Test **harus** berjalan di SQLite `:memory:` (dijaga `tests/TestCase.php`). Kalau test tiba-tiba 419 atau
> menyentuh DB lokal, jalankan `php artisan config:clear` dulu: `bootstrap/cache/config.php` yang basi pernah
> membuat suite menghapus database PostgreSQL lokal.

## 3. Peta folder

| Folder | Isi |
|---|---|
| `app/Http/Controllers/` | Controller tipis. `Api/` untuk `/api/v1`, `Auth/` untuk login/daftar/OTP |
| `app/Http/Middleware/` | Konteks tenant, role, status perusahaan, paksa ganti password, 2FA, security headers |
| `app/Services/` | **Semua logika finance & bisnis.** Satu service per domain |
| `app/Services/Reports/` | Generator laporan format template + `PeriodFilter` |
| `app/Models/` + `Concerns/` | Model; trait `BelongsToTenant` |
| `app/Support/` | Helper non-domain: `TenantContext`, `Money`, `Terbilang`, `IndoDate`, `BulkParser`, `Navigation`, `RowLevelSecurity`, `Totp` |
| `app/Exports/` | Export Excel |
| `app/Console/Commands/` | `finance:backfill-cash-flow-codes`, `logs:archive`, `logs:verify`, `rls:*`, reset password/2FA |
| `resources/views/<modul>/` | View per modul; komponen di `components/` |
| `routes/web.php`, `api.php`, `auth.php`, `console.php` | Route & jadwal |

## 4. Siklus satu request web

```
Browser
  → middleware web (urutan dikunci di bootstrap/app.php):
      SetTenantContext      siapa tenant aktif untuk request ini
      EnsureTenantActive    perusahaan disuspend → 403; belum disetujui → /registration/status
      RequirePasswordChange user wajib ganti password → /password/change
      RequireTwoFactorSetup 2FA wajib (bila TWO_FACTOR_ENABLED) → /two-factor
      SubstituteBindings    route model binding SETELAH konteks tenant terpasang
  → middleware route: auth, company (EnsureCompanyContext), role:admin / role:super_admin
  → Controller (validasi + panggil service)
  → Service (DB::transaction, aturan finance, activity log)
  → View Blade / PDF / Excel / JSON
```

Kenapa `SetTenantContext` harus jalan sebelum `SubstituteBindings`: supaya `/journals/{journal}` hanya bisa
me-resolve jurnal milik perusahaan sendiri. Jurnal perusahaan lain akan 404.

## 5. Multi-tenancy

- **Tenant = perusahaan = unit langganan** (`tenants.plan_id`). Setiap user (kecuali super admin) punya satu `users.tenant_id`.
- Model domain memakai trait `BelongsToTenant`, yang memasang global scope `WHERE tenant_id = ?` dan mengisi `tenant_id` otomatis saat `creating`.
- `TenantContext` (`app/Support/TenantContext.php`) menyimpan tenant aktif:
  - user biasa → `user->tenant_id`;
  - super admin → **mode platform** (konteks `null`) sampai ia menekan **Kelola Perusahaan Ini** (`POST /platform/tenants/{tenant}/switch`, session `tenant_context_id`); keluar lewat **Kembali ke Platform** (`POST /platform/exit`).
- ⚠️ Konteks `null` berarti scope **tidak menyaring apa pun**. Karena itu:
  - middleware `company` (`EnsureCompanyContext`) menolak halaman data keuangan bila super admin belum memilih perusahaan (web → redirect, API → 409);
  - lapisan kedua opsional: **Row Level Security PostgreSQL** (`RLS_ENABLED`, `php artisan rls:enable|check|disable`, butuh role DB non-superuser; lihat `docs/deploy/`).
- Query mentah (`DB::table`) pada tabel bertenant **wajib** `where('tenant_id', …)` eksplisit. Contoh yang benar: `TenantResetService::wipe()`.
- Kode yang sengaja berjalan lintas tenant memakai `TenantContext::runAsPlatform(fn () => …)` (contoh: pendaftaran mandiri).

## 6. Peran & hak akses

| Role | Level | Bisa apa |
|---|---|---|
| `super_admin` | platform | Menu Platform (perusahaan, paket, log, reset password), Manajemen User semua perusahaan, Branding Platform. Data keuangan hanya setelah **Kelola Perusahaan Ini** pada satu perusahaan; di dalamnya bertindak seperti admin |
| `admin` | perusahaan | Semua input & persetujuan: jurnal, invoice, COA, saldo awal, periode, tutup buku, aset, pajak, template, penandatangan, profil, manajemen data, log aktivitas |
| `owner` | perusahaan | **Hanya melihat** jurnal & laporan, mencetak invoice/laporan |

`EnsureRole` memakai **level minimum** (`role:admin` juga meloloskan super_admin). Menu dibangun dari satu
sumber: `app/Support/Navigation.php` (sidebar, breadcrumb, Ctrl+K). Tambah menu di sana, jangan di view.

Catatan: user perusahaan hanya bisa dibuat oleh **super admin** (`/users` dijaga `role:super_admin`). Admin
perusahaan tidak punya menu Manajemen User.

## 7. Alur inti finance

```mermaid
flowchart TD
    F[Form Jurnal: mode JU / BKM / BKK / AJP] --> S[JournalService::create]
    T[Template Jurnal] --> F
    I[Invoice: InvoiceService] -->|jurnal INV| S
    A[Aset: generate penyusutan] --> S
    API[POST /api/v1/journals] --> S
    S -->|cek: periode open, tanggal di bulan periode, akun aktif,<br/>D = K, satu sisi per baris, kode arus kas di baris kas,<br/>bukan akun Laba Periode Berjalan, kuota paket| D[(journals + journal_lines<br/>status draft)]
    D -->|admin approve| AP[approved]
    D -->|reject + alasan| RJ[rejected → revise → draft]
    AP --> R[Reports/*: Buku Besar, Neraca Saldo, Laba Rugi,<br/>Neraca, Perubahan Modal, Arus Kas, Jurnal Transaksi]
    AP -->|koreksi| RV[reverse → jurnal pembalik draft]
    P[Tutup Buku Tahun] -->|jurnal penutup| AP
```

### 7.1 Jurnal (`JournalService`)
- **Nomor**: `PREFIX-YYYY-MM-NNN` dari `VoucherNumberGenerator` + tabel `voucher_sequences` (dikunci `lockForUpdate`). Prefix `JU`/`BKM`/`BKK`/`AJP`/`INV`. Penghitung reset tahunan (`FINANCE_VOUCHER_RESET`, default `yearly`). Nomor lama `J-YYYY-NNNN` tidak diubah.
- **Mode voucher** adalah tampilan form yang sama (keputusan "satu pintu"): BKM/BKK mengisi akun kas di header lalu rincian lawan di bawah; hasil akhirnya tetap jurnal D/K biasa. AJP = tipe `adjustment`, khusus admin.
- **Status**: `draft → approved`; `draft → rejected → revise → draft`. Draft boleh dihapus. Approved **tidak dihapus**: boleh diedit selama periode `open/adjustment` (log sebelum/sesudah), koreksi besar lewat **reversal**.
- **Jurnal INV** hanya bisa diubah/dibatalkan dari halaman Invoice. Membatalkan invoice: draft dihapus, approved dibalik.
- Self-approval diizinkan (keputusan pemilik CTL-01).

### 7.2 Uang
Kolom `DECIMAL(18,2)`. Kode baru memakai string desimal + BCMath (`App\Support\Money`). Jangan memakai `float`.
Format tampilan: `Rp 1.234.567`, negatif dalam kurung, tanggal "22 Agustus 2026" (`IndoDate`). Angka dihitung di
backend; JS hanya menampilkan.

### 7.3 Master data yang menggerakkan laporan
| Data | Peran |
|---|---|
| `accounts.category` | Grup laporan (aset lancar, aset tidak lancar, hutang, ekuitas, pendapatan, HPP, biaya operasional, pendapatan/beban lain) |
| `accounts.normal_balance` | Arah saldo di Buku Besar |
| `accounts.is_cash` | Akun Kas/Bank: baris jurnalnya **wajib** Kode Arus Kas |
| `accounts.is_contra` | Akun kontra (retur, potongan, prive): mengurangi grupnya, tampil dalam kurung |
| `accounts.is_retained_earnings` / `is_current_earnings` | Laba Ditahan / Laba Periode Berjalan (300005, dihitung sistem, tidak boleh diinput) |
| `cash_flow_codes.activity` | Operasi / Investasi / Pendanaan / Internal (TRF, tidak dihitung) |
| Saldo awal | Halaman Saldo Awal → satu jurnal `opening`; selisih D/K diserap Laba Ditahan + peringatan |

### 7.4 Laporan (`app/Services/Reports/`)
Semua laporan menerima `PeriodFilter` (tahun, bulan, mode `monthly|yearly`) dari query string. Satu DTO dipakai
untuk **tampilan web, PDF, dan Excel**, sehingga angkanya selalu sama. Route `reports/{report}/export/{pdf|xlsx}`.
Hanya jurnal `approved` yang dihitung; jurnal di periode `archived` dikeluarkan dari saldo berjalan.

| Laporan | Class |
|---|---|
| Jurnal Transaksi | `JournalTransactionsReport` |
| Buku Besar per akun | `GeneralLedgerReport` |
| Neraca Saldo | `TrialBalanceReport` / `LedgerService` |
| Laba Rugi | `IncomeStatementReport` |
| Neraca (+BALANCE/CEK ULANG, pembanding tahun lalu) | `BalanceSheetReport`, `PriorYearCarryForward` |
| Perubahan Modal | `EquityChangeReport` |
| Arus Kas (+rekonsiliasi kas) | `CashFlowReport` |
| Kertas Kerja | `WorksheetController` |

### 7.5 Periode & tutup buku
Periode per bulan kalender: `open → adjustment → closed → archived` (bisa `reopen`). Tutup bulan **hanya
mengunci**. **Tutup Buku Tahun** (`ClosingService::closeYear`) membuat jurnal penutup: laba tahun berjalan →
Laba Ditahan, saldo akhir jadi saldo awal tahun berikut; bisa dibatalkan dengan `reopenYear`.

### 7.6 Modul pendukung
Aset & penyusutan (`DepreciationService`, `AssetDisposalService`), tarif pajak per tanggal (`TaxCalculationService`,
tabel `tax_rates`), template jurnal, penandatangan laporan, dashboard analitik (`DashboardAnalyticsService` +
`resources/js/dashboard.js`, data lewat `/dashboard/data`).

## 8. Platform SaaS

| Alur | Kode |
|---|---|
| Super admin membuat perusahaan (+ admin, + COA template opsional, + paket/trial) | `TenantController@store` → `TenantOnboardingService::createTenant` (seed: admin, PPN 11%, periode bulan ini, Kode Arus Kas bawaan) |
| Pendaftaran mandiri: form `/register` → OTP ke Gmail → perusahaan `pending` | `TenantRegistrationController`, `TenantRegistrationService`, `EmailOtpService` |
| Gerbang persetujuan: perusahaan pending hanya melihat pop-up/halaman status | `EnsureTenantActive`, `RegistrationStatusController` |
| Setujui (boleh ganti paket) / tolak (alasan dikirim via email) | `TenantRegistrationService::approve/reject` |
| Batas paket: `max_users`, `max_journals_per_month` (jurnal sistem tidak dihitung) | `PlanLimitService` |
| Suspend / aktifkan (satuan & massal) | `TenantController@suspend/bulkUpdate` |
| Backup JSON + reset data (backup wajib dulu; gagal backup = batal reset) | `TenantBackupService`, `TenantResetService` |
| Lupa password: (a) OTP ke email, atau (b) permintaan ke super admin | `PasswordOtpController`, `PasswordResetRequestAdminController` |
| Log aktivitas platform terpisah dari log perusahaan | `PlatformActivityLogController` (log name `platform`) |

Email dikirim lewat **queue** (`QUEUE_CONNECTION=database`): produksi wajib menjalankan queue worker. Scheduler
(`routes/console.php`) wajib jalan via cron: prune token Sanctum, prune OTP, arsip log (bila `ARCHIVE_ENABLED`).

## 9. API mobile `/api/v1`

Token Sanctum: `POST /api/v1/auth/token`. Endpoint: daftar/buat/lihat/approve/reject/reverse jurnal,
`journals/meta` (akun, kode arus kas, penanda kas), laporan ringkas (summary, laba rugi, neraca). API memanggil
service yang sama dengan web, sehingga aturannya identik. Super admin tanpa konteks perusahaan mendapat 409.

## 10. Konfigurasi `.env` yang penting

| Kunci | Fungsi |
|---|---|
| `BRAND_NAME`, `BRAND_TAGLINE` | Nama aplikasi (white-label); branding per perusahaan di Profil Perusahaan |
| `SEED_PASSWORD_SUPER_ADMIN` | Password akun super admin saat `db:seed` (wajib di produksi) |
| `MAIL_*` | SMTP Gmail + App Password untuk OTP |
| `SELF_REGISTRATION_ENABLED`, `REGISTRATION_EMAIL_DOMAINS`, `OTP_TTL_MINUTES` | Pendaftaran mandiri |
| `TWO_FACTOR_ENABLED`, `TWO_FACTOR_REQUIRED_ROLES` | 2FA TOTP (pemilik saat ini mematikannya) |
| `RLS_ENABLED` | Row Level Security PostgreSQL |
| `FINANCE_VOUCHER_RESET` | `yearly` (default) atau `monthly` |
| `QUEUE_CONNECTION` | `database`; perlu worker |

## 11. Deploy & operasional (ringkas)

Panduan lengkap: [deploy/SETUP-UBUNTU-AAPANEL.md](deploy/SETUP-UBUNTU-AAPANEL.md). Urutan rilis biasa:

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```

Setelah rilis yang memuat migrasi template (Kode Arus Kas, voucher, invoice), jalankan sekali:
`php artisan finance:backfill-cash-flow-codes --dry-run`, periksa hasilnya, lalu ulangi tanpa `--dry-run`.

## 12. Menambah fitur: aturan yang tidak boleh dilanggar

1. Logika di **Service**, controller tipis, rumus tidak di Blade/JS.
2. Model bertenant pakai `BelongsToTenant`; tabel baru wajib `tenant_id` + policy RLS (`php artisan rls:check`).
3. Transaksi hanya lewat `JournalService` (satu pintu). Fitur dokumen baru (seperti Invoice) **membuat jurnal lewat service**, bukan menulis ke `journal_lines` langsung.
4. Operasi yang mengubah saldo dibungkus `DB::transaction()`.
5. Perubahan rumus = update test + `docs/FINANCE_RULES.md`. Migration tabel keuangan = konfirmasi pemilik dulu.
6. Pesan untuk pengguna dalam Bahasa Indonesia; nama class/kolom bahasa Inggris.
7. Catat aktivitas penting dengan `activity('<log>')->…->log()`.
8. Menu baru didaftarkan di `Navigation.php`; cek role-nya.
9. Selesai kerja: update `docs/CHANGELOG.md`, `docs/PROGRESS.md`, `docs/MODULES.md`.

## 13. Pekerjaan terbuka (per 2026-12-08)

Dari [AUDIT-PARITAS-TEMPLATE.md](AUDIT-PARITAS-TEMPLATE.md):
- **G1** Import jurnal historis dari Excel belum ada.
- **G2** Pastikan migrasi template + backfill sudah dijalankan di produksi.
- ~~**T1**~~ Batas user paket terlewati saat super admin menambah/memindahkan user: **diperbaiki 2026-12-08**. Pelajaran: hitungan untuk perusahaan lain harus lewat `TenantContext::runForTenant()`, karena model bertenant selalu tersaring perusahaan aktif.
- **T2** Backup perusahaan tidak bisa di-restore dari aplikasi.

Backlog lebih luas (AR/AP aging, rekonsiliasi bank, multi-entity, sistem modul) ada di [ROADMAP.md](ROADMAP.md) dan [MODULES.md](MODULES.md).
