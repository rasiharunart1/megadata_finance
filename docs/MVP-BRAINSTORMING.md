# Brainstorming — Aplikasi Keuangan ISP (Laravel)

> **Tujuan**: Mengganti cara kerja manual dengan Excel ("DESEMBER 2025 NERACA LABA RUGI PUSKO ISP VERSI BUMDES.xlsx") menjadi aplikasi web Laravel yang lebih mudah, cepat, dan aman.
> **Scope**: Manajemen keuangan saja (jurnal → laporan). Payment gateway, tagihan pelanggan, dll. — **ditunda**.
> Perusahaan: **Megadata** (ISP independen — rebrand 27 Okt 2026, sudah lepas dari PT Puskomedia Indonesia; data historis Excel/jurnal 2023 tetap sebagai fakta sumber)
> **Dokumen ini memetakan SEMUA kolom & business logic yang ada di file Excel — tidak ada yang terlewat.**

---

## 1. Masalah dengan Cara Kerja Excel Saat Ini

| Masalah | Bukti di Excel | Dampak |
|---|---|---|
| **Formula sering error** | `#N/A`, `#VALUE!` di sheet Jurnal & Neraca Disesuaikan; `#REF!` di LABA RUGI L51 (`=N51` merujuk sel terhapus) | Laporan salah tanpa disadari |
| **Presisi angka rusak** | Saldo seperti `230992664.513513`, `836538888.522394` (float artifact) | Selisih kecil sulit dilacak |
| **Semua manual** | Buku Besar 11.000 baris via rumus INDEX/MATCH; jurnal penyesuaian diketik manual | Waktu habis, rawan salah |
| **Tidak ada kontrol akses** | Siapa pun yang pegang file bisa ubah angka apa pun | Tidak ada pertanggungjawaban |
| **Tidak ada audit trail** | Tidak ada riwayat siapa ubah apa kapan | Sulit investigasi saat selisih |
| **Kolaborasi sulit** | Satu file, satu orang pada satu waktu | Bottleneck, versi file bercampur |
| **Workbook ter-link eksternal** | `'[1]Daftar Piutang (3)'!$G$93`, `'[2]NERACA DISESUAIKAN'`, `'[3]LABA RUGI DISESUAIKAN'` — data piutang hidup di file lain | Data terpecah, sulit direkonsiliasi |
| **Kolom "coretan" G–W** | JURNAL PUSKO & NERACA DISESUAIKAN penuh hitungan samping (PPN, penyusutan, hutang per bulan) yang tidak terstruktur | Perhitungan penting tidak terdokumentasi |
| **Tidak ada validasi** | Bisa ketik jurnal tidak balance tanpa disadari | Neraca tidak balance di akhir bulan |

**Inti transformasi**: dari "manusia menghitung dengan rumus" menjadi "aplikasi menghitung, manusia hanya input & review".

---

## 2. Inventaris LENGKAP File Excel → Aplikasi

### 2.1 Pemetaan Sheet → Modul

| Sheet Excel | Kolom/Isi | Menjadi di Aplikasi |
|---|---|---|
| **CoA** (149 akun) | No, Kode, Nama, Posisi, D/K, Saldo Awal (JULI 2023) + kolom samping H–M (breakdown pendapatan) | Modul Chart of Accounts (data via seeder) |
| **Jurnal** (~1.900 baris) | Tanggal, No. Jurnal, CoA, Akun (VLOOKUP), Keterangan, Ref (auto `C&"-"&COUNTIF`), Debet, Kredit | Modul Jurnal Umum |
| **Buku Besar** (~11.000 baris) | Header per akun (Kode, Nama, Posisi, Saldo Awal, D/K, Jmlh Baris) + mutasi + running balance | Halaman Buku Besar otomatis |
| **JURNAL PUSKO** (worksheet penyesuaian) | Kode, Nama, System D/K, Jurnal Penyesuaian D/K + kolom hitungan samping G–W | Modul Jurnal Penyesuaian + Kertas Kerja |
| **NERACA DISESUAIKAN** | Saldo Awal (F), Debet (H), Kredit (I), Saldo Akhir (J) + Total Aktiva/Pasiva + balance check | Laporan Neraca Saldo Disesuaikan |
| **LABA RUGI DISESUAIKAN** | Struktur F/H/I/J sama, parent SUM sub-akun | Laporan LR Disesuaikan |
| **NERACA** (final) | Saldo Akhir (D), SELISIH 2024 (E), PERUBAHAN 2025 (F) + blok tanda tangan | Laporan Neraca + YoY + approval |
| **LABA RUGI** (final) | Saldo Akhir (E), mirror H, catatan K | Laporan Laba Rugi + catatan |

### 2.2 Skema Kode Akun (WAJIB dipertahankan)

Struktur kode di Excel — aplikasi harus validasi prefix sesuai kategori:

| Prefix | Kategori | Contoh dari Excel |
|---|---|---|
| `1-` | Aset | `1-10001` Kas, `1-10003` BCA, `1-10702` Aset Tetap Jaringan, `1-10751` Akumulasi Penyusutan |
| `2-` | Hutang | `2-20100` Hutang Usaha, `2-20400` Hutang BHP USO, `2-20500` PPN Keluaran |
| `3-` | Ekuitas | `3-30001` Tambahan Modal Disetor, `3-30999` Ekuitas Saldo Awal |
| `4-` | Pendapatan | `4-40000` Pendapatan Jasa, `4-40101` Pendapatan Broadband |
| `5-` | Biaya Produksi | `5-50202` Biaya Produksi ISP, `5-50204` Biaya Reseller |
| `6-` | Biaya Operasional | `6-60101` Gaji, `6-60217` Listrik, `6-60503` Penyusutan |
| `7-` | Pendapatan Lain-lain | `7-70000` Pendapatan Bunga Bank, `7-70099` Pendapatan Lain-lain |
| `8-` | Beban Lain-lain | `8-80000` Beban Bunga, `8-80002` Beban Pajak PPH |
| `9-` | Beban BHP USO | `9-90000` Beban BHP USO, `9-90001` Biaya Kerugian |

