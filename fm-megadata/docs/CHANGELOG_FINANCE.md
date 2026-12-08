# Changelog Finance: Penyelarasan Template Excel

Catatan keputusan desain per fase. Acuan: `docs/GAP_ANALYSIS.md`. Branch `feat/excel-template-alignment`.

## Fase 1: Master data (2026-11-28)

**Yang ditambahkan**
- **Kode Arus Kas** (`cash_flow_codes`, model `CashFlowCode`, halaman Master Data > Kode Arus Kas). Kode bawaan: 9 kode template (OPR-001..005, INV-001..002, FIN-001..002) + `TRF-001 Mutasi antar Kas/Bank` (aktivitas `internal`, keputusan Q6). Kelompok laporan dibaca dari kolom `activity`, bukan dari awalan kode. Migrasi langsung memasang kode bawaan untuk semua perusahaan yang sudah ada; perusahaan baru mendapatkannya saat onboarding.
- **COA template 39 akun** (`ChartOfAccountsTemplateService`). Tidak lagi dipasang otomatis saat membuat perusahaan baru (kotak "Pasang COA template" di form platform dihapus); dipasang hanya lewat tombol di halaman COA yang masih kosong. Ditolak bila COA sudah berisi; COA perusahaan lama tidak diubah (D1). Seeder `ChartOfAccountsTemplateSeeder` (idempotent, `updateOrCreate` per kode) dan `CashFlowCodesSeeder`.
- **Penanda Laba Periode Berjalan** (`accounts.is_current_earnings`, akun 300005 di template). Bisa dipindah ke akun ekuitas lain lewat form edit akun; hanya satu per perusahaan. Blokir input jurnal manual menyusul di Fase 2.
- **Halaman Saldo Awal** (Master Data > Saldo Awal): semua akun dalam satu tabel, total Debit vs Kredit, badge BALANCE / CEK ULANG. Selisih tetap diserap Laba Ditahan (keputusan Q4), tetapi ditampilkan sebagai peringatan beserta nilainya. Penyimpanan lewat `OpeningBalanceService::sync()` yang sama dengan form akun, jadi kunci setelah tutup buku (FIN-005) tetap berlaku.
- **Helper format**: `App\Support\Money` ("Rp 1.234.567", negatif "(Rp 110.000)", BCMath) dan `App\Support\IndoDate` ("22 Agustus 2026", "Periode : 01 Agustus 2026 - 31 Agustus 2026", "Per 31 Agustus 2026").

**Keputusan desain**
- Tidak menambah kolom `report_group`: `accounts.category` sudah berfungsi sebagai grup laporan. `Account::categoryForCode` kini membaca kode 6 digit; untuk aset, digit kedua ≥ 2 berarti aset tidak lancar (121001 dan 1-20001 → aset_tidak_lancar).
- Tidak menambah kolom "Tipe Akun": label diturunkan (`Account::typeLabel()`) dari `is_cash`, penanda laba, dan kategori, agar tidak ada dua sumber kebenaran.
- Prive (300003) disimpan sebagai akun ekuitas **kontra** bersaldo normal Debit. Di Excel tertulis "Kredit" lalu saldo awalnya dikali −1; hasil angkanya sama. Retur Pendapatan (400003) dan Potongan Pendapatan (400004) juga kontra bersaldo normal Debit.
- `TenantBackupService` dan `TenantResetService` ikut mencadangkan/menghapus `cash_flow_codes`.

**Belum dikerjakan di fase ini (sengaja)**
- `EquityChangeService` masih mengenali prive dari nama akun. Diganti ke `is_contra` saat Laporan Perubahan Modal ditulis ulang di Fase 4, bersama test angkanya.
- Hapus kode arus kas belum mengecek pemakaian karena kolom `journal_lines.cash_flow_code_id` baru ada di Fase 2. Di Fase 2, kode yang sudah dipakai hanya bisa dinonaktifkan.
- Usulan kode berikutnya untuk kategori yang masih kosong di perusahaan berformat 6 digit masih memakai format bertanda hubung.

**Test**: `tests/Feature/Finance/TemplateMasterDataTest.php` (11 test), `tests/Unit/Finance/FormattingTest.php` (14 kasus).

## Fase 2: Jurnal inti (2026-11-28)

