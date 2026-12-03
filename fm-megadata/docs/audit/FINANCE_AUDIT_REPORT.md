# Laporan Audit Finance — Fase 2

- **Tanggal:** 2026-11-24 · **Branch:** `chore/finance-audit-docs` · **Metode:** membaca kode + 1 percobaan angka PHP. **Tidak ada kode aplikasi diubah, belum ada test dijalankan.**
- **Penting:** semua temuan di bawah berstatus **Open** dan berstatus bukti **DIBACA** (terlihat jelas di kode) atau **DIHITUNG** (angkanya saya jalankan). Yang saya belum buktikan lewat test ditandai **PLAUSIBLE**. Pembuktian lewat test dilakukan di Fase 3.
- Audit lama (`docs/finance-audit/11-BUG-AND-ISSUE-REGISTER.md`, ACC/CTL/DATA…) tidak diulang. Perbaikannya terlihat ada di kode: laba rugi neto tanpa jurnal penutup, penolakan nominal negatif, tanggal harus di periode, gerbang integritas tutup buku, CHECK constraint PostgreSQL.
- Aturan pajak/akuntansi di laporan ini **perlu diverifikasi konsultan pajak/akuntan**.

- **Pembaruan Fase 3 (2026-11-24):** 16 temuan **terbukti oleh test** (`tests/Feature/Finance/AuditFindingsTest.php`, diberi `skip` dengan ID): FIN-001, 002, 003, 004, 005, 006, 008, 009, 010, 013, 014, 016, 018 (+018b), 021, 023. Tujuh temuan menunggu keputusan/PostgreSQL (`todo`): FIN-007, 011, 012, 015, 017, 019, 020; FIN-022 tidak terbukti bermasalah (API = web, lulus). Tidak ada temuan baru dari invariant.

---

## 1. Ringkasan eksekutif (bahasa awam)

**Kondisi umum.** Fondasi pembukuannya sehat: uang disimpan sebagai desimal, jurnal wajib seimbang, jurnal punya status dan riwayat audit, periode bisa ditutup, tiap perusahaan dipisah dan ada pengaman tambahan di database. Untuk pembukuan UMKM sederhana, struktur ini sudah masuk akal.

**Tetapi belum "siap pakai tanpa catatan".** Saya menemukan **23 temuan**: **1 Critical, 5 High, 9 Medium, 8 Low**. Tidak ada temuan yang membuat jurnal biasa (input wajar, 2 desimal, lewat form) langsung salah hitung. Masalahnya ada di **kondisi tertentu**: pilihan tipe jurnal yang menyesatkan, tarif pajak di bawah atau sama dengan 1%, angka dengan lebih dari 2 desimal, edit deskripsi jurnal penyusutan, mengubah saldo awal setelah periode ditutup, dan lonjakan jumlah jurnal.

**Lima risiko terbesar**
1. **FIN-001** Admin bisa memberi jurnal biasa tipe "Penutup". Laba Rugi lalu **tidak menghitungnya**, sedangkan Neraca menghitungnya, jadi dua laporan tidak cocok tanpa peringatan.
2. **FIN-002** Tarif pajak ≤ 1% yang diketik lewat layar "Pajak" (mis. USO 0,5) dibaca sistem sebagai **50%**.
3. **FIN-003** Angka dengan lebih dari 2 desimal lolos pemeriksaan "seimbang" tetapi **tidak seimbang setelah dibulatkan di PostgreSQL** (test SQLite tidak akan menangkapnya).
4. **FIN-005** Mengubah "saldo awal" sebuah akun kapan saja **menulis ulang jurnal saldo awal** yang sudah approved, tanpa mengecek periode sudah ditutup dan tanpa log di jurnalnya.
5. **FIN-006** Penomoran jurnal rusak setelah **9.999 jurnal per tahun per perusahaan**, dan dua orang yang menyimpan bersamaan bisa mendapat error.

**Kabar baik yang terbukti dari kode:** isolasi tenant lewat global scope dikunci di binding route; jurnal approved tidak bisa dihapus; log perubahan jurnal approved memuat sebelum dan sesudah; transfer antar kas tidak dihitung sebagai pendapatan/beban di Arus Kas; Neraca memecah laba tahun lalu dan tahun berjalan.

**Cakupan.** Dibaca penuh: `JournalService`, `JournalController`, `LedgerService`, `LedgerController`, `IncomeStatementService`, `ReportController` (Neraca), `CashFlowService`, `EquityChangeService`, `ClosingService`, `OpeningBalanceService`, `DepreciationService`, `AssetDisposalService`, `Asset`, `TaxCalculationService`, `PeriodController`, `PlanLimitService`, `Account`, `EnsureRole`, `SetTenantContext`, `TenantContext`, API jurnal. **Belum diaudit mendalam:** export Excel/PDF, `DashboardController` (selain pemakaian service), `UserController`, backup/reset tenant, 2FA, performa query (N+1), `ReportApiController` (hanya dicek sekilas), uji RLS di PostgreSQL asli.

