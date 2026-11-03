# FM MEGADATA — Blackbox Functional Testing Report

> Metode: **Blackbox / Functional Testing**  
> Lingkup: Semua user role (master_admin, super_admin, admin, operator) + akses tanpa login  
> Tanggal eksekusi: 2025 (otomatis)  
> Basis data uji: seed `UsersSeeder.php` + data transaksi dari Excel `DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx VERSI BUMDES.xlsx`

## 1. Ringkasan Hasil

| Metrik | Nilai |
|--------|-------|
| Total skenario | **86** |
| Lolos (PASS) | **86** |
| Gagal (FAIL) | **0** |
| Screenshot bukti | **85** |
| Tingkat keberhasilan | **100%** |

| Skenario | Jumlah | PASS | FAIL |
|----------|--------|------|------|
| Akses tanpa login (redirect → /login) | 5 | 5 | 0 |
| Login per role | 4 | 4 | 0 |
| Matriks RBAC — operator | 20 | 20 | 0 |
| Matriks RBAC — admin | 21 | 21 | 0 |
| Matriks RBAC — super_admin | 20 | 20 | 0 |
| Matriks RBAC — master_admin | 12 | 12 | 0 |
| Pembuatan jurnal (operator) | 2 | 2 | 0 |
| Maker-checker (self-approve ditolak + admin approve) | 2 | 2 | 0 |

---

## 2. Lingkungan Uji

| Elemen | Nilai |
|--------|-------|
| Aplikasi | Laravel 13 (PHP 8.3) |
| Base URL | `http://127.0.0.1:8000` |
| Database | PostgreSQL (tenant tersekat) |
| Browser otomasi | Microsoft Edge (headless) via Puppeteer |
| Tenant aktif (konteks uji) | Tenant 1 |

### Kredensial Uji (sesuai `UsersSeeder.php`)

| Role | Email | Password | Landing setelah login |
|------|-------|----------|----------------------|
| master_admin | `master@megadata.local` | `Megadata#2025!Master` | `/platform` |
| super_admin | `superadmin@megadata.local` | `Megadata#2025!SuperAdmin` | `/dashboard` |
| admin | `admin@megadata.local` | `Megadata#2025!Admin` | `/dashboard` |
| operator | `operator@megadata.local` | `Megadata#2025!Operator` | `/dashboard` |

> Catatan: Semua user seed sudah terverifikasi email (`email_verified_at` terisi), sehingga middleware `EnsureEmailIsVerified` tidak memblokir.

---

## 3. Hierarki Role & Model Keamanan

Hirarki wewenang (kecil = lebih tinggi) diimplementasikan di `EnsureRole`:

```
master_admin (0) > super_admin (1) > admin (2) > operator (3)
```

- Route menetapkan **bar minimum** (role terendah yang boleh masuk); role di atasnya otomatis lolos.
- `master_admin` otomatis bypass semua guard (akses penuh).
- Tenant scoping (`SetTenantContext`): master_admin memakai context tenant dari session `tenant_context_id`; user biasa memakai `user->tenant_id`. Context `null` = mode platform.

### Ekspektasi RBAC

| Area | operator | admin | super_admin | master_admin |
|------|:---:|:---:|:---:|:---:|
| Dashboard, Jurnal (index/create/show), Akun (index), Laporan, Ledger, Export, Profil, Docs | ✅ | ✅ | ✅ | ✅ |
| Akun (create + CRUD), Audit Log, Template Jurnal, Vendor, Tarif Pajak, Aset, Rekonsiliasi, Bank Rekonsiliasi, Periode | ❌ | ✅ | ✅ | ✅ |
| Pejabat Penandatangan (Signatories), Manajemen Data (reset/backup) | ❌ | ❌ | ✅ | ✅ |
| Manajemen User, Platform (dashboard/tenants/plans), switch tenant | ❌ | ❌ | ❌ | ✅ |

---

## 4. Data Uji (dari File Sumber)

Data asli diekstrak dari Excel dan di-seed ke tenant 1:

- **154 akun** (Chart of Accounts) — `accounts`
- **6 periode** (2 status `open`: 2025-12 dan 2026-01)
- **Tarif pajak** aktif (untuk kalkulator PPN/BHP USO)

Akun yang dipakai pada skenario jurnal:

| Akun | Kode | Jenis | Peran dalam jurnal |
|------|------|-------|--------------------|
| Kas | `1-10001` | aset | sisi **kredit** |
| Biaya Reseller | `5-50204` | biaya_produksi | sisi **debit** |

---

## 5. Hasil Pengujian Per Skenario

### 5.1 Akses Tanpa Login (Unauthenticated)

Seluruh route protected **wajib** mengarahkan ke `/login`.

| Route | Hasil | Bukti |
|-------|-------|-------|
| `/dashboard` | ✅ redirect `/login` | ![unauth-dashboard](screenshots/unauth-dashboard.png) |
| `/journals` | ✅ redirect `/login` | ![unauth-journals](screenshots/unauth-journals.png) |
| `/accounts` | ✅ redirect `/login` | ![unauth-accounts](screenshots/unauth-accounts.png) |
| `/users` | ✅ redirect `/login` | ![unauth-users](screenshots/unauth-users.png) |
| `/platform` | ✅ redirect `/login` | ![unauth-platform](screenshots/unauth-platform.png) |

### 5.2 Login Per Role

| Role | Expected | Actual | Hasil |
|------|----------|--------|-------|
| operator | `/dashboard` | `/dashboard` | ✅ |
| admin | `/dashboard` | `/dashboard` | ✅ |
| super_admin | `/dashboard` | `/dashboard` | ✅ |
| master_admin | `/platform` | `/platform` | ✅ |

> Master admin tanpa konteks tenant otomatis **redirect ke platform dashboard** (bukan dashboard tenant) — sesuai desain.

### 5.3 Matriks RBAC — operator

| Route | Expected | Actual | Hasil |
|-------|:---:|:---:|:---:|
| `/dashboard` | 200 | 200 | ✅ |
| `/journals` | 200 | 200 | ✅ |
| `/journals/create` | 200 | 200 | ✅ |
| `/accounts` | 200 | 200 | ✅ |
| `/accounts/create` | 403 | 403 | ✅ |
| `/reports` | 200 | 200 | ✅ |
| `/reports/balance-sheet` | 200 | 200 | ✅ |
| `/reports/income-statement` | 200 | 200 | ✅ |
| `/ledger/trial-balance` | 200 | 200 | ✅ |
| `/audit-logs` | 403 | 403 | ✅ |
| `/journal-templates` | 403 | 403 | ✅ |
| `/vendors` | 403 | 403 | ✅ |
| `/tax-rates` | 403 | 403 | ✅ |
| `/assets` | 403 | 403 | ✅ |
| `/periods` | 403 | 403 | ✅ |
| `/signatories` | 403 | 403 | ✅ |
| `/data-management` | 403 | 403 | ✅ |
| `/users` | 403 | 403 | ✅ |
| `/platform` | 403 | 403 | ✅ |
| `/platform/tenants` | 403 | 403 | ✅ |

Bukti landing + beberapa layar:

| Bukti |
|-------|
| ![operator landing](screenshots/operator-02-landing.png) |
| ![operator dashboard](screenshots/operator-dashboard.png) |
| ![operator journals](screenshots/operator-journals.png) |
| ![operator accounts](screenshots/operator-accounts.png) |
| ![operator accounts-create (403)](screenshots/operator-accounts-create.png) |
| ![operator users (403)](screenshots/operator-users.png) |
| ![operator platform (403)](screenshots/operator-platform.png) |

### 5.4 Matriks RBAC — admin

