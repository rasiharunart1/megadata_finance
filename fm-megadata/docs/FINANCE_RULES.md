# Aturan & Rumus Finance (sumber kebenaran)

> Dokumen ini = **aturan resmi project**. AI dan developer wajib mengikutinya.
> Versi 2026-11-24 (Fase 1). Setiap aturan diberi status:
> - ✅ **Ditegakkan di kode** (dibaca langsung dari kode; bukti ada, tapi belum diuji ulang di Fase 3)
> - 🎯 **Standar target** (aturan untuk kode baru; kode lama mungkin belum sesuai)
> - ⏳ **Diverifikasi di Fase 2** (belum dipastikan)
>
> Aturan pajak/akuntansi bisa berubah: **perlu diverifikasi dengan konsultan pajak/akuntan**. Semua angka di bawah hanya contoh.

## 1. Representasi uang
| Aturan | Status |
|---|---|
| Kolom DB nominal = `DECIMAL(18,2)` (aset `15,2`). Tidak boleh FLOAT/DOUBLE. | ✅ |
| Mata uang tunggal: Rupiah, 2 desimal. Tidak ada kurs. | ✅ |
| Kode baru menghitung uang dengan **BCMath/string desimal**, bukan `float`. | ✅ (FIN-007, 2026-12-04: semua perhitungan uang lewat `App\Support\Money`; float hanya bentuk keluaran) |
| Kode lama memakai `(float)`/`round()` di `JournalService`, `LedgerController`, `ReportController`, `Account::bookBalance`, `Asset`, `TaxCalculationService`. Dampak pembulatan diukur di Fase 2. | ⏳ |
| Backend selalu menghitung ulang; angka dari JS tidak dipercaya. | ✅ (`POST /journals/calculate`) ⏳ |

## 2. Jurnal & double-entry
**Rumus:** total debit = total kredit.

| Aturan | Status |
|---|---|
| Minimal 2 baris per jurnal. | ✅ `JournalService::normalizeLines` |
| Satu baris hanya debit **atau** kredit; nominal tidak negatif; tidak boleh nol-nol. | ✅ service + CHECK PG |
| Akun harus aktif. | ✅ |
| Balance diperiksa dengan toleransi `0.005` (float). Target: bandingkan eksak dengan BCMath. | ✅ ada · 🎯 perbaikan · ⏳ |
| Jurnal baru selalu `draft`; hanya `approved` yang masuk laporan. | ✅ |
| Tanggal transaksi harus di bulan periode jurnal. | ✅ (ACC-03) |
| Periode harus `open` atau `adjustment` untuk input. | ✅ |
| Pembuatan dalam `DB::transaction()`. | ✅ |
| Nomor jurnal `J-YYYY-NNNN` per tahun & per tenant, memakai `lockForUpdate`. Race saat jurnal pertama tahun itu. | ✅ ada · ⏳ |
| Batas jurnal per bulan sesuai paket. | ✅ `PlanLimitService` |

**Contoh:** Terima pelanggan bayar tunai Rp 1.000.000 (jasa).
| Akun | Debit | Kredit |
|---|---|---|
| Kas (aset) | 1.000.000 | |
| Pendapatan Jasa | | 1.000.000 |

## 3. Saldo akun
- Normal Debit: Aset, Biaya Produksi, Biaya Operasional, Beban Lain. Normal Kredit: Hutang, Ekuitas, Pendapatan, Pendapatan Lain. Akun kontra membalik normal. ✅
- **Saldo (normal D) = debit − kredit. Saldo (normal K) = kredit − debit.** ✅ (Buku Besar, Neraca Saldo)
- Saldo tak wajar (mis. Kas negatif) ditandai `abnormal` bila selisih > Rp 1. ✅
- Akun yang masih bersaldo (atau punya saldo awal) **tidak boleh dinonaktifkan**. ✅ (ACC-02)
- Kode akun dikunci setelah dipakai di jurnal. ✅
- ⏳ Akun header (parent) tidak boleh diposting: belum dipastikan; cek di Fase 2-B.