---

## 2. Tabel ringkas temuan

| ID | Modul | Judul | Keparahan | Bukti | Status |
|---|---|---|---|---|---|
| FIN-001 | Jurnal/Laporan | Tipe jurnal "Penutup"/"Saldo Awal" bisa dipilih manual; Laba Rugi mengabaikannya | 🔴 Critical | DIBACA | ✅ Fixed 2026-11-25 |
| FIN-002 | Pajak | Tarif ≤ 1% yang diinput lewat UI dibaca sebagai ≥ 50% | 🟠 High | DIBACA+DIHITUNG | ✅ Fixed 2026-11-25 |
| FIN-003 | Jurnal | Toleransi 0,005 + float: input >2 desimal lolos tetapi tidak seimbang di DB | 🟠 High | DIHITUNG | ✅ Fixed 2026-11-25 |
| FIN-004 | Aset | Penyusutan ditautkan ke aset lewat teks deskripsi jurnal | 🟠 High | DIBACA | ✅ Fixed 2026-11-25 |
| FIN-005 | Saldo Awal | Edit saldo awal akun menulis ulang jurnal approved tanpa cek periode/log jurnal | 🟠 High | DIBACA | ✅ Fixed 2026-11-25 |
| FIN-006 | Jurnal | Penomoran: urut teks (rusak di >9.999) dan rawan tabrakan | 🟠 High | DIBACA | ✅ Fixed 2026-11-25 |
| FIN-007 | Semua | Hitungan uang di PHP memakai float | 🟡 Medium | DIHITUNG | ✅ Fixed 2026-12-04 (aritmetika uang BCMath; float hanya keluaran; uji nominal sangat besar butuh PostgreSQL) |
| FIN-008 | Aset | Pelepasan aset menandai aset "dilepas" padahal jurnalnya masih draft | 🟡 Medium | DIBACA | ✅ Fixed 2026-11-25 |
| FIN-009 | SaaS/Periode | Batas paket jurnal ikut memblokir tutup buku, penyusutan, reversal | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-03 |
| FIN-010 | Periode | "Tutup periode" biasa melewati gerbang integritas | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-03 |
| FIN-011 | Periode | Buka-ulang periode: tidak ada pengaman urutan & tutup-ulang tertahan | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-03 (dibuka berurutan dari yang terbaru; Q3) |
| FIN-012 | Jurnal | Tidak ada perlindungan klik ganda (double-submit) | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-03 (token sekali pakai + Idempotency-Key) |
| FIN-013 | Pajak | Nilai cadangan tarif & nomor akun pajak ditulis langsung di kode | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-03 (tarif cadangan dihapus; akun pajak lewat peran pajak per perusahaan) |
| FIN-014 | Tenant | Super admin tanpa tenant bisa membuka laporan yang tidak ter-scope | 🟡 Medium | TERBUKTI (test) | ✅ Fixed 2026-12-03 |
| FIN-015 | Buku Besar | Akun Laba Rugi bersaldo kumulatif lintas tahun bila Desember belum ditutup | 🟡 Medium | DIBACA | ✅ Fixed 2026-12-04 (akun Laba Rugi mulai 1 Januari; sisa tahun lalu tampil di Laba Ditahan + peringatan, tanpa memblokir) |
| FIN-016 | Jurnal | Jurnal ditolak mengisi `approved_by/approved_at` | 🔵 Low | DIBACA | ✅ Fixed 2026-12-03 (penolak tidak mengisi approved_*; tercatat di log) |
| FIN-017 | Jurnal | Status `reversed` tidak pernah di-set (dokumen & dashboard menyiratkan ada) | 🔵 Low | DIBACA | ✅ Fixed 2026-12-03 (status reversed tidak dipakai; dihapus dari filter & dashboard) |
| FIN-018 | API/Pajak | Parameter periode tak divalidasi; `exists:accounts` tidak ter-scope | 🔵 Low | DIBACA | ✅ Fixed 2026-12-03 (format periode divalidasi; aturan TenantAccount) |
| FIN-019 | Arus Kas | "Penerimaan/Pembayaran" dihitung neto per akun lawan | 🔵 Low | DIBACA | ✅ Sesuai desain 2026-12-03 (Arus Kas resmi per Kode Arus Kas, neto per kode seperti template) |
| FIN-020 | Ekuitas | Prive dikenali dari nama akun (regex) | 🔵 Low | DIBACA | ✅ Fixed 2026-11-28 (prive dari is_contra, nama hanya untuk COA lama) |
| FIN-021 | Jurnal | Hapus draft & approve tidak atomik / tidak cek periode | 🔵 Low | DIBACA | ✅ Fixed 2026-12-03 (approve/tolak/hapus atomik + cek periode) |
| FIN-022 | API | Neraca API menghitung ulang sendiri (logika ganda) | 🔵 Low | DIBACA | ✅ Fixed 2026-12-03 (API Neraca memakai BalanceSheetReport) |
| FIN-023 | Aset | Sisa pembulatan Rp 0,01 memunculkan jurnal penyusutan bulan ke-(umur+1) | 🔵 Low | DIHITUNG | ✅ Fixed 2026-11-25 |

