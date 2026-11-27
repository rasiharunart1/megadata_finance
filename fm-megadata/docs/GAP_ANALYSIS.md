# Gap Analysis: Penyelarasan Aplikasi dengan Template Excel "Suhajji Suryo"

_Fase 0 · 2026-11-28 · Status: **menunggu persetujuan pemilik** (belum ada kode yang diubah)_

Sumber acuan: spesifikasi di prompt "Selaraskan Aplikasi Finance Laravel dengan Template Excel" (acuan utama) dan file `docs/master template excel/Template Laporan Keuangan - Suhajji Suryo.xlsx` (verifikasi silang, dibaca dengan openpyxl, tanpa menambah dependency).

---

## 1. Kondisi codebase saat ini

| Hal | Isi |
|---|---|
| Framework | Laravel **13.17**, PHP 8.3 |
| Frontend | Blade + Alpine.js + Tailwind 3 (Vite), Chart.js. Bukan Inertia/Livewire |
| Paket terpasang | `barryvdh/laravel-dompdf` 3.1 ✅, `maatwebsite/excel` 4 ✅, `spatie/laravel-activitylog` 4, Sanctum, Breeze. Test: **Pest 4** |
| DB | PostgreSQL (produksi), SQLite in-memory (test) |
| Multi-tenant | Setiap tabel domain punya `tenant_id` + trait `BelongsToTenant`; RLS PostgreSQL disiapkan |
| Tabel finance | `accounts`, `periods`, `journals` (header), `journal_lines` (baris), `journal_templates`, `tax_rates`, `assets`, `signatories` |
| Service finance | `JournalService`, `OpeningBalanceService`, `LedgerService`, `IncomeStatementService`, `EquityChangeService`, `CashFlowService`, `ClosingService` |
| Status kerja | Audit finance Fase 4 sedang berjalan di branch `chore/finance-audit-docs` (8 temuan sudah diperbaiki, **belum di-commit**, kelompok Medium FIN-009/010/013/014 belum) |