**Yang ditambahkan**
- **Kode Arus Kas per baris jurnal** (`journal_lines.cash_flow_code_id`). Ditegakkan di `JournalService::normalizeLines`, jadi berlaku untuk form, API, edit jurnal approved, dan pelepasan aset: baris akun Kas/Bank wajib punya kode aktif; baris akun lain tidak boleh punya kode. Jurnal saldo awal dan penutup dikecualikan (bukan arus kas). Reversal menyalin kode sehingga arus kasnya saling meniadakan di kode yang sama.
- **Blokir akun Laba Periode Berjalan** (`is_current_earnings`) di semua jurnal; akun ini juga disembunyikan dari pilihan akun di form dan API.
- **Jenis voucher** (`journals.voucher_type`: JU/BKM/BKK/AJP/INV) dan **pihak terkait** (`journals.counterparty`). Satu form Jurnal dengan pilihan Jenis Voucher (keputusan Q1):
  - JU: debit/kredit bebas (tipe Transaksi atau Penyusutan).
  - BKM: header akun Kas/Bank penerima + Kode Arus Kas + "Pembayaran dari"; rincian hanya sisi kredit. Baris kas didebit otomatis sebesar total.
  - BKK: sama, label "Dibayarkan kepada", rincian sisi debit, kas dikredit otomatis.
  - AJP: tipe `adjustment`, multi-baris bebas, khusus admin.
- **Nomor voucher** `PREFIX-YYYY-MM-NNN` (`VoucherNumberGenerator`, tabel `voucher_sequences`, baris penghitung dikunci `lockForUpdate`). Reset tahunan (default, Q3) atau bulanan lewat `FINANCE_VOUCHER_RESET=monthly`. Nomor lama `J-…` tidak diubah. Jurnal sistem (saldo awal, penutup, penyusutan) memakai `JU-`; reversal memakai `AJP-`.
- Kolom **Keterangan per baris** di form (dipakai untuk rincian voucher).
- **Indikator BALANCE / CEK ULANG global** di halaman Jurnal (Σ debit vs Σ kredit seluruh jurnal approved).
- Halaman detail jurnal menampilkan jenis voucher, pihak terkait, Tipe Akun, dan Kode Arus Kas per baris (baris kas tanpa kode ditandai "belum diisi").
- Pelepasan aset: pilihan Kode Arus Kas; bila kosong dipakai kode Investasi pertama (`CashFlowCode::defaultIdFor`).
- Hapus Kode Arus Kas yang sudah dipakai jurnal = dinonaktifkan.

**Keputusan desain**
- Tidak membuat tabel `journal_entries` baru; `journals` + `journal_lines` yang ada dipakai. "Posted" = status `approved` yang sudah ada.
- `nextJournalNumber(int $year)` diganti `nextJournalNumber(string $voucherType, string $date)`. Test FIN-006 lama (format `J-`) ditulis ulang untuk format baru.
- `public/js/journal-form.js` disalin dari `resources/js/journal-form.js` (salinan publik sebelumnya tertinggal; kini sama).

**Catatan uji konkurensi**: test berjalan di SQLite (tanpa kunci baris nyata). Penguncian `lockForUpdate` + unique `(tenant_id, prefix, period_key)` bekerja di PostgreSQL; di test dibuktikan urutan & keunikan berurutan.

**Test**: `tests/Feature/Finance/VoucherJournalTest.php` (15 test). Test lama yang memposting baris kas tanpa kode diperbarui (`Fx::payload` otomatis memberi kode).

## Fase 3: Dokumen sumber (2026-11-28)

**Yang ditambahkan**
- **Invoice** (`invoices`, `invoice_items`, `InvoiceService`, menu Transaksi > Invoice). Header: Tagihan kepada, alamat, Nomor Pesanan (opsional), tanggal, akun piutang (default Piutang Usaha). Item: deskripsi, qty, harga satuan, total = qty × harga (BCMath, dibulatkan 2 desimal), **akun kredit per item** (jasa → Pendapatan Jasa; Deposit → Deposit Pelanggan, kewajiban). Jurnal INV dibuat otomatis: D Piutang sebesar total / K akun tiap item, nomor jurnal = nomor invoice (`INV-2026-08-001`), status draft.
- **Sinkron dokumen ↔ jurnal** dalam satu `DB::transaction`: ubah invoice → baris jurnal diganti (jurnal approved boleh selama periode terbuka, dicatat sebelum/sesudah); batal → jurnal draft/ditolak dihapus, jurnal approved dibalik (reversal AJP draft). Jurnal INV tidak bisa diubah/dihapus/dibalik dari halaman Jurnal (403 dengan arahan ke halaman Invoice). Nomor invoice tidak dipakai ulang.
- **Nomor Invoice di BKM/BKK** (`journals.invoice_id`, opsional) untuk pelunasan piutang; daftar BKM yang merujuk tampil di halaman invoice. Invoice batal tidak bisa dirujuk.
- **Terbilang** (`App\Support\Terbilang::rupiah`): "Lima Puluh Sembilan Juta … Rupiah", sen disebut bila ada, negatif "Minus …".
- **Cetak PDF** (dompdf): Invoice (layout sheet Invoice + Terbilang) dan voucher dari setiap jurnal (`/journals/{id}/voucher.pdf`): BKM/BKK berisi Nomor Voucher, Tanggal, Pembayaran dari/Dibayarkan Kepada, Diterima di/Dibayar dari, Nomor Invoice, rincian, total, Terbilang, tanda tangan "Dibuat Oleh, / Diterima Oleh,"; AJP/JU berisi kolom Debit/Kredit. Header memakai profil perusahaan (nama, kota).
- Tombol pintasan di halaman Jurnal: + Kas Masuk, + Kas Keluar, + Penyesuaian (membuka form Jurnal yang sama), + Invoice.