---

## 3. Detail temuan

### FIN-001 🔴 Tipe jurnal "Penutup"/"Saldo Awal" bisa dipilih manual
- **Lokasi:** `JournalController.php:133` dan `:214` (`'type' => in:opening,transaction,adjustment,closing,depreciation`); `Api/JournalApiController.php:99`; pengecualian di `IncomeStatementService.php:140` dan `EquityChangeService.php:81,99` (`where journals.type != 'closing'`).
- **Bukti:** validasi tipe menerima semua nilai; hanya non-admin yang dilarang `adjustment/closing/depreciation`. Edit jurnal approved juga boleh mengganti `type` (`:214`).
- **Awam:** Laba Rugi sengaja mengabaikan jurnal tipe "penutup" (karena penutup hanya memindahkan laba, bukan transaksi). Karena tipe bisa dipilih bebas, jurnal biasa yang salah diberi tipe "Penutup" (atau diganti belakangan) **hilang dari Laba Rugi tetapi tetap ada di Neraca**. Bisa kebetulan, bisa disengaja.
- **Angka:** jurnal Dr Kas 1.000.000 / Cr Pendapatan 1.000.000 bertipe *closing*. Sekarang: Laba Rugi pendapatan 0, Neraca laba tahun berjalan +1.000.000, Kas +1.000.000. Seharusnya: Laba Rugi pendapatan 1.000.000.
- **Rekomendasi:** hanya `ClosingService` yang boleh membuat `closing`, hanya `OpeningBalanceService` yang boleh membuat `opening`, dan `type` tidak boleh diubah saat edit; hapus kedua opsi itu dari form/API.  Opsi lain: tandai jurnal penutup dengan kolom tersendiri `is_system`. Efort: **S**. Butuh keputusan (❓Q1).
- **Status: ✅ Fixed 2026-11-25** (Q1 dijawab "ikuti saran": `opening`/`closing` hanya dibuat sistem). `Journal::MANUAL_TYPES` dipakai validasi web & API (`store`), edit tidak bisa mengubah tipe ke/dari tipe sistem; opsi dihapus dari form dan `/api/v1/journals/meta`. Test: `AuditFindingsTest` FIN-001.

### FIN-002 🟠 Tarif ≤ 1% dibaca ≥ 50%
- **Lokasi:** `TaxCalculationService.php:45` (`return $rate > 1 ? $rate / 100 : $rate;`); form `resources/views/tax-rates/create.blade.php:29-30` ("Tarif (%)", placeholder 11.00, `max=100`); validasi `TaxRateController.php:34`; seeder `database/seeders/json/tax_rates.json` menyimpan **pecahan** (0.11, 0.0175, 0.005).
- **Bukti:** dua satuan di satu kolom: UI mengisi persen, seeder mengisi pecahan, pembaca menebak dengan `> 1`.
- **Angka (DIHITUNG):** admin mengetik USO **0,5** (maksud 0,5%) → dibaca **0,5 = 50%**; mengetik **1** (1%) → dibaca **100%**. Pendapatan 10.000.000 → USO seharusnya 50.000, sistem 5.000.000.
- **Rekomendasi:** satu satuan saja (simpan pecahan, UI tampilkan persen dan membagi 100 saat simpan); migrasi data aman (`rate > 1` ÷100 dibuat eksplisit, dicek manual); hapus tebakan. Efort: **S–M** (menyentuh data pajak → butuh rencana migrasi). 
- **Status: ✅ Fixed 2026-11-25** (Q6 satuan: pecahan). Kolom `rate` = pecahan; `TaxRate::percentToFraction()` dipakai form web & bulk; `rate_percent` untuk tampilan/form; tebakan `> 1` di `TaxCalculationService::rateFor` dihapus; input persen dibatasi 0–100 dengan maks 4 desimal. Migrasi `2026_11_25_000001`: nilai > 1 dibagi 100 (dicatat di log), nilai 0.2–1 tidak diubah tetapi dicatat sebagai peringatan untuk dicek manual. Test lama yang menguji tebakan (`rateFor normalizes percent-style…`) diganti. ❓ Tarif PPN 12%/DPP nilai lain tetap perlu diverifikasi konsultan pajak. 

