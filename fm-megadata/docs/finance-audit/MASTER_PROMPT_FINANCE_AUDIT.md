# MASTER PROMPT — Audit Finance & Setup Dokumentasi (Claude Code)

> Cara pakai: buka terminal di root project Laravel → buat branch baru (`git checkout -b chore/finance-audit-docs`) → jalankan `claude` → copy semua teks di bawah garis ini lalu paste.
> Disarankan menyalakan **Plan Mode** (Shift+Tab) agar Claude menyusun rencana dulu sebelum menyentuh file.

---

## PERAN & KONTEKS

Kamu berperan sebagai gabungan dari:
1. **Senior Laravel Engineer** yang paham arsitektur SaaS multi-tenant.
2. **Akuntan / Financial Controller** yang paham prinsip akuntansi double-entry, standar SAK Indonesia (PSAK, berbasis IFRS), dan perpajakan Indonesia (PPN, PPh).
3. **Technical Writer** yang membuat dokumentasi agar project mudah dilanjutkan dengan AI-assisted coding.

Konteks project:
- Aplikasi **finance management berbasis SaaS** (multi-tenant / multi-company), dibangun dengan **Laravel**.
- Developer (saya) adalah fullstack web developer dan **tidak punya background keuangan**. Jadi semua temuan dan penjelasan finance harus ditulis dalam **Bahasa Indonesia yang sederhana**, disertai **contoh angka**, bukan hanya istilah akuntansi.
- Development dilakukan dengan gaya "vibe coding" bersama AI, sehingga dokumentasi harus menjadi **sumber kebenaran (single source of truth)** yang dibaca AI di setiap sesi.

## ATURAN UMUM (WAJIB DIPATUHI)

1. **JANGAN mengubah kode aplikasi** (controller, model, service, migration, view) selama Fase 0–3. Fase ini hanya membaca, menganalisis, menulis dokumentasi, dan menulis test.
2. Kerjakan **per fase**. Di akhir setiap fase, berikan ringkasan singkat lalu **BERHENTI dan tunggu konfirmasi saya** sebelum lanjut.
3. Jangan berasumsi. Jika logika bisnis tidak jelas dari kode, tandai sebagai `❓ PERLU KONFIRMASI` dan masukkan ke daftar pertanyaan, bukan ditebak.
4. Setiap temuan harus menyebut **lokasi persis** (`path/file.php:line`) dan **bukti** (potongan kode singkat).
5. Tarif pajak, aturan fiskal, dan standar akuntansi bisa berubah. Jangan hardcode asumsi; tandai sebagai "perlu diverifikasi dengan konsultan pajak/akuntan" jika ragu.
6. Gunakan Bahasa Indonesia untuk dokumentasi & laporan. Nama class, kolom, dan kode tetap bahasa Inggris.

---

## FASE 0 — DISCOVERY (baca saja, jangan ubah apa pun)

Pelajari seluruh codebase dan hasilkan pemetaan:

1. **Tech stack**: versi Laravel & PHP (`composer.json`), frontend (Blade/Livewire/Inertia/Vue/React), database, queue, cache, package penting (terutama yang berkaitan dengan uang, PDF, Excel, multi-tenancy, permission).
2. **Struktur folder** & pola arsitektur (Service, Repository, Action, DTO, Observer, Event, dll).
3. **Strategi multi-tenancy**: single DB dengan `tenant_id`/`company_id`, atau database per tenant? Bagaimana scope tenant diterapkan (global scope, middleware, package seperti stancl/tenancy)?
4. **Daftar semua modul/fitur finance** yang ada, misalnya: Chart of Accounts, Jurnal Umum, Buku Besar, Invoice/Piutang (AR), Bill/Hutang (AP), Pembayaran, Kas & Bank, Rekonsiliasi Bank, Pajak, Multi-currency, Budget, Aset Tetap & Penyusutan, Inventory/HPP, Payroll, Laporan (Neraca, Laba Rugi, Arus Kas, Neraca Saldo, Aging), Closing Periode, Approval, dsb.
5. **Skema database** yang relevan dengan uang: tabel, kolom, **tipe data kolom nominal** (float/double/decimal/integer), relasi, index, foreign key, soft delete.
6. **Alur data utama**: dari transaksi (misal invoice dibuat) → apakah otomatis membuat jurnal → bagaimana masuk ke laporan.
7. Kondisi testing saat ini (PHPUnit/Pest, jumlah test, coverage kasar).