**Keputusan desain**
- Invoice hanya referensi untuk pelunasan (D3): belum ada sisa piutang per invoice/aging.
- Item invoice tidak boleh ke akun Kas/Bank (penerimaan tunai dicatat lewat BKM).
- `TenantResetService`/`TenantBackupService` menyertakan `invoices`, `invoice_items`, `voucher_sequences`.

**Test**: `tests/Unit/Finance/TerbilangTest.php` (28 kasus), `tests/Feature/Finance/InvoiceDocumentTest.php` (8 test).

## Fase 4: Laporan (2026-11-28)

**Yang ditambahkan**
- `App\Services\Reports\*`: `PeriodFilter` (tahun buku + bulan + mode Bulanan/Tahunan), `IncomeStatementReport`, `BalanceSheetReport`, `EquityChangeReport`, `CashFlowReport`, `GeneralLedgerReport`, `LedgerTotals` (agregat SQL `SUM … GROUP BY`, hasil string desimal BCMath).
- `FinancialReportController` + satu kerangka tampilan (`reports/template/page|pdf|excel`) dengan partial isi per laporan, sehingga **web, PDF, dan Excel memakai data yang sama**. Setiap laporan: filter Tahun + Bulan + mode, tombol Cetak PDF dan Export Excel (`/reports/{laporan}/export/{pdf|xlsx}`; alamat PDF lama tetap berlaku).
- **Laba Rugi** susunan template: Pendapatan → Beban Operasional → Laba Operasional → Biaya Lain → Laba/Rugi Bersih (grup HPP/Pendapatan Lain hanya tampil bila ada akunnya). Akun kontra mengurangi grup dan tampil dalam kurung (perbaikan bug template retur/potongan). Jurnal penutup dikecualikan.
- **Neraca** per akhir bulan: Aktiva Lancar, Aktiva Tetap, Total Aktiva; Hutang; Ekuitas 300001–300005; Total Hutang + Ekuitas; badge BALANCE / CEK ULANG + selisih. Laba Periode Berjalan = laba 1 Januari s.d. tanggal posisi; laba tahun lalu yang belum ditutup (dan koreksi tutup buku bulanan lama) masuk baris Laba Ditahan, sehingga Neraca tetap seimbang sebelum maupun sesudah tutup buku.
- **Perubahan Modal** format template per akun ekuitas (Prive dalam kurung) → Modal Akhir = Total Ekuitas Neraca.
- **Arus Kas** metode langsung per Kode Arus Kas, Bulanan/Tahunan, + **rekonsiliasi** (Saldo Akhir vs saldo Kas/Bank di Neraca) dan daftar baris Kas/Bank tanpa kode. Proyeksi kas 3 bulan tetap ada di halaman web.
- **Buku Besar** per akun (dropdown akun + rentang bulan): Tanggal, Bulan, Keterangan, No. Voucher, Nama Akun, Kode AK, Debet, Kredit, Saldo; saldo berjalan mengikuti saldo normal.
- Hub "Laporan Keuangan" memakai layanan yang sama. Menu Laporan: Ringkasan, Buku Besar, Buku Besar Semua Akun, Neraca Saldo, Laba Rugi, Perubahan Modal, Neraca, Arus Kas, Kertas Kerja.
- `FinanceScenarioSeeder` (skenario Agustus–September 2026) dan `TemplateScenarioTest`: semua angka di spesifikasi terbukti tepat.

**Keputusan desain**
- Saldo awal dibaca dari jurnal saldo awal (yang disinkronkan dari COA), tidak ditambahkan lagi dari kolom `opening_balance` agar tidak dobel.
- Batas tanggal memakai `< hari berikutnya` (SQLite menyimpan tanggal sebagai `Y-m-d 00:00:00`).
- Seperti template, Laba Rugi dan Neraca menampilkan semua akun aktif walau bernilai nol.
- Halaman lama (Laba Rugi YTD, Neraca dengan kolom tahun lalu, Perubahan Modal ringkas, Arus Kas per kategori akun) dan `CashFlowController` dihapus. `CashFlowService`, `IncomeStatementService`, `EquityChangeService` tetap dipakai dashboard dan API (angka bersihnya sama); `EquityChangeService` kini mengenali Prive dari `is_contra`.
- Fitur lama yang dipertahankan di laporan baru: catatan laporan per akun, penanda "Saldo tidak wajar", blok tanda tangan.

