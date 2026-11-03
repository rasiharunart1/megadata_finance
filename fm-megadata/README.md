# MEGADATA ISP Finance Management

Aplikasi web manajemen keuangan ISP berbasis **Laravel** — konversi penuh dari workbook Excel akuntansi (neraca, laba rugi, jurnal, penyusutan aset) menjadi aplikasi database dengan workflow approval, audit log, dan **arsitektur SaaS multi-tenant**. Fokus inti: transformasi pengolahan data **COA, Jurnal, Buku Besar, Neraca, dan Laba Rugi**.

> Kode sumber aplikasi berada di folder ini (`fm-megadata/`). Dokumentasi lengkap ada di [`../docs/`](../docs/) — lihat [DEPLOYMENT.md](../docs/DEPLOYMENT.md) untuk panduan deploy.

## Fitur Utama

- **Jurnal & Chart of Accounts** — jurnal multi-baris (D=K divalidasi server), nomor otomatis `J-YYYY-NNNN`, template transaksi, jurnal penyesuaian, reversal.
- **Workflow approval** — draft → approved/rejected → reversed; operator input, admin keputusan, super admin tata kelola.
- **Laporan keuangan** — laba rugi, neraca (komparatif YoY), buku besar, neraca saldo, kertas kerja; export Excel & PDF dengan blok tanda tangan.
- **Aset & penyusutan** — register aset, jurnal penyusutan bulanan otomatis (garis lurus), nilai buku real-time.
- **Tutup buku** — wizard jurnal penutup P&L → ekuitas, penguncian periode (`open` → `adjustment` → `closed` → `archived`).
- **SaaS multi-tenant** — platform master admin (kelola tenant, plan, trial 14 hari, limit per plan), data tenant terisolasi.
- **Safe reset & backup tenant** — reset data tenant dengan backup JSON otomatis wajib sebelum wipe (reset dibatalkan jika backup gagal), re-seed default, kredensial admin baru; daftar & unduh backup.
- **Audit log** — semua mutasi data tercatat (spatie/laravel-activitylog): siapa, apa, kapan.
- **API mobile** — REST `/api/v1` (Sanctum token) untuk jurnal & laporan ringkas.

## Role & Hirarki

| Level | Role | Cakupan |
|---|---|---|
| 0 | `master_admin` | Platform SaaS: tenant, plan, suspend, switch konteks tenant |
| 1 | `super_admin` | Tata kelola tenant: user, periode, tutup buku, audit log penuh |
| 2 | `admin` | Approve/reject/reverse jurnal, master data, export laporan |
| 3 | `operator` | Input jurnal draft, lihat laporan ringkas |

Detail alur kerja per role: [WORKFLOW-ROLES.md](../docs/WORKFLOW-ROLES.md).

Dokumentasi arsitektur sistem lengkap (fitur, matriks peran, keamanan, strategi API, pemetaan perhitungan Excel → kode, serta diagram ERD/RBAC/alur kerja): [ARSITEKTUR-SISTEM.md](../docs/ARSITEKTUR-SISTEM.md).

## Tech Stack

- PHP 8.3+, Laravel 13, PostgreSQL 15+ (dev/test: SQLite)
- Tailwind CSS 3 + Alpine.js 3 + Vite
- Laravel Breeze (auth), Sanctum (API token), spatie/activitylog, barryvdh/dompdf, maatwebsite/excel
- Pest untuk testing

## Instalasi (Development)

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

# .env: gunakan SQLite default untuk dev cepat, atau ganti ke PostgreSQL
#   DB_CONNECTION=pgsql
#   DB_HOST=127.0.0.1
#   DB_PORT=5432
#   DB_DATABASE=fm_megadata
#   DB_USERNAME=postgres
#   DB_PASSWORD=...

php artisan migrate
php artisan db:seed          # users + tax rates + template jurnal

npm run dev                   # atau: npm run build
php artisan serve
```

Data Excel historis (opsional, untuk verifikasi angka laporan di dev):

```bash
php artisan db:seed --class=DevExcelSeeder
```

## Akun Default (SEEDER)

Password akun seeding diambil dari environment variable. Pada **production**,
password **wajib** di-set eksplisit (seeder akan gagal jika dibiarkan kosong);
pada local/development, boleh dikosongkan dan akan memakai default dev di bawah.

| Role | Email | Env Password | Default dev |
|---|---|---|---|
| Master Admin | master@megadata.local | `SEED_PASSWORD_MASTER` | `Megadata#2025!Master` |
| Super Admin | superadmin@megadata.local | `SEED_PASSWORD_SUPER_ADMIN` | `Megadata#2025!SuperAdmin` |
| Admin Keuangan | admin@megadata.local | `SEED_PASSWORD_ADMIN` | `Megadata#2025!Admin` |
| Operator | operator@megadata.local | `SEED_PASSWORD_OPERATOR` | `Megadata#2025!Operator` |

Sebelum deploy production, set di `.env`:

```bash
SEED_PASSWORD_MASTER="<string-acak-kuat>"
SEED_PASSWORD_SUPER_ADMIN="<string-acak-kuat>"
SEED_PASSWORD_ADMIN="<string-acak-kuat>"
SEED_PASSWORD_OPERATOR="<string-acak-kuat>"
```

## Testing

```bash
php artisan test              # full suite (248 test)
php artisan test --testsuite=Feature --filter=ProfileTest
```

## Struktur Repo

```
├── docs/            # PRD, deployment, workflow, UAT, progress
├── fm-megadata/     # aplikasi Laravel (folder ini)
├── tasks/           # spec, plan, todo, capability map
└── ui-reference/    # referensi desain UI
```

## Deploy ke Production

Lihat [docs/DEPLOYMENT.md](../docs/DEPLOYMENT.md) — requirements server, setup, seeding, backup/restore, troubleshooting.