Output Fase 0: tampilkan ringkasan di chat. **Berhenti dan tunggu konfirmasi.**

---

## FASE 1 — BUAT DOKUMENTASI PROJECT

Buat (atau perbarui jika sudah ada — jangan hapus isi lama tanpa izin) file-file berikut:

### 1. `CLAUDE.md` (root project) — instruksi utama untuk AI di setiap sesi
Isi minimal:
- Ringkasan project (1 paragraf) & tech stack.
- Perintah penting: install, serve, migrate, seed, test, lint/format (Pint), build frontend.
- Konvensi kode yang **benar-benar dipakai** di project ini (ambil dari kode, bukan teori).
- Struktur folder singkat & di mana menaruh kode baru.
- **ATURAN EMAS FINANCE** (wajib diikuti AI saat menulis kode), misalnya:
  - Nominal uang tidak boleh float. Gunakan standar yang ditetapkan di `docs/FINANCE_RULES.md`.
  - Setiap jurnal wajib balance (total debit = total kredit).
  - Transaksi yang sudah posted tidak boleh di-edit/hapus; koreksi lewat jurnal pembalik (reversal).
  - Setiap operasi yang menyentuh saldo wajib dalam `DB::transaction()`.
  - Setiap query wajib ter-scope ke tenant.
  - Perubahan rumus finance wajib disertai/diperbarui unit test-nya.
- **Workflow wajib setiap sesi coding**:
  1. Baca `CLAUDE.md`, `docs/PROGRESS.md`, dan dokumen modul terkait sebelum mulai.
  2. Untuk fitur finance, cek `docs/FINANCE_RULES.md` dulu.
  3. Setelah selesai: update `docs/CHANGELOG.md`, `docs/PROGRESS.md`, dan dokumen modul yang berubah.
  4. Keputusan arsitektur penting dicatat di `docs/decisions/`.
  5. Jangan membuat/mengubah migration tabel keuangan tanpa konfirmasi.
- Daftar dokumen di folder `docs/` beserta fungsinya.
- Jaga `CLAUDE.md` tetap ringkas (idealnya < 200 baris); detail taruh di `docs/`.

### 2. Folder `docs/`
- `docs/ARCHITECTURE.md` — arsitektur, alur request, multi-tenancy, diagram alur data transaksi → jurnal → laporan (pakai Mermaid).
- `docs/DATABASE.md` — daftar tabel, kolom penting, relasi, ERD dalam Mermaid, catatan tipe data nominal.
- `docs/MODULES.md` — daftar semua modul/fitur: tujuan, file utama (controller/service/model), route, status (✅ stabil / 🟡 perlu review / 🔴 bermasalah / ⬜ belum ada).
- `docs/FINANCE_RULES.md` — **aturan & rumus finance resmi project** (sumber kebenaran). Untuk setiap rumus: definisi, rumus, contoh angka, dan di mana diimplementasikan. Termasuk standar representasi uang, pembulatan, pajak, dan urutan perhitungan.
- `docs/FINANCE_GLOSSARY.md` — kamus istilah keuangan untuk developer non-finance (Debit, Kredit, Akrual, Piutang, Hutang, HPP, Neraca Saldo, Jurnal Pembalik, Closing, Laba Ditahan, dll), masing-masing dijelaskan dengan analogi sederhana + contoh.
- `docs/PROGRESS.md` — status pengerjaan saat ini: sedang mengerjakan apa, apa yang selesai, apa berikutnya, blocker. Dibuat agar sesi AI berikutnya bisa langsung melanjutkan.
- `docs/CHANGELOG.md` — format *Keep a Changelog* (Added/Changed/Fixed/Removed), dengan tanggal.
- `docs/ROADMAP.md` — backlog fitur & perbaikan, dikelompokkan berdasarkan prioritas.
- `docs/TESTING.md` — cara menjalankan test, strategi test finance, cara menambah test kasus baru.
- `docs/decisions/0001-template.md` — template ADR (Architecture Decision Record): Konteks, Keputusan, Alternatif, Konsekuensi.