**Test**: `TemplateScenarioTest` (14 test). Test lama yang memeriksa halaman laporan lama diperbarui ke format template (Rupiah `Rp 1.234.567`, label baru) tanpa mengubah angka yang diharapkan.

## Fase 5: Migrasi data lama (2026-11-28)

- Command `php artisan finance:backfill-cash-flow-codes [--tenant=ID] [--dry-run]`: mengisi Kode Arus Kas pada baris Kas/Bank jurnal lama dari akun lawannya (aturan klasifikasi laporan arus kas lama). Satu aktivitas → kode cadangan `OPR-LAIN` / `INV-LAIN` / `FIN-LAIN` (dibuat bila belum ada, bisa diganti nama); lawan hanya akun kas → `TRF-001`; campuran → tidak diisi dan dilaporkan untuk diisi manual. Jurnal saldo awal/penutup dilewati. Idempoten. Jalankan `--dry-run` dulu.
- Tidak ada perubahan struktur lain yang memerlukan migrasi data: nomor jurnal lama, saldo awal, dan COA lama dipakai apa adanya.
- **Test**: `tests/Feature/Finance/BackfillCashFlowCodesTest.php`.

## Fase 6: Tutup buku tahunan (2026-11-28)

**Yang berubah (keputusan Q2)**
- **Tutup bulan** (`ClosingService::closePeriod`, tombol "Tutup Periode"): pemeriksaan integritas tetap sama, lalu periode dikunci. **Tidak ada lagi jurnal penutup bulanan**, sehingga Laba Periode Berjalan menumpuk sepanjang tahun seperti template.
- **Tutup Buku Tahun X** (`ClosingService::closeYear`, kartu "Tutup Buku Tahunan" di halaman Periode): syarat tidak ada jurnal draft/ditolak dan pemeriksaan integritas tiap bulan lolos. Membuat satu jurnal penutup approved bertanggal 31 Desember (`JU-…`, deskripsi "Tutup Buku Tahun X") yang menolkan semua akun pendapatan/beban dan memindahkan laba/rugi ke Laba Ditahan, lalu menutup semua bulan tahun itu.
- **Saldo akhir menjadi saldo awal tahun berikutnya** tanpa jurnal tambahan: laporan bersifat kumulatif, akun neraca terbawa dan akun pendapatan/beban mulai dari nol. Contoh skenario: setelah tutup 2026, Neraca Januari 2027 = Laba Ditahan −110.000, Laba Periode Berjalan 0, Kas+Bank 4.690.000.
- **Batalkan Tutup Buku Tahun X** (`reopenYear`, alasan wajib, dicatat di log beserta isi jurnal yang dihapus): jurnal penutup tahunan dihapus dan Desember dibuka. Ditolak bila tahun berikutnya sudah ada yang ditutup. Membuka satu bulan di tahun yang sudah tutup buku ditolak.
- Jurnal penutup bulanan lama (sebelum keputusan ini) tetap sah; tutup tahunan hanya menutup sisa saldo.

**Test**: `ClosingTest` (diperbarui ke perilaku tahunan), `TemplateScenarioTest` (tutup buku 2026 → saldo awal 2027), golden test jurnal penutup memakai `closeYear`.

## Penutupan gap template (2026-12-03)

- **Laporan Jurnal Transaksi** (`Reports\JournalTransactionsReport`, menu Laporan > Jurnal Transaksi, `/reports/journal`): satu baris per baris jurnal approved dengan kolom template (Tanggal, Bulan, Keterangan, No. Voucher, Tipe Akun, No. Akun, Nama Akun, Debet, Kredit, Kode Arus Kas), status BALANCE / CEK ULANG global, hint "Isi Kode Arus Kas" untuk baris kas tanpa kode (kecuali saldo awal/penutup), filter Bulanan/Tahunan, PDF (landscape) dan Excel.
- **Kolom Bulan berupa angka** (8, bukan "Agustus") di Jurnal Transaksi dan Buku Besar, seperti `=MONTH()` di template.
- **AJP** kini punya "Dibayarkan Kepada" dan "Nomor Invoice" di form, detail jurnal, dan cetakan (seperti sheet Ayat Jurnal Penyesuaian); tanda tangan AJP "Dibuat Oleh, / Diterima Oleh,".
- **Profil Perusahaan** dipindah ke menu Master Data.
- **Hasil cetak & export diperiksa langsung** (PDF dirender ke gambar, Excel dibaca dengan openpyxl): semua nominal di Excel berupa angka. Perbaikan dari pemeriksaan ini: tanggal tanda tangan PDF berbahasa Indonesia (sebelumnya "December"), nomor voucher di PDF/Excel tidak lagi berupa tautan, baris kas BKM/BKK memakai keterangan voucher (bukan nama pihak), rincian voucher tanpa keterangan memakai keterangan voucher.
