# MANUAL BOOK & PANDUAN OPERASIONAL SISTEM
# FM MEGADATA — Multi-Tenant Finance Management System

> **Aplikasi Manajemen Keuangan Multi-Tenant untuk ISP dan BUMDes**  
> Versi: 2.0 (Arsitektur 3-Role SaaS & Dynamic Branding)  
> Dokumen ini menyajikan panduan komprehensif mulai dari instalasi awal, konfigurasi platform SaaS, registrasi tenant, setup role pengguna, kustomisasi branding, hingga teknik input data massal dari spreadsheet Excel.

---

## DAFTAR ISI

1. [BAB 1: Konsep & Arsitektur Sistem Baru (3-Role Model)](#bab-1-konsep--arsitektur-sistem-baru-3-role-model)
   - [1.1 Hirarki dan Pembagian Tugas (Segregation of Duties)](#11-hirarki-dan-pembagian-tugas-segregation-of-duties)
   - [1.2 Isolasi Data Multi-Tenant & Dynamic Tenant Branding](#12-isolasi-data-multi-tenant--dynamic-tenant-branding)
2. [BAB 2: Persiapan & Fresh Migration Database](#bab-2-persiapan--fresh-migration-database)
   - [2.1 Kebutuhan Sistem & Environment](#21-kebutuhan-sistem--environment)
   - [2.2 Menjalankan Fresh Migration & Seeder](#22-menjalankan-fresh-migration--seeder)
   - [2.3 Akun Bawaan Hasil Seeder](#23-akun-bawaan-hasil-seeder)
3. [BAB 3: Panduan Super Admin SaaS (Platform Manager)](#bab-3-panduan-super-admin-saas-platform-manager)
   - [3.1 Login ke Super Admin SaaS](#31-login-ke-super-admin-saas)
   - [3.2 Mendaftarkan Perusahaan / Tenant Baru](#32-mendaftarkan-perusahaan--tenant-baru)
   - [3.3 Otomatisasi Onboarding Tenant Baru](#33-otomatisasi-onboarding-tenant-baru)
   - [3.4 Mengelola Akun Pengguna Tenant](#34-mengelola-akun-pengguna-tenant)
   - [3.5 Fitur Switch Tenant Context (Inspeksi Langsung)](#35-fitur-switch-tenant-context-inspeksi-langsung)
4. [BAB 4: Panduan Admin Tenant (Manajer Keuangan)](#bab-4-panduan-admin-tenant-manajer-keuangan)
   - [4.1 Login Admin Tenant](#41-login-admin-tenant)
   - [4.2 Mengatur Branding (Logo & Nama Perusahaan)](#42-mengatur-branding-logo--nama-perusahaan)
   - [4.3 Mengatur Bagan Akun (Chart of Accounts)](#43-mengatur-bagan-akun-chart-of-accounts)
   - [4.4 Mengelola Pejabat Penandatangan Laporan (Signatories)](#44-mengelola-pejabat-penandatangan-laporan-signatories)
   - [4.5 Approval & Penolakan Jurnal Transaksi](#45-approval--penolakan-jurnal-transaksi)
   - [4.6 Tutup Buku & Manajemen Periode Akuntansi](#46-tutup-buku--manajemen-periode-akuntansi)
   - [4.7 Reset Data & Backup Tenant](#47-reset-data--backup-tenant)
5. [BAB 5: Panduan Operator Keuangan (Staf Pencatat Transaksi)](#bab-5-panduan-operator-keuangan-staf-pencatat-transaksi)
   - [5.1 Login Operator](#51-login-operator)
   - [5.2 Mencatat Transaksi Jurnal Baru (Draft)](#52-mencatat-transaksi-jurnal-baru-draft)
   - [5.3 Menggunakan Template Transaksi Otomatis](#53-menggunakan-template-transaksi-otomatis)
   - [5.4 Memeriksa Status Jurnal](#54-memeriksa-status-jurnal)
6. [BAB 6: Panduan Input Data Massal dari Excel (Bulk Ingestion)](#bab-6-panduan-input-data-massal-dari-excel-bulk-ingestion)
   - [6.1 Cara Kerja Engine Parser Excel (BulkParser)](#61-cara-kerja-engine-parser-excel-bulkparser)
   - [6.2 Input Bagan Akun (CoA) Tambahan dari Excel](#62-input-bagan-akun-coa-tambahan-dari-excel)
   - [6.3 Input Daftar Vendor & Supplier dari Excel](#63-input-daftar-vendor--supplier-dari-excel)
   - [6.4 Input Inventaris & Aset Tetap dari Excel](#64-input-inventaris--aset-tetap-dari-excel)
   - [6.5 Input Pejabat Penandatangan Laporan dari Excel](#65-input-pejabat-penandatangan-laporan-dari-excel)
   - [6.6 Input Saldo Awal Neraca dari Excel](#66-input-saldo-awal-neraca-dari-excel)
7. [BAB 7: Laporan Keuangan & Export](#bab-7-laporan-keuangan--export)
   - [7.1 Buku Besar (General Ledger) & Neraca Saldo (Trial Balance)](#71-buku-besar-general-ledger--neraca-saldo-trial-balance)
   - [7.2 Laporan Laba Rugi (Income Statement)](#72-laporan-laba-rugi-income-statement)
   - [7.3 Laporan Posisi Keuangan (Neraca / Balance Sheet)](#73-laporan-posisi-keuangan-neraca--balance-sheet)
   - [7.4 Kertas Kerja 10 Kolom (Worksheet)](#74-kertas-kerja-10-kolom-worksheet)
   - [7.5 Ekspor ke File Excel & Cetak PDF Resmi](#75-ekspor-ke-file-excel--cetak-pdf-resmi)
8. [BAB 8: Troubleshooting & FAQ](#bab-8-troubleshooting--faq)

---

## BAB 1: Konsep & Arsitektur Sistem Baru (3-Role Model)

Aplikasi **FM MEGADATA** dibangun untuk mengelola akuntansi dan pembukuan banyak entitas bisnis (tenant) secara mandiri dan aman dalam satu instalasi cloud/server.

### 1.1 Hirarki dan Pembagian Tugas (Segregation of Duties)

Sistem menggunakan **3 Role Inti** yang terstruktur secara tegas:

```
                  ┌─────────────────────────────────────┐
                  │          Super Admin SaaS           │
                  │   (Platform Level / tenant_id=null)  │
                  └──────────────────┬──────────────────┘
                                     │ Mengelola Tenant & Plan
             ┌───────────────────────┴───────────────────────┐
             ▼                                               ▼
┌─────────────────────────┐                     ┌─────────────────────────┐
│     TENANT ALPHA        │                     │      TENANT BETA        │
│ ┌─────────────────────┐ │                     │ ┌─────────────────────┐ │
│ │     Admin Tenant    │ │                     │ │     Admin Tenant    │ │
│ │ (Approval & Setup)  │ │                     │ │ (Approval & Setup)  │ │
│ └──────────┬──────────┘ │                     │ └──────────┬──────────┘ │
│            │            │                     │            │            │
│ ┌──────────▼──────────┐ │                     │ ┌──────────▼──────────┐ │
│ │   Operator Tenant   │ │                     │ │   Operator Tenant   │ │
│ │    (Input Draft)    │ │                     │ │    (Input Draft)    │ │
│ └─────────────────────┘ │                     │ └─────────────────────┘ │
└─────────────────────────┘                     └─────────────────────────┘
```

| Role | Ruang Lingkup | Hak Akses Utama | Larangan / Batasan |
|---|---|---|---|
| **Super Admin SaaS** (`super_admin`) | Platform Global (`tenant_id = null`) | Mendaftarkan tenant baru, mengatur paket (Plan), manajemen user lintas tenant, context switcher ke semua tenant. | Tidak melakukan pencatatan transaksi harian. |
| **Admin Tenant** (`admin`) | Organisasi Tenant (`tenant_id != null`) | Hak penuh di tenant: kustomisasi branding (logo/nama), approve/reject jurnal, kelola CoA, aset, vendor, periode & tutup buku, backup/reset tenant. | Tidak bisa mengakses atau melihat data tenant perusahaan lain. |
| **Operator Tenant** (`operator`) | Organisasi Tenant (`tenant_id != null`) | Input transaksi jurnal harian (status: `draft`), melihat CoA, vendor, dan memantau status jurnal. | **Dilarang keras**: Menyetujui jurnal, membalik jurnal (*reversal*), mengubah branding, menutup buku, atau mereset data. |

### 1.2 Isolasi Data Multi-Tenant & Dynamic Tenant Branding

Setiap data keuangan (Jurnal, Akun, Vendor, Aset, Periode) dilindungi oleh trait `BelongsToTenant` dan `TenantScope`. Suatu tenant tidak akan pernah bisa membaca atau memodifikasi data milik tenant lain.

Setiap tenant memiliki **Dynamic Branding**:
- **Logo Perusahaan**: Tampil secara otomatis di pojok kiri atas *sidebar*, *navbar*, serta pada dokumen cetak PDF (Kop Surat Laporan Resmi).
- **Nama Perusahaan**: Menjadi judul identitas utama di seluruh antarmuka dan laporan.

---

## BAB 2: Persiapan & Fresh Migration Database

### 2.1 Kebutuhan Sistem & Environment
- PHP 8.3 atau lebih baru
- PostgreSQL 14+ atau SQLite 3
- Composer 2+
- Web Server (Nginx / Apache / `php artisan serve`)

Pastikan file `.env` sudah dikonfigurasi dengan koneksi database Anda.

### 2.2 Menjalankan Fresh Migration & Seeder

Jalankan perintah berikut di terminal:

```powershell
# 1. Bersihkan database dan jalankan seluruh migrasi beserta data awal
php artisan migrate:fresh --seed

# 2. Buat symlink storage agar file logo yang diunggah dapat diakses publik
php artisan storage:link

# 3. Jalankan server lokal
php artisan serve
```

### 2.3 Akun Bawaan Hasil Seeder

Secara default, seeder hanya membuat 1 akun platform utama (Super Admin SaaS) agar database bersih dan siap untuk pendaftaran tenant:

| Peran | Email | Password Default | Keterangan |
|---|---|---|---|
| **Super Admin SaaS** | `master@megadata.local` | `Megadata#2025!SuperAdmin` | Akses platform SaaS (Manajemen Tenant) |

> **Catatan Akun Tenant (Admin & Operator):**
> Sesuai konsep SaaS, akun **Admin Tenant** dan **Operator Tenant** dibuat melalui menu **Tenant Onboarding / Pendaftaran Tenant** oleh Super Admin SaaS setelah login.
> 
> *(Pada environment production, set variabel `.env`: `SEED_PASSWORD_SUPER_ADMIN="PasswordKuatAnda"` sebelum menjalankan seeder).*

---

## BAB 3: Panduan Super Admin SaaS (Platform Manager)

### 3.1 Login ke Super Admin SaaS
1. Buka browser dan arahkan ke URL `/login`.
2. Masukkan email: `master@megadata.local` dan password: `Megadata#2025!SuperAdmin`.
3. Setelah login, Anda akan diarahkan ke dashboard platform.

### 3.2 Mendaftarkan Perusahaan / Tenant Baru
Sebagai penyedia SaaS, Anda mendaftarkan perusahaan klien yang ingin menggunakan aplikasi:

1. Di menu sidebar, pilih **Platform SaaS** $\rightarrow$ **Tenant** (atau akses `/platform/tenants`).
2. Klik tombol **"Tambah Tenant"** di pojok kanan atas.
3. Lengkapi formulir pendaftaran:
   - **Nama Tenant**: Contoh `PT Digital Sarana Nusantara`.
   - **Nama Perusahaan (Branding)**: Contoh `PT Digital Sarana Nusantara` *(dapat mencantumkan bentuk badan hukum seperti PT / CV / BUMDes)*.
   - **Logo Perusahaan**: Upload file gambar logo perusahaan (PNG, JPG, SVG max 2MB).
   - **Paket Langganan**:
     - *Trial*: Maksimal 3 user, 50 jurnal/bulan (uji coba 30 hari).
     - *Business*: Maksimal 10 user, 500 jurnal/bulan.
     - *Pro*: Tanpa batasan user dan jurnal.
   - **Email & Telepon Kontak**: Kontak perwakilan perusahaan.
   - **Akun Administrator Tenant**:
     - **Nama Admin**: Contoh `Ahmad Fauzi`.
     - **Email Admin**: Contoh `admin@digitalsarana.com`.
     - **Password**: Minimal 8 karakter, contoh: `Admin#2025!`.
4. Klik tombol **"Simpan"**.

### 3.3 Otomatisasi Onboarding Tenant Baru
Begitu Anda menekan tombol simpan, sistem secara instan menjalankan prosedur `TenantOnboardingService`:
1. Mendaftarkan entitas perusahaan di database.
2. Mengunggah dan mempublikasikan logo perusahaan.
3. Membuat akun Admin perusahaan dengan role `admin`.
4. **Mengisi 60+ Bagan Akun standar (Chart of Accounts)** lengkap dengan relasi induk-anak (Kas, Bank, Piutang, Perlengkapan, Peralatan, Hutang Usaha, Modal Saham, Pendapatan Penjualan, Biaya Operasional).
5. Mendaftarkan Tarif Pajak default PPN 11%.
6. Membuat Template Transaksi Kas & Bank siap pakai.
7. Membuka Periode Akuntansi aktif untuk bulan dan tahun berjalan.

### 3.4 Mengelola Akun Pengguna Tenant
Untuk mendaftarkan operator bagi tenant yang baru dibuat:
1. Masuk ke menu **Administrasi** $\rightarrow$ **Manajemen User** (`/users`).
2. Klik **"Tambah User"** (`/users/create`).
3. Masukkan:
   - Nama: `Rina Operator`
   - Email: `operator@digitalsarana.com`
   - Role: Pilih **Operator**
   - Tenant: Pilih **PT Digital Sarana Nusantara**
   - Password: `Operator#2025!`
4. Klik **"Simpan"**.

### 3.5 Fitur Switch Tenant Context (Inspeksi Langsung)
Super Admin SaaS tidak perlu logout untuk melihat dashboard atau membantu pembukuan klien:
1. Klik dropdown **Pilih Tenant** di bilah navigasi atas (Navbar).
2. Pilih nama tenant yang ingin diinspeksi (misal `PT Digital Sarana Nusantara`).
3. Sistem seketika berpindah konteks ke tenant tersebut: logo, akun, jurnal, dan laporan yang tampil adalah milik tenant bersangkutan.
4. Untuk kembali ke platform utama, klik banner merah di atas atau tombol **"Keluar Mode Tenant"**.

---

## BAB 4: Panduan Admin Tenant (Manajer Keuangan)

### 4.1 Login Admin Tenant
1. Logout dari akun Super Admin.
2. Login dengan akun Admin Tenant yang baru dibuat (contoh: `admin@digitalsarana.com` / `Admin#2025!`).

### 4.2 Mengatur Branding (Logo & Nama Perusahaan)
Admin perusahaan memiliki kendali penuh atas identitas perusahaannya:
1. Buka menu **Pengaturan** $\rightarrow$ **Branding & Perusahaan** (`/settings/branding`).
2. Unggah logo resmi perusahaan Anda.
3. Perbarui nama perusahaan tampilan jika diperlukan.
4. Klik **"Simpan Branding"**.
5. Logo dan nama baru akan langsung berubah di:
   - Sidebar kiri atas
   - Header aplikasi
   - Kop surat laporan keuangan PDF

### 4.3 Mengatur Bagan Akun (Chart of Accounts)
Bagan akun bawaan sudah siap digunakan. Jika ingin menambah akun baru:
1. Buka menu **Bagan Akun** (`/accounts`).
2. Klik **"Akun Baru"** (`/accounts/create`).
3. Masukkan kode akun (misal: `1-10103`), nama akun (`Kas Lapangan`), kategori (`Aset Lancar`), saldo normal (`Debit`), dan akun induk (`1-10100 Kas`).
4. Klik **"Simpan Akun"**. *(Untuk input banyak akun sekaligus dari spreadsheet, lihat Bab 6).*

### 4.4 Mengelola Pejabat Penandatangan Laporan (Signatories)
Laporan keuangan resmi memerlukan nama dan tanda tangan pengurus:
1. Buka menu **Pengaturan** $\rightarrow$ **Pejabat TTD** (`/signatories`).
2. Tambahkan pejabat dengan urutan dan peran:
   - Disiapkan oleh: Staf Keuangan (`prepared`)
   - Diperiksa oleh: Manajer Operasional / Finance (`reviewed`)
   - Disetujui oleh: Direktur Utama / Kepala BUMDes (`approved`)
3. Data pejabat ini otomatis tercetak pada bagian bawah ekspor PDF Laporan Laba Rugi dan Neraca.

### 4.5 Approval & Penolakan Jurnal Transaksi
Sebagai kontrol internal, transaksi yang diinput staf operator berstatus `Draft` dan belum mempengaruhi buku besar.
1. Buka menu **Jurnal Transaksi** (`/journals`).
2. Filter status: **Draft**.
3. Periksa baris debit, kredit, dan bukti transaksi.
4. Klik tombol aksi:
   - **Setujui (Approve)**: Jurnal langsung aktif dan memperbarui Buku Besar serta Laporan Keuangan secara *real-time*.
   - **Tolak (Reject)**: Berikan catatan alasan penolakan agar operator dapat merevisinya.
5. **Bulk Approval**: Anda dapat mencentang beberapa jurnal sekaligus di daftar tabel, lalu klik tombol hijau **"Setujui Terpilih"** di atas tabel.

### 4.6 Tutup Buku & Manajemen Periode Akuntansi
Pada akhir bulan/tahun:
1. Buka menu **Periode & Tutup Buku** (`/periods`).
2. Pastikan seluruh transaksi bulan tersebut telah disetujui (tidak ada draft tersisa).
3. Klik **"Tutup Buku"** pada periode yang bersangkutan.
4. Sistem akan mengunci periode tersebut: tidak ada user yang dapat menambah, mengubah, atau menghapus transaksi pada tanggal yang telah ditutup buku.

### 4.7 Reset Data & Backup Tenant
Jika perusahaan ingin memulai pembukuan dari nol kembali setelah masa percobaan:
1. Buka menu **Administrasi** $\rightarrow$ **Manajemen Data** (`/data-management`).
2. Klik **"Unduh Backup"** untuk menyimpan cadangan data saat ini.
3. Jika ingin mereset, masukkan konfirmasi password admin dan klik **"Reset Data Transaksi"**.
4. Seluruh transaksi, jurnal, dan mutasi akan dibersihkan, sementara Bagan Akun (CoA) standar dan template jurnal akan dipulihkan secara bersih.

---

## BAB 5: Panduan Operator Keuangan (Staf Pencatat Transaksi)

### 5.1 Login Operator
1. Login menggunakan akun operator (contoh: `operator@digitalsarana.com` / `Operator#2025!`).
2. Tampilan sidebar operator difokuskan pada kegiatan operasional input data dan penelusuran. Tombol-tombol administrasi sistem disembunyikan secara otomatis.

### 5.2 Mencatat Transaksi Jurnal Baru (Draft)
1. Buka menu **Jurnal Transaksi** (`/journals`) $\rightarrow$ klik **"Buat Jurnal"** (`/journals/create`).
2. Isi formulir:
   - **Tanggal Transaksi**: Tanggal bukti pengeluaran/penerimaan.
   - **Nomor Referensi**: Nomor kuitansi, invoice, atau nota bank.
   - **Keterangan**: Deskripsi jelas peruntukan transaksi.
3. Tambahkan baris akun:
   - Pilih akun Debit dan masukkan nominal.
   - Pilih akun Kredit dan masukkan nominal.
   - Sistem memiliki indikator validasi otomatis: total Debit dan Kredit **wajib seimbang (balance)**.
4. Klik **"Simpan sebagai Draft"**.

### 5.3 Menggunakan Template Transaksi Otomatis
Untuk transaksi rutin (seperti pembayaran internet backbone, biaya listrik kantor, atau penerimaan kasir):
1. Pada form pembuatan jurnal, pilih opsi **"Gunakan Template"**.
2. Pilih nama template (misal: *Penerimaan Kasir Harian* atau *Beban Operasional Listrik*).
3. Akun debit dan kredit otomatis terisi, Anda hanya perlu memasukkan angka nominal transaksi.

### 5.4 Memeriksa Status Jurnal
- Jurnal yang baru diinput berstatus **`Draft`** (kuning).
- Setelah disetujui Admin, status berubah menjadi **`Approved`** (hijau).
- Jika ditolak oleh Admin, status menjadi **`Rejected`** (merah) beserta catatan revisi dari Admin. Operator dapat mengklik **Edit**, memperbaiki nominal/akun, dan mengajukannya kembali.

---

## BAB 6: Panduan Input Data Massal dari Excel (Bulk Ingestion)

Aplikasi FM MEGADATA memiliki fitur unggulan **Bulk Paste dari Excel** yang memungkinkan Anda memindahkan data ratusan baris dari lembar kerja Microsoft Excel / Google Sheets hanya dalam hitungan detik.

### 6.1 Cara Kerja Engine Parser Excel (BulkParser)
Modul parser ([BulkParser.php](C:/Users/ACER/Documents/to%20upload/PROYEK/FM%20MEGADATA/fm-megadata/app/Support/BulkParser.php)) memiliki kecerdasan:
1. **Auto-Detect Delimiter**: Mendeteksi otomatis pemisah kolom berupa Tab (default *copy* dari Excel), titik-koma (`;`), maupun koma (`,`).
2. **Normalisasi Angka Format Indonesia**:
   - Menghapus otomatis simbol mata uang seperti `Rp` dan spasi.
   - Memahami titik ribuan dan koma desimal Indonesia: `1.500.000,00` $\rightarrow$ `1500000.00`.
   - Tetap kompatibel dengan format angka internasional: `1,500,000.00` $\rightarrow$ `1500000.00`.
3. **Normalisasi Format Tanggal**:
   - Menerima format `DD/MM/YYYY` (31/01/2025) maupun `YYYY-MM-DD` (2025-01-31).
4. **Validasi & Preview Interaktif**:
   - Menampilkan tabel pratinjau sebelum data masuk ke database.
   - Menandai baris duplikat atau kolom yang kurang lengkap.

---

### 6.2 Input Bagan Akun (CoA) Tambahan dari Excel

Jika perusahaan Anda memiliki struktur akun khusus di Excel:

1. Buka menu **Bagan Akun** (`/accounts`) $\rightarrow$ klik **"Akun Baru"** (`/accounts/create`).
2. Klik tombol **"Bulk (Paste dari Excel)"** di kanan atas.
3. Di Excel Anda, siapkan kolom berurutan sebagai berikut:

| Kolom 1 | Kolom 2 | Kolom 3 | Kolom 4 | Kolom 5 |
|---|---|---|---|---|
| **Kode Akun** | **Nama Akun** | **Kategori** | **Saldo Normal** | **Kode Akun Induk (Opsional)** |
| `1-10103` | Kas Operasional Lapangan | asset | D | 1-10100 |
| `1-10202` | Bank BRI Operasional | asset | D | 1-10200 |
| `5-50110` | Beban Pemeliharaan ODP | expense | D | 5-50100 |
| `2-20105` | Hutang Supplier Kabel FO | liability | K | 2-20100 |

*Catatan Kategori*: `asset` (aset), `liability` (kewajiban), `equity` (modal), `revenue` (pendapatan), `expense` (biaya).  
*Catatan Saldo Normal*: `D` (Debit) atau `K` (Kredit).

4. Blok data di Excel (tanpa header), tekan **Ctrl+C**.
5. Klik kotak teks pada aplikasi, tekan **Ctrl+V**.
6. Periksa tabel preview di bawahnya, lalu klik **"Simpan Semua (Bulk)"**.

---

### 6.3 Input Daftar Vendor & Supplier dari Excel

1. Buka menu **Vendor** (`/vendors`) $\rightarrow$ klik **"Tambah Vendor"** (`/vendors/create`).
2. Klik tombol **"Bulk (Paste dari Excel)"**.
3. Siapkan susunan kolom di Excel:

| Kolom 1 | Kolom 2 | Kolom 3 | Kolom 4 | Kolom 5 | Kolom 6 |
|---|---|---|---|---|---|
| **Nama Vendor** | **Nama Kontak (PIC)** | **No. Telepon** | **Email** | **NPWP** | **Alamat Lengkap** |
| PT Media Antar Nusa | Bpk. Eko Prasetyo | 081234567890 | billing@citra.net.id | 01.234.567.8-012.000 | Gedung Cyber Lt 5 Jakarta |
| CV Kabel Nusantara Jaya | Ibu Diana | 081876543210 | sales@kabelnusantara.com | 02.345.678.9-034.000 | Ruko Grand Mall Blok B12 |

4. Copy-paste ke textarea dan klik **"Simpan Semua (Bulk)"**.

---

### 6.4 Input Inventaris & Aset Tetap dari Excel

1. Buka menu **Aset & Penyusutan** (`/assets`) $\rightarrow$ klik **"Tambah Aset"** (`/assets/create`).
2. Klik tombol **"Bulk (Paste dari Excel)"**.
3. Siapkan kolom di Excel:

| Kolom 1 | Kolom 2 | Kolom 3 | Kolom 4 | Kolom 5 | Kolom 6 | Kolom 7 |
|---|---|---|---|---|---|---|
| **Kode Aset** | **Nama Aset** | **Kode Akun Aset** | **Tanggal Perolehan** | **Harga Perolehan** | **Masa Manfaat (Bulan)** | **Nilai Residu** |
| `AST-001` | Router OLT ZTE C320 | 1-10600 | 2025-01-10 | 35.000.000 | 48 | 2.000.000 |
| `AST-002` | Fusion Splicer Tumtec | 1-10600 | 2025-01-15 | 18.500.000 | 36 | 1.000.000 |
| `AST-003` | Genset Silent 5 KVA | 1-10600 | 2025-01-20 | 22.000.000 | 60 | 3.000.000 |

4. Copy-paste data dan klik **"Simpan Semua (Bulk)"**.
5. Sistem akan otomatis menghitung jadwal penyusutan bulanan untuk setiap aset yang masuk!

---

### 6.5 Input Pejabat Penandatangan Laporan dari Excel

1. Buka menu **Pejabat TTD** (`/signatories`).
2. Klik tombol **"Bulk Input"**.
3. Salin data nama pengurus:

| Kolom 1 | Kolom 2 | Kolom 3 | Kolom 4 |
|---|---|---|---|
| **Nama Lengkap & Gelar** | **Jabatan** | **Urutan Kolom** | **Peran** |
| Muhammad Rizky, S.Kom | Staff Akuntansi | 1 | prepared |
| Hendra Gunawan, S.E. | Manajer Keuangan | 2 | reviewed |
| Drs. Bambang Sutrisno | Direktur Utama | 3 | approved |

4. Klik **"Simpan"**.

---

### 6.6 Input Saldo Awal Neraca dari Excel

Saldo awal pembukuan tahun berjalan dimasukkan melalui **Jurnal Transaksi** awal periode:

1. Buka spreadsheet neraca saldo akhir tahun sebelumnya (misal per 31 Desember).
2. Di aplikasi, buka menu **Jurnal Transaksi** $\rightarrow$ **"Buat Jurnal"** (`/journals/create`).
3. Set tanggal: `2025-01-01` (hari pertama periode aktif).
4. No. Referensi: `SALDO-AWAL-2025`.
5. Keterangan: `Pencatatan Saldo Awal Neraca Pembukuan Tahun 2025`.
6. Masukkan akun-akun neraca sesuai nilai di Excel:
   - Kas di Bank Mandiri: Masukkan di kolom **Debit**.
   - Piutang Pelanggan: Masukkan di kolom **Debit**.
   - Persediaan & Perlengkapan: Masukkan di kolom **Debit**.
   - Aset Peralatan & Jaringan: Masukkan di kolom **Debit**.
   - Akumulasi Penyusutan: Masukkan di kolom **Kredit**.
   - Hutang Usaha & Operasional: Masukkan di kolom **Kredit**.
   - Modal Disetor / Ekuitas: Masukkan di kolom **Kredit**.
   - Laba Ditahan Tahun Lalu: Masukkan di kolom **Kredit**.
7. Pastikan Total Debit = Total Kredit (indikator hijau seimbang).
8. Simpan sebagai Draft dan lakukan **Approve** oleh Admin.

---

## BAB 7: Laporan Keuangan & Export

Seluruh transaksi yang telah disetujui (Approved) seketika mengalir ke sistem pelaporan akuntansi standar.

```
Jurnal Disetujui (Approved)
            │
            ▼
┌─────────────────────────┐
│       Buku Besar        │ ──▶ Kartu Riwayat Mutasi per Akun
│    (General Ledger)     │
└───────────┬─────────────┘
            ▼
┌─────────────────────────┐
│      Neraca Saldo       │ ──▶ Ringkasan Saldo Akhir Debit / Kredit
│     (Trial Balance)     │
└───────────┬─────────────┘
            ├─────────────────────────────────────────┐
            ▼                                         ▼
┌─────────────────────────┐               ┌─────────────────────────┐
│    Laporan Laba Rugi    │               │  Laporan Posisi Keuangan│
│   (Income Statement)    │               │  (Neraca/Balance Sheet) │
│ Pendapatan dikurang     │               │ Aset = Kewajiban +      │
│ Beban Usaha & Non-Usaha │               │ Ekuitas (Laba Berjalan) │
└─────────────────────────┘               └─────────────────────────┘
```

### 7.1 Buku Besar (General Ledger) & Neraca Saldo (Trial Balance)
- **Buku Besar** (`/ledger/accounts/{id}`): Menampilkan rincian debit, kredit, dan saldo berjalan akun tertentu dalam rentang tanggal yang dipilih.
- **Neraca Saldo** (`/ledger/trial-balance`): Memastikan keseimbangan pembukuan seluruh akun sebelum menyusun laporan keuangan.

### 7.2 Laporan Laba Rugi (Income Statement)
Akses di `/reports/income-statement`. Menampilkan:
- Pendapatan Operasional (Jasa Internet, Pemasangan, dll).
- Harga Pokok Penjualan / Beban Langsung Jaringan (Bandwidth, Sewa Tiang, dll).
- Laba Kotor (*Gross Profit*).
- Beban Operasional Umum & Administrasi (Gaji, Listrik, Perawatan, Pemasaran).
- Laba Bersih Operasional.

### 7.3 Laporan Posisi Keuangan (Neraca / Balance Sheet)
Akses di `/reports/balance-sheet`. Menampilkan:
- **Aset**: Aset Lancar (Kas, Bank, Piutang) dan Aset Tetap (setelah dikurangi Akumulasi Penyusutan).
- **Kewajiban**: Hutang Usaha, Hutang Pajak, dan Hutang Jangka Panjang.
- **Ekuitas**: Modal Saham, Laba Ditahan, dan Laba Tahun Berjalan (hasil kalkulasi otomatis dari Laba Rugi).
- Memverifikasi persamaan akuntansi dasar: $\text{Aset} = \text{Kewajiban} + \text{Ekuitas}$.

### 7.4 Kertas Kerja 10 Kolom (Worksheet)
Akses di `/reports/worksheet`.  
Menyediakan lembar kerja 10 kolom akuntansi profesional:
1. Neraca Saldo (Debit / Kredit)
2. Penyesuaian / Adjusment (Debit / Kredit)
3. Neraca Saldo Setelah Penyesuaian (Debit / Kredit)
4. Laba Rugi (Debit / Kredit)
5. Neraca Akhir (Debit / Kredit)

### 7.5 Ekspor ke File Excel & Cetak PDF Resmi
Setiap halaman laporan dilengkapi tombol ekspor:
- **Ekspor Excel (.xlsx)**: File spreadsheet rapi berformula siap olah.
- **Cetak PDF**: Dokumen PDF berstandar cetak dengan **Logo Perusahaan Anda di Kop Surat**, nama entitas resmi, dan **Blok Tanda Tangan Pejabat** di bagian penutup.

---

## BAB 8: Troubleshooting & FAQ

### Q1: Logo perusahaan tidak tampil setelah diunggah, mengapa?
**Penyebab**: Symlink storage public Laravel belum dibuat atau terputus.  
**Solusi**: Jalankan perintah berikut di terminal:
```powershell
php artisan storage:link
```

### Q2: Mengapa saat menginput jurnal muncul pesan error tidak seimbang?
**Penyebab**: Prinsip akuntansi *double-entry* mewajibkan total nominal pada sisi Debit sama persis dengan total nominal pada sisi Kredit.  
**Solusi**: Periksa kembali angka transaksi Anda. Pastikan selisih Debit - Kredit = 0.

### Q3: Kenapa Operator tidak bisa melihat tombol "Setujui" atau menu "Tutup Buku"?
**Penyebab**: Hal ini adalah bagian dari fitur keamanan *Segregation of Duties*.  
**Solusi**: Operator hanya bertugas mencatat transaksi (draft). Persetujuan dan penutupan buku adalah hak eksklusif akun **Admin** atau **Super Admin SaaS**.

### Q4: Apakah saya bisa mengisi data langsung dengan seeder untuk demo/testing?
**Solusi**: Ya! Anda dapat menjalankan seeder data pengujian historis yang menyimulasikan transaksi riil ISP & BUMDes selama setahun penuh:
```powershell
php artisan db:seed --class=DevExcelSeeder
```

---

*FM MEGADATA — Solusi Akuntansi dan Manajemen Keuangan Andal untuk Bisnis Terintegrasi.*
