# PRD — MEGADATA ISP Finance Management (FM Megadata)

| | |
|---|---|
| Versi | 2.1 |
| Tanggal | 27 Oktober 2026 (rebrand Megadata) |
| Status | Siap development — **SPEC di-approve 27 Okt (malam), menunggu go signal user** |
| Target | **2 minggu / 10 hari kerja** — selesai 10 November 2026 (akhir pekan = buffer) |
| Owner | Megadata (entitas ISP independen — sudah lepas dari PT Puskomedia Indonesia, 27 Okt 2026) |

Dokumen pendamping: [MVP-BRAINSTORMING.md](MVP-BRAINSTORMING.md) (bisnis lengkap), [../tasks/SPEC.md](../tasks/SPEC.md) (spesifikasi teknis), [../tasks/plan.md](../tasks/plan.md) (rencana 10 hari), [../tasks/todo.md](../tasks/todo.md) (23 task), [PROGRESS.md](PROGRESS.md) (memory project), [UI-PROMPT.md](UI-PROMPT.md) (prompt generate UI).

---

## 1. Ringkasan Eksekutif

Mengganti pengelolaan keuangan manual Excel (1 workbook, 8 sheet, ±1.900 baris jurnal) dengan aplikasi web Laravel. **Data historis sudah termigrasi penuh via seeder** (154 akun, 145 jurnal, NERACA tervalidasi eksak). Aplikasi dibangun 2 minggu (10 hari kerja) dengan scope **semua fitur keuangan tanpa cut**, termasuk export Excel + PDF semua laporan; **input transaksi 100% via form aplikasi** (karyawan tidak membuka Excel lagi — import file Excel tidak dibangun); payment gateway & tagihan pelanggan ditunda.

## 2. Masalah → Solusi

| Masalah Excel | Solusi Aplikasi |
|---|---|
| Rumus rawan salah (6 bug ditemukan: double-count, D/K salah, dll.) | Validasi D=K server-side; saldo dihitung sistem |
| Satu file, rawan konflik & hilang | Multi-user + role + audit log + backup DB |
| Laporan manual lambat | Neraca/LR otomatis real-time + export |
| Tidak ada kontrol siapa ubah apa | 3 role + workflow approve |
| Penyesuaian & tutup buku manual | Jurnal adjustment + wizard tutup buku |

## 3. Pengguna & Peran

| Fitur | Super Admin | Admin | Operator |
|---|---|---|---|
| Jurnal — input draft | ✅ | ✅ | ✅ |
| Jurnal — approve/reject/reversal | ✅ | ✅ | ❌ |
| Jurnal penyesuaian — input draft | ✅ | ✅ | ✅ |
| CoA — CRUD | ✅ | ✅ | lihat |
| Vendor & rate pajak — CRUD | ✅ | ✅ | lihat |
| Rate pajak — setting | ✅ | ✅ | ❌ |
| Buku besar — lihat | ✅ | ✅ | ✅ |
| Laporan — lihat | ✅ semua | ✅ semua | ✅ ringkas |
| Laporan — export & approve/ttd | ✅ | ✅ | ❌ |
| Periode — open/close | ✅ | usul saja | ❌ |
| User management | ✅ | ❌ | ❌ |
| Audit log — lihat | ✅ | ✅ (terbatas) | ❌ |

> Keputusan workflow final (validasi [WORKFLOW-ROLES.md](WORKFLOW-ROLES.md) §9, 27 Okt 2026): jurnal rejected dapat direvisi operator (rejected → draft, jejak di audit log); draft dapat diedit semua operator; self-approval diperbolehkan (tim keuangan 3 orang) dengan hierarki approval tetap; jurnal penyesuaian diinput operator & disetujui admin; tutup buku dieksekusi super admin (admin mengusulkan); wizard tutup buku menolak jika masih ada draft/rejected.
| Setting sistem | ✅ | ❌ | ❌ |

## 4. Fitur & Acceptance Criteria

### F1 — Autentikasi & User Management
Login/logout (session), ganti password sendiri, CRUD user (super admin). User aktif/nonaktif.
- AC: login 3 user seeder; operator 403 di /users; user nonaktif tidak bisa login.

### F2 — Dashboard
Kartu: total kas & bank, P&L bulan berjalan, piutang, hutang. Grafik pendapatan vs biaya 12 bulan (Chart.js). 5 jurnal terakhir menunggu approval.
- AC: render dengan data seeder; angka kas = SUM akun 1-10xxx.