**Sub-akun**: notasi titik — `4-40000.1` Instalasi Jaringan Backbon, `4-40101.1` Paket langganan, `5-50202.2` Bahan Baku Instalasi Jaringan Backbon. Beberapa baris tanpa No (baris sub). Aplikasi: field `parent_id` + tampilan hierarki.

**Kategori Posisi di Excel**: Aset, Hutang, Ekutas (sic — typo di Excel, jadi Ekuitas), Pendapatan, Biaya. D/K menentukan arah saldo: `J = F+H-I` (akun D) vs `J = F-H+I` (akun K).

### 2.3 Business Logic per Sheet (tidak boleh ada yang terlewat)

#### A. Jurnal — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| Tanggal, No. Jurnal | No. jurnal manual per transaksi | Auto-numbering per periode |
| CoA → Akun | `VLOOKUP` ke Tabel_CoA (named range) | Dropdown/autocomplete akun |
| Keterangan | Teks bebas, pola berulang ("PEND BROADBAND VIA BKD", "SETOR BRI", "GAJI") | Template transaksi |
| Ref | `=C5&"-"&COUNTIF(...)` auto-reference per akun | System-generated line ref |
| Debet/Kredit | Baris "Total" per transaksi = cek balance | Validasi hard Debet=Kredit |
| Named ranges | Tabel_CoA, No_Jurnal, Ket, Debet, Ref | Tidak perlu — DB query |

#### B. Buku Besar — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| Header blok | Kode, Nama, Posisi, Saldo Awal, D/K, Jmlh Baris (`COUNTIF`) | Header halaman per akun |
| Mutasi | INDEX/MATCH dari Jurnal via Ref | Query DB otomatis |
| Running balance (G) | Saldo berjalan per baris | Kolom saldo berjalan |
| Kolom Q | Row counter | Pagination |

#### C. JURNAL PUSKO (worksheet penyesuaian) — INI YANG PALING KAYA
| Elemen Excel | Logika | Fitur Aplikasi |
|---|---|---|
| Kolom C/D (System) | Mutasi sistem sebelum penyesuaian | Laporan neraca saldo reguler |
| Kolom E/F (Jurnal Penyesuaian) | Debet/Kredit penyesuaian | Modul Jurnal Penyesuaian (flag `is_adjustment`) |
| Baris 162 | `SUM` keempat kolom | Total otomatis |
| F163 | `=E162-F162` balance check | Validasi balance penyesuaian |
| **PPN 11%** | `=L21*1.11`, `/1.11` (ekstraksi DPP) — muncul di banyak tempat | Kalkulator PPN di form jurnal + field DPP/PPN |
| **BHP USO 0.0175** | Rate BHP terhadap pendapatan | Setting rate pajak/levy configurable |
| **USO 0.005** | Rate USO | Setting rate configurable |
| **Penyusutan bulanan** | Baris Akumulasi Penyusutan dengan breakdown per bulan (602083/bulan) | Modul Penyusutan (schedule per aset) |
| **Tripay admin fee** | Per bulan (MEI–SEPTEMBER) | Template transaksi biaya admin |
| **Jumlah unit × harga** | `=39*574291`, `=57*574291`, `=482*574291` (modem), `53 km backbone`, `7 km homepas × 1600` | Register aset (qty × unit price) |
| **Hutang per bulan** | Schedule januari–september dengan `/1.11` DPP | Aging hutang per vendor |
| **Catatan status** | "BELUM KONFIRMASI", "MASUK BIAYA DIBAYAR DIMUKA", "BULAN AGUSTUS BIAYA 2X", "TRIPAY BIAYA ADMIN", "HUTANG BARISTA JULI/AGUSTUS", "SELISIH BROADBAND" | Flag status rekonsiliasi + notes |
| Vendor upstream | Metro, Upstream, NAP, IFORTE, NTT, Barista | Master vendor/upstream |

#### D. NERACA DISESUAIKAN — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| F (Saldo Awal) | Dari CoA | Saldo awal periode |
| H (Debet) | `='JURNAL PUSKO'!E...` | Mutasi debet penyesuaian |
| I (Kredit) | `='JURNAL PUSKO'!F...` | Mutasi kredit penyesuaian |
| J (Saldo Akhir) | `=F+H-I` (D) / `=F-H+I` (K) | Saldo akhir dihitung sistem |
| J40 Total Aktiva | `=J23+J31-J39` (aset − akumulasi penyusutan) | Subtotal aset neto |
| J56 Total Pasiva | `=SUM` hutang+ekuitas | Subtotal pasiva |
| J58 | `=J40-J56` balance check | Sistem tolak closing jika ≠ 0 |
| Kolom K–W samping | Rekonsiliasi bank, DPP/PPN split, schedule penyusutan bulanan (602083/bulan), hutang pajak | Kertas kerja + modul penyusutan |
| Ref eksternal | `'[1]Daftar Piutang (3)'!$G$93` dll. | Catatan: piutang detail di file lain → modul piutang masa depan (input via form) |

#### E. LABA RUGI DISESUAIKAN — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| F/H/I/J | Struktur sama dengan neraca disesuaikan | Laporan LR disesuaikan |
| Parent SUM | `J6=SUM(J7:J11)` — akun parent menjumlahkan sub-akun | Hierarki laporan otomatis |
| Kode 4- s/d 8- | Pendapatan → Biaya Produksi → Biaya Operasional → Pendapatan Lain → Beban Lain | Urutan bagian laporan |
| Catatan samping | "IFORTE AGUSTUS", "NTT AGUSTUS" | Notes per baris laporan |
| J121 Laba/Rugi | `=J31-J58-J109+J114-J120` (Pendapatan − Biaya Produksi − Biaya Operasional + Pendapatan Lain − Beban Lain) | Formula laba/rugi sistem |

