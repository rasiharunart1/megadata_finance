# Testing

## Kondisi saat ini (2026-11-24)
- Framework: **Pest 4** (+ PHPUnit). ±70 file di `tests/Feature/`, hanya `ExampleTest` di `tests/Unit/`.
- Konfigurasi `phpunit.xml`: **SQLite in-memory**, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`.
- ⚠️ SQLite berarti **CHECK constraint PostgreSQL dan RLS tidak teruji** di suite biasa. Test terkait RLS (`RowLevelSecurityTest`) dan migrasi normalisasi (`NormalizeJournalLinesMigrationTest`) perlu dicek bagaimana mereka mengatasinya.
- Hasil lari penuh terakhir: **belum tercatat** (lihat `PROGRESS.md`).

Test yang relevan finance sudah ada: `JournalEntryTest`, `JournalWorkflowTest`, `JournalReversalTest`, `LedgerTest`, `ReportTest`, `ClosingTest`, `DepreciationTest`, `TaxCalculationTest`, `TenantIsolationTest`, `BookBoundaryTest`, `TrialBalanceAndJournalAuditTest`, `OpeningBalanceReportsTest`, `Audit/AccountingAuditTest` (ID `AUD-*`).

## Test finance (Fase 3, 2026-11-24)
Lokasi `tests/Unit/Finance/` dan `tests/Feature/Finance/`. Bahan bantu: `tests/Feature/Finance/FinanceFixtures.php` (bagan akun contoh, jurnal approved lewat model, nominal string + BCMath).

| File | Isi | Hasil |
|---|---|---|
| `Unit/Finance/GoldenFormulasTest` | rumus murni: PPN inklusif/eksklusif, pembulatan, garis lurus, saldo normal | 12 lulus |
| `Feature/Finance/InvariantsTest` | 60 jurnal acak (seed tetap): jurnal seimbang, Neraca Saldo, Neraca (A = K + E), Laba Rugi = laba di Neraca, ekuitas akhir, Arus Kas = kas, Buku Besar = Neraca Saldo, tetap benar setelah tutup buku, API = web | 10 lulus |
| `Feature/Finance/GoldenAndEdgeCasesTest` | PPN, BHP/USO, Laba Rugi + jurnal penutup, penyusutan, saldo awal, reversal; periode tertutup, 31 Des/1 Jan, pembulatan, buku arsip, hak akses, log edit, self-approve | 16 lulus |
| `Feature/Finance/TenantIsolationFinanceTest` | web, API, laporan, service, bulk | 8 lulus |
| `Feature/Finance/AuditFindingsTest` | satu test per temuan FIN-xxx | 16 bug terbukti (`skip`), 7 `todo` |

Baseline sebelum Fase 3: 566 test, 565 lulus, 1 dilewati (AUD-A8, maker-checker diterima pemilik), 72 detik.

### Cara membaca `AuditFindingsTest`
- Test menyatakan perilaku yang **benar**. Yang gagal karena bug diberi `->skip('FIN-xxx ...')` supaya suite tetap hijau tetapi buktinya tersimpan. **Saat memperbaiki temuan: hapus `->skip()`-nya dan pastikan test lulus.**
- `->todo()` = butuh keputusan pemilik (FIN-011, 012, 015, 017, 019, 020) atau butuh PostgreSQL (FIN-007).

## Menjalankan
```bash
php artisan test --compact                      # semua (> 2 menit; jalankan di background)
php artisan test --compact tests/Feature/JournalReversalTest.php
php artisan test --compact --filter=reversal
composer test                                   # config:clear + test
vendor/bin/pint --dirty --format agent          # format setelah ubah PHP
```
Tambah test baru: `php artisan make:test --pest NamaTest` (atau `--phpunit` agar sama dengan file sekitar; ikuti gaya file tetangga). Gunakan factory (`UserFactory`, `JournalFactory`, `PeriodFactory`), jangan membuat data manual berulang.

## Strategi test finance (target Fase 3)
Lokasi: `tests/Feature/Finance/` dan `tests/Unit/Finance/`.

1. **Golden test**: input angka tetap → hasil yang dihitung manual, dijelaskan di komentar. Contoh: penyusutan 12.000.000, residu 1.200.000, 36 bulan = 300.000; PPN inklusif 111.000 → DPP 100.000 + PPN 11.000.
2. **Invariant test** (harus selalu benar, uji dengan banyak jurnal acak):
   - tiap jurnal approved: Σdebit = Σkredit dan total header = Σbaris;
   - Neraca Saldo seimbang;
   - Aset = Hutang + Ekuitas (termasuk laba berjalan);
   - Laba Rugi bersih = perubahan Ekuitas sebelum tutup buku;
   - kas akhir Arus Kas = saldo akun `is_cash` di Neraca;
   - saldo Buku Besar = saldo di Neraca Saldo.
3. **Edge case**: pembulatan banyak baris (mis. 3 × 33.333,33), nominal sangat besar (18 digit), reversal lalu reversal ditolak, edit jurnal approved, periode closed/archived, tanggal 31 Des 23:59 (batas tahun & timezone), jurnal pertama tahun berjalan (nomor), approve ganda.
4. **Isolasi tenant**: user tenant A tidak melihat/mengubah data tenant B lewat web, API, export, dan laporan; konteks `null`.
5. **Hak akses**: `owner` tidak bisa menulis; `admin` tidak bisa mengakses `/platform`.

### Aturan untuk test yang gagal karena bug
Jangan ubah test agar lulus. Beri referensi ID temuan (mis. `FIN-003`), tandai `->todo()`/`markTestIncomplete`/`skip('FIN-003: …')`, laporkan di `docs/audit/FINANCE_AUDIT_REPORT.md`.

### Test di PostgreSQL
Untuk menguji CHECK & RLS, jalankan suite dengan koneksi pgsql (database test terpisah, role non-superuser). Panduan role: `docs/deploy/` dan `tools/ops/postgres-roles.sql`. Catat cara pastinya di sini setelah dicoba.