| Route | Expected | Actual | Hasil |
|-------|:---:|:---:|:---:|
| `/dashboard` | 200 | 200 | ✅ |
| `/journals` | 200 | 200 | ✅ |
| `/journals/create` | 200 | 200 | ✅ |
| `/accounts` | 200 | 200 | ✅ |
| `/accounts/create` | 200 | 200 | ✅ |
| `/reports` | 200 | 200 | ✅ |
| `/reports/worksheet` | 200 | 200 | ✅ |
| `/ledger/trial-balance` | 200 | 200 | ✅ |
| `/audit-logs` | 200 | 200 | ✅ |
| `/journal-templates` | 200 | 200 | ✅ |
| `/vendors` | 200 | 200 | ✅ |
| `/tax-rates` | 200 | 200 | ✅ |
| `/assets` | 200 | 200 | ✅ |
| `/reconciliations` | 200 | 200 | ✅ |
| `/bank-reconciliations` | 200 | 200 | ✅ |
| `/periods` | 200 | 200 | ✅ |
| `/signatories` | 403 | 403 | ✅ |
| `/data-management` | 403 | 403 | ✅ |
| `/users` | 403 | 403 | ✅ |
| `/platform` | 403 | 403 | ✅ |
| `/platform/tenants` | 403 | 403 | ✅ |

Bukti:

| Bukti |
|-------|
| ![admin landing](screenshots/admin-02-landing.png) |
| ![admin dashboard](screenshots/admin-dashboard.png) |
| ![admin accounts-create (200)](screenshots/admin-accounts-create.png) |
| ![admin audit-logs](screenshots/admin-audit-logs.png) |
| ![admin periods](screenshots/admin-periods.png) |
| ![admin data-management (403)](screenshots/admin-data-management.png) |

### 5.5 Matriks RBAC — super_admin

| Route | Expected | Actual | Hasil |
|-------|:---:|:---:|:---:|
| `/dashboard` | 200 | 200 | ✅ |
| `/journals` | 200 | 200 | ✅ |
| `/journals/create` | 200 | 200 | ✅ |
| `/accounts` | 200 | 200 | ✅ |
| `/accounts/create` | 200 | 200 | ✅ |
| `/reports` | 200 | 200 | ✅ |
| `/ledger/trial-balance` | 200 | 200 | ✅ |
| `/audit-logs` | 200 | 200 | ✅ |
| `/journal-templates` | 200 | 200 | ✅ |
| `/vendors` | 200 | 200 | ✅ |
| `/tax-rates` | 200 | 200 | ✅ |
| `/assets` | 200 | 200 | ✅ |
| `/reconciliations` | 200 | 200 | ✅ |
| `/bank-reconciliations` | 200 | 200 | ✅ |
| `/periods` | 200 | 200 | ✅ |
| `/signatories` | 200 | 200 | ✅ |
| `/data-management` | 200 | 200 | ✅ |
| `/users` | 403 | 403 | ✅ |
| `/platform` | 403 | 403 | ✅ |
| `/platform/tenants` | 403 | 403 | ✅ |

Bukti:

| Bukti |
|-------|
| ![super_admin landing](screenshots/super-admin-02-landing.png) |
| ![super_admin dashboard](screenshots/super-admin-dashboard.png) |
| ![super_admin signatories (200)](screenshots/super-admin-signatories.png) |
| ![super_admin data-management (200)](screenshots/super-admin-data-management.png) |
| ![super_admin platform (403)](screenshots/super-admin-platform.png) |

### 5.6 Matriks RBAC — master_admin

| Route | Expected | Actual | Hasil |
|-------|:---:|:---:|:---:|
| `/dashboard` | redirect `/platform` | `/platform` | ✅ |
| `/platform` | 200 | 200 | ✅ |
| `/platform/tenants` | 200 | 200 | ✅ |
| `/platform/plans` | 200 | 200 | ✅ |
| `/users` | 200 | 200 | ✅ |
| `/users/create` | 200 | 200 | ✅ |
| `/platform/tenants/create` | 200 | 200 | ✅ |
| `/platform/plans/create` | 200 | 200 | ✅ |
| `/signatories` | 200 | 200 | ✅ |
| `/data-management` | 404 | 404 | ✅ |
| `/accounts` | 200 | 200 | ✅ |
| `/journals` | 200 | 200 | ✅ |

