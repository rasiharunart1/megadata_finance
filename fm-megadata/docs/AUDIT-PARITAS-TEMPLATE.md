# Audit Paritas: Aplikasi vs Template Excel "Suhajji Suryo"

_Diperiksa 2026-12-08 · branch `feat/pending-gate-dashboard-analytics` (commit `c1f1422`, sama dengan `main`)_

**Pertanyaan:** apakah aplikasi sudah bisa menggantikan 100% cara kerja template Excel manual
`docs/master template excel/Template Laporan Keuangan - Suhajji Suryo.xlsx`?

**Jawaban singkat:** untuk **fungsi** (semua sheet, rumus, dan laporan), **ya: 15 dari 15 sheet punya padanan
di aplikasi**, dan angka skenario template terbukti sama lewat test otomatis. Ada **3 hal di luar rumus** yang
membuat penggantian belum benar-benar mulus di hari pertama. Ketiganya ada di bagian 3.

Cara memeriksa:
1. Setiap sheet dibaca langsung dari file `.xlsx` (openpyxl): header, rumus, dropdown.
2. Setiap sheet dicocokkan dengan route, service, dan view di aplikasi.
3. Test finance dijalankan (lihat bagian 4).

---

## 1. Peta sheet → fitur aplikasi

| # | Sheet Excel | Cara kerja di Excel | Padanan di aplikasi | Status |
|---|---|---|---|---|
| 1 | **Chart of Account** | Tabel kode, nama, saldo normal, tipe akun, saldo awal | Menu **Master Data → Chart of Accounts** (`/accounts`). Tombol **Pasang COA template** memasang 39 akun yang sama persis. Tipe Akun diturunkan dari `is_cash` + `category`. Bisa tempel massal dari Excel. | ✅ |
| 2 | **Invoice** | Formulir cetak; Qty × Harga; jurnal diketik ulang manual | Menu **Transaksi → Invoice** (`/invoices`): item Qty × Harga, akun per item, **otomatis membuat jurnal** `INV-…` (D Piutang / K per item), cetak PDF. Edit/batal invoice menyinkronkan jurnal. | ✅ lebih baik |
| 3 | **Bukti Kas Keluar (BKK)** | Formulir cetak, `TERBILANG`, tanda tangan | Form Jurnal mode **BKK** → nomor `BKK-YYYY-MM-NNN`, field "Dibayarkan kepada", nomor invoice, cetak voucher PDF dengan Terbilang & blok tanda tangan. | ✅ lebih baik |
| 4 | **Bukti Kas Masuk (BKM)** | Sama dengan BKK | Form Jurnal mode **BKM** (field "Pembayaran dari"), bisa merujuk invoice untuk pelunasan. | ✅ lebih baik |
| 5 | **Ayat Jurnal Penyesuaian** (tersembunyi) | Formulir D/K manual | Form Jurnal mode **AJP** (tipe penyesuaian, khusus admin), multi-baris, wajib seimbang, cetak voucher. | ✅ |
| 6 | **Jurnal Transaksi** | Baris per baris, `VLOOKUP` tipe akun, bulan = `MONTH()`, indikator `BALANCE/CEK ULANG` | Menu **Jurnal** (input) + laporan **Jurnal Transaksi** (`/reports/journal`): satu baris per baris jurnal, kolom Bulan, Tipe Akun, Kode Arus Kas, badge BALANCE global. Export PDF/Excel. | ✅ |
| 7 | **Buku Besar** | `QUERY` (hanya jalan di Google Sheets), saldo selalu `+Debet − Kredit` | **Laporan → Buku Besar** (per akun, rentang bulan) + **Buku Besar Semua Akun**. Saldo berjalan mengikuti saldo normal (akun kredit tampil positif). | ✅ lebih benar |
| 8 | **Laba Rugi Bulanan** | Dropdown bulan 1–12, `SUMIFS` per **nama** akun | **Laporan → Laba Rugi** mode Bulanan. Dijumlah per `account_id`, jadi ganti nama akun tidak merusak laporan. | ✅ |
| 9 | **Laba Rugi Tahunan** (tersembunyi) | Tanpa filter tahun (bug) | Laba Rugi mode **Tahunan**, selalu terfilter tahun. | ✅ lebih benar |
| 10 | **Laporan Perubahan Modal** | Per akun ekuitas 300001–300005, kumulatif s/d bulan | **Laporan → Perubahan Modal**, format sama; Modal Akhir = Total Ekuitas Neraca. | ✅ |
| 11 | **Laporan Neraca** | Kumulatif s/d bulan **tanpa tahun** (bug), badge `BALANCE/CEK ULANG` | **Laporan → Neraca** dengan badge BALANCE/CEK ULANG + nilai selisih + kolom pembanding tahun lalu. Filter tanggal lengkap. | ✅ lebih benar |
| 12 | **Laporan Arus Kas Bulanan** | `SUMIFS` per Kode Arus Kas | **Laporan → Arus Kas** mode Bulanan, per Kode Arus Kas, + rekonsiliasi Kas akhir = Kas + Bank di Neraca + daftar baris kas tanpa kode. | ✅ lebih baik |
| 13 | **Laporan Arus Kas Tahunan** (tersembunyi) | Tanpa filter tahun (bug) | Arus Kas mode **Tahunan**. | ✅ lebih benar |
| 14 | **Setup** (tersembunyi) | Daftar bulan, label periode, master Kode Arus Kas | **Periode** (`/periods`), label "Periode : 01 Agustus 2026 - 31 Agustus 2026" otomatis, menu **Kode Arus Kas** (CRUD, 9 kode bawaan + `TRF-001` mutasi internal). | ✅ |
| 15 | Header perusahaan (nama, alamat, kota di tiap formulir) | Diketik di tiap sheet | **Profil Perusahaan** (sekali isi, dipakai di semua PDF/Excel) + **Pejabat TTD**. | ✅ |