## 4. Status & koreksi
| Aturan | Status |
|---|---|
| `draft → approved / rejected`. Reversal = jurnal baru yang membalik; jurnal asli **tetap `approved`** (status `reversed` tidak pernah di-set, FIN-017). | ✅ |
| Jurnal approved **boleh diedit** selama periode `open/adjustment`, kecuali sudah punya reversal aktif; log sebelum/sesudah lengkap. **Keputusan pemilik (CTL-02).** | ✅ |
| Jurnal approved tidak dihapus. Draft boleh dihapus. | ✅ |
| Reversal membalik debit↔kredit, bertipe `adjustment`, tanggal di dalam bulan periode asli, tidak bisa dibalik lagi. | ✅ |
| Self-approval (pembuat = penyetuju) **diterima** pemilik (CTL-01). Untuk enterprise: wajib maker-checker (lihat ROADMAP). | ✅ keputusan |
| Audit log siapa/kapan/sebelum/sesudah. | ✅ |

**Contoh reversal:** J-2026-0010 Dr Beban Listrik 500.000 / Cr Kas 500.000 salah akun. Reversal = Dr Kas 500.000 / Cr Beban Listrik 500.000; setelah di-approve, efek keduanya saling meniadakan. Lalu buat jurnal benar.

## 5. Periode & tutup buku
- Status: `open → adjustment → closed → archived`. ✅
- Tutup bulan: tolak bila masih ada draft/rejected; cek integritas (Neraca Saldo seimbang, total header = baris, tanggal dalam periode, tidak ada akun nonaktif bersaldo); lalu periode dikunci **tanpa** jurnal penutup (sejak 2026-11-28, keputusan Q2). ✅
- **Tutup Buku Tahun X**: jurnal penutup 31 Desember memindah saldo akun pendapatan & beban tahun itu ke Laba Ditahan, semua bulan tahun itu ditutup; bisa dibatalkan dengan alasan. ✅
- **Akun Laba Rugi mulai 1 Januari (FIN-015).** Di Buku Besar, Neraca Saldo, dan Kertas Kerja, saldo akun pendapatan & beban dihitung sejak 1 Januari tahun yang dilihat. Bila tahun lalu belum ditutup buku, sisanya ditampilkan di Laba Ditahan (tanpa jurnal) dan muncul peringatan; transaksi tahun baru tidak diblokir. Contoh: 2026 laba 600.000 belum ditutup → Januari 2027 Pendapatan Jasa mulai 0, Laba Ditahan tampil 600.000 (kredit). Setelah Tutup Buku Tahunan 2026 angkanya sama dan peringatan hilang. ✅
- Periode `archived` = buku historis; dikecualikan dari saldo berjalan. ✅
- Timezone `Asia/Jakarta`. ✅
- Tahun fiskal = tahun kalender (tidak dapat dikonfigurasi). ⬜
- ⏳ Saldo awal periode: perhitungan `opening_balance` + jurnal `opening` diverifikasi di Fase 2-D.

## 6. Laporan
| Laporan | Rumus | Status |
|---|---|---|
| Neraca Saldo | Σ debit saldo = Σ kredit saldo | ✅ ⏳ uji invariant |
| Laba Rugi | Pendapatan − HPP = Laba Kotor; − Biaya Operasional = Laba Operasional; ± Pendapatan/Beban Lain = Laba Bersih. Memakai **nilai neto** per akun (debit pada akun pendapatan mengurangi) dan **mengecualikan jurnal penutup**. | ✅ `IncomeStatementService` (ACC-01) |
| Neraca | Aset = Hutang + Ekuitas, di mana Ekuitas memuat Laba/Rugi tahun lalu (belum ditutup) + Laba/Rugi tahun berjalan. Per tanggal (kumulatif). | ✅ (ACC-04) ⏳ uji invariant |
| Arus Kas | kas awal + operasi + investasi + pendanaan = kas akhir = saldo akun `is_cash` | ⏳ |
| Buku Besar | saldo berjalan dari saldo awal yang benar | ⏳ |

Filter tanggal inklusif sampai akhir hari. ⏳

**Contoh Laba Rugi:** Pendapatan 10.000.000; HPP 4.000.000; Beban Operasional 3.000.000; Pendapatan Lain 200.000.
Laba Kotor 6.000.000 → Laba Operasional 3.000.000 → Laba Bersih 3.200.000.