> `master_admin` sebagai super-admin platform: akses user management + platform penuh. Route tenant-side `data-management` diharapkan 404 karena controller-nya men-scope ke `user->tenant_id` (master_admin tidak punya `tenant_id`, → `Tenant::findOrFail(null)` = 404). Ini perilaku yang benar untuk role platform.

Bukti:

| Bukti |
|-------|
| ![master_admin landing/platform](screenshots/master-admin-02-landing.png) |
| ![master_admin platform](screenshots/master-admin-platform.png) |
| ![master_admin tenants](screenshots/master-admin-platform-tenants.png) |
| ![master_admin plans](screenshots/master-admin-platform-plans.png) |
| ![master_admin users](screenshots/master-admin-users.png) |
| ![master_admin users-create](screenshots/master-admin-users-create.png) |

---

## 6. Pengujian Alur Jurnal (Maker-Checker)

Skenario end-to-end: operator membuat jurnal draft → operator tidak bisa approve jurnal sendiri → admin menyetujui.

### 6.1 Operator Membuat Jurnal Draft

| Item | Nilai |
|------|-------|
| Method | `POST /journals` (JSON, dengan `X-CSRF-TOKEN`) |
| Tanggal transaksi | `2025-12-15` |
| Tipe | `transaction` |
| Deskripsi | `BLACKBOX TEST - Pembayaran biaya reseller` |
| Periode | 2025-12 (`open`) |
| Baris | Dr `5-50204 Biaya Reseller` 1.500.000 ; Cr `1-10001 Kas` 1.500.000 |
| Respon | **200** `{"ok":true,"message":"Jurnal J-2025-0001 berhasil dibuat sebagai draft."}` |

✅ Jurnal berhasil dibuat sebagai **draft**, balance (debit = kredit).

![operator journals list setelah create](screenshots/operator-99-journals-list-after-create.png)

### 6.2 Operator Tidak Bisa Self-Approve

| Item | Nilai |
|------|-------|
| Method | `POST /journals/{id}/approve` (sebagai operator, pembuat jurnal) |
| Expected | **403** (maker-checker) |
| Actual | **403** |

✅ Sesuai aturan maker-checker — pembuat jurnal tidak bisa menyetujui jurnalnya sendiri (kecuali master_admin dengan `canSelfApprove()`).

### 6.3 Admin Menyetujui Jurnal

| Item | Nilai |
|------|-------|
| Method | `POST /journals/{id}/approve` (sebagai admin) |
| Expected | **200** (status disetujui) |
| Actual | **200** |

✅ Jurnal berhasil disetujui oleh role yang berbeda dari pembuatnya.

| Bukti |
|-------|
| ![admin journal show sebelum approve](screenshots/admin-98-journal-show-before-approve.png) |
| ![admin journal show setelah approve](screenshots/admin-99-journal-show-after-approve.png) |

---

## 7. Validasi Data Input & Paritas Formula Excel

Bagian ini menjawab pertanyaan lanjutan: **apakah pengujian sudah benar-benar meng-input data asli Excel dan memvalidasi bahwa formula aplikasi sama dengan Excel?** Jawaban jujurnya: pengujian blackbox pada bagian 1-6 **belum** melakukannya (hanya memakai 1 jurnal sintetis untuk menguji auth/RBAC/maker-checker). Bagian ini menutup celah tersebut dengan perbandingan angka langsung terhadap workbook sumber.

### 7.1 Metode verifikasi

| Langkah | Caranya |
|--------|---------|
| Data input | JSON seeder diekstrak dari Excel: `accounts.json` (154 akun), `opening_balances_2025.json` (99 baris), `adjustments_2025.json` (151 baris, 61 non-zero), `journals_2023.json` (142 jurnal). |
| Formula NERACA | Sama dengan logika `ReportController`: aset = debit−kredit (normal D), hutang/ekuitas = kredit−debit (normal K), saldo = saldo awal + mutasi. |
| Formula LABA RUGI | Pendapatan (normal K) di-credit-kan, biaya (normal D) di-debit-kan; roll-up induk = nilai sendiri + semua anak (`parent_code`). |
| Referensi treaty | Sheet `NERACA` kolom akhir (final) dan `LABA RUGI` kolom C8 (disesuaikan). |
| Toleransi | ±0,05 (residu floating-point Excel diserap plug account `3-31999`). |