### 3. Custom slash command Claude Code di `.claude/commands/`
Buat perintah agar workflow mudah diulang:
- `.claude/commands/start-session.md` — baca CLAUDE.md, PROGRESS.md, ringkas status, tanyakan tugas hari ini.
- `.claude/commands/end-session.md` — update CHANGELOG, PROGRESS, dokumen modul terkait; sarankan pesan commit (Conventional Commits).
- `.claude/commands/finance-check.md` — audit satu modul/fitur tertentu (argumen `$ARGUMENTS`) terhadap `docs/FINANCE_RULES.md` dan checklist Fase 2.
- `.claude/commands/new-feature.md` — alur fitur baru: klarifikasi → rencana → cek aturan finance → implementasi → test → update docs.

Output Fase 1: daftar file yang dibuat/diubah. **Berhenti dan tunggu konfirmasi.**

---

## FASE 2 — AUDIT PERHITUNGAN & LOGIKA FINANCE

Periksa setiap modul dengan checklist berikut. Lewati poin yang modulnya tidak ada, tapi catat sebagai "tidak diimplementasikan" jika fitur itu umumnya **wajib** ada di aplikasi finance.

### A. Representasi uang & pembulatan
- [ ] Kolom nominal memakai `DECIMAL` (misal `DECIMAL(19,4)` / `(18,2)`) atau integer satuan terkecil — **bukan** `FLOAT`/`DOUBLE`.
- [ ] Perhitungan di PHP tidak memakai float biasa untuk uang (`+`, `*`, `round()` pada float). Cek penggunaan BCMath, `brick/money`, `moneyphp/money`, atau cast yang konsisten.
- [ ] Cast di Model (`decimal:2`, custom cast) konsisten.
- [ ] Aturan pembulatan jelas & konsisten (kapan: per baris atau di total; metode: half-up dll). Cek selisih Rp 1 akibat pembulatan per baris vs total.
- [ ] Kalkulasi di frontend (JS) tidak menjadi sumber kebenaran; backend selalu menghitung ulang.

### B. Double-entry & Chart of Accounts
- [ ] Setiap jurnal: total debit = total kredit (divalidasi di backend, idealnya juga di level service sebelum simpan).
- [ ] Tipe akun & saldo normal benar: Aset & Beban → normal Debit; Kewajiban, Ekuitas, Pendapatan → normal Kredit.
- [ ] Perhitungan saldo akun mengikuti saldo normal (saldo = debit − kredit untuk akun normal debit, kebalikannya untuk normal kredit).
- [ ] Hirarki akun (parent/child) dijumlahkan dengan benar dan tidak double-count.
- [ ] Akun header tidak bisa diposting langsung.
- [ ] Transaksi otomatis (invoice, pembayaran, dll) menghasilkan jurnal yang benar. Tulis tabel mapping: transaksi → akun debit → akun kredit, lalu nilai kebenarannya.

### C. Integritas & audit trail
- [ ] Jurnal/transaksi yang sudah **posted** tidak bisa di-edit atau dihapus (termasuk soft delete); koreksi via reversal.
- [ ] Ada status dokumen yang jelas (draft → posted/approved → void) dan transisinya divalidasi.
- [ ] Ada audit log: siapa, kapan, nilai sebelum & sesudah.
- [ ] Penomoran dokumen unik & berurutan per tenant (dan per periode jika berlaku), aman dari race condition (`lockForUpdate` / sequence table).
- [ ] Operasi multi-langkah dibungkus `DB::transaction()`; tidak ada kondisi setengah tersimpan.
- [ ] Aman dari double-submit (idempotensi pada pembayaran/posting).
- [ ] Soft-deleted record tidak ikut terhitung di laporan.

### D. Periode & tanggal
- [ ] Ada tanggal transaksi (`transaction_date`) terpisah dari `created_at`, dan laporan memakai tanggal transaksi.
- [ ] Timezone konsisten (misal Asia/Jakarta) terutama untuk batas akhir bulan/tahun.
- [ ] Ada fitur tutup buku / lock date; transaksi di periode yang sudah ditutup ditolak.
- [ ] Tahun fiskal per tenant dapat dikonfigurasi.
- [ ] Saldo awal (opening balance) dihitung benar untuk laporan periode tertentu.