## 7. Aset tetap & penyusutan
- **Garis lurus:** `(harga perolehan − nilai residu) ÷ umur manfaat (bulan)`, dibulatkan 2 desimal. ✅ (`Asset::straightLineMonthly`)
- Jurnal bulanan: Dr Beban Penyusutan / Cr Akumulasi Penyusutan, tipe `depreciation`, tanggal akhir bulan. ✅
- Tidak melebihi nilai yang dapat disusutkan: `jumlah = min(bulanan, sisa)`; draft ikut dihitung. ✅
- Satu jurnal penyusutan per aset per periode (anti-duplikat). ✅
- **Saldo menurun ganda** juga ada (`Asset::nextMonthlyDepreciation`): nilai buku × 2 ÷ umur, beralih ke garis lurus atas sisa bila lebih besar, tidak melebihi sisa. ✅ ⏳ diuji di Fase 3.
- Penyusutan fiskal (terpisah dari komersial): ⬜.
- ⚠️ Temuan: tautan jurnal↔aset lewat teks `[KODE]` di keterangan (FIN-004); bulan ke-(umur+1) bisa muncul jurnal Rp 0,01 (FIN-023).

**Contoh:** Laptop Rp 12.000.000, residu Rp 1.200.000, umur 36 bulan → (12.000.000 − 1.200.000) ÷ 36 = **300.000/bulan**.

## 8. Pajak (⚠️ verifikasi dengan konsultan pajak)
- Tarif dibaca dari tabel `tax_rates`, dipilih yang `effective_from <= tanggal transaksi` terbaru & aktif. ✅
- ⚠️ **Satuan tarif tidak konsisten (FIN-002):** seeder menyimpan pecahan (0.11), form menyimpan persen (11), pembaca menebak (`> 1` dibagi 100). Tarif ≤ 1% yang diketik lewat UI terbaca ≥ 50%. **Jangan mengetik tarif ≤ 1 lewat layar Pajak sebelum diperbaiki.**
- **Harga sudah termasuk PPN:** `DPP = round(total ÷ (1 + tarif), 2)`; `PPN = total − DPP`. ✅
- **Harga belum termasuk PPN:** `PPN = round(DPP × tarif, 2)`; `total = DPP + PPN`. ✅
- Akun PPN Masukan `1-10500`, PPN Keluaran `2-20500`, BHP `2-20400`/`9-90000` **di-hardcode** sebagai konstanta; harus ada di COA tenant. ⏳ (Fase 2-F)
- BHP/USO (khusus ISP) punya nilai cadangan di kode bila tarif tidak ada (1,75% dan 0,5%). 🎯 sebaiknya tidak ada nilai cadangan.
- PPh pemotongan (PPh 21/23/4(2)): ⬜ tidak ada fitur khusus.

**Contoh (tarif contoh 11%):** harga termasuk PPN Rp 111.000 → DPP 100.000, PPN 11.000. Harga belum PPN Rp 100.000 → PPN 11.000, total 111.000.

## 9. Isolasi tenant & keamanan
Lihat `docs/ARCHITECTURE.md` §3. Aturan: setiap query domain ter-scope tenant; RLS PostgreSQL sebagai pengaman kedua; mass assignment via `#[Fillable]` (kolom `status/total/tenant_id` tidak boleh masuk dari input pengguna tanpa kontrol). ⏳ audit penuh di Fase 2-K.

## 10. Cara mengubah dokumen ini
Ubah rumus → ubah kode → perbarui/ tambah test → perbarui bagian ini + `docs/CHANGELOG.md`. Status ⏳ diubah menjadi ✅ hanya setelah ada test yang membuktikannya.

## Tipe jurnal (FIN-001, diperbaiki 2026-11-25)
- Input manual (form/API) hanya boleh `transaction`, `adjustment`, `depreciation` (`Journal::MANUAL_TYPES`).
- `opening` hanya dibuat `OpeningBalanceService`; `closing` hanya dibuat `ClosingService`. Tipe jurnal sistem tidak bisa diubah, dan jurnal biasa tidak bisa diubah menjadi tipe sistem.
- Alasan: Laba Rugi sengaja mengabaikan `closing` (penutup hanya memindahkan laba), sehingga salah tipe membuat Laba Rugi dan Neraca tidak cocok.

