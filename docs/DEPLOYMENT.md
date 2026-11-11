 Deployment Guide — MEGADATA ISP Finance Management

Panduan deploy aplikasi ke server production dan persiapan data awal.

## 0. Struktur Repository

Repo berisi seluruh proyek (dokumentasi + aplikasi):

```
megadata_finance/
├── docs/            # PRD, deployment, workflow, UAT, progress
├── fm-megadata/     # aplikasi Laravel — DOCUMENT ROOT server = fm-megadata/public
├── tasks/           # spec, plan, todo
└── ui-reference/    # referensi desain UI
```

**Docroot web server harus mengarah ke `fm-megadata/public/`**, bukan root repo.

## 1. Requirements Server

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | 8.3+ | Ekstensi: pdo_pgsql, mbstring, gd, zip, intl |
| PostgreSQL | 15+ | DB khusus `fm_megadata`, user dengan password |
| Composer | 2.x | |
| Node.js + npm | 20+ | Hanya untuk build asset (opsional di server) |
| Web server | Nginx/Apache | Atau `php artisan serve` untuk internal |

## 2. Setup Awal

```bash
# 1. Clone repo
git clone https://github.com/rasiharunart1/megadata_finance.git
cd megadata_finance/fm-megadata

# 2. Install dependency
composer install --no-dev --optimize-autoloader

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env — sesuaikan:
#    APP_URL=https://finance.megadata.example
#    APP_ENV=production
#    APP_DEBUG=false
#    DB_CONNECTION=pgsql          (default .env.example = sqlite; WAJIB diganti)
#    DB_HOST / DB_PORT / DB_DATABASE=fm_megadata / DB_USERNAME / DB_PASSWORD
#    CORS_ALLOWED_ORIGINS=   (kosongkan; isi hanya jika ada web client lain)

# 5. Build asset frontend
npm install && npm run build

# 6. Migrate database
php artisan migrate --force

# 7. Buat akun master platform
php artisan db:seed --force
#    (UsersSeeder — hanya 1 akun super_admin master@megadata.local;
#     tarif pajak, template jurnal, CoA, dan user tenant dibuat per-tenant
#     saat onboarding, bukan lewat seeder platform)
```

## 3. User Default (WAJIB diganti setelah login pertama!)

Seeder hanya membuat **satu akun master platform**:

| Role | Email | Password |
|---|---|---|
| Super Admin SaaS (master platform) | master@megadata.local | dari `SEED_PASSWORD_SUPER_ADMIN` (wajib di-set di `.env` production; default dev: `Megadata#2025!SuperAdmin`) |

Akun ini tidak terikat tenant dan mengelola seluruh platform. Akun tenant
(admin/operator) dibuat saat onboarding tenant baru atau oleh admin tenant
melalui menu **Manajemen User** — tidak di-seed.

Segera setelah deploy:
1. Login sebagai master admin → ganti password akun master.
2. Buat tenant pertama via **Platform → Tenants → Create** (admin tenant
   dibuat otomatis saat onboarding).

## 4. SaaS Multi-Tenant

Aplikasi berjalan sebagai SaaS: satu instalasi melayani banyak tenant (BUMDes/ISP).

- **Onboarding tenant baru**: login master admin → **Platform → Tenants → Create**. Sistem otomatis membuat tenant + super admin awal + periode bulan berjalan (trial 14 hari).
- **Plan & limit**: menu **Platform → Plans** — batas jumlah user, jurnal/bulan, dan fitur export per plan. Tenant melebihi limit diblokir dengan pesan jelas (PlanLimitService).
- **Suspend/aktif**: tenant suspended tidak bisa diakses user-nya.
- **Switch konteks**: master admin bisa masuk ke tenant mana pun (menu **Switch**) untuk inspeksi; **Exit** untuk kembali ke platform.
- **Data terisolasi**: semua query otomatis ter-scope `tenant_id` — tenant tidak bisa melihat data tenant lain.

## 5. Input Data Awal (urutan wajib)

Database sengaja **kosong** — semua data diinput manual via form:

1. **Chart of Accounts** (Master Data → Chart of Accounts)
   - Struktur kode: aset=1, hutang=2, ekuitas=3, pendapatan=4, biaya produksi=5, biaya operasional=6, pendapatan lain=7, beban lain=8, BHP USO=9.
   - Buat akun induk lalu sub-akun (parent). Akun yang dipakai jurnal harus `is_active`.
2. **Periode Akuntansi** (Master Data → Periode)
   - Buat periode bulan berjalan (status `open`) sebelum input jurnal apa pun.