### FIN-003 🟠 Toleransi 0,005 + float: lolos tetapi tidak seimbang di DB
- **Lokasi:** `JournalService.php:234-235` (`(float)`), `:277-282` (`abs($debit - $credit) > 0.005`); validasi input hanya `numeric|min:0` (`JournalController.php:139-140`).
- **Awam:** form mengizinkan angka dengan 3 desimal atau lebih. Pemeriksaan "seimbang" dilakukan sebelum PostgreSQL membulatkan ke 2 desimal.
- **Angka (DIHITUNG):** Debit 0,006 + Debit 0,006, Kredit 0,012 → lolos "seimbang" (0,012 = 0,012). PostgreSQL menyimpan 0,01 + 0,01 = **0,02** di debit vs **0,01** di kredit → Neraca Saldo selisih 0,01. Di SQLite (test) angka tersimpan apa adanya sehingga **test tidak akan melihatnya**.
- **Rekomendasi:** validasi `decimal:0,2` pada semua baris; bandingkan dengan BCMath secara eksak (tanpa toleransi); bulatkan sebelum menjumlah. Efort: **S**.
- **Status: ✅ Fixed 2026-11-25.** `JournalService::normalizeLines` memproses nominal sebagai string desimal; lebih dari 2 angka di belakang koma **ditolak** (pesan jelas, tidak dibulatkan diam-diam); noise float internal (0.1+0.2) dinormalkan; `validateBalanced` memakai `bccomp` eksak (toleransi 0,005 dihapus); total jurnal dijumlah dengan `bcadd`. Test: `AuditFindingsTest` FIN-003. Catatan: pemakaian `(float)` di service lain tetap dicatat di FIN-007.