#### F. NERACA (final) — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| D (Saldo Akhir) | `='NERACA DISESUAIKAN'!J...` | Laporan final |
| E (SELISIH 2024) | Nilai tahun lalu | Perbandingan YoY |
| F (PERUBAHAN 2025) | `=900000*577` (homepas), `=352*2000000` | Perhitungan perubahan aset |
| N/O/P samping | Pajak masukan/keluaran SUM, HUTANG PAJAK | Laporan pajak ringkas |
| M56 | `=D56-D40` balance check | Validasi balance |
| Blok tanda tangan | Banyumas, 10 Desember 2025 — Menyetujui (Aji Taruno, Manager Bisnis & Operasional) / Dibuat oleh (Ali Mafruhi, PJ Accounting) | Approval laporan + blok ttd di PDF |

#### G. LABA RUGI (final) — kolom & logika
| Kolom Excel | Logika | Fitur Aplikasi |
|---|---|---|
| E (Saldo Akhir) | `='LABA RUGI DISESUAIKAN'!J...` | Laporan final |
| H | `=E7` mirror untuk penyesuaian manual (G64 gaji, G69 THR) | Kolom penyesuaian review |
| K (catatan) | "pendapatan non tunai", "ditandai dulu", "transaksi yang biasa jangan lupa disamakan di jurnal" | Notes per baris |
| E120 Laba/Rugi | `=E31-E58-E109+E114-E119` | Formula laba/rugi sistem |
| K51/L51/M51 | IP Transit calc dengan `#REF!` error | Buktikan bahaya Excel manual |
| Blok ttd | Destiana Kusumastuti / Novi Yulianingsih (Accounting) | Approval laporan |

---

## 3. Workflow Lama vs Baru (Before → After)

### Closing Bulanan — Sekarang (Excel)

```mermaid
flowchart TD
    A[Kumpulkan bukti transaksi] --> B[Input jurnal manual di Excel]
    B --> C[Copy-paste / rumus ke Buku Besar]
    C --> D[Hitung ulang semua saldo]
    D --> E{Neraca balance?}
    E -- tidak --> F[Debug formula #N/A #VALUE! #REF!]
    F --> D
    E -- ya --> G[Hitung penyesuaian di kolom samping G-W]
    G --> H[Ketik jurnal penyesuaian manual]
    H --> I[Copy ke sheet penyesuaian]
    I --> J[Hitung neraca & LR disesuaikan]
    J --> K[Format & print laporan + ttd]
    K --> L[Selesai - berjam-jam/berhari-hari]
```

### Closing Bulanan — Nanti (Aplikasi)

```mermaid
flowchart TD
    A[Input jurnal via form<br/>validasi balance otomatis] --> B[Admin approve]
    B --> C[Buku besar & saldo ter-update otomatis]
    C --> D[Penyesuaian: PPN/penyusutan/hutang<br/>dihitung modul, tinggal review]
    D --> E[Klik laporan: Neraca/LR + YoY<br/>real-time]
    E --> F[Super Admin closing periode]
    F --> G[Export PDF dengan blok ttd 1 klik]
    G --> H[Selesai - menit, bukan hari]
```

### Contoh Transaksi Harian — Sekarang vs Nanti

**Sekarang** (pendapatan broadband via BKD, dari data Excel):
1. Buka Excel, cari baris kosong di sheet Jurnal.
2. Ketik 4 baris (Kas BKD, Piutang Broadband, PPN Keluaran, dll.) manual.
3. Ketik rumus Total, cek balance manual.
4. Copy ke Buku Besar / pastikan rumus menangkap baris baru.
5. Ulangi untuk puluhan transaksi per hari.

**Nanti**:
1. Klik "Transaksi Baru" → pilih template **"PEND BROADBAND VIA BKD"**.
2. Isi tanggal + nominal → sistem generate 4 baris jurnal otomatis (termasuk split PPN 11%).
3. Klik simpan → validasi balance otomatis, Buku Besar ter-update.
4. Selesai dalam < 1 menit.

---

## 4. Fitur MVP (Fokus Keuangan Saja)

### 4.1 Modul Inti

#### A. Chart of Accounts (CoA)
- CRUD akun: kode, nama, kategori (9 kategori sesuai prefix 1- s/d 9-), D/K, saldo awal.
- **Validasi kode otomatis**: prefix harus cocok kategori; sub-akun notasi titik (`4-40101.1`) → parent-child.
- Hierarki parent-child (mis. `4-40101` Broadband → "Paket langganan", "Pemasangan", "Reaktivasi").
- **Import awal dari Excel** (149 akun, termasuk saldo awal JULI 2023) — *terselesaikan via seeder; fitur import dihapus (keputusan 28 Okt)*.
- Soft-delete (nonaktifkan akun, histori tetap aman).

#### B. Jurnal Umum (Double-Entry)
- Form multi-baris: pilih akun (autocomplete), debit/kredit, keterangan.
- **Validasi Debet = Kredit** — tidak bisa simpan jika tidak balance.
- **Auto-numbering** no. jurnal & line ref (menggantikan pola COUNTIF Excel).
- **Kalkulator PPN 11%**: input DPP → PPN otomatis, atau input total → ekstraksi DPP (`/1.11`) — persis pola hitung di JURNAL PUSKO.
- **Template transaksi berulang** (fitur killer untuk ISP):
  - "PEND BROADBAND VIA BKD", "PEND BROADBAND VIA BRI", "PEND VIA TRIPAY", "SETOR BRI", "GAJI", "LISTRIK PLN", "BHP USO", "TRIPAY BIAYA ADMIN", dll.
  - Template mendukung rasio (mis. PPN 11% dari nominal) + nominal tetap.
- Status: Draft → Approved (workflow approval).
- Lampiran bukti (foto nota/transfer).
- Void/reversal untuk jurnal approved (tidak pernah hard-delete).
- Pencarian & filter: tanggal, no. jurnal, akun, keterangan, status.