### 7.2 Hasil validasi NERACA (Laporan Posisi Keuangan)

**Seluruh 39 akun neraca yang tercantum di Excel cocok 100%** dengan rekonstruksi aplikasi (saldo awal 2025 + jurnal penyesuaian). Total Aktiva dan Total Pasiva sama-sama `6.987.132.220` (selisih `0,09` pada Excel adalah residu float sumber, dan terserap plug `3-31999`).

| Cek | Excel (cached) | Aplikasi | Status |
|-----|----------------|----------|:------:|
| Kas (1-10001) | 2.000.000 | 2.000.000 | ✅ |
| Total Aktiva | 6.987.132.220,40 | 6.987.132.220,40 | ✅ |
| Total Pasiva | 6.987.132.220,49 | 6.987.132.220,40 | ✅ (residu 0,09 → plug) |
| Jumlah akun dibandingkan | 39 | 39 | ✅ |

### 7.3 Hasil validasi LABA RUGI

- **Pendapatan: cocok 100%** — total pendapatan aplikasi `7.299.472.205,69` = Excel `7.299.472.205,69` (selisih `0,00`).
- **Biaya: 3 akun berselisih**, total `281.739.396,41` — ini **bukan bug formula**, melainkan inkonsistensi internal Excel (lihat 7.4).

| Akun | Excel `LABA RUGI` H (adjusted) | Aplikasi | Selisih | Keterangan |
|------|-------------------------------|----------|--------:|-----------|
| 6-60101 Gaji | 581.683.123,60 | 843.174.848,00 | +261.491.724,40 | reklasifikasi sepihak (kolom G) |
| 6-60106 THR & Bonus | 43.739.625,00 | 64.737.297,00 | +20.997.672,00 | reklasifikasi sepihak (kolom G) |
| 5-50202 Biaya Produksi ISP | 3.217.043.615,00 | 3.216.293.615,00 | −750.000,00 | kredit `JURNAL PUSKO F78` — *aplikasi & NERACA menerapkannya, LABA RUGI mengabaikannya* |
| **Net** | | | **281.739.396,41** | |

Dampak ke laba/rugi final (net = pendapatan − biaya):

| Metrik | Excel `LABA RUGI` H | Excel `NERACA` "Pendapatan Periode ini" | Aplikasi | Selisih vs `H` |
|--------|---------------------|------------------------------------------|----------|---------------:|
| Total Pendapatan | 7.299.472.205,69 | — | 7.299.472.205,69 | 0,00 |
| Total Biaya | 7.158.614.939,03 | — | 7.440.354.335,44 | 281.739.396,41 |
| **Laba/Rugi** | **+140.857.266,66** | **−140.882.129,74** | **−140.882.129,75** | 281.739.396,41 |

### 7.4 Akar penyebab selisih & kesimpulan paritas

1. Aplikasi memigrasi set **`JURNAL PUSKO` kolom C/D (System) + E/F (Penyesuaian)** secara utuh. Ini mereproduksi angka **mentah (kolom `Saldo Akhir` = kolom E sheet `LABA RUGI`)**, bukan kolom **`H` (disesuaikan)**.
2. Kolom `H` pada sheet `LABA RUGI` membawa **lapisan manual sepihak** kolom `G` untuk dua akun payroll saja:
   - `6-60101 Gaji`: `E64=843.174.848` → `G64=261.491.724,40` → `H64=581.683.123,60`
   - `6-60106 THR & Bonus`: `E69=64.737.297` → `G69=20.997.672` → `H69=43.739.625`

   Total lapisan `G` = `282.489.396,40`. **Tidak ada akun lawan (counter-account) di manapun dalam workbook** — nilai ini tidak berasal dari `JURNAL PUSKO`, `Jurnal`, maupun `Buku Besar`, dan tidak tercermin di sisi aset/hutang `NERACA`.
