# Setup NHMedia Finance di Ubuntu + aaPanel

Panduan pemasangan pertama di server Ubuntu 22.04/24.04 yang memakai aaPanel, plus cara update berikutnya.
Ganti `keuangan.domainanda.com` dengan domain Anda di semua perintah.

Jalur yang dipakai aaPanel (default):

| Barang | Lokasi |
|---|---|
| Folder repo (hasil `git clone`) | `/www/wwwroot/keuangan.domainanda.com` |
| Folder aplikasi Laravel (subfolder repo) | `/www/wwwroot/keuangan.domainanda.com/fm-megadata` |
| PHP 8.3 CLI | `/www/server/php/83/bin/php` |
| User web | `www` |

> Semua perintah terminal di bawah dijalankan sebagai `root` (Terminal aaPanel atau SSH), kecuali disebut lain.

---

## 1. Pasang perangkat lunak dari App Store aaPanel

Buka **App Store** dan pasang:

1. **Nginx** (versi stabil terbaru).
2. **PHP-8.3**.
3. **PostgreSQL Manager**, lalu dari dalamnya pasang **PostgreSQL 16** (atau 15).
   Jangan pasang MySQL kalau tidak dipakai aplikasi lain.
4. **Supervisor Manager** (untuk queue worker).

Node.js dipasang lewat terminal (Vite 8 butuh Node 20.19+ atau 22.12+):

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt-get install -y nodejs
node -v   # harus v22.x
```

Composer:

```bash
curl -sS https://getcomposer.org/installer | /www/server/php/83/bin/php -- --install-dir=/usr/local/bin --filename=composer
ln -sf /www/server/php/83/bin/php /usr/bin/php   # agar perintah `php` = PHP 8.3
php -v
```

## 2. Atur PHP 8.3

**App Store → PHP-8.3 → Setting**:

- **Install extensions**: `fileinfo`, `opcache`, `pgsql` (berisi `pdo_pgsql`), `intl`, `redis` (opsional).
  Pastikan juga ada `bcmath`, `gd`, `zip`, `mbstring`, `xml`, `curl`. Cek dengan `php -m`.
- **Disabled functions**: hapus dari daftar `proc_open`, `proc_get_status`, `putenv`, `symlink`, `exec`, `shell_exec`.
  Composer, Artisan, dan `storage:link` butuh fungsi ini; aaPanel memblokirnya secara default.
- **Configuration**: `memory_limit = 512M`, `upload_max_filesize = 10M`, `post_max_size = 12M`, `max_execution_time = 120`.
- **OPcache** (Configuration file, bagian `[opcache]`):

  ```ini
  opcache.enable=1
  opcache.memory_consumption=192
  opcache.max_accelerated_files=20000
  opcache.validate_timestamps=0
  ```

  Dengan `validate_timestamps=0`, setiap kali kode di-update PHP **wajib di-restart** (lihat bagian Update).

Restart PHP-8.3 setelah selesai.

## 3. Database PostgreSQL

Aplikasi memakai dua role database:

- `fm_owner` untuk migrasi dan perintah Artisan.
- `fm_app` untuk aplikasi web. Role ini tunduk pada Row Level Security (isolasi antar perusahaan di level database).

Buka terminal lalu `sudo -u postgres psql`. Kalau perintah itu tidak dikenal, pakai path aaPanel: `/www/server/pgsql/bin/psql -U postgres`.

```sql
CREATE ROLE fm_owner LOGIN PASSWORD 'GANTI_PASSWORD_OWNER' NOSUPERUSER NOBYPASSRLS;
CREATE ROLE fm_app   LOGIN PASSWORD 'GANTI_PASSWORD_APP'   NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;

CREATE DATABASE fm_megadata OWNER fm_owner ENCODING 'UTF8';
\c fm_megadata
ALTER SCHEMA public OWNER TO fm_owner;