#### C. Buku Besar (Otomatis)
- Ter-generate dari jurnal — **zero input manual** (menggantikan 11.000 baris INDEX/MATCH).
- View per akun: header (kode, nama, posisi, saldo awal, D/K) → mutasi → saldo berjalan → saldo akhir.
- Filter periode + export.

#### D. Laporan Keuangan
- **Neraca Saldo** (trial balance) — menggantikan kolom System di JURNAL PUSKO.
- **Neraca Saldo Disesuaikan** — toggle "termasuk jurnal penyesuaian" (kolom F/H/I/J persis Excel).
- **Laba Rugi** — breakdown sub-akun hierarkis persis format Excel (Pendapatan Jasa → Biaya Produksi → Biaya Operasional → Pendapatan Lain → Beban Lain → BHP USO → Laba/Rugi).
- **Neraca** — Total Aktiva (aset − akumulasi penyusutan) vs Total Pasiva; balance check otomatis.
- **Perbandingan YoY** — kolom "SELISIH 2024 / PERUBAHAN 2025" jadi otomatis.
- **Notes per baris laporan** — menggantikan catatan samping Excel ("pendapatan non tunai", "IFORTE AGUSTUS").
- **Blok tanda tangan & approval laporan** — Menyetujui/Dibuat oleh, tanggal, jabatan (persis blok ttd di NERACA & LABA RUGI final).
- Export **PDF & Excel** (format mirip laporan Excel lama supaya transisi mudah).

#### E. Jurnal Penyesuaian + Kertas Kerja
- Input penyesuaian akhir periode (koreksi, akrual, depresiasi).
- Ditandai terpisah (flag `is_adjustment`) — muncul di laporan versi "disesuaikan".
- **Kertas Kerja (Worksheet) per periode** — pengganti kolom samping G–W di JURNAL PUSKO:
  - Tempat hitung PPN/DPP, BHP USO, penyusutan bulanan, hutang per vendor, sebelum dijadikan jurnal.
  - Bisa attach catatan status: "BELUM KONFIRMASI", "MASUK BIAYA DIBAYAR DIMUKA", "BULAN AGUSTUS BIAYA 2X".
  - Satu kertas kerja → generate jurnal penyesuaian 1 klik.

#### F. Modul Penyusutan & Amortisasi
- Register aset: kategori (Data Center/POP, Jaringan, Homepas, Peralatan Kantor, Aset Tak Berwujud, Mobil, Pendirian), nilai perolehan, umur ekonomis, metode.
- **Jumlah unit × harga satuan** (pola Excel: `39×574291` modem, `53 km backbone`, `7 km homepas × 1600`).
- Schedule penyusutan bulanan otomatis (menggantikan breakdown manual 602083/bulan).
- Auto-generate jurnal penyesuaian penyusutan per bulan (Dr Biaya Penyusutan / Cr Akumulasi Penyusutan).

#### G. Master Vendor/Upstream
- Daftar vendor: Metro, Upstream, NAP, IFORTE, NTT, Barista, Tripay.
- Mapping ke akun hutang/biaya terkait.
- **Aging hutang per vendor per bulan** (menggantikan schedule hutang januari–september di JURNAL PUSKO).

#### H. Setting Pajak & Rate
- Rate configurable: PPN 11%, BHP USO 0.0175, USO 0.005, PPH.
- Dipakai kalkulator jurnal & kertas kerja.
- Perubahan rate tercatat di audit log (berlaku efektif per tanggal).

#### I. Manajemen Periode (Closing)
- Buka/tutup periode bulanan.
- Closing hanya bisa jika Neraca balance (balance check otomatis).
- Setelah closed: periode terkunci, transaksi ditolak, saldo carry-over otomatis ke periode berikutnya.

### 4.2 Fitur Pendukung (tetap di MVP, ringan)

| Fitur | Alasan |
|---|---|
| **Dashboard ringkas** | Pendapatan bulan ini, biaya, laba/rugi, kas & bank total, piutang total — angka yang sekarang harus hitung manual |
| **Audit log** | Siapa input/approve/closing apa & kapan — jawaban untuk "kok selisih?" |
| **Export Excel/PDF semua laporan** | Transisi mulus, auditor/pajak tetap dapat file Excel |
| **Pencarian global** | Cari transaksi/akun/keterangan dari satu tempat |
| **User & role management** | Super Admin kelola user |
| **Import data historis** | ~~Migrasi jurnal 2023–2025 dari Excel (±1.900 baris) + validasi error~~ — **selesai via seeder** (§13); fitur import file Excel di aplikasi dihapus (keputusan 28 Okt: input via form) |
| **Flag rekonsiliasi** | Status transaksi: confirmed / belum konfirmasi — menggantikan catatan "BELUM KONFIRMASI" |

### 4.3 DITUNDA (bukan MVP)

- ~~Integrasi payment gateway (Tripay)~~ — sesuai keputusan user.
- Tagihan & piutang pelanggan (invoice otomatis, aging) — detail piutang saat ini di file eksternal "Daftar Piutang".
- Data pelanggan ISP / paket langganan.
- Laporan pajak PPN lengkap (SPT Masa) — MVP hanya simpan PPN masukan/keluaran per transaksi.
- Multi-entity / multi-BUMDES.
- Mobile app native (API tetap disiapkan untuk masa depan).
- 2FA, offline-first mobile, push notification.

---

## 5. Strategi Keamanan

### 5.1 Autentikasi

| Layer | Strategi |
|---|---|
| **Web (session)** | Laravel session auth (cookie httpOnly, `SameSite=Lax`), login rate-limit (throttle 5x/menit), lockout sementara |
| **API (masa depan mobile)** | **Sanctum** — token hashed di DB, bisa revoke, scope per token |
| **Password policy** | Min 8 karakter; bcrypt/argon2id; reset via link ber-expired |
| **2FA** | Ditunda (MVP+ untuk Super Admin) |

### 5.2 Otorisasi