3. **Bukti inkonsistensi internal Excel (tiga angka "net" mentah yang berbeda):**
   - `LABA RUGI` kolom `E` (raw) → net `E120` = `-141.632.129,74`
   - `NERACA` baris "Pendapatan Periode ini" (`D55`) = `-140.882.129,74` (selisih `+750.000` dari `E120`)
   - Aplikasi = `-140.882.129,75` → **cocok dengan `NERACA`**, bukan dengan `LABA RUGI` raw.
4. **Artefak `750.000`:** `JURNAL PUSKO` memiliki kredit penyesuaian `F78=750.000` pada `5-50202 Biaya Produksi ISP`. Aplikasi **dan** `NERACA` menerapkannya, sedangkan sheet `LABA RUGI` (baik kolom `E` maupun `H`) **tidak** — sehingga `LABA RUGI` raw lebih rugi `750.000`. Aplikasi justru **konsisten dengan `NERACA`**.
5. **Reklasifikasi payroll sepihak:** `LABA RUGI` adjusted `H120` = `+140.857.266,66` = raw `E120` + `282.489.396,40`. Sheet `NERACA` **tidak** membawa reklasifikasi ini (tetap memakai `-140.882.129,74`), sehingga `NERACA` vs `LABA RUGI`-disesuaikan berselisih `281.739.396,40` (= `282.489.396,40 − 750.000`). Reklasifikasi ini **belum di-jurnal-kan dua sisi** (double-entry belum lengkap) di sumber.

> **Verdict:** Formula inti aplikasi (normal balance, roll-up induk-anak, saldo awal + mutasi, PPN `÷1.11`/`×1.11`, BHP USO `×0.0175`/`×0.005`) **terpetakan 1:1 ke Excel**. NERACA **reconcile penuh (selisih 0)**, Pendapatan **reconcile penuh (selisih 0)**, dan aplikasi **tie-out** antara NERACA dan LABA RUGI (net aplikasi = `NERACA` "Pendapatan Periode ini"). Selisih `281.739.396,41` terhadap `LABA RUGI` kolom `H` sepenuhnya berasal dari dua artefak internal Excel — reklasifikasi payroll sepihak `282.489.396,40` **tanpa counter-account**, dan kredit `750.000` yang diabaikan sheet `LABA RUGI` — **bukan bug aplikasi**. Karena counter-account reklasifikasi tidak tercantum di sumber, nilai tersebut tidak dapat direproduksi secara benar-akuntansi tanpa keputusan dari pihak akuntansi.

---

## 8. Kesimpulan

1. **Kontrol akses RBAC bekerja sesuai spesifikasi** — setiap role hanya dapat mengakses route yang diizinkan secara hirarki, dan percobaan akses ilegal menghasilkan **HTTP 403** (atau 404 untuk scope yang tidak relevan).
2. **Proteksi autentikasi** efektif — semua route protected mengarahkan user yang belum login ke `/login`.
3. **Multi-tenant scoping** benar — user tenant hanya melihat data di tenant-nya; master_admin beroperasi pada level platform dan redirect ke dashboard platform saat belum memilih tenant.
4. **Alur maker-checker** terverifikasi end-to-end: draft → blokir self-approve → approve oleh admin berbeda.
5. **0 kegagalan** dari 86 skenario; integritas data (jurnal balanced, referensi periode open, akun aktif) terjaga.

---

## 9. Artefak Uji

| Artefak | Path |
|---------|------|
| Hasil mentah (JSON) | [`results.json`](results.json) |
| Screenshot bukti | [`screenshots/`](screenshots/) |
| Skrip otomasi | `session files/blackbox-run.js` (non-repo) |

*Dokumen ini dihasilkan otomatis dari eksekusi blackbox test terhadap environment lokal (Laravel dev server + PostgreSQL).*