### F3 — Chart of Accounts
Tree 154 akun (9 kategori, hierarki parent-child), CRUD, validasi prefix kode (1=aset … 9=BHP USO), nonaktifkan akun (tidak bisa dihapus jika berjurnal).
- AC: tree render; kode baru validasi prefix; akun berjurnal tidak bisa dihapus.

### F4 — Master Vendor & Rate Pajak
CRUD vendor (upstream/supplier/lainnya, akun payable) & rate pajak ber-effective-date (PPN 11%, BHP USO 0,0175, USO 0,005).
- AC: CRUD bekerja; rate aktif = effective_from ≤ hari ini terbaru.

### F5 — Periode Akuntansi
List periode, status open/adjustment/closed/archived. Jurnal hanya bisa dibuat di periode open/adjustment. Tutup buku dieksekusi super admin (admin mengusulkan).
- AC: jurnal baru di periode closed ditolak dengan pesan jelas; wizard tutup buku menolak selama masih ada jurnal draft/rejected.

### F6 — Jurnal Transaksi
Form multi-baris (tambah/hapus baris via JS), pilih akun searchable, deskripsi per baris, validasi D=K server-side, auto-numbering `J-YYYY-NNNN`, lampiran opsional, kalkulator PPN 11% (DPP ↔ total).
- AC: jurnal unbalanced ditolak; nomor urut per tahun; PPN terhitung benar.

### F7 — Workflow Approval & Reversal
Draft (operator) → approve/reject (admin+). Jurnal approved masuk saldo. Reversal: jurnal mirror D↔K otomatis, original berstatus reversed. Jurnal rejected dapat direvisi operator (rejected → draft) — jejak revisi tercatat di audit log. Draft dapat diedit semua operator. Self-approval diperbolehkan (tim 3 orang), hierarki approval tetap.
- AC: siklus penuh bekerja; reversal mengembalikan saldo; jurnal reversed tidak bisa di-reverse lagi; jurnal rejected bisa dibuka kembali jadi draft oleh operator.

### F8 — Template Transaksi
CRUD template (nama, baris akun, rasio % atau nominal tetap). Tombol "pakai template" mengisi form jurnal.
- AC: template berulang (mis. PPN, gaji, bayar upstream) mempercepat input.

### F9 — Buku Besar & Neraca Saldo
Buku besar per akun (filter periode): saldo awal, mutasi D/K, running balance, saldo akhir. Neraca saldo semua akun.
- AC: buku besar akun 1-10100 menampilkan mutasi seeder benar; neraca saldo total D=K.

### F10 — Laporan & Export
Laba rugi (struktur kategori 4–9 sesuai Excel), neraca (aktiva lancar/tetap/akumulasi, hutang, ekuitas), versi disesuaikan (pisah jurnal adjustment), **neraca komparatif YoY** (kolom: Saldo Berjalan, Saldo Tahun Lalu, Selisih, % Perubahan — menggantikan kolom manual "SELISIH 2024 / PERUBAHAN 2025" di Excel; sumber: saldo tutup buku tahun sebelumnya dari DB, bukan input manual), catatan laporan, blok tanda tangan. Export Excel (.xlsx) + PDF untuk **semua laporan** (LR, neraca, buku besar, neraca saldo, kertas kerja).
- AC: **LR & Neraca periode Okt 2025 = angka Excel ±1 sen** (Aset 6.987.132.220,40); semua laporan bisa di-export xlsx + PDF dan file terbuka.
- AC: neraca komparatif menampilkan kolom Selisih & % Perubahan; jika periode tahun lalu belum ditutup buku, kolom komparatif tampil kosong dengan hint "Tutup buku tahun sebelumnya untuk perbandingan".

### F11 — Jurnal Penyesuaian & Kertas Kerja
Form khusus type=adjustment (diinput operator, disetujui admin — sama seperti jurnal reguler); kertas kerja: daftar penyesuaian periode (saldo awal → penyesuaian → saldo akhir per akun).
- AC: laporan "disesuaikan" memasukkan jurnal adjustment; kertas kerja menampilkan kolom sesuai pola Excel.

### F12 — Tutup Buku
Wizard tutup periode (dieksekusi super admin; admin mengusulkan): buat jurnal penutup (P&L → ekuitas) otomatis, set status closed. Wizard menolak menutup periode selama masih ada jurnal draft/rejected — semua harus diproses dulu.
- AC: setelah tutup buku periode dummy, saldo P&L periode itu nol & masuk ekuitas; tutup buku dengan draft menggantung ditolak dengan pesan jelas.