- Package: **spatie/laravel-permission**.
- Role → permission granular, cek 3 lapis: **route middleware → controller policy → response**.
- Prinsip *least privilege*: default deny.

### 5.3 Keamanan Data & Input

- **Validasi semua input** (Form Request) — mass assignment hanya via `$fillable`.
- **CSRF protection** semua form web (Laravel default).
- **SQL Injection** → hanya Eloquent/Query Builder dengan binding parameter.
- **XSS** → escape output Blade (`{{ }}`), header `Content-Security-Policy`.
- **File upload** (bukti jurnal): whitelist MIME, rename random, simpan non-public, limit ukuran.
- **Backup DB otomatis harian** + retention 30 hari.

### 5.4 Keamanan Data Keuangan Spesifik

- **Immutability**: jurnal approved tidak bisa diedit — hanya reversal.
- **Period locking**: setelah closing, tolak semua transaksi periode itu.
- **Segregation of duties**: operator input → admin approve → super admin closing.
- **Balanced enforcement**: validasi app + constraint DB (Debet = Kredit per jurnal).
- **DECIMAL(18,2)** semua kolom uang — menghilangkan float artifact seperti di Excel.

### 5.5 Audit & Monitoring

- **Activity log** (spatie/laravel-activitylog): login, CRUD jurnal, approve, closing, perubahan CoA, perubahan rate pajak.
- Log akses API (user, endpoint, IP, status).
- Deteksi anomali sederhana: login IP baru, perubahan nilai besar.

---

## 6. User Roles & Permission Matrix

### 6.1 Definisi Role

| Role | Deskripsi | Fokus |
|---|---|---|
| **Super Admin** | Pemilik sistem / pimpinan BUMDES | Kontrol penuh, konfigurasi, closing periode, user management |
| **Admin** | Akuntan / kepala keuangan | Approve jurnal, kelola CoA, semua laporan |
| **Operator** | Staf input data | Input draft jurnal, lihat laporan ringkas |

### 6.2 Permission Matrix (MVP)

| Modul / Aksi | Super Admin | Admin | Operator |
|---|:---:|:---:|:---:|
| **Login** | ✅ | ✅ | ✅ |
| **Dashboard** | ✅ penuh | ✅ penuh | ✅ ringkas |
| **CoA — lihat** | ✅ | ✅ | ✅ |
| **CoA — tambah/ubah/nonaktif** | ✅ | ✅ | ❌ |
| **Jurnal — lihat** | ✅ semua | ✅ semua | ✅ miliknya + approved |
| **Jurnal — input draft** | ✅ | ✅ | ✅ |
| **Jurnal — edit draft sendiri** | ✅ | ✅ | ✅ |
| **Jurnal — approve/reject** | ✅ | ✅ | ❌ |
| **Jurnal — void/reversal** | ✅ | ✅ | ❌ |
| **Jurnal penyesuaian — input** | ✅ | ✅ | ❌ |
| **Kertas kerja — lihat/buat** | ✅ | ✅ | ❌ |
| **Penyusutan — kelola aset** | ✅ | ✅ | ❌ |
| **Vendor — kelola** | ✅ | ✅ | ❌ |
| **Rate pajak — setting** | ✅ | ❌ | ❌ |
| **Buku Besar — lihat** | ✅ | ✅ | ✅ read-only |
| **Laporan — lihat** | ✅ semua | ✅ semua | ✅ ringkas (LR bulanan) |
| **Laporan — export** | ✅ | ✅ | ❌ |
| **Laporan — approve/ttd** | ✅ | ✅ | ❌ |
| **Periode — open/close** | ✅ | ❌ (usul saja) | ❌ |
| **User management** | ✅ | ❌ | ❌ |
| **Role & permission config** | ✅ | ❌ | ❌ |
| **Audit log — lihat** | ✅ | ✅ (terbatas transaksi) | ❌ |
| **Setting sistem** | ✅ | ❌ | ❌ |
| **Import Excel (awal/historis)** | ✅ | ✅ | ❌ | *(diganti strategi seeder — lihat §13; fitur import dihapus 28 Okt, input via form)* |

### 6.3 Alur Kerja Transaksi

```mermaid
flowchart LR
    A[Operator<br/>input draft jurnal] --> B{Validasi<br/>Debet = Kredit?}
    B -- tidak --> A
    B -- ya --> C[Draft tersimpan]
    C --> D[Admin<br/>review & approve]
    D -- reject --> A
    D -- approve --> E[Jurnal posted<br/>Buku Besar auto-update]
    E --> F[Super Admin<br/>closing periode]
    F --> G[Periode locked<br/>Laporan final + ttd]
```

---

## 7. Strategi API Laravel (Web + Mobile Masa Depan)

### 7.1 Arsitektur

```mermaid
flowchart TB
    subgraph Clients
        W[Website<br/>Blade + Alpine + Tailwind]
        M[Mobile Apps<br/>masa depan]
    end
    subgraph Laravel["Laravel Backend"]
        R1[Routes Web<br/>session + CSRF]
        R2[Routes API v1<br/>Sanctum token]
        C[Controllers / Actions]
        S[Service Layer<br/>JournalService, ReportService,<br/>DepreciationService, WorksheetService]
        P[Policies / Middleware]
        E[Eloquent Models]
    end
    DB[(MySQL)]
    W --> R1 --> C
    M --> R2 --> C
    C --> P --> S --> E --> DB
```

**Prinsip**: satu codebase Laravel, dua pintu (web session + API token), logic bisnis di **Service layer** yang sama → tidak ada duplikasi aturan bisnis antara web dan mobile.

### 7.2 Endpoint API v1 (disiapkan, mobile nanti)

