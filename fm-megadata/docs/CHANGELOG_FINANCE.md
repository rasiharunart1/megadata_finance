# Changelog Finance: Penyelarasan Template Excel

Catatan keputusan desain per fase. Acuan: `docs/GAP_ANALYSIS.md`. Branch `feat/excel-template-alignment`.

## Fase 1: Master data (2026-11-28)

**Yang ditambahkan**
- **Kode Arus Kas** (`cash_flow_codes`, model `CashFlowCode`, halaman Master Data > Kode Arus Kas). Kode bawaan: 9 kode template (OPR-001..005, INV-001..002, FIN-001..002) + `TRF-001 Mutasi antar Kas/Bank` (aktivitas `internal`, keputusan Q6). Kelompok laporan dibaca dari kolom `activity`, bukan dari awalan kode. Migrasi langsung memasang kode bawaan untuk semua perusahaan yang sudah ada; perusahaan baru mendapatkannya saat onboarding.
- **COA template 39 akun** (`ChartOfAccountsTemplateService`). Dipasang saat onboarding bila kotak "Pasang COA template" dicentang (default tercentang di form platform), atau lewat tombol di halaman COA yang masih kosong. Ditolak bila COA sudah berisi; COA perusahaan lama tidak diubah (D1). Seeder `ChartOfAccountsTemplateSeeder` (idempotent, `updateOrCreate` per kode) dan `CashFlowCodesSeeder`.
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