## Nominal jurnal (FIN-003, diperbaiki 2026-11-25)
- Maksimal **2 angka di belakang koma** (sesuai `DECIMAL(18,2)`); lebih dari itu ditolak, tidak dibulatkan diam-diam.
- Jurnal harus seimbang **persis** (`bccomp` 2 desimal). Contoh: debit 100,01 vs kredit 100,00 ditolak (sebelumnya lolos oleh toleransi 0,005).

## Satuan tarif pajak (FIN-002, diperbaiki 2026-11-25)
- Kolom `tax_rates.rate` selalu **pecahan**: 11% disimpan `0.110000`, 0,5% disimpan `0.005000`. Form dan bulk-paste memakai **persen** (maks 4 desimal) dan dikonversi lewat `TaxRate::percentToFraction()`; tampilan memakai `rate_percent`.
- Tidak ada lagi tebakan satuan. Contoh: USO 0,5% atas pendapatan 10.000.000 = 50.000 (dulu bisa terbaca 50% = 5.000.000).
- ⏳ Tarif yang benar (PPN 12%/DPP nilai lain, BHP, USO) perlu diverifikasi konsultan pajak.

## Saldo awal (FIN-005, diperbaiki 2026-11-25)
- Saldo awal akun diubah lewat form akun; sistem menyinkronkannya ke satu jurnal `opening` (selisih D/K diserap Laba Ditahan).
- Selama **tidak ada periode `closed`/`archived`**, perubahan diizinkan dan dicatat sebelum/sesudah di log jurnal saldo awal.
- Setelah ada periode ditutup, perubahan isi saldo awal **ditolak** (contoh: Kas 5.000.000 → 6.000.000 setelah Januari ditutup = ditolak). Koreksi lewat jurnal penyesuaian atau buka kembali periode. Mengganti nama akun (saldo tetap) tetap boleh.

## Penomoran jurnal (FIN-006, diperbaiki 2026-11-25; DIGANTI 2026-11-28, lihat bagian Fase 2 di bawah)
- Format `J-TAHUN-NNNN` per perusahaan per tahun; urutan dihitung **numerik** (J-2026-9999 → J-2026-10000 → J-2026-10001). Nomor bersuffix (`-OB`) ikut dihitung agar angka tidak dipakai ulang.
- Di PostgreSQL pembuatan nomor diserialkan dengan kunci advisory per (perusahaan, tahun); pemanggil harus berada di dalam `DB::transaction`.

## Penyusutan bulan terakhir (FIN-023, diperbaiki 2026-11-25)
- Pada bulan terakhir umur ekonomis, jurnal penyusutan memakai **seluruh sisa** yang boleh disusutkan. Contoh: 10.000.000, umur 3 bulan → 3.333.333,33 + 3.333.333,33 + 3.333.333,34 = 10.000.000. Bulan berikutnya ditolak (sudah penuh).

## Pelepasan aset dibatalkan (FIN-008, diperbaiki 2026-11-25)
- Aset ditandai "dilepas" begitu jurnal pelepasan dibuat (draft). Bila jurnal itu **ditolak** atau draft-nya **dihapus**, tanda dilepas dicabut otomatis: aset aktif lagi, tanggal/hasil/tautan pelepasan dikosongkan, dan dicatat di log.
- Batasan: aset yang sebelumnya sudah nonaktif akan menjadi aktif kembali. Jurnal pelepasan yang ditolak lalu "direvisi" tidak menandai aset lagi; lakukan pelepasan baru dari halaman aset.

## Tautan jurnal penyusutan ke aset (FIN-004, diperbaiki 2026-11-25)
- Jurnal penyusutan membawa `journals.asset_id`. Akumulasi penyusutan, jumlah bulan tersusut, dan cek duplikasi per aset per periode memakai `asset_id`; mengedit keterangan jurnal **tidak lagi** mengubah akumulasi, dan kode mirip (AST-1 vs AST-10) tidak tertukar.
- `asset_id` hanya diisi sistem saat jurnal penyusutan dibuat; tidak bisa diubah lewat edit jurnal. Jurnal pembalik (type adjustment) tidak membawa `asset_id` sehingga tidak mengurangi akumulasi aset.
- Migrasi mengisi jurnal lama bila `[KODE]` cocok tepat satu aset dalam perusahaan yang sama; sisanya dibiarkan kosong dan dicatat di log "FIN-004 jurnal penyusutan tidak ditautkan".

