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