### E. Piutang (AR) & Hutang (AP)
- [ ] Urutan hitung: subtotal baris (qty × harga) → diskon (baris dan/atau header) → DPP → pajak → total. Diskon diterapkan **sebelum** pajak.
- [ ] Sisa tagihan = total − pembayaran − nota kredit/retur. Status (unpaid/partial/paid/overdue) sesuai.
- [ ] Pembayaran parsial, lebih bayar (overpayment/deposit), dan satu pembayaran untuk banyak invoice ditangani.
- [ ] Aging piutang/hutang (0–30, 31–60, 61–90, >90 hari) dihitung dari tanggal jatuh tempo dan cocok dengan saldo akun di buku besar.
- [ ] Saldo sub-ledger (total invoice outstanding) = saldo akun Piutang/Hutang di buku besar.

### F. Pajak (Indonesia)
- [ ] Tarif pajak **tidak di-hardcode**, bisa dikonfigurasi per tenant dan punya tanggal berlaku (karena tarif bisa berubah).
- [ ] PPN: perhitungan DPP & PPN benar, termasuk skema harga termasuk/tidak termasuk pajak, dan ketentuan DPP nilai lain jika berlaku. Pisahkan PPN Keluaran vs PPN Masukan ke akun berbeda.
- [ ] PPh pemotongan (misal PPh 23 / PPh 21 / PPh 4(2)) jika ada: mengurangi jumlah yang dibayar/diterima dan dicatat ke akun hutang/uang muka pajak yang benar.
- [ ] Tandai semua aturan pajak sebagai "perlu diverifikasi dengan konsultan pajak" — jangan mengklaim pasti.

### G. Kas, Bank & Rekonsiliasi
- [ ] Saldo kas/bank = saldo awal + penerimaan − pengeluaran, cocok dengan buku besar.
- [ ] Transfer antar rekening tidak tercatat sebagai pendapatan/beban.
- [ ] Rekonsiliasi bank: item outstanding, selisih, dan penyesuaian.

### H. Multi-currency (jika ada)
- [ ] Kurs disimpan per transaksi (kurs pada tanggal transaksi), bukan memakai kurs terbaru.
- [ ] Nilai di mata uang asal & mata uang fungsional sama-sama disimpan.
- [ ] Selisih kurs terealisasi (saat pelunasan) dan belum terealisasi (revaluasi akhir periode) dijurnal.

### I. Laporan keuangan
- [ ] **Neraca Saldo**: total debit = total kredit.
- [ ] **Laba Rugi**: Pendapatan − HPP = Laba Kotor; − Beban Operasional = Laba Operasional; ± Pendapatan/Beban Lain = Laba Sebelum Pajak; − Pajak = Laba Bersih. Hanya akun pendapatan/beban dalam periode.
- [ ] **Neraca**: Aset = Kewajiban + Ekuitas, di mana Ekuitas sudah termasuk Laba Ditahan + Laba Tahun Berjalan. Laporan per tanggal (kumulatif), bukan per periode.
- [ ] **Arus Kas**: kas awal + arus kas operasi + investasi + pendanaan = kas akhir, dan kas akhir = saldo akun kas & bank di neraca.
- [ ] **Buku Besar**: saldo berjalan (running balance) dimulai dari saldo awal yang benar.
- [ ] Laporan tidak bocor data antar tenant & filter tanggal inklusif dengan benar (`<=` akhir hari).
- [ ] Performa: tidak ada N+1 query pada laporan besar; agregasi dilakukan di database.

### J. Modul lain (jika ada)
- [ ] **Aset tetap**: penyusutan garis lurus = (harga perolehan − nilai residu) ÷ masa manfaat; saldo menurun; jurnal penyusutan bulanan; akumulasi penyusutan tidak melebihi nilai yang dapat disusutkan; catat perbedaan penyusutan komersial vs fiskal jika relevan.
- [ ] **Inventory/HPP**: metode FIFO atau rata-rata tertimbang konsisten (LIFO tidak diperbolehkan PSAK); HPP dijurnal saat penjualan.
- [ ] **Budget**: variance = aktual − budget, dengan interpretasi favorable/unfavorable yang benar untuk pendapatan vs beban.
- [ ] **Payroll**: gaji bruto, potongan, BPJS, PPh 21, gaji neto, dan jurnalnya.
- [ ] **Transaksi berulang (recurring)**: tidak dobel saat scheduler jalan dua kali.

### K. Keamanan SaaS
- [ ] Isolasi tenant di semua query, termasuk job/queue, export, API, dan laporan.
- [ ] Policy/permission: siapa boleh membuat, approve, posting, void; idealnya pemisahan pembuat & penyetuju (maker-checker).
- [ ] Mass assignment pada kolom sensitif (`total`, `status`, `tenant_id`) dilindungi.