### Aturan template yang dijaga sistem (di Excel hanya "harap hati-hati")

| Aturan | Di Excel | Di aplikasi |
|---|---|---|
| Jurnal harus seimbang | Hanya indikator `CEK ULANG` di K1, tetap bisa disimpan | **Ditolak** saat simpan (per jurnal, presisi sen, bcmath) |
| Baris Kas/Bank wajib Kode Arus Kas | Bergantung disiplin pengisi | **Ditolak** bila kosong; kode di baris non-kas juga ditolak |
| Laba Periode Berjalan (300005) dihitung, bukan diinput | Bisa ditimpa siapa saja | Akun ditandai `is_current_earnings`, input manual **ditolak** |
| Saldo awal D = K | Tidak dicek | Halaman **Saldo Awal** menampilkan total D/K, selisih, dan peringatan |
| Periode yang sudah selesai tidak diubah | Tidak ada kunci | Periode `closed/archived` **menolak** transaksi |
| Tutup buku tahunan | Manual | **Tutup Buku Tahun X**: laba → Laba Ditahan, saldo akhir jadi saldo awal tahun berikut |
| Siapa mengubah apa | Tidak tercatat | **Log Aktivitas** (sebelum/sesudah) |

### Bug template yang tidak terbawa ke aplikasi
1. Neraca & Perubahan Modal memfilter `Bulan <= X` **tanpa tahun** (Januari 2027 ikut Neraca September 2026).
2. Laba Rugi Tahunan & Arus Kas Tahunan **tidak memfilter tahun**.
3. Total Pendapatan Laba Rugi **menambahkan** retur/potongan, sehingga berbeda dengan Laba Periode Berjalan.
4. Laporan menjumlah per **nama** akun; ganti nama = laporan rusak.
5. Buku Besar memakai `QUERY` (tidak jalan di Excel) dan `TERBILANG` menghasilkan `#NAME?` di Excel.
6. Nomor voucher tidak konsisten (contoh `JKM-2026-07-001` bertanggal September).

---

## 2. Yang dimiliki aplikasi tetapi tidak ada di template (bonus)
Alur draft → approve/reject → revisi, jurnal pembalik (reversal), template jurnal berulang, kalkulator pajak dari
tabel tarif, aset & penyusutan otomatis, Neraca Saldo, Kertas Kerja, dashboard analitik, multi-perusahaan,
peran admin/owner, backup + reset data, API mobile.

---

## 3. Celah yang tersisa sebelum bisa disebut "100% menggantikan"