GRANT CONNECT ON DATABASE fm_megadata TO fm_app;
GRANT USAGE ON SCHEMA public TO fm_app;
ALTER DEFAULT PRIVILEGES FOR ROLE fm_owner IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO fm_app;
ALTER DEFAULT PRIVILEGES FOR ROLE fm_owner IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO fm_app;
\q
```

Pakai password panjang dan acak, lalu simpan di password manager. Port 5432 **jangan dibuka** di firewall aaPanel (Security). Aplikasi mengakses database lewat localhost.

> Database yang sudah ada isinya (misalnya hasil restore dari laptop)? Jalankan `tools/ops/postgres-roles.sql` setelah mengganti password di dalamnya.

## 4. Buat situs di aaPanel

**Website → Add site**:

- Domain: `keuangan.domainanda.com`
- PHP version: **PHP-83**
- Database: **jangan dibuat di sini** (sudah dibuat di langkah 3)

Lalu buka **Setting** situs tersebut:

- **Site directory**: matikan **Anti-XSS attack (open_basedir)** dulu. Setelah langkah 5, ubah Site directory menjadi
  `/www/wwwroot/keuangan.domainanda.com/fm-megadata` dan Running directory menjadi `/public`.
- **URL rewrite**: pilih template `laravel5` atau isi:

  ```nginx
  location / {
      try_files $uri $uri/ /index.php?$query_string;
  }
  ```

- **SSL → Let's Encrypt**: terbitkan sertifikat, lalu aktifkan **Force HTTPS**.
  Kalau domain di belakang Cloudflare, set SSL Cloudflare ke **Full (strict)**.

> HTTPS wajib aktif sebelum login pertama. Cookie sesi diset `secure`, jadi login lewat http akan selalu gagal.

## 5. Ambil kode

aaPanel mengisi folder situs dengan file contoh, dan `.user.ini` dikunci. Kosongkan foldernya dulu supaya `git clone` bisa jalan:

```bash
cd /www/wwwroot/keuangan.domainanda.com
chattr -i .user.ini 2>/dev/null
rm -rf ./* ./.user.ini ./.htaccess
git clone https://github.com/rasiharunart1/megadata_finance.git .
cd fm-megadata
```

Repo privat: saat diminta password, isi dengan Personal Access Token GitHub, atau pasang deploy key SSH.
Sekarang ubah **Site directory** di aaPanel seperti di langkah 4.

**Semua perintah berikutnya dijalankan dari `/www/wwwroot/keuangan.domainanda.com/fm-megadata`.**

## 6. File `.env`

```bash
cp .env.example .env
nano .env
```

Isi minimal untuk produksi:

```dotenv
APP_NAME="NHMedia Finance"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://keuangan.domainanda.com

LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=fm_megadata
DB_USERNAME=fm_app
DB_PASSWORD=GANTI_PASSWORD_APP

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

# Password awal akun master platform (super_admin). Wajib diisi sebelum db:seed.
SEED_PASSWORD_SUPER_ADMIN=GANTI_PASSWORD_MASTER_YANG_KUAT

# 2FA: wajib untuk super_admin
TWO_FACTOR_ENABLED=true
TWO_FACTOR_REQUIRED_ROLES=super_admin

# Isolasi tenant di level database (aktifkan setelah langkah 8)
RLS_ENABLED=false

# Email: Gmail SMTP + App Password (lihat "6a. Email Gmail" di bawah)
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=akunanda@gmail.com
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"
MAIL_FROM_ADDRESS=akunanda@gmail.com
MAIL_FROM_NAME="${APP_NAME}"

# Pendaftaran perusahaan mandiri (OTP email + persetujuan super admin)
SELF_REGISTRATION_ENABLED=true
REGISTRATION_EMAIL_DOMAINS=gmail.com
OTP_TTL_MINUTES=10
```

Lalu:

```bash
chmod 640 .env
```

### 6a. Email Gmail (kode OTP pendaftaran & lupa password)

1. Pakai akun Gmail khusus aplikasi (mis. `noreply.namabisnis@gmail.com`), bukan akun pribadi.
2. Aktifkan **2-Step Verification**: myaccount.google.com → Security → 2-Step Verification.
3. Buat **App Password**: myaccount.google.com/apppasswords → nama aplikasi bebas (mis. `FM Megadata`) → salin 16 karakter yang muncul. Ini yang diisi ke `MAIL_PASSWORD`, bukan password Gmail.
4. `MAIL_FROM_ADDRESS` harus sama dengan `MAIL_USERNAME` (Gmail menolak/menulis ulang alamat pengirim lain).
5. Port 587 + `MAIL_SCHEME=null` (STARTTLS). Bila hosting memblokir 587, pakai `MAIL_PORT=465` + `MAIL_SCHEME=smtps`.
6. Uji setelah `php artisan config:clear`:
   ```bash
   php artisan tinker --execute 'Mail::raw("Tes SMTP", fn ($m) => $m->to("emailanda@gmail.com")->subject("Tes"));'
   ```

Batas Gmail biasa sekitar **500 email/hari**. Kode OTP dikirim langsung (tanpa antrean); email pemberitahuan (pendaftaran baru, disetujui, ditolak) lewat queue, jadi worker `fm-queue` (langkah 10) wajib berjalan.

## 7. Install dependency dan build

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
npm ci
npm run build
php artisan storage:link
chown -R www:www /www/wwwroot/keuangan.domainanda.com
git config --global --add safe.directory /www/wwwroot/keuangan.domainanda.com
chmod -R 775 storage bootstrap/cache
```

## 8. Migrasi, akun master, dan RLS

Migrasi dijalankan sebagai `fm_owner`. Variabel di depan perintah menimpa `.env` hanya untuk perintah itu.
Config harus belum di-cache, jadi `config:clear` dijalankan dulu:

```bash
php artisan config:clear
DB_USERNAME=fm_owner DB_PASSWORD='GANTI_PASSWORD_OWNER' php artisan migrate --force
DB_USERNAME=fm_owner DB_PASSWORD='GANTI_PASSWORD_OWNER' php artisan db:seed --force
```

`db:seed` hanya membuat akun master `master@megadata.local` dengan password dari `SEED_PASSWORD_SUPER_ADMIN`.
Setelah berhasil, **hapus nilai `SEED_PASSWORD_SUPER_ADMIN` dari `.env`**.

Aktifkan RLS:

```bash
grep -q '^RLS_ENABLED=' .env && sed -i 's/^RLS_ENABLED=.*/RLS_ENABLED=true/' .env || echo 'RLS_ENABLED=true' >> .env
grep -n '^RLS_ENABLED\|^DB_USERNAME' .env   # harus RLS_ENABLED=true dan DB_USERNAME=fm_app
php artisan config:clear                    # config yang sudah di-cache mengabaikan perubahan .env
DB_USERNAME=fm_owner DB_PASSWORD='GANTI_PASSWORD_OWNER' php artisan rls:enable
php artisan rls:check        # memakai fm_app dari .env; harus menyatakan role tunduk RLS
```

Kalau aplikasi terkunci karena RLS, matikan dulu sambil diperiksa:

```bash
DB_USERNAME=fm_owner DB_PASSWORD='GANTI_PASSWORD_OWNER' php artisan rls:disable
```

Lalu set `RLS_ENABLED=false`.

## 9. Cache produksi

```bash
php artisan optimize
```

Ulangi perintah ini setiap kali `.env` atau kode berubah. Setelah itu, restart PHP-8.3 dari aaPanel.

## 10. Queue worker (Supervisor)

**App Store → Supervisor Manager → Add daemon**:

| Isian | Nilai |
|---|---|
| Name | `fm-queue` |
| Run user | `www` |
| Run dir | `/www/wwwroot/keuangan.domainanda.com/fm-megadata` |
| Start command | `/www/server/php/83/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600` |
| Processes | `1` |

## 11. Scheduler dan backup (Cron)

**Cron → Add task**, tipe **Shell Script**, jalankan setiap **1 menit**, user `www`:

```bash
cd /www/wwwroot/keuangan.domainanda.com/fm-megadata && /www/server/php/83/bin/php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan arsip log (bulanan), verifikasi arsip (mingguan), dan pembersihan token API (harian).