### F13 — Penyusutan
Register aset **di-seed dari file Excel** (agregat per kategori: saldo akumulasi 1-10751…1-10760 ÷ rate bulanan ±602.083, tanggal perolehan estimasi — ditandai sebagai estimasi; bisa diganti data asli via CRUD). Kategori sesuai Excel: data center/POP, jaringan, homepas, peralatan kantor, tak berwujud, kendaraan, pendirian. Masa manfaat per kategori, jadwal bulanan garis lurus, tombol "buat jurnal penyusutan bulan X".
- AC: jurnal penyusutan dibuat sekali per bulan per aset (tidak dobel); akumulasi cocok dengan saldo akun 1-10751…1-10760.

### F14 — API v1 (Mobile-Ready)
Sanctum token: POST /auth/token, GET /journals (+detail), POST /journals (draft), approve/reject/reverse (role check), GET /reports (neraca/LR ringkas), GET /dashboard. Rate limit + CORS.
- AC: token login → GET 200; tanpa token 401; operator token tidak bisa approve (403), admin bisa.

### F15 — Audit Log
spatie/laravel-activitylog: **semua perubahan data oleh semua role** — jurnal (create/update/submit/approve/reject/reverse), CoA CRUD, vendor CRUD, rate pajak, template transaksi, periode open/close/tutup buku, user CRUD, pengaturan sistem. Halaman lihat (super admin; admin terbatas transaksi).
- AC: aktivitas approve jurnal tercatat (siapa, kapan, apa); setiap mutasi data meninggalkan jejak log.

## 5. Non-Goals (ditunda)

- Payment gateway & tagihan pelanggan (per keputusan user)
- Multi-BUMDES / multi-tenant
- Mobile app native (API disiapkan, app nanti)
- Offline-first, push notification

## 6. Data & Migrasi

- Sumber: `DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx` → `tools/extract_excel.py` → 7 JSON → 8 seeder idempotent.
- Aset penyusutan juga di-seed dari Excel (agregat per kategori, lihat F13).
- Deployment admin: `php artisan migrate:fresh --seed` (fresh) atau restore backup DB.
- Angka kunci validasi: lihat [PROGRESS.md](PROGRESS.md) §Angka Validasi Kunci.
- 6 bug Excel & koreksi: [MVP-BRAINSTORMING.md §13.4](MVP-BRAINSTORMING.md).

## 7. Jadwal 10 Hari (2 minggu)

| Hari | Fokus | Task |
|---|---|---|
| 1 (28 Okt) | Setup, PostgreSQL, seed | T1–T2 |
| 2 (29 Okt) | Auth, role, layout, user mgmt | T3–T5 |
| 3 (30 Okt) | CoA, vendor, pajak, periode | T6–T8 |
| 4 (31 Okt) | Jurnal core (input, workflow) | T9–T10 |
| 5 (2 Nov) | Reversal, template, PPN — **CP M1** | T11–T12 |
| 6 (3 Nov) | Buku besar, neraca saldo, dashboard | T13–T14 |
| 7 (4 Nov) | Laporan keuangan + penyesuaian | T15, T17 |
| 8 (5 Nov) | Export Excel & PDF — **CP M2** | T16 |
| 9 (6 Nov) | Tutup buku, penyusutan, audit | T18–T20 |
| 10 (10 Nov) | API, hardening, UAT, deploy prep | T21–T23 |

Akhir pekan 31 Okt–1 Nov & 7–8 Nov = **buffer** (tanpa task terjadwal).

**Prioritas jika molor** (tanpa cut fitur): gunakan buffer akhir pekan → geser fitur non-inti (YoY, notes, ttd, kertas kerja) ke Hari 10 → sederhanakan versi pertama (API endpoint inti, penyusutan agregat). Core tidak boleh bergeser: F1, F3, F5, F6, F7, F9, F10, F12.

## 8. Risiko Utama

| Risiko | Mitigasi |
|---|---|
| Scope "semuanya" melebihi 10 hari | 4 hari buffer akhir pekan + prioritas §7 (geser/sederhanakan, bukan cut) |
| Angka laporan meleset | Pest test assert angka Excel sejak Hari 6 |
| SQLite↔PostgreSQL beda perilaku | Dev langsung PostgreSQL sejak Hari 1 |
| Import Excel kompleks | Tidak relevan — import dihapus; input via form (keputusan 28 Okt) |
| UAT tidak sempat | Checklist 10 poin (SPEC §1) ≈ 30 menit |

## 9. Open Items (tidak memblokir dev)

1. Kredensial PostgreSQL — sudah dikonfirmasi 27 Okt: user `postgres`, password kosong (trust).
2. Daftar user nyata production (nama/email).
3. Hosting target: **cloud (VPS cloud)** — diputuskan 27 Okt.
4. Nama aplikasi final (sekarang: "FM Megadata").