Aturan project yang relevan (dari `CLAUDE.md` dan keputusan pemilik sebelumnya):
- **Satu pintu input:** semua transaksi hanya lewat menu Jurnal. Jangan menambah jalur input paralel.
- Fokus pembukuan & arus kas.
- Migration tabel keuangan wajib dikonfirmasi pemilik (aturan emas #10).
- Jurnal baru selalu `draft`, masuk laporan setelah `approved`. Jurnal approved boleh diedit selama periode masih open (CTL-02).

---

## 2. Hasil verifikasi silang file Excel

Hal-hal di file yang **berbeda dari spesifikasi** atau perlu dicatat:

| # | Temuan di file | Dampak |
|---|---|---|
| X1 | COA berisi **39 akun** (baris 2–40), bukan 40. Isinya sama persis dengan tabel di spesifikasi. | Seeder berisi 39 akun. |
| X2 | Semua saldo awal di file bernilai **0**, termasuk Kas. Kasus "Kas 1.000.000 tanpa lawan" tidak ada di file ini. | Tidak mengubah rencana. Skenario test tetap memakai Kas 1.000.000 + Modal Awal 1.000.000. |
| X3 | Jurnal Transaksi hanya berisi 1 voucher contoh: `JKM-2026-07-001` (awalan **JKM**, bukan BKM; nomor bulan 07 tapi tanggalnya 29-09-2026). | Konvensi awalan di file tidak konsisten. Dipakai awalan dari spesifikasi (BKM/BKK/INV/AJP). |
| X4 | Lembar Invoice, BKM, BKK, dan AJP **tidak terhubung** ke Jurnal Transaksi. Isinya hanya formulir cetak, lalu jurnal diketik ulang secara manual. | "Dokumen otomatis membuat jurnal" adalah **fitur baru**, bukan tiruan perilaku Excel. |
| X5 | Laporan menjumlahkan per **nama akun** (`SUMIFS` ke kolom G), bukan per kode. Mengganti nama akun akan merusak laporan. | Aplikasi memakai `account_id`, jadi masalah ini tidak terbawa. |
| X6 | Neraca dan Perubahan Modal memfilter `Bulan <= bulan terpilih` **tanpa tahun**. Transaksi Januari 2027 ikut masuk Neraca September 2026, sedangkan Desember 2025 tidak masuk. | Bug ketiga, selain dua bug yang sudah disebut di spesifikasi. Aplikasi memakai filter tanggal. |
| X7 | Laba Periode Berjalan (300005) = Σ(kredit − debit) atas baris bertipe Pendapatan dan Beban, sehingga retur sudah terhitung bersih. Total Pendapatan di Laba Rugi justru **menambahkan** retur. | Terkonfirmasi: Laba Rugi ≠ 300005 setiap kali ada retur/potongan. |
| X8 | Prive: mutasinya dihitung kredit − debit, lalu saldo awal × −1. | Diperlakukan sebagai akun kontra-ekuitas (`is_contra`). |
| X9 | Arus Kas Tahunan dan Laba Rugi Tahunan tidak memfilter tahun sama sekali. Labelnya pun berbahasa Inggris ("01 January 2026"). | Aplikasi selalu memfilter tahun. Label tanggal memakai bahasa Indonesia. |
| X10 | Buku Besar memakai `QUERY` (khusus Google Sheets), dan rumus saldonya `+Debet − Kredit` untuk semua akun. `TERBILANG` menghasilkan `#NAME?` di Excel. | Sesuai spesifikasi. Buku Besar aplikasi **sudah** mengikuti saldo normal. |

---

## 3. Tabel gap

Status: ✅ ada · 🟡 sebagian · ⬜ belum ada · 🔀 berbeda

### 3.1 Master data

| # | Fitur / aturan template | Kondisi sekarang | Status | Rencana |
|---|---|---|---|---|
| 1 | COA CRUD: kode, nama, saldo normal, saldo awal | `accounts` + `AccountController` (CRUD, bulk import, kode dikunci setelah dipakai). Kode berformat `1-10100` (dengan tanda hubung). | ✅ / 🔀 format kode | Kode akun perusahaan yang **sudah ada tidak diubah**. COA 39 akun template dijadikan **template COA**: otomatis dipasang untuk perusahaan baru (sekarang onboarding tidak membuat COA sama sekali), plus tombol "Pasang COA template" untuk perusahaan yang COA-nya masih kosong. Seeder idempotent memakai `updateOrCreate` per (tenant, kode). `suggestNextCode` dibuat mengenali kode 6 digit. |
| 2 | Tipe Akun (Cash/Bank, Piutang, Aktiva Tetap, Kewajiban, Ekuitas, Laba, Pendapatan, Beban) | Sudah ada `is_cash` (= Cash/Bank), `category` (9 kategori), dan `is_retained_earnings`. Label "Piutang" dan "Laba" belum ada. | 🟡 | **Tidak menambah kolom.** Label Tipe Akun diturunkan dari data yang sudah ada (`is_cash` → Cash/Bank, `category` → label). Aturan yang bergantung pada tipe (wajib kode arus kas, Laba Periode Berjalan) memakai `is_cash` dan `category`, jadi tidak ada dua sumber kebenaran. |
| 3 | Grup laporan ditentukan prefix kode (111–113 lancar, 12x tetap, 2 hutang, 3 ekuitas, 4 pendapatan, 6 beban operasional, 8 biaya lain) | `accounts.category` sudah berfungsi sebagai grup laporan (aset_lancar, aset_tidak_lancar, hutang, ekuitas, pendapatan, biaya_operasional, beban_lain, + HPP & pendapatan_lain). `categoryForCode` hanya membaca digit pertama. | 🟡 | `category` = `report_group`, jadi tidak perlu kolom baru. `categoryForCode` diperluas untuk kode 6 digit (`12xxxx` → aset_tidak_lancar, dst.) supaya akun baru otomatis masuk grup yang benar. |
| 4 | Akun kontra (Retur 400003, Potongan 400004, Prive 300003) mengurangi grupnya, ditampilkan dalam kurung | `is_contra` sudah ada. Laba Rugi sudah menghitung bersih per kategori, jadi **bug retur di template tidak ada di aplikasi**. Prive dideteksi lewat regex nama ("prive/penarikan"). Tampilan dalam kurung belum ada. | 🟡 | Prive dideteksi lewat `is_contra`, bukan nama. Nilai kontra ditampilkan dalam kurung. |
| 5 | Akun terpakai tidak boleh dihapus | Hapus akun yang punya histori jurnal = dinonaktifkan. Akun bersaldo tidak bisa dinonaktifkan. | ✅ | Tidak ada perubahan. |
| 6 | Laba Periode Berjalan (300005) dihitung sistem, tidak boleh diinput | Neraca sudah menghitung "laba tahun berjalan" secara virtual, tetapi tanpa akun sendiri dan tanpa blokir input. | 🟡 | Tambah penanda `accounts.is_current_earnings` (pola yang sama dengan `is_retained_earnings`). `JournalService` menolak baris manual ke akun ini. Laporan menampilkan nilainya di bawah kode akun tersebut. |
| 7 | Periode bulan 1–12, tahun sebagai parameter, label "Periode : 01 Agustus 2026 - 31 Agustus 2026" | Tabel `periods` (year, month, status). Laporan difilter tahun + bulan. | ✅ / 🟡 label | Tambah helper label periode berbahasa Indonesia. |
| 8 | Mode Bulanan vs Tahunan (YTD) | Laba Rugi hanya YTD. Arus Kas hanya bulanan. | 🟡 | Buat `PeriodFilter` (tahun, bulan\|null, mode) yang dipakai semua laporan. |
| 9 | Master Kode Arus Kas (CRUD) | Tidak ada. Arus kas diturunkan dari kategori akun lawan + `accounts.cash_flow_activity`. | ⬜ | Tabel baru `cash_flow_codes` (tenant_id, code unik per tenant, name, activity operasi/investasi/pendanaan, is_active) + seeder 9 kode + halaman CRUD. Pengelompokan memakai kolom `activity`, bukan prefix string. Tabelnya terpisah dari invoice, jadi `INV-001` tidak mungkin bentrok dengan `INV-2026-…`. |
| 10 | Profil perusahaan (nama, alamat, kota) di header dokumen | Sudah ada di `tenants` (company_name, address, city, province, logo) beserta halaman pengaturannya. | ✅ | Dipakai ulang. Tidak membuat tabel settings baru. |
| 11 | Halaman Saldo Awal + validasi total D = total K | Saldo awal diinput per akun lewat form COA, lalu disinkronkan ke satu jurnal `opening`. **Selisih D/K otomatis diserap Laba Ditahan**, jadi Neraca selalu balance. | 🔀 | Buat halaman "Saldo Awal": satu tabel semua akun, total D vs K, selisih, dan peringatan. Perlakuan selisih menunggu **keputusan Q4**. |

### 3.2 Jurnal inti

| # | Fitur / aturan template | Kondisi sekarang | Status | Rencana |
|---|---|---|---|---|
| 12 | Header + baris jurnal | `journals` + `journal_lines`, alur draft → approved/rejected, reversal, edit dengan log (CTL-02), audit log. | ✅ | Dipakai ulang. **Tidak** membuat tabel `journal_entries` baru. "Posted" = status `approved` yang sudah ada. |
| 13 | Jenis voucher (INV/BKM/BKK/AJP/JU), pihak terkait, referensi invoice | Hanya ada `type` (transaction/adjustment/opening/closing/depreciation). | ⬜ | Tambah kolom nullable: `journals.voucher_type`, `journals.counterparty` ("Pembayaran dari" / "Dibayarkan kepada"), `journals.invoice_id`. `type` yang lama tetap berlaku (AJP = `adjustment`). |
| 14 | Balance per voucher; indikator BALANCE global | Balance dicek eksak per jurnal dengan bcmath (FIN-003). Indikator global belum ada. | ✅ / ⬜ | Tambah indikator BALANCE / CEK ULANG di halaman Jurnal. |
| 15 | Kode Arus Kas wajib di baris Cash/Bank, dilarang di baris non-kas | Tidak ada. | ⬜ | Tambah `journal_lines.cash_flow_code_id` (nullable FK). Validasi di `JournalService`, sehingga berlaku untuk semua jalur: form, bulk, API, template, dan reversal (reversal menyalin kode). Jurnal `opening` dan `closing` dikecualikan karena bukan arus kas. Data lama ditangani di Fase 5 (Q5). |
| 16 | Pilih akun → kode & tipe terisi otomatis; kolom Bulan diturunkan dari tanggal | Dropdown akun sudah ada. Bulan diambil dari `transaction_date`/`period`. | ✅ | Tambah tampilan kolom Tipe Akun. |
| 17 | Nomor `PREFIX-YYYY-MM-NNN`, aman dari race, reset configurable (default tahunan) | Format `J-YYYY-NNNN` per tahun per perusahaan, dengan advisory lock di PostgreSQL (FIN-006). | 🔀 | Tabel `voucher_sequences` (tenant_id, prefix, year, last_number) + `lockForUpdate`. Bentuk nomor tergantung **keputusan Q3**. Nomor jurnal lama tidak diubah. |

### 3.3 Dokumen sumber

| # | Fitur / aturan template | Kondisi sekarang | Status | Rencana |
|---|---|---|---|---|
| 18 | Invoice: item (qty × harga), akun per item, jurnal D Piutang / K per item, PDF | Tidak ada. Modul AR belum pernah ada. | ⬜ | `invoices` + `invoice_items` (account_id per item, sehingga Deposit masuk ke 220001). Action `CreateInvoice` dalam `DB::transaction` membuat jurnal draft. Cetak PDF. |
| 19 | BKM / BKK: header kas + rincian, Terbilang, tanda tangan, jurnal otomatis | Bisa dicatat sebagai jurnal biasa, tetapi belum ada format voucher atau cetaknya. | ⬜ | Tergantung **keputusan Q1**. |
| 20 | AJP: jurnal multi-baris, wajib balance | Jurnal `adjustment` sudah ada (khusus admin). | 🟡 | Tambah nomor `AJP-…` dan cetak voucher. |
| 21 | Terbilang | Tidak ada. | ⬜ | `App\Support\Terbilang` + unit test (0, 11, 100, 1.000, 1.000.000, miliar). |
| 22 | Edit/batal dokumen menyinkronkan jurnal, tanpa jurnal yatim | — | ⬜ | Jurnal draft: diubah/dihapus bersama dokumennya. Jurnal approved: disinkronkan selama periode open (aturan CTL-02, dengan log). Bila periode sudah tutup: dokumen dibatalkan lewat reversal. |

### 3.4 Laporan

| # | Fitur / aturan template | Kondisi sekarang | Status | Rencana |
|---|---|---|---|---|
| 23 | Buku Besar: filter akun + rentang, saldo awal = saldo awal + mutasi sebelum periode, saldo berjalan mengikuti saldo normal | `LedgerService` + `/ledger/accounts/{account}` sudah memenuhi semuanya (perbaikan yang diminta spesifikasi sudah ada). | ✅ | Kolom ditambah: Bulan, Nama Akun. Format angka disamakan. |
| 24 | Laba Rugi Bulanan & Tahunan: Pendapatan → Beban Operasional → Laba Operasional → Biaya Lain → Laba/Rugi Bersih | YTD saja. Dihitung bersih per kategori (kontra sudah mengurangi). Ada tambahan grup HPP, Laba Kotor, dan Pendapatan Lain. | 🟡 | Tambah mode bulanan. Grup yang kosong (HPP, Pendapatan Lain) disembunyikan sehingga susunannya sama dengan template. Label "Biaya Lain". Kontra ditampilkan dalam kurung. |
| 25 | Perubahan Modal per akun ekuitas, kumulatif s/d akhir bulan | Format ringkas: modal awal tahun + laba − prive = modal akhir. | 🔀 | Diubah ke format template, satu baris per akun ekuitas (300001–300005). Sumber angkanya sama, sehingga Modal Akhir = Total Ekuitas Neraca. |
| 26 | Neraca kumulatif + badge BALANCE / CEK ULANG + selisih | Sudah ada, termasuk cek balance di view dan kolom pembanding tahun lalu. Laba berjalan tampil sebagai baris virtual. | 🟡 | Tambah badge teks dan nilai selisih. Laba berjalan ditampilkan di bawah akun 300005. Kolom tahun lalu tetap (tambahan, tidak bertentangan dengan template). |
| 27 | Arus Kas metode langsung lewat Kode Arus Kas, bulanan + tahunan | Arus kas langsung, diturunkan dari kategori akun lawan. Ada juga proyeksi 3 bulan. | 🔀 | Sumber angka diganti ke kode arus kas per baris kas. Tambah mode tahunan. Proyeksi tetap jalan memakai angka baru. `accounts.cash_flow_activity` tidak dipakai lagi (kolomnya dibiarkan, tidak dihapus). |
| 28 | Rekonsiliasi: Kas akhir arus kas = Kas + Bank di Neraca, plus daftar baris kas tanpa kode | Tidak ada. | ⬜ | Indikator di laporan Arus Kas + daftar baris tanpa kode. |
| 29 | Cetak PDF + export Excel semua laporan | PDF: LR, Neraca, Perubahan Modal, Buku Besar. Excel: Jurnal, Buku Besar, Neraca Saldo, Kertas Kerja. | 🟡 | Tambah PDF Arus Kas dan Excel untuk LR, Neraca, Perubahan Modal, Arus Kas. Semua memakai DTO yang sama dengan tampilan web. |
| 30 | Format `Rp 1.234.567`, negatif dalam kurung, tanggal "22 Agustus 2026" | `number_format(…, 2)` tanpa "Rp", negatif memakai tanda minus. | 🟡 | Satu helper/komponen Blade `money`, dipakai di view, PDF, dan Excel. |
| 31 | Tutup buku tahunan: laba berjalan → Laba Ditahan, saldo akhir → saldo awal tahun depan | Tutup buku **per bulan**: setiap periode ditutup, laba bulan itu langsung dipindah ke Laba Ditahan. | 🔀 | **Keputusan Q2.** Dikerjakan di fase terakhir. |

### 3.5 Teknis

| # | Aturan | Kondisi | Rencana |
|---|---|---|---|
| 32 | Uang `decimal(18,2)`, bcmath, tanpa float | Kolom DB sudah benar. Banyak service laporan lama masih memakai `(float)` (temuan audit). | Kode baru dan service laporan yang disentuh memakai bcmath / string desimal. |
| 33 | Laporan lewat SQL agregat, logika di Service | Sudah begitu. Pengecualian: Neraca masih dihitung di `ReportController`. | Dipindah ke `Reports\BalanceSheetReport`. |
| 34 | Multi-tenant | — | Semua tabel baru wajib `tenant_id` + `BelongsToTenant` + policy RLS (dicek dengan `php artisan rls:check`). |
| 35 | Test | Pest 4, suite ±640 test, harus berjalan di SQLite in-memory. | `FinanceScenarioSeeder` + feature test angka skenario + test tambahan. |

---

## 4. Konflik dan keputusan yang dibutuhkan

> **Keputusan pemilik (2026-11-28):** Q1 = mode di form Jurnal (Invoice saja yang punya halaman sendiri) · Q2 = tutup buku **tahunan** · Q3 = awalan per jenis, penghitung **reset tahunan** · Q4 = penyeimbang otomatis + peringatan. Q5, Q6, dan D1–D4 masih memakai usulan default sampai dikoreksi.

**Q1. Satu pintu input vs menu Invoice/BKM/BKK/AJP terpisah.** Spesifikasi meminta menu Transaksi terpisah (Invoice, Kas Masuk, Kas Keluar, Jurnal Penyesuaian, Jurnal Umum). Aturan project saat ini justru melarang jalur input paralel; form "Uang Masuk/Keluar" pernah dibuat lalu dihapus karena membingungkan.
- *Usulan:* BKM, BKK, AJP, dan JU menjadi **mode di form Jurnal yang sama** (pilihan "Jenis Voucher"). BKM/BKK mengisi akun kas di header dan rincian akun lawan di bawahnya, lalu menghasilkan jurnal biasa yang bisa dicetak sebagai voucher. Hanya **Invoice** yang punya halaman sendiri, karena menyimpan data item (qty, harga) yang tidak ada di jurnal. Pintu masuknya tetap satu, tampilannya mengikuti dokumen.
- Kalau pemilik memilih menu terpisah, aturan "satu pintu" di `CLAUDE.md` diganti dan dicatat sebagai ADR.

**Q2. Tutup buku bulanan (yang ada sekarang) vs tahunan (template).** Sekarang laba setiap bulan dipindah ke Laba Ditahan saat periode ditutup, sehingga setelah Agustus ditutup "Laba Periode Berjalan" di Neraca kembali nol. Di template, laba berjalan menumpuk sepanjang tahun dan baru dipindah ke Laba Ditahan saat tutup buku tahunan.
- *Usulan:* tutup bulan hanya mengunci periode (tanpa jurnal penutup). Jurnal penutup dibuat **sekali di akhir tahun** ("Tutup Buku Tahun X"). Periode yang sudah ditutup dengan cara lama tidak diubah. Laporan tetap benar karena Neraca menghitung laba secara kumulatif.

**Q3. Format nomor jurnal.** Sekarang `J-2026-0001`. Spesifikasi: `PREFIX-YYYY-MM-NNN`.
- *Usulan:* satu nomor saja per jurnal (`journal_no`). Jurnal baru memakai awalan sesuai jenisnya (`JU-`, `BKM-`, `BKK-`, `AJP-`, `INV-`) dengan format `PREFIX-2026-08-009`. Penghitung per awalan **direset per tahun** (bulan hanya bagian dari teks nomor, seperti contoh di template). Lebar angka minimal 3 digit dan bisa bertambah setelah 999. Nomor lama `J-…` tidak diubah. Jurnal sistem (saldo awal, penutup, penyusutan) memakai awalan `JU-`.

**Q4. Selisih saldo awal.** Sekarang selisih D/K otomatis diserap Laba Ditahan, sehingga Neraca selalu BALANCE. Template tidak punya penyeimbang, sehingga Neraca menjadi CEK ULANG.
- *Usulan:* penyeimbang otomatis tetap dipakai supaya laporan tidak rusak, tetapi halaman Saldo Awal menampilkan peringatan jelas, misalnya "Selisih Rp 1.000.000 sementara diserap Laba Ditahan; periksa kembali saldo awal". Badge peringatan yang sama ditampilkan di Neraca.

**Q5. Baris kas lama tanpa Kode Arus Kas.** Setelah aturan "wajib kode" berlaku, jurnal lama tidak punya kode, sehingga Arus Kas periode lama akan kosong.
- *Usulan:* command `finance:backfill-cash-flow-codes --dry-run`. Command ini mengisi kode berdasarkan aktivitas yang selama ini diturunkan dari akun lawan, memakai kode cadangan per aktivitas (`OPR-LAIN`, `INV-LAIN`, `FIN-LAIN`). Baris yang ambigu (satu jurnal dengan lawan campuran) dilaporkan untuk diisi manual.

**Q6. Transfer antar kas/bank** (misalnya setor tunai Kas → Bank). Kedua barisnya bertipe Cash/Bank, jadi keduanya wajib berkode.
- *Usulan:* tambah aktivitas **"Mutasi Internal"** di master kode (contoh `TRF-001`). Kode ini tidak masuk tiga kelompok arus kas karena kas total tidak berubah. Alternatifnya: pakai kode operasi yang sama di kedua baris sehingga nilainya saling meniadakan.

Keputusan berikut sudah punya default yang wajar. Cukup koreksi bila tidak setuju:
- **D1.** COA template 39 akun hanya untuk perusahaan baru atau yang COA-nya kosong. COA perusahaan yang sudah ada (format `1-10100`) tidak diubah.
- **D2.** Dokumen membuat jurnal berstatus **draft** yang tetap perlu di-approve, sama dengan alur sekarang.
- **D3.** Invoice hanya menjadi referensi di BKM pelunasan. Status lunas/sisa piutang per invoice dan aging **tidak** dikerjakan sekarang (itu modul AR penuh).
- **D4.** Pekerjaan ini dikerjakan di branch baru `feat/excel-template-alignment`, setelah perubahan audit Fase 4 yang belum di-commit di branch sekarang di-commit lebih dulu. Temuan audit Medium (FIN-009/010/013/014) dilanjutkan sesudahnya, kecuali ada yang menyentuh file yang sama.

---

## 5. Rencana perubahan skema (semua non-destruktif)

| Migration | Isi |
|---|---|
| `create_cash_flow_codes_table` | `tenant_id`, `code` (unik per tenant), `name`, `activity` (operasi/investasi/pendanaan[/internal]), `is_active`, `sort_order` |
| `add_cash_flow_code_id_to_journal_lines` | FK nullable, restrict on delete (kode yang sudah dipakai dinonaktifkan, tidak dihapus) |
| `add_voucher_fields_to_journals` | `voucher_type` (nullable), `counterparty` (nullable), `invoice_id` (nullable FK) |
| `add_is_current_earnings_to_accounts` | boolean default false |
| `create_voucher_sequences_table` | `tenant_id`, `prefix`, `year`, `last_number`; unik (tenant, prefix, year) |
| `create_invoices_table`, `create_invoice_items_table` | header (nomor, nomor pesanan, pelanggan, tanggal, total, journal_id) + item (deskripsi, qty, harga, total, account_id) |

Tidak ada `migrate:fresh`, `drop table`, atau `drop column`.

---

## 6. Fase implementasi (disesuaikan dengan codebase)

| Fase | Isi |
|---|---|
| 1 Master data | `cash_flow_codes` + seeder + CRUD; COA template 39 akun (onboarding + tombol); `categoryForCode` 6 digit; `is_current_earnings`; Prive lewat `is_contra`; halaman Saldo Awal; helper label periode & format Rupiah |
| 2 Jurnal inti | `cash_flow_code_id` + validasi di `JournalService`; blokir 300005; `voucher_sequences` + generator; kolom voucher; indikator BALANCE; mode Jenis Voucher di form Jurnal (sesuai Q1) |
| 3 Dokumen | Invoice + item → jurnal; BKM/BKK/AJP cetak voucher; `Terbilang`; PDF |
| 4 Laporan | `PeriodFilter` + `Reports\*` (Buku Besar, Laba Rugi bulanan/tahunan, Perubahan Modal format template, Neraca + badge, Arus Kas via kode + rekonsiliasi); PDF/Excel |
| 5 Data lama | Command backfill kode arus kas `--dry-run` (Q5) |
| 6 Tutup buku tahunan | Setelah konfirmasi pemilik (Q2) |

Di akhir setiap fase: `php artisan test`, ringkasan file yang berubah, catatan di `docs/CHANGELOG_FINANCE.md`, serta pembaruan `docs/FINANCE_RULES.md` untuk setiap rumus yang berubah.

---

## 7. Cek skenario test

Angka skenario di spesifikasi sudah dihitung ulang dan **konsisten**:
- Neraca 31-08-2026: aktiva Kas 3.000.000 + Bank 2.640.000 = 5.640.000. Hutang 2.750.000 + ekuitas (1.000.000 + 2.000.000 − 110.000) = 2.890.000, total 5.640.000 ✓.
- Arus Kas Agustus: 2.650.000 − 10.000 + 2.000.000 = 4.640.000; 1.000.000 + 4.640.000 = 5.640.000 = Kas + Bank ✓.
- September: Bank 2.640.000 − 950.000 = 1.690.000. Aktiva 4.690.000 = Hutang 1.800.000 + Ekuitas 2.890.000 ✓.

Catatan: transaksi BKM 01-08-2026 mendebit **Kas** dengan kode FIN-001, sedangkan pelunasan invoice masuk ke **Bank ICBC**. Keduanya sudah diperhitungkan dalam angka di atas.