3. **Jurnal Saldo Awal** (Transaksi → Jurnal → + Jurnal Baru, tipe `Saldo Awal`)
   - Masukkan saldo awal kas, bank, piutang, aset, hutang, ekuitas per akun.
4. **Vendor** (opsional, untuk referensi transaksi)
5. **Aset & Penyusutan** (Master Data → Aset)
   - Daftarkan aset tetap + 3 akun terkait (aset, akumulasi, beban penyusutan).
   - Generate jurnal penyusutan bulanan via tombol **Generate Jurnal Penyusutan**.
6. **Jurnal transaksi harian** — operator input, admin approve.

## 6. Backup & Restore

```bash
# Backup (pg_dump)
pg_dump -U fm_user -h localhost fm_megadata > backup_$(date +%Y%m%d).sql

# Restore
psql -U fm_user -h localhost fm_megadata < backup_20261028.sql
```

Jadwal backup harian via cron:
```
0 2 * * * pg_dump -U fm_user fm_megadata | gzip > /var/backups/fm_$(date +\%Y\%m\%d).sql.gz
```

## 7. Reset Data

### 7a. Safe Reset per Tenant (in-app — direkomendasikan)

Tersedia dua pintu, keduanya dengan **backup wajib otomatis sebelum wipe**:

- **Master admin** (platform): Tenants → detail tenant → **Reset Data**
- **Super admin** (tenant): sidebar **Manajemen Data** → Danger Zone → Reset

Mekanisme: konfirmasi ketik nama tenant persis + isi kredensial super admin baru → sistem buat backup JSON (`storage/app/backups/tenant-{id}/backup-*.json`) → jika backup gagal, reset **dibatalkan total** → wipe semua data tenant (jurnal, aset, CoA, periode, template, user) → re-seed default → super admin baru dibuat → session di-logout paksa. Backup bisa diunduh dari halaman Backups (platform) atau Manajemen Data (tenant).

### 7b. Reset Total Platform (CLI — hanya saat development)

**HATI-HATI: menghapus SEMUA data SEMUA tenant.** Dilakukan hanya oleh admin server saat reset total:

```bash
php artisan migrate:fresh --force
php artisan db:seed --force
```

Data user (akun master platform) dibuat ulang, semua data keuangan kosong.

## 8. API Mobile

Endpoint base: `https://<domain>/api/v1`

| Method | Endpoint | Role | Fungsi |
|---|---|---|---|
| POST | /auth/token | publik | Login → token Sanctum |
| GET | /auth/me | semua | Profil user token |
| DELETE | /auth/token | semua | Logout (revoke token) |
| GET | /journals | semua | List jurnal (filter status/type/period/search, paginasi) |
| GET | /journals/meta | semua | Akun aktif + periode open + tipe jurnal |
| POST | /journals | semua | Buat jurnal draft |
| GET | /journals/{id} | semua | Detail jurnal + lines |
| POST | /journals/{id}/approve | admin+ | Approve jurnal draft |
| POST | /journals/{id}/reject | admin+ | Reject jurnal (wajib reason) |
| POST | /journals/{id}/reverse | admin+ | Reversal jurnal approved |
| GET | /reports/summary | semua | KPI dashboard (revenue/expense/profit/pending) |
| GET | /reports/income-statement | semua | Laba rugi YTD |
| GET | /reports/balance-sheet | semua | Neraca |

Auth: header `Authorization: Bearer <token>`. Rate limit: 60 req/menit per user (login: 10/5 menit per IP).

## 9. Keamanan

- Rate limit login web: 5 attempt + lockout (Breeze default).
- Rate limit login API: 10/5 menit per IP.
- Security headers: nosniff, DENY frame, strict referrer, HSTS saat HTTPS.
- CORS: default tertutup; buka via `CORS_ALLOWED_ORIGINS` di `.env` bila perlu.
- Semua aksi keuangan tercatat di Log Aktivitas (spatie/activitylog).
- Password di-hash bcrypt; token Sanctum di-hash di DB.
- Isolasi tenant: query ter-scope `tenant_id`; master admin satu-satunya role lintas tenant.

## 10. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| 500 saat buka halaman | APP_DEBUG=false menyembunyikan error | Cek `storage/logs/laravel.log` |
| Login gagal terus | User belum di-seed | `php artisan db:seed --force` |
| Tidak bisa input jurnal | Periode belum dibuka | Buat periode di menu Periode |
| Export PDF/Excel gagal | Ekstensi gd/zip tidak aktif | Enable ekstensi PHP |
| API 401 | Token expired/revoked | Login ulang untuk token baru |
| Halaman blank setelah deploy | Asset belum di-build | `npm install && npm run build` |
| Tenant tidak bisa login | Tenant suspended / trial habis | Cek di Platform → Tenants (master admin) |