| # | Celah | Dampak ke klien | Usulan |
|---|---|---|---|
| G1 | **Tidak ada import transaksi historis dari Excel.** COA bisa ditempel massal, saldo awal bisa diisi per akun, tetapi baris sheet *Jurnal Transaksi* yang sudah ada **harus diketik ulang** satu per satu. `DevExcelSeeder` hanya untuk dev dan bukan untuk template ini. | Perusahaan yang pindah di tengah tahun harus memilih: (a) mulai dari saldo awal per tanggal pindah (cara akuntansi yang wajar), atau (b) mengetik ulang semua jurnal. | Untuk go-live, cukup pakai cara (a): isi **Saldo Awal** per tanggal mulai. Bila klien butuh riwayat lengkap, buat fitur "Import Jurnal dari Excel" (tempel kolom Tanggal, Keterangan, No. Akun, Debet, Kredit, Kode Arus Kas → jurnal **draft**, dikelompokkan per No. Voucher). Fitur ini tetap lewat `JournalService` (satu pintu). |
| G2 | **Migrasi template belum terkonfirmasi di server produksi.** `PROGRESS.md` mencatat migrasi Kode Arus Kas, voucher, invoice, dan backfill baru dijalankan di DB dev ("produksi belum"). | Bila belum dijalankan, menu Invoice, Kode Arus Kas, dan Arus Kas versi template error atau kosong di server. | Di server: `php artisan migrate:status`, lalu `php artisan migrate --force`, lalu `php artisan finance:backfill-cash-flow-codes --dry-run`, periksa hasilnya, jalankan tanpa `--dry-run`. |
| G3 | **Template boleh diubah bebas, aplikasi tidak.** Di Excel pengguna bisa menambah baris/kolom catatan sendiri di laporan (contoh: catatan manual, hitungan samping). | Laporan aplikasi berformat tetap: akun otomatis masuk grup sesuai kategori, tidak ada kolom catatan bebas. | Bukan bug. Jelaskan ke klien saat pelatihan. Catatan per akun bisa lewat kolom "catatan laporan" di COA. |

Temuan lain yang **tidak terkait template** tetapi ditemukan saat audit:

| # | Temuan | Lokasi |
|---|---|---|
| T1 | ✅ **Diperbaiki 2026-12-08.** Batas pengguna per paket bisa terlewati saat super admin menambah atau memindahkan user: yang dicek adalah perusahaan yang sedang dibuka (atau tidak dicek sama sekali di mode platform), dan penghitungnya ikut tersaring perusahaan aktif sehingga perusahaan tujuan terhitung 0 user. Kini semua hitungan berjalan di konteks perusahaan tujuan. | `UserController` (`store`, `update`), `PlanLimitService`, `TenantContext::runForTenant` |
| T2 | Backup perusahaan (JSON) bisa dibuat dan diunduh, tetapi **belum ada fitur restore** dari dalam aplikasi. Restore harus manual oleh developer. | `TenantBackupService` |

G1 dan T2 adalah fitur baru, belum dikerjakan, dan menunggu keputusan pemilik. G2 adalah langkah deploy di server.

---

## 4. Bukti test

Test yang menjalankan skenario angka template (Agustus–September 2026: invoice, BKM, BKK, AJP, gaji, retur,
tutup buku) ada di `tests/Feature/Finance/TemplateScenarioTest.php`, `VoucherJournalTest.php`,
`InvoiceDocumentTest.php`, dan `TemplateMasterDataTest.php`. Contoh yang diuji:

- Laba Rugi Agustus 2026: pendapatan 900.000, beban 1.010.000, rugi bersih −110.000.
- Neraca 31-08-2026: Aktiva 5.640.000 = Hutang 2.750.000 + Ekuitas 2.890.000 → BALANCE.
- Arus Kas Agustus: kenaikan 4.640.000, saldo akhir 5.640.000 = Kas + Bank di Neraca.
- Buku Besar Bank ICBC: 0 → 2.650.000 → 2.640.000 → 1.690.000.
- Data Agustus 2025 tidak ikut laporan Agustus 2026.
- Tutup Buku 2026: laba −110.000 pindah ke Laba Ditahan, saldo akhir jadi saldo awal 2027.
- Semua halaman laporan, PDF, dan Excel terbuka dengan angka skenario.

**Hasil run 2026-12-08** (SQLite in-memory): `tests/Feature/Finance`, `tests/Unit/Finance`, serta test Report,
Export, Closing, Ledger, CashFlowAndLedger, Worksheet, dan OpeningBalanceReports → **240 test, 240 lulus,
11.394 assertion, 0 gagal** (±162 detik). Catatan: CHECK constraint dan RLS khusus PostgreSQL tidak teruji di SQLite.

---

## 5. Kesimpulan

- **Rumus & laporan:** semua sheet template sudah tergantikan, dengan aturan yang dijaga sistem dan 6 bug template yang diperbaiki.
- **Siap go-live** untuk perusahaan yang mulai dari saldo awal, **setelah G2 dipastikan** di server.
- **Belum 100%** untuk perusahaan yang ingin memindahkan seluruh riwayat jurnal Excel ke aplikasi (G1).