Backup database harian (jalankan sebagai `root`, misalnya pukul 01:30):

```bash
BACKUP_DIR=/www/backup/fm-db DB_NAME=fm_megadata DB_USER=postgres \
  bash /www/wwwroot/keuangan.domainanda.com/fm-megadata/tools/ops/backup-db.sh >> /var/log/fm-backup.log 2>&1
```

Backup yang hanya tersimpan di server yang sama belum aman. Isi `OFFSITE_CMD` (misalnya `rclone` ke Google Drive/S3) supaya salinannya ada di luar server.

## 12. Login pertama dan 2FA super admin

1. Buka `https://keuangan.domainanda.com` dan login sebagai `master@megadata.local`.
2. Ganti password bila diminta.
3. Aplikasi langsung membuka halaman **Autentikasi Dua Faktor**. Halaman lain tidak bisa dibuka sebelum langkah ini selesai.
4. Pindai QR code dengan Google Authenticator, Microsoft Authenticator, atau Authy, lalu masukkan kode 6 digit.
5. **Simpan kode pemulihan** yang muncul (cetak, atau simpan di password manager). Kode ini hanya ditampilkan sekali.

Sejak saat itu, setiap login super admin meminta kode dari aplikasi authenticator.
Role lain (admin, staf) tidak diwajibkan, tetapi bisa mengaktifkan 2FA sendiri dari menu profil.