### FIN-004 🟠 Penyusutan ditautkan lewat teks deskripsi
- **Lokasi:** `Asset.php:110` dan `:123`, `DepreciationService.php:80` (`description LIKE '%[KODE]%'`).
- **Awam:** sistem tahu "jurnal ini penyusutan aset X" hanya dari tulisan `[KODE]` di keterangan. Jurnal approved boleh diedit (termasuk keterangan). Jika keterangan diubah, tautan putus: akumulasi penyusutan aset di register turun, dan sistem bisa membuat penyusutan ganda. Karakter `_` dan `%` di kode aset juga berlaku sebagai karakter pengganti pencarian.
- **Angka:** aset akumulasi 3.000.000 (3 jurnal). Admin merapikan keterangan satu jurnal → register mengira 2.000.000 → menyusutkan lagi bulan yang sama; jumlah jurnal bertambah, buku besar menjadi lebih besar dari nilai yang dapat disusutkan.
- **Rekomendasi:** simpan `asset_id` di `journals` (atau tabel `asset_depreciations`) dan lakukan backfill dari teks; migrasi tabel keuangan → butuh persetujuan (aturan emas #10). Efort: **M**.

### FIN-005 🟠 Edit saldo awal akun menulis ulang jurnal approved
- **Lokasi:** `OpeningBalanceService.php:22-117` (hapus semua baris lalu buat ulang, `:109`); dipanggil dari `AccountController.php:90, 247, 300, 328, 408, 489`.
- **Awam:** "Saldo awal" yang diketik di master akun menjadi satu jurnal approved bertanggal bulan pertama. Setiap kali **salah satu** akun diedit, jurnal itu dihapus-isi-ulang. Tidak ada pengecekan bahwa periodenya sudah `closed/archived`, tidak ada log "sebelum/sesudah" di jurnal itu, dan tidak ada persetujuan.
- **Angka:** Kas saldo awal 5.000.000 tercatat, periode Januari sudah ditutup dan dilaporkan. Admin mengubah Kas jadi 6.000.000 (atau menyentuh akun lain) → Neraca Januari yang sudah resmi berubah diam-diam; selisih diserap Laba Ditahan.
- **Rekomendasi:** kunci edit saldo awal setelah ada periode `closed/archived` atau sesudah jurnal transaksi pertama; catat log sebelum/sesudah; tampilkan peringatan. Efort: **S–M**. (❓Q2)
- **Status: ✅ Fixed 2026-11-25** (Q2: tolak setelah ada periode ditutup). `OpeningBalanceService::sync` membandingkan isi jurnal lama vs baru: tidak berubah → tidak disentuh; berubah → ditolak bila ada periode `closed`/`archived` (atau periode jurnal saldo awal tidak terbuka), selain itu diizinkan dan dicatat sebelum/sesudah di log jurnal. Semua pemanggil di `AccountController` dibungkus `DB::transaction` agar penolakan ikut membatalkan perubahan saldo awal akun. Test: `AuditFindingsTest` FIN-005.

### FIN-006 🟠 Penomoran jurnal
- **Lokasi:** `JournalService.php:16-30` (`like 'J-YYYY-%' orderByDesc('journal_no') lockForUpdate first`).
- **Bukti & dampak:**
  1. **Urut teks:** `J-2026-9999` dianggap lebih besar dari `J-2026-10000`. Setelah 9.999 jurnal dalam setahun satu perusahaan, nomor berikutnya selalu dihitung ulang sebagai 10000 → bentrok dengan kunci unik → **tidak ada jurnal baru yang bisa disimpan**. Relevan untuk skala enterprise (juga jurnal otomatis: penyusutan, pembalik, penutup).
  2. **Kunci baris terakhir:** dua pengguna menyimpan bersamaan; yang kedua menunggu lalu memakai nomor yang sama → pelanggaran unik → error 500 (tidak ada duplikat tersimpan, karena ada unique `(tenant_id, journal_no)`). Jurnal pertama tiap tahun tidak punya baris untuk dikunci.
- **Rekomendasi:** tabel urutan per tenant per tahun (`increment` dengan kunci), atau kolom angka `seq` terpisah; format `%04d` tetap menampung >4 digit. Efort: **M**.
- **Status: ✅ Fixed 2026-11-25.** `nextJournalNumber` menghitung urutan **numerik** (panjang lalu teks untuk nomor polos; nomor bersuffix seperti `-OB` tetap dihitung), dan di PostgreSQL memakai `pg_advisory_xact_lock` per (perusahaan, tahun) sehingga pembuat nomor bersamaan antre, termasuk jurnal pertama tiap tahun. Tanpa migrasi (tidak ada tabel urutan baru). Sintaks kunci dicek langsung di PostgreSQL dev; perilaku dua proses bersamaan belum diuji otomatis (SQLite satu penulis). Test: `AuditFindingsTest` FIN-006 (dua test).

### FIN-007 🟡 Hitungan uang memakai float
- **Lokasi:** `JournalService.php:179-180, 234-235, 277-282`; `LedgerService.php` (`(float)` saldo berjalan), `LedgerController.php:88-129, 168`; `ReportController.php:137-176, 245-247`; `ClosingService.php:88-110`; `Account.php:114-130`; `Asset.php:58-98`; `AssetDisposalService.php:49-52`; `TaxCalculationService.php` (`float`, `round`). BCMath hanya di `OpeningBalanceService`, migrasi, `Journal::isBalanced`.
- **Angka (DIHITUNG):** menjumlah 0,1 sebanyak 1.000.000 kali: float = **100000,00000133**, BCMath = 100000,00. Nilai 1.234.567.890.123.456,78 sebagai float = ...,75 (hilang 0,03). Untuk UMKM selisihnya kecil karena kolom DB membulatkan; untuk skala enterprise (ratusan juta baris, triliunan) jadi risiko nyata.
- **Rekomendasi:** helper uang berbasis BCMath/string untuk jumlah dan perbandingan; agregasi tetap di DB; ganti `(float)` bertahap per service dengan golden test. Efort: **L** (bertahap).

### FIN-008 🟡 Pelepasan aset menandai aset "dilepas" meski jurnal masih draft
- **Lokasi:** `AssetDisposalService.php:77-91` (jurnal dibuat `draft`, aset langsung `is_active=false`, `disposed_at`, `disposal_journal_id`).
- **Awam:** jika jurnal pelepasan ditolak atau draft-nya dihapus, aset tetap tampak terlepas dan tidak disusutkan lagi, padahal buku belum mencatat pelepasannya.
- **Rekomendasi:** tandai aset terlepas hanya ketika jurnalnya `approved`, atau cabut tandanya saat jurnal ditolak/dihapus. Efort: **M**.

### FIN-009 🟡 Batas paket jurnal memblokir proses sistem
- **Lokasi:** `JournalService.php:40` (`canCreateJournal` di `create`), `PlanLimitService.php:40-61` (menghitung semua jurnal `created_at` bulan ini: draft, rejected, reversal, penutup, penyusutan).
- **Dampak:** kuota 50 jurnal/bulan (paket Trial) yang habis membuat **tutup buku, penyusutan bulanan, dan reversal gagal** di akhir bulan, padahal itu justru yang paling dibutuhkan. Juga tidak atomik (hitung lalu simpan), sehingga bisa terlewat sedikit.
- **Rekomendasi:** batasi hanya jurnal buatan pengguna bertipe `transaction/adjustment`; jangan blokir jurnal sistem. Efort: **S**.

### FIN-010 🟡 "Tutup periode" biasa melewati gerbang integritas
- **Lokasi:** `PeriodController.php:132-156` (`close`) vs `ClosingService::closePeriod` + `integrityProblems` (`ClosingService.php:149`).
- **Dampak:** periode bisa dikunci tanpa pengecekan Neraca Saldo seimbang, total jurnal = baris, tanggal, akun nonaktif bersaldo, dan tanpa jurnal penutup. Laporan "resmi" berdasarkan periode itu bisa tidak konsisten.
- **Rekomendasi:** jalankan `integrityProblems` juga di `close`, atau satukan keduanya. Efort: **S**.

### FIN-011 🟡 Buka-ulang periode
- **Lokasi:** `PeriodController.php:50-73` (`reopen`); `ClosingService::closePeriod` menolak bila sudah ada jurnal penutup approved.
- **Dampak:** (a) pesan kode bilang "hanya super admin", sebenarnya semua admin; (b) membuka Januari saat Februari sudah ditutup tidak dicegah; (c) periode yang dibuka lagi **tidak bisa ditutup ulang dengan jurnal penutup baru** karena jurnal penutup lama masih approved (hanya `close` biasa, yang tanpa gerbang, FIN-010).
- **Rekomendasi:** tentukan aturan: urutan penutupan, dan apa yang terjadi pada jurnal penutup lama (pembalik otomatis). Efort: **M**. (❓Q3)

### FIN-012 🟡 Tidak ada perlindungan klik ganda
- **Lokasi:** `JournalController::store` (`:129`), API `store`, `bulkStore` akun dll. Tidak ada token idempotensi / penguncian.
- **Dampak:** dua klik cepat atau retry jaringan membuat dua jurnal draft identik (terlihat, tetapi bisa ikut disetujui). Approve aman karena memeriksa status, tetapi tidak dalam transaksi (FIN-021).
- **Rekomendasi:** token form sekali pakai (`Idempotency-Key` untuk API), nonaktifkan tombol setelah submit. Efort: **S**.

### FIN-013 🟡 Nilai cadangan tarif & akun pajak di-hardcode
- **Lokasi:** `TaxCalculationService.php:78-79` (`?? 0.0175`, `?? 0.005`), konstanta akun `:17-20` (`1-10500`, `2-20500`, `2-20400`, `9-90000`).
- **Dampak:** bila tarif BHP/USO belum dibuat, sistem diam-diam memakai angka lama (aturan emas #7). Tenant dengan COA berbeda mendapat pesan "akun belum tersedia" (aman, tetapi tidak fleksibel; menghambat tenant non-ISP).
- **Rekomendasi:** hapus nilai cadangan (lempar kesalahan); pemetaan akun pajak per tenant (kolom di akun atau tabel pengaturan). **Perlu verifikasi konsultan pajak** untuk PPN 12% / DPP nilai lain (belum didukung). Efort: **M**.

### FIN-014 🟡 Super admin tanpa tenant: konteks kosong tidak di-scope (TERBUKTI di Fase 3: halaman menjawab 200)
- **Lokasi:** `TenantScope.php` (tanpa konteks = tanpa filter), `SetTenantContext.php`, `routes/web.php` grup `['auth']` untuk `/reports`, `/ledger`, `/journals`; hanya `DashboardController.php:19` yang mengalihkan super admin ke platform.
- **Dugaan:** super admin yang membuka URL laporan langsung tanpa memilih perusahaan melihat data semua tenant tercampur. Menu disembunyikan, tetapi URL tidak diblokir (belum dibuktikan; Fase 3).
- **Rekomendasi:** middleware yang menolak halaman tenant bila konteks `null`. Efort: **S**.

### FIN-015 🟡 Akun Laba Rugi bersaldo kumulatif lintas tahun di Buku Besar/Neraca Saldo ❓
- **Lokasi:** `LedgerService.php` (saldo awal = semua `transaction_date < awal bulan`), `LedgerController::trialBalance` (kumulatif sejak awal).
- **Dampak:** bila Desember tahun lalu belum ditutup, saldo awal Januari akun pendapatan/beban = sisa tahun lalu (Laba Rugi YTD sendiri mulai 1 Januari, jadi angka Buku Besar ≠ Laba Rugi). Bila Desember sudah ditutup, tidak masalah. Perlu dipastikan prosedur akhir tahun (❓Q4).
- **Rekomendasi:** dokumentasikan wajib tutup buku sebelum tahun berikutnya, atau tampilkan peringatan. Efort: **S**.
- **Status: ✅ Fixed 2026-12-04.** Q4 dijawab tanpa memblokir Januari: Buku Besar (halaman, per akun termasuk mode semua transaksi, laporan template, export), Neraca Saldo (halaman + Excel), dan Kertas Kerja memulai akun Laba Rugi dari nol per 1 Januari. Sisa laba/rugi tahun lalu yang belum ditutup dipindah ke Laba Ditahan hanya untuk tampilan (tanpa jurnal), sama dengan Neraca, sehingga Neraca Saldo tetap seimbang; tanpa akun Laba Ditahan muncul baris virtual. Peringatan "Tahun X belum ditutup buku" tampil sampai Tutup Buku Tahunan dijalankan. Kode: `App\Services\Reports\PriorYearCarryForward`, `TrialBalanceReport` (menggantikan hitungan ganda controller + export). Test: `AuditFindingsTest` FIN-015 (2 test). Batas: rentang Buku Besar template yang melintasi tahun tidak di-reset di tengah rentang.

### Temuan 🔵 Low (ringkas)
- **FIN-016** `JournalController.php:368-369` (juga bulk `:515-516`, API): jurnal ditolak mengisi `approved_by/approved_at`; laporan "disetujui oleh" bisa menampilkan penolak. Pisahkan `rejected_by/rejected_at`. **S**.
- **FIN-017** Status `reversed` ada di enum dan dashboard (`DashboardController.php:89`) tetapi **tidak pernah di-set** (`grep 'reversed'` hanya di dashboard). Jurnal asli tetap `approved`; efeknya dibatalkan oleh jurnal pembalik. Samakan dokumen dan UI. **S**. (Dokumen `ARCHITECTURE`/`FINANCE_RULES` sudah dikoreksi.)
- **FIN-018** `Api/JournalApiController.php:41-43` `explode('-', $request->period)` tanpa validasi (nilai tak valid → 500); `JournalController.php:109-110` memakai `exists:accounts,id` yang tidak ter-scope tenant (menjadi "oracle" keberadaan id; data tidak bocor karena `Account::find` ter-scope). **S**.
- **FIN-019** `CashFlowService.php:85-103`: penerimaan/pembayaran dihitung **neto per akun lawan** (satu akun yang punya masuk dan keluar dalam sebulan hanya tampil selisihnya). Total tetap benar. **S**.
- **FIN-020** `EquityChangeService.php:20` mengenali prive dari nama (`/prive|penarikan|pengambilan/i`). Akun dengan nama lain terbaca "modal lainnya". Tambahkan penanda akun. **S**.
- **FIN-021** `JournalController::destroy:295-312` (hapus baris lalu jurnal tanpa transaksi) dan `approve:314-348` (tanpa transaksi, tanpa cek status periode, tanpa kunci). **S**.
- **FIN-022** `Api/ReportApiController.php:100-171` menghitung ulang Neraca sendiri dengan `(float)`, terpisah dari `ReportController` → risiko hasil berbeda saat salah satu diubah. Pakai satu service. **M**.
- **FIN-023** (DIHITUNG) 10.000.000 ÷ 3 bulan = 3.333.333,33 × 3 = 9.999.999,99 → sisa 0,01; `DepreciationService.php` hanya menolak bila sisa ≤ 0, jadi bulan ke-4 muncul jurnal penyusutan Rp 0,01. Bulan terakhir harus menyerap sisa. **S**. **✅ Fixed 2026-11-25:** `DepreciationService` memakai seluruh sisa pada bulan terakhir umur ekonomis (3.333.333,33 + 3.333.333,33 + 3.333.333,34); bulan ke-4 ditolak karena sudah penuh.

---

## 4. Hasil per bagian checklist

| Bagian | Hasil | Catatan |
|---|---|---|
| A. Uang & pembulatan | ⚠️ | Kolom DECIMAL ✅; hitungan PHP float (FIN-007); toleransi 0,005 (FIN-003); backend menghitung ulang ✅ |
| B. Double-entry & COA | ⚠️ | D=K, satu sisi, tak negatif ✅; saldo normal ✅; akun header (parent) bisa diposting ⏳ belum diverifikasi; mapping transaksi→jurnal hanya pajak & penyusutan (di bawah) |
| C. Integritas & audit | ⚠️ | Log lengkap ✅; approved boleh diedit (keputusan pemilik, dicatat); nomor & klik ganda (FIN-006/012); soft delete tidak dipakai ✅ |
| D. Periode & tanggal | ⚠️ | Tanggal terpisah dari `created_at` ✅; Asia/Jakarta ✅; tutup buku ada, tetapi FIN-010/011; tahun fiskal tetap kalender ⬜; saldo awal FIN-005 |
| E. AR/AP | ⬜ | Tidak diimplementasikan (aging, sub-ledger, alokasi pembayaran) |
| F. Pajak | ⚠️ | Tarif per tanggal & per tenant ✅; FIN-002/013; PPh ⬜; DPP nilai lain ⬜ (**verifikasi konsultan**) |
| G. Kas/bank | ⚠️ | Transfer antar kas tidak dihitung pendapatan/beban ✅; rekonsiliasi bank ⬜ |
| H. Multi-currency | ⬜ | Tidak ada |
| I. Laporan | ⚠️ | Laba Rugi neto ✅ (kecuali FIN-001); Neraca memecah laba ✅; Arus Kas ✅ (FIN-019); invariant belum diuji (Fase 3) |
| J. Modul lain | ⚠️ | Aset: garis lurus **dan saldo menurun ganda** ada (`Asset::METHODS`); FIN-004/008/023; inventory, budget, payroll, recurring ⬜ |
| K. Keamanan SaaS | ⚠️ | Binding ter-scope, RLS opsional ✅; FIN-014; maker-checker: self-approval diterima (CTL-01); mass assignment aman karena memakai `validated()` ✅ |

### Tabel mapping transaksi otomatis → jurnal
| Transaksi | Debit | Kredit | Penilaian |
|---|---|---|---|
| Nota belanja inklusif PPN | Akun utama (DPP), PPN Masukan 1-10500 | Akun bayar (total) | ✅ seimbang bila DPP+PPN=total (sudah dijamin `splitInclusive`) · ❓ pajak |
| Nota jual inklusif PPN | Akun bayar (total) | Akun utama (DPP), PPN Keluaran 2-20500 | ✅ · ❓ pajak |
| BHP/USO | Beban BHP USO 9-90000 | Hutang BHP 2-20400 | ✅ jurnal; FIN-013 pada tarif · ❓ pajak |
| Penyusutan bulanan | Beban penyusutan | Akumulasi penyusutan | ✅ (FIN-004, FIN-023) |
| Pelepasan aset | Kas, Akumulasi, (Rugi) | Akun aset, (Laba) | ✅ seimbang; FIN-008 |
| Tutup buku | Pendapatan (saldo kredit) / Beban (saldo debit) | Beban / Pendapatan, Laba Ditahan | ✅; FIN-010/011 |
| Saldo awal | Akun D | Akun K + Laba Ditahan (penyeimbang) | ✅ seimbang; FIN-005 |
| Reversal | kebalikan jurnal asli | | ✅ |

---

## 5. Fitur finance penting yang belum ada
Piutang & hutang (invoice/bill, pembayaran, aging) · rekonsiliasi bank · multi-currency · budget & variance · tahun fiskal terkonfigurasi · maker-checker yang bisa diaktifkan per perusahaan · PPh pemotongan & PPN dengan DPP nilai lain · dimensi/segmen laporan (proyek, cabang) · penyusutan fiskal · tenant onboarding COA UMKM bawaan · restore backup.

## 6. ❓ Pertanyaan yang perlu dijawab
- **Q1.** Apakah tipe jurnal `opening` dan `closing` boleh dipilih admin di form/API? (FIN-001: saran saya tidak.)
- **Q2.** Setelah ada periode yang ditutup, apakah saldo awal boleh diubah? Jika boleh, lewat jurnal koreksi, bukan menulis ulang? (FIN-005)
- **Q3.** Aturan membuka ulang periode: harus urut dari yang terbaru? Jurnal penutup lama dibalik otomatis? (FIN-011)
- **Q4.** Apakah tutup buku Desember wajib dilakukan sebelum Januari dipakai? (FIN-015)
- **Q5.** Apakah kuota jurnal per paket dimaksudkan menghitung draft/ditolak/otomatis? (FIN-009)
- **Q6.** Tarif pajak: simpan sebagai persen atau pecahan? Siapa yang memverifikasi PPN 12%/DPP nilai lain dan USO/BHP? (FIN-002/013; **konsultan pajak**)
- **Q7.** Pelepasan aset: apakah penyusutan bulan berjalan sebelum pelepasan harus dibuat otomatis? (belum ada)
- **Q8.** Apakah hapus akun induk (parent) yang punya anak / posting ke akun header harus dilarang? (⏳ belum diverifikasi)

## 7. Urutan perbaikan yang direkomendasikan
1. **FIN-001** (S) – tutup celah tipe jurnal.
2. **FIN-003** (S) – validasi 2 desimal + BCMath pada pemeriksaan balance.
3. **FIN-002** (S–M) – satu satuan tarif (butuh rencana migrasi data pajak).
4. **FIN-005** (S–M) – kunci/ log saldo awal.
5. **FIN-006** (M) – penomoran berurutan aman.
6. **FIN-004 → FIN-008 → FIN-023** (M) – satu paket perbaikan modul aset (butuh migrasi `asset_id`).
7. **FIN-009, FIN-010, FIN-011, FIN-012, FIN-013, FIN-014** – kelompok Medium cepat (S) lalu FIN-011 setelah aturan diputuskan.
8. **FIN-007** (L) – ganti float bertahap, dipandu golden test Fase 3.
9. Low, sambil lewat.

Fase 3 menulis test untuk **semua** temuan di atas supaya perbaikan Fase 4 terukur. Perbaikan tidak dimulai sebelum Anda memilih temuannya.