```
POST   /api/v1/auth/login              # dapat token
POST   /api/v1/auth/logout
GET    /api/v1/auth/me

GET    /api/v1/accounts                # CoA list (hierarki)
POST   /api/v1/accounts                # create (admin+)
GET    /api/v1/accounts/{id}
PUT    /api/v1/accounts/{id}
DELETE /api/v1/accounts/{id}           # soft delete

GET    /api/v1/journals                # list + filter
POST   /api/v1/journals                # create draft (validasi balanced)
GET    /api/v1/journals/{id}
PUT    /api/v1/journals/{id}           # hanya draft
POST   /api/v1/journals/{id}/approve   # admin+
POST   /api/v1/journals/{id}/reject
POST   /api/v1/journals/{id}/reverse   # jurnal pembalik

GET    /api/v1/journal-templates       # template transaksi
POST   /api/v1/journals/from-template  # generate dari template

GET    /api/v1/ledgers                 # buku besar per akun + periode

GET    /api/v1/reports/trial-balance?period=2025-12
GET    /api/v1/reports/income-statement?period=2025-12
GET    /api/v1/reports/balance-sheet?period=2025-12
GET    /api/v1/reports/comparison?from=2024-12&to=2025-12

GET    /api/v1/assets                  # register aset (penyusutan)
GET    /api/v1/assets/{id}/schedule    # schedule penyusutan
POST   /api/v1/depreciiation/generate  # generate jurnal penyusutan

GET    /api/v1/vendors                 # vendor/upstream
GET    /api/v1/vendors/{id}/payables   # aging hutang

GET    /api/v1/worksheets              # kertas kerja penyesuaian
POST   /api/v1/worksheets/{id}/to-journal

GET    /api/v1/periods                 # status periode
POST   /api/v1/periods/{id}/close      # super admin

GET    /api/v1/dashboard/summary       # ringkasan mobile

GET    /api/v1/audit-logs              # super admin
```

### 7.3 Konvensi API

- Response konsisten:
```json
{
  "success": true,
  "data": { },
  "meta": { "current_page": 1, "per_page": 50, "total": 1907 },
  "message": "Jurnal berhasil disimpan"
}
```
- HTTP code benar (400/401/403/404/422), tanpa stack trace di production.
- Pagination semua list (default 50, max 100).
- Versioning path (`/api/v1`).
- Rate limit: 60 req/menit per user.
- CORS dibatasi domain terdaftar.

### 7.4 Mobile Integration (masa depan)

- Mobile login → Sanctum token → secure storage (Keychain/Keystore).
- Scope mobile nanti: read-only + input draft jurnal.
- Offline-first & push notification: fase lanjutan.

---

## 8. Desain Database (MVP)

> **Status implementasi**: skema di bawah sudah diimplementasikan sebagai migration Laravel di `fm-megadata/database/migrations/` (7 file, sudah tervalidasi `migrate:fresh --seed`). Perbedaan dari rancangan awal: `journals.type` ENUM('opening','transaction','adjustment','closing') menggantikan `is_adjustment` BOOL; `periods.status` menambah nilai 'archived' (buku historis 2023, dikecualikan dari saldo berjalan); `accounts.opening_balance` TIDAK dipakai — saldo awal di-seed sebagai jurnal type=opening (single source of truth = journal_lines); `journal_templates` & `assets` ditunda (bukan MVP inti keuangan).

```sql
-- users, roles, permissions (spatie)

accounts (
  id, code UNIQUE, name,
  category ENUM('aset','hutang','ekuitas','pendapatan',
                'biaya_produksi','biaya_operasional',
                'pendapatan_lain','beban_lain','beban_bhp_uso'),
  normal_balance ENUM('D','K'),
  parent_id NULLABLE FK accounts,
  is_active BOOL, timestamps, softdeletes
)

periods (
  id, year, month,
  status ENUM('open','adjustment','closed','archived'),
  closed_by FK users, closed_at, timestamps
)

journals (
  id, journal_no, period_id FK, transaction_date, description,
  status ENUM('draft','approved','rejected','reversed'),
  type ENUM('opening','transaction','adjustment','closing'),
  attachment_path NULLABLE,
  total_debit DECIMAL(18,2), total_credit DECIMAL(18,2),
  created_by FK users, approved_by FK users NULLABLE, approved_at NULLABLE,
  reversed_journal_id FK journals NULLABLE,
  timestamps, softdeletes
)

journal_lines (
  id, journal_id FK, account_id FK, description,
  debit DECIMAL(18,2) DEFAULT 0, credit DECIMAL(18,2) DEFAULT 0,
  line_order INT, timestamps
)
-- CHECK: (debit >= 0 AND credit >= 0 AND NOT (debit > 0 AND credit > 0))

journal_templates (
  id, name, description,
  created_by FK users, is_active BOOL, timestamps
)

journal_template_lines (
  id, template_id FK, account_id FK, description,
  debit_ratio DECIMAL(7,4) NULLABLE,  -- % dari nominal utama (mis. PPN 11%)
  fixed_amount DECIMAL(18,2) NULLABLE, -- nominal tetap
  line_order INT
)

assets (                          -- register aset untuk penyusutan
  id, code, name,
  category ENUM('data_center_pop','jaringan','homepas',
                'peralatan_kantor','aset_tak_berwujud',
                'kendaraan','pendirian'),
  quantity INT, unit_price DECIMAL(18,2),   -- pola qty × harga dari Excel
  acquisition_cost DECIMAL(18,2),
  acquisition_date DATE,
  useful_life_months INT, method ENUM('garis_lurus'),
  accumulated_depreciation DECIMAL(18,2),
  account_id FK,                  -- akun aset terkait
  accumulated_account_id FK,      -- akun akumulasi penyusutan
  expense_account_id FK,          -- akun biaya penyusutan
  is_active BOOL, timestamps, softdeletes
)

vendors (
  id, code, name, type ENUM('upstream','supplier','payment_gateway','lainnya'),
  payable_account_id FK NULLABLE, -- akun hutang terkait
  notes, is_active BOOL, timestamps
)

tax_rates (
  id, name, rate DECIMAL(9,6),    -- PPN 0.11, BHP USO 0.0175, USO 0.005
  effective_from DATE, is_active BOOL, timestamps
)

worksheets (                      -- kertas kerja penyesuaian
  id, period_id FK, title, notes,
  status ENUM('draft','posted'),
  journal_id FK NULLABLE,         -- jurnal penyesuaian hasil generate
  created_by FK users, timestamps
)

worksheet_items (
  id, worksheet_id FK, description,
  calculation TEXT,               -- catatan hitungan (PPN, DPP, dll.)
  amount DECIMAL(18,2),
  reconciliation_status ENUM('confirmed','belum_konfirmasi') NULLABLE,
  notes NULLABLE
)

audit_logs (spatie activitylog)
personal_access_tokens (sanctum)
```