HP hilang dan kode pemulihan juga hilang? Reset 2FA dari server:

```bash
php artisan two-factor:reset master@megadata.local
```

## 13. Smoke test

- [ ] Halaman login tampil dengan gembok HTTPS, tanpa peringatan mixed content.
- [ ] Login super admin meminta kode 2FA.
- [ ] Buat perusahaan (tenant) dan admin-nya, lalu login sebagai admin tersebut.
- [ ] Buat jurnal dan setujui (approve).
- [ ] Buka Laba Rugi, Neraca, dan Buku Besar; export satu PDF dan satu Excel.
- [ ] Upload logo perusahaan (PNG/JPG) dan pastikan tampil.
- [ ] `https://keuangan.domainanda.com/up` mengembalikan status 200.
- [ ] Supervisor `fm-queue` berstatus running.

## Update versi berikutnya

```bash
cd /www/wwwroot/keuangan.domainanda.com/fm-megadata
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan config:clear
DB_USERNAME=fm_owner DB_PASSWORD='GANTI_PASSWORD_OWNER' php artisan migrate --force
php artisan optimize
chown -R www:www /www/wwwroot/keuangan.domainanda.com
php artisan up
```

Setelah itu:

1. Restart PHP-8.3 dari aaPanel (OPcache).
2. Restart daemon `fm-queue` dari Supervisor Manager.

**Backup database sebelum setiap update yang membawa migrasi.**

## Hal yang tidak boleh dilakukan di server

- `php artisan test`: tes menolak berjalan di database non-SQLite, tetapi jangan dicoba.
- `migrate:fresh`, `db:wipe`, `migrate:rollback`: semuanya menghapus data.
- `APP_DEBUG=true` di produksi: membocorkan detail error dan konfigurasi.
- Memakai user `postgres` (superuser) di `.env`: superuser mengabaikan RLS.

## Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| 500 tanpa pesan | Baca `storage/logs/laravel.log`; biasanya izin folder (`chown -R www:www storage bootstrap/cache`). |
| `proc_open()`/`putenv()` has been disabled | Hapus fungsi itu dari Disabled functions PHP-8.3 (langkah 2). |
| `open_basedir restriction` | Matikan Anti-XSS di Site directory (langkah 4). |
| Login kembali ke halaman login terus | Situs belum HTTPS, atau `APP_URL` bukan `https://`. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan optimize` lagi, lalu restart PHP. |
| `rls:enable`: "Set RLS_ENABLED=true di .env lebih dulu" padahal sudah | Config masih ter-cache: `php artisan config:clear`. Cek juga `grep -n RLS_ENABLED .env` (sed tidak menambah baris yang tidak ada). |
| `rls:check`: "Role database : postgres" | `.env` masih memakai superuser. Buat role dengan `tools/ops/postgres-roles.sql` lalu set `DB_USERNAME=fm_app`. |
| `PHP Warning: Module "xxx" is already loaded` | Ekstensi dimuat dua kali. Hapus baris `extension=xxx` yang dobel di `/www/server/php/83/etc/php.ini` dan `php-cli.ini`. |
| Kode OTP tidak terkirim, log: `535 5.7.8 Username and Password not accepted` | `MAIL_PASSWORD` harus App Password 16 karakter, dan 2-Step Verification aktif. Jalankan `php artisan config:clear`. |
| OTP terkirim tetapi email "disetujui/ditolak" tidak sampai | Queue worker `fm-queue` mati. Cek Supervisor, lalu `php artisan queue:failed`. |
| Logo tidak tampil | `php artisan storage:link` belum dijalankan. |
| `Vite manifest not found` | `npm run build` belum dijalankan. |