### Format laporan audit
Tulis hasil ke `docs/audit/FINANCE_AUDIT_REPORT.md` dengan struktur:
1. **Ringkasan eksekutif** (bahasa awam): kondisi umum, jumlah temuan per tingkat keparahan, 5 risiko terbesar.
2. **Tabel ringkas temuan**: ID | Modul | Judul | Keparahan | Status.
3. **Detail setiap temuan**:
   - ID (misal `FIN-001`) & tingkat keparahan:
     - 🔴 **Critical** — angka/laporan bisa salah, data antar tenant bocor, atau data keuangan bisa hilang/termanipulasi.
     - 🟠 **High** — salah di kondisi tertentu (pembulatan, parsial, race condition).
     - 🟡 **Medium** — praktik buruk yang berisiko di masa depan.
     - 🔵 **Low** — perbaikan kecil/kerapian.
   - Lokasi (`file:line`) & potongan kode.
   - **Penjelasan untuk orang awam**: apa masalahnya & dampaknya ke bisnis.
   - **Contoh angka**: input → hasil sistem sekarang → hasil yang seharusnya.
   - Rekomendasi perbaikan (konsep + contoh kode singkat).
   - Estimasi effort (S/M/L).
4. **Fitur finance penting yang belum ada**.
5. **Daftar pertanyaan `❓ PERLU KONFIRMASI`** untuk saya/akuntan perusahaan.
6. **Urutan perbaikan yang direkomendasikan**.

Sekaligus perbarui `docs/MODULES.md` (status tiap modul) dan `docs/FINANCE_RULES.md` (rumus yang benar).

Output Fase 2: ringkasan temuan di chat. **Berhenti dan tunggu konfirmasi.**

---

## FASE 3 — TEST SEBAGAI JARING PENGAMAN

Tulis automated test (ikuti framework yang sudah dipakai: Pest atau PHPUnit) di `tests/Feature/Finance/` dan `tests/Unit/Finance/`:

1. **Golden test** untuk setiap rumus: input angka tetap → output yang sudah dihitung manual dan dijelaskan di komentar (contoh: invoice 3 baris, diskon 10%, PPN → total Rp X).
2. **Invariant test** (aturan yang harus selalu benar):
   - Setiap jurnal balance.
   - Neraca Saldo balance.
   - Aset = Kewajiban + Ekuitas.
   - Saldo sub-ledger AR/AP = saldo akun buku besar.
   - Kas akhir arus kas = saldo kas di neraca.
3. **Edge case**: pembayaran parsial, lebih bayar, void/reversal, pembulatan, transaksi di periode terkunci, transaksi di tanggal 31 Des 23:59.
4. **Tenant isolation test**: user tenant A tidak bisa melihat/mempengaruhi data tenant B.

Test yang **gagal karena bug** jangan diperbaiki dengan mengubah test. Tandai dengan referensi ID temuan (misal `FIN-003`) dan biarkan gagal / `->todo()` / `markTestIncomplete`, lalu laporkan.

Opsional (usulkan dulu, jangan buat tanpa izin): artisan command `php artisan finance:health-check {tenant?}` yang menjalankan semua invariant di atas pada data nyata dan melaporkan ketidakcocokan.

Output Fase 3: hasil `php artisan test` + daftar test yang gagal beserta ID temuan. **Berhenti dan tunggu konfirmasi.**

---

## FASE 4 — PERBAIKAN (hanya setelah saya setujui)

Setelah saya memilih temuan mana yang diperbaiki:
- Perbaiki **satu temuan per langkah**, mulai dari Critical.
- Setiap perbaikan: jelaskan rencana → ubah kode → jalankan test terkait → update `FINANCE_AUDIT_REPORT.md` (status: Fixed), `CHANGELOG.md`, `PROGRESS.md`, `FINANCE_RULES.md` bila perlu → sarankan pesan commit (`fix(finance): ... [FIN-001]`).
- Jika perbaikan butuh migration pada tabel berisi data keuangan (misal float → decimal), buat **rencana migrasi data yang aman** (backup, migrasi bertahap, verifikasi total sebelum & sesudah) dan minta persetujuan dulu.
- Jangan refactor hal di luar ruang lingkup temuan.

---

## MULAI SEKARANG

Mulai dari **Fase 0**. Ingat: jangan mengubah kode aplikasi, dan berhenti di akhir setiap fase.