**Aturan penting**:
- Saldo akun & laporan **tidak disimpan** — selalu dihitung dari `journal_lines` (single source of truth, tidak ada lagi inkonsistensi seperti di Excel).
- `DECIMAL(18,2)` untuk uang (bukan float — data Excel menunjukkan float artifacts).
- Index: `journals(period_id, status)`, `journal_lines(account_id)`, `journals(transaction_date)`.

---

## 9. Tech Stack MVP

| Layer | Pilihan | Alasan |
|---|---|---|
| Backend | **Laravel 11+** | Sesuai permintaan |
| DB | **MySQL 8** | Standar, hosting lokal Indonesia |
| Frontend web | **Blade + Alpine.js + Tailwind** | MVP cepat, sedikit build step |
| Auth | Laravel session (web) + **Sanctum** (API siap) | Bawaan Laravel |
| Role | **spatie/laravel-permission** | Standar industri |
| Audit | **spatie/laravel-activitylog** | Cepat implement |
| Export | **maatwebsite/excel** + **barryvdh/laravel-dompdf** | Export Excel/PDF laporan |
| Charts | Chart.js | Dashboard |
| Mobile (nanti) | Flutter / React Native — konsumsi API v1 | API-first sudah disiapkan |

---

## 10. Roadmap MVP

> ⚠️ **Catatan 27 Okt (malam)**: pembagian sprint di bawah adalah gambaran konseptual awal. Jadwal eksekusi resmi = [../tasks/plan.md](../tasks/plan.md) **2 minggu / 10 hari kerja (28 Okt – 10 Nov 2026)** — semua fitur tanpa cut + export Excel + PDF semua laporan; input transaksi via form aplikasi (import Excel dihapus, keputusan 28 Okt).

### Sprint 0 — Setup (1 minggu)
- [x] Setup Laravel + SQLite/MySQL + auth + role (super_admin/admin/operator di tabel users).
- [x] Skema database + migration (7 migration, tervalidasi).
- [x] Seed user (super admin, admin, operator) + **seluruh data Excel via seeder** (§13).

### Sprint 1 — Fondasi Data (2 minggu)
- [x] CoA 154 akun (9 kategori, hierarki 39 parent-link) — **sudah ter-seed dari Excel**.
- [x] Manajemen periode (open/close; 2023 archived, 2025-10 closed).
- [x] Master vendor (6) + setting rate pajak (PPN 11%, BHP USO 0.0175, USO 0.005) — ter-seed.
- [ ] Layout dasar web (sidebar, auth pages).

### Sprint 2 — Transaksi (2 minggu)
- [ ] Form jurnal multi-baris + validasi balanced + auto-numbering.
- [ ] Kalkulator PPN 11% (DPP ↔ total).
- [ ] Template transaksi berulang.
- [ ] Workflow draft → approve/reject.
- [ ] Buku besar otomatis.
- [ ] Reversal jurnal.

### Sprint 3 — Penyesuaian & Laporan (2 minggu)
- [ ] Jurnal penyesuaian + kertas kerja (PPN, hutang vendor, catatan status).
- [ ] Modul penyusutan (register aset qty × harga, schedule bulanan, auto-jurnal).
- [ ] Neraca saldo, LR, Neraca (+ versi disesuaikan, YoY, notes, blok ttd).
- [ ] Export PDF/Excel.
- [x] Import jurnal historis dari Excel — **selesai via seeder** (142 jurnal 2023 + penyesuaian 2025, §13).

### Sprint 4 — API & Hardening (2 minggu)
- [ ] Endpoint API v1 (auth, jurnal, laporan, dashboard).
- [ ] Rate limit, CORS, audit log.
- [ ] Testing (Pest) + perbaikan keamanan.
- [ ] Deploy staging + UAT dengan data real.

**Estimasi total MVP: ± 8–9 minggu** (1–2 developer).

---

## 11. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Data Excel historis kotor (`#N/A`, `#VALUE!`, `#REF!`, float precision) | **SELESAI**: ekstraksi via `tools/extract_excel.py` dengan validasi + laporan rekonsiliasi; 6 bug Excel ditemukan & dikoreksi (§13.4); jurnal unbalanced tidak ada |
| Resistensi perubahan (staf terbiasa Excel) | UI mengikuti alur lama (jurnal → buku besar → laporan); export Excel tetap tersedia; template mempercepat input harian |
| Salah hitung laporan | Unit test per laporan dengan data uji; neraca harus balance di CI |
| Keamanan data keuangan | Semua strategi section 5; pentest ringan sebelum go-live |
| Data piutang terpisah di workbook eksternal | Input saldo per akun via form; detail piutang ditangani modul piutang fase berikutnya |

---

## 12. Open Questions (perlu keputusan user)

1. **Data historis**: ~~import semua jurnal 2023–2025, atau mulai fresh dengan saldo awal per 1 Januari 2026?~~ **TERJAWAB**: semua jurnal 2023–2025 termigrasi via seeder (§13); transaksi baru input via form aplikasi.
2. **Jumlah user awal** & siapa saja yang jadi admin/operator pertama?
3. **Hosting**: VPS lokal (cloud Indonesia) vs cloud internasional?
4. **Frontend**: Blade sederhana (rekomendasi MVP) vs Inertia+Vue?
5. Apakah perlu **multi-BUMDES** (multi-tenant) sejak awal, atau satu entitas dulu?
6. **Template transaksi**: daftar template apa saja yang paling sering dipakai? (bisa diekstrak dari data jurnal Excel — pola keterangan berulang)
7. **Penyusutan**: apakah register aset diisi ulang dari awal (data perolehan historis), atau cukup saldo akumulasi saat ini sebagai titik awal?
8. **Rate pajak**: konfirmasi rate saat ini — PPN 11%, BHP USO 0.0175, USO 0.005 — apakah sudah final?