## Audit Medium (2026-12-03)
- **Kuota jurnal paket (FIN-009):** yang dihitung hanya jurnal pengguna bertipe `transaction`/`adjustment` yang dibuat bulan ini (termasuk invoice), tanpa jurnal pembalik. Saldo awal, penutup, dan penyusutan tidak dihitung dan tidak pernah diblokir. Contoh: paket 50 jurnal habis → input jurnal baru ditolak, tetapi penyusutan bulanan dan tutup buku tetap jalan.
- **Tutup periode (FIN-010):** semua jalur menutup periode wajib lolos pemeriksaan integritas (Neraca Saldo seimbang, total jurnal = baris, tanggal di dalam periode, akun nonaktif tidak bersaldo).
- **Tarif BHP/USO (FIN-013):** wajib terdaftar di Tarif Pajak pada tanggal transaksi; tidak ada nilai cadangan. ⚠️ Tarif perlu diverifikasi konsultan pajak.
- **Akun pajak (FIN-013):** kalkulator memakai akun yang ditandai Peran Pajak di Chart of Accounts (satu akun per peran per perusahaan): PPN Masukan (aset lancar), PPN Keluaran (hutang), Hutang BHP USO (hutang), Beban BHP USO (beban). Tanpa akun ber-peran, kalkulator menolak dengan pesan jelas.
- **Buka kembali periode (FIN-011, Q3):** berurutan dari periode terbaru. Contoh: Februari–April ditutup → buka April, lalu Maret, baru Februari. Bulan di tahun yang sudah Tutup Buku Tahunan hanya bisa dibuka lewat Batalkan Tutup Buku Tahun.
- **Klik ganda (FIN-012):** satu kiriman form Jurnal/Invoice (token sekali pakai) atau satu `Idempotency-Key` API menghasilkan paling banyak satu jurnal/invoice.
- **Setujui / tolak / hapus jurnal (FIN-016, FIN-021):** hanya jurnal draft di periode `open`/`adjustment`, di dalam transaksi dengan kunci baris. Approve juga mensyaratkan total header = jumlah baris. Penolakan tidak mengisi kolom persetujuan; penolak dan alasannya tercatat di log aktivitas.
- **Konteks perusahaan (FIN-014):** data keuangan hanya bisa dibuka dalam konteks satu perusahaan; Super Admin harus memilih perusahaan dulu.

## Penyelarasan template Excel, Fase 1 (2026-11-28)
Detail: `docs/GAP_ANALYSIS.md` dan `docs/CHANGELOG_FINANCE.md`.
- **Grup laporan = `accounts.category`**, ditebak dari kode bila perlu: 111–113 aset lancar, 12x aktiva tetap (aset tidak lancar), 2 hutang, 3 ekuitas, 4 pendapatan, 6 beban operasional, 8 biaya lain. Format lama `1-10100` tetap didukung.
- **Akun kontra** (saldo normal berlawanan dengan kategorinya) mengurangi total kelompoknya: Retur Pendapatan dan Potongan Pendapatan (normal D di kelompok pendapatan), Prive (normal D di kelompok ekuitas). Contoh: Modal Awal 1.000.000 dan Prive 200.000 → ekuitas 800.000.
- **Laba Periode Berjalan** (`is_current_earnings`, 300005): dihitung sistem dari pendapatan dan beban, tidak diinput manual (blokir jurnal di Fase 2). Satu akun per perusahaan.
- **Kode Arus Kas** (`cash_flow_codes`): kelompok ditentukan kolom `activity` (operasi/investasi/pendanaan/internal), bukan awalan kode. `internal` = mutasi antar Kas/Bank, tidak masuk tiga kelompok laporan.
- **Saldo awal**: total sisi Debit harus sama dengan total sisi Kredit; saldo negatif pindah sisi. Selisih diserap Laba Ditahan supaya Neraca tetap seimbang (keputusan pemilik Q4), tetapi halaman Saldo Awal menampilkan CEK ULANG beserta nilainya. Contoh: Kas 1.000.000 tanpa Modal → selisih 1.000.000 dicatat sebagai saldo awal Laba Ditahan (kredit).
- **Format tampilan**: Rupiah "Rp 1.234.567", negatif dalam kurung "(Rp 110.000)", sen hanya bila ada; tanggal "22 Agustus 2026" (`App\Support\Money`, `App\Support\IndoDate`).