---

## 13. Strategi Migrasi Data Excel → Seeder (TERIMPLEMENTASI)

> Keputusan: fitur "Import Excel" di aplikasi **ditiadakan** (ditegaskan kembali user 28 Okt: karyawan input via form, tidak membuka Excel lagi). Data Excel dikonversi sekali menjadi seeder Laravel, sehingga deployment cukup `php artisan migrate:fresh --seed` (atau restore backup DB) oleh admin.

### 13.1 Pipeline Migrasi

```mermaid
flowchart LR
    A[Excel sumber<br/>8 sheet] --> B[tools/extract_excel.py<br/>openpyxl + validasi]
    B --> C[7 file JSON<br/>database/seeders/json/]
    C --> D[8 Seeder Laravel<br/>idempotent updateOrCreate]
    D --> E[(SQLite/MySQL<br/>migrate:fresh --seed)]
```

### 13.2 Komponen

| Komponen | Isi | Validasi |
|---|---|---|
| `tools/extract_excel.py` | Ekstraksi + koreksi bug Excel + laporan rekonsiliasi | D=K per jurnal; total vs Excel |
| `database/seeders/json/accounts.json` | 154 akun (9 kategori, 39 parent-link) | 0 parent tak-resolved |
| `database/seeders/json/opening_balances_2023.json` | 92 saldo awal per 2023-07-01 (signed) | Σ = 0.00 (plug −0.51) |
| `database/seeders/json/opening_balances_2025.json` | 99 saldo awal per 2025-10-01 (signed) | Σ = 0.00 (plug +0.09) |
| `database/seeders/json/journals_2023.json` | 142 jurnal (Agu–Sep 2023), 1.037 baris | D=K=1.952.139.040,00 |
| `database/seeders/json/adjustments_2025.json` | 151 baris (61 non-zero) + kolom system D/K (informasional) | D=K=2.544.208.065,82 |
| `database/seeders/json/tax_rates.json` + `vendors.json` | 3 tarif pajak, 6 vendor | — |
| 8 Seeder (`UsersSeeder` … `VendorsSeeder`) | Orkestrasi `DatabaseSeeder` | Throw jika unbalanced/akun tak ditemukan |

### 13.3 Strategi Seeding (bukti balance)

- **2023**: jurnal type=opening (2023-07-01, dari saldo awal signed) + 142 jurnal type=transaction (periode 2023-08/09, status archived).
- **2025 (Oktober)**: jurnal type=opening (2025-10-01) + 1 jurnal type=adjustment (2025-10-31, dari kolom Penyesuaian E/F sheet JURNAL PUSKO).
- **Saldo selalu dihitung dari journal_lines** (single source of truth) — tidak ada kolom opening_balance di tabel accounts.
- **System movements (kolom C/D JURNAL PUSKO) tidak di-seed** — informasional saja; tidak ada sheet neraca yang mengonsumsinya.
- **Hasil validasi `migrate:fresh --seed`** (SQLite): 145 jurnal, 1.289 baris, 0 unbalanced. Saldo kategori periode 2025-10: **Aset 6.987.132.220,40 = Total Aktiva NERACA Excel (eksak)**; Hutang −7.128.673.339,24 = r51 (eksak); P&L net +140.882.129,75 = −r55 (selisih 1 sen residu float Excel). Persamaan akuntansi Σ semua kategori = 0,00 eksak.

### 13.4 Bug Excel yang Ditemukan & Dikoreksi (6)

1. **Jurnal r1907 double-count**: `=SUM(G5:G1906)` menghitung ulang baris "Total" per transaksi → Excel menampilkan 3.904.278.080; total riil 1.952.139.040.
2. **D/K salah untuk 7 akun akumulasi penyusutan** (1-10751, 1-10752, 1-10754, 1-10755, 1-10757, 1-10759, 1-10760): tertulis D, seharusnya K (kontra-aset). Dikoreksi di ekstraksi.
3. **JURNAL PUSKO: 2 baris tanpa kode akun** (r70 "Pemasangan Paket Langganan" 1.716.000; r85 "Biaya Putus Kontrak" 602.900) → dibuat akun child (4-40101.4, 5-50202.8).
4. **Residu floating-point**: saldo awal 2025 selisih −0.09; 2023 selisih +0.51 → diserap plug account **3-31999 "Selisih Migrasi Data Excel"** (ekuitas).
5. **Header NR/LR DISESUAIKAN bergeser**: kolom G kosong; H/I sebenarnya memuat Penyesuaian Debet/Kredit (label header menyesatkan).
6. **Label periode tidak konsisten**: sheet kerja bilang "31 Oktober 2025", NERACA/LR final bilang "PERIODE 31 DESEMBER 2025". Data riil = **Oktober 2025**.

### 13.5 Alur Deployment oleh Admin

```mermaid
flowchart TD
    A[Server baru / reset data] --> B{Pilih strategi}
    B -- fresh install --> C[php artisan migrate:fresh --seed]
    B -- restore --> D[php artisan db:seed<br/>idempotent] 
    B -- backup --> E[Restore file .sqlite / dump MySQL]
    C --> F[Verifikasi: 145 jurnal,<br/>0 unbalanced, NERACA balance]
    D --> F
    E --> F
```

- Seeder **idempotent** (`updateOrCreate` by code / journal_no / email) — aman dijalankan ulang.
- Setelah go-live, jangan lagi `migrate:fresh` di production; gunakan backup/restore DB.
- User default seeder (superadmin@megadata.local dll.) **wajib ganti password** sebelum production.