## Penyelarasan template Excel, Fase 2 (2026-11-28)
- **Kode Arus Kas wajib** pada setiap baris akun Kas/Bank (`is_cash`) dan **dilarang** pada baris akun lain. Pengecualian: jurnal saldo awal (`opening`) dan penutup (`closing`). Contoh: setor modal → D Kas 2.000.000 (FIN-001) / K Tambahan Modal 2.000.000 (tanpa kode).
- **Akun Laba Periode Berjalan** tidak boleh muncul di jurnal mana pun (dihitung dari pendapatan & beban).
- **Jenis voucher**: JU, BKM, BKK, AJP (form Jurnal), INV (Invoice). AJP ⇔ tipe `adjustment`. BKM/BKK: baris kas dibentuk sistem sebesar total rincian, jadi selalu seimbang.
- **Nomor**: `PREFIX-YYYY-MM-NNN`, penghitung per (perusahaan, awalan, tahun) — contoh BKM-2026-08-014 lalu BKM-2026-09-015. Minimal 3 digit, melebar setelah 999. Tidak ada nomor dipakai ulang (penghitung baru mulai dari angka terbesar yang sudah ada). Dibuat di dalam `DB::transaction` dengan baris penghitung terkunci.

## Penyelarasan template Excel, Fase 3 (2026-11-28)
- **Invoice → jurnal INV**: D Piutang = total; K akun per item. Contoh INV-2026-08-009: D Piutang Usaha 2.650.000 / K Pendapatan Jasa 900.000 / K Deposit Pelanggan 1.750.000 (deposit adalah kewajiban, bukan pendapatan).
- Total item = qty × harga satuan, dibulatkan 2 desimal setengah ke atas (1,5 × 10.000,25 = 15.000,38).
- Dokumen dan jurnalnya selalu berubah bersama; batal = hapus jurnal draft atau reversal jurnal approved. Tidak ada jurnal yatim.
- **Terbilang**: bilangan bulat Rupiah dalam kata, huruf kapital tiap kata, diakhiri "Rupiah"; 1.000 = "Seribu", 1.000.000 = "Satu Juta".

## Penyelarasan template Excel, Fase 4: Laporan (2026-11-28)
Sumber angka: `app/Services/Reports/*` (web, PDF, Excel sama). Filter selalu tahun + bulan; Tahunan = 1 Jan–31 Des.
- **Laba Rugi**: nilai akun mengikuti sisi grup (pendapatan K−D, beban D−K); akun kontra mengurangi. Laba Operasional = Pendapatan − HPP − Beban Operasional; Laba/Rugi Bersih = Laba Operasional + Pendapatan Lain − Biaya Lain. Tanpa saldo awal, tanpa jurnal penutup. Contoh skenario Agustus 2026: 900.000 − 1.010.000 = −110.000.
- **Neraca**: saldo akun = saldo awal + mutasi s.d. akhir bulan. Laba Periode Berjalan = laba 1 Jan s.d. tanggal posisi (= Laba Rugi Tahunan/YTD). Laba Ditahan = saldo akun + laba tahun lalu yang belum ditutup. Total Aktiva harus = Total Hutang + Ekuitas (BALANCE).
- **Perubahan Modal**: Modal Akhir = Total Ekuitas Neraca.
- **Arus Kas**: tiap kode = Σ debit − Σ kredit baris ber-kode dalam periode; Saldo Akhir = Saldo Awal + kenaikan; wajib = saldo Kas/Bank di Neraca (selisih = baris kas tanpa kode). Contoh Agustus 2026: 1.000.000 + 4.640.000 = 5.640.000.
- **Buku Besar**: saldo berjalan normal Debit = saldo + D − K; normal Kredit = saldo + K − D.
