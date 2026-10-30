# Implementation Plan — FM Megadata (2 Minggu / 10 Hari Kerja)

> Dasar: [SPEC.md](SPEC.md) + [CAPABILITY-MAP.md](CAPABILITY-MAP.md). Jadwal kickoff: **28 Okt 2026**, target selesai **10 Nov 2026** (10 hari kerja; akhir pekan 31 Okt–1 Nov & 7–8 Nov = buffer). Scope: **semua fitur tanpa cut** + export Excel + PDF semua laporan; input transaksi 100% via form aplikasi (import Excel dihapus, keputusan user 28 Okt).

## 1. Komponen & Urutan Build

```mermaid
flowchart TD
    A[Hari 1: Setup + Seed PG] --> B[Hari 2: Auth + Role + Layout]
    B --> C[Hari 3: Master Data]
    C --> D[Hari 4: Jurnal Core]
    D --> E[Hari 5: Reversal + Template + PPN — CP M1]
    E --> F[Hari 6: Buku Besar + Dashboard]
    F --> G[Hari 7: Laporan Keuangan]
    G --> H[Hari 8: Export Excel & PDF — CP M2]
    H --> I[Hari 9: Tutup Buku + Penyusutan + Audit]
    I --> J[Hari 10: API + Hardening + UAT — Final]
```

## 2. Keputusan Teknis

| Keputusan | Pilihan | Alasan |
|---|---|---|
| Role/permission | Gate + Policy native Laravel (role enum di users) | Role sudah ada di skema; 3 role statis; zero dependency |
| Auth scaffolding | Breeze Blade kit | Login/register/reset siap pakai, sesuai keputusan user |
| Database dev | PostgreSQL 18 lokal (service `postgresql-x64-18` running, `pdo_pgsql` aktif) | Dev = prod engine |
| Saldo akun | Selalu hitung dari `journal_lines` (SUM SQL) | Single source of truth, tidak ada kolom saldo tersimpan |
| Laporan | Service class murni (ReportService) + Blade view | Mudah dites unit, dipakai ulang oleh API & export |
| Auto-numbering jurnal | `J-{year}-{seq}` per tahun, hitung MAX+1 dalam transaksi DB | Format konsisten dengan seeder (J-2023-NNNN) |
| Template jurnal | Tabel `journal_templates` + `journal_template_lines` (ratio/fixed); **seed 5+ template** dari pola jurnal Excel (bayar upstream, PPN keluaran/masukan, gaji, listrik/operasional, pendapatan internet) | Keputusan user 27 Okt; sesuai brainstorming §8 |
| Penyusutan | Register aset di-seed **dari file Excel** (anggap Excel = seeder): aset agregat per kategori dari saldo akumulasi 1-10751…1-10760 ÷ rate bulanan (±602.083/bln); tanggal perolehan estimasi + jadwal bulanan + tombol "buat jurnal bulan ini" | Keputusan user 27 Okt (malam): data mengacu file Excel yang ada |
| Audit log | spatie/laravel-activitylog | Cepat, standar industri |
| Export | maatwebsite/excel (xlsx) + barryvdh/laravel-dompdf (PDF) — **semua laporan** | Sesuai brainstorming §9; keputusan user 27 Okt (malam) |
| Input transaksi | **Form aplikasi saja** — import file Excel TIDAK dibangun; seeder = satu-satunya jalur migrasi data historis | Keputusan user 28 Okt: karyawan tidak membuka Excel lagi |
| API v1 scope | **Full**: read + draft + approve/reject/reverse (role check per endpoint) | Keputusan user 27 Okt |
| Deployment | Cloud (VPS cloud) | Keputusan user 27 Okt |

## 3. Jadwal Harian (10 hari kerja, 28 Okt – 10 Nov 2026)

### Hari 1 — Setup & Fondasi (28 Okt)
- `composer require laravel/boost --dev` + `boost:install` (sesuai AGENTS.md).
- Composer require: `laravel/breeze`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `spatie/laravel-activitylog`.
- Breeze Blade kit: install + migrate + sesuaikan bahasa Indonesia.
- Buat database PostgreSQL `fm_megadata` (user `postgres`, password kosong/trust — konfirmasi user 27 Okt); update `.env`; jalankan `migrate:fresh --seed` di PostgreSQL; verifikasi angka NERACA sama dengan SQLite.
- **Checkpoint**: login 3 role, seed PostgreSQL valid.

### Hari 2 — Auth, Role & Layout (29 Okt)
- Gate `role:super_admin|admin|operator` + middleware; sidebar layout (CoA, Jurnal, Buku Besar, Laporan, Periode, Master, User, Audit).
- User management CRUD (super admin only) + ganti password sendiri.
- Pest test fondasi (login 3 role + 403).
- **Checkpoint**: login 3 role, operator 403 di /users, UI Indonesia.

### Hari 3 — Master Data (30 Okt)
- CoA: tree view (parent/children), CRUD + validasi prefix kode per kategori, nonaktifkan (soft) akun berjurnal-terpakai.
- Vendor CRUD + rate pajak CRUD (effective date).
- Periode: list + open/close + guard (jurnal hanya di periode open/adjustment).
- **Checkpoint**: CRUD CoA bekerja, periode 2025-10 closed terkunci.

### Hari 4 — Jurnal Core (31 Okt)
- Form jurnal multi-baris (JS add/remove row), pilih akun (searchable dropdown), debit/kredit, validasi D=K server-side, auto-numbering.
- Workflow: draft (operator) → approve/reject (admin+) → jurnal approved masuk saldo. Rejected bisa direvisi operator (rejected → draft, jejak di audit log); draft bisa diedit semua operator; self-approval diperbolehkan (tim 3 orang, hierarki tetap).
- **Checkpoint**: siklus draft→approve bekerja end-to-end + Pest test.

### Hari 5 — Reversal, Template & PPN — **Checkpoint M1 (akhir minggu 1)** (2 Nov)
- Reversal: tombol di jurnal approved → buat jurnal mirror, tandai `reversed_journal_id`, status original `reversed`.
- Template transaksi: CRUD template + tombol "pakai template" mengisi form; seed 5+ template dari pola jurnal Excel.
- Kalkulator PPN 11% (DPP ↔ total) di form jurnal.
- **Checkpoint M1**: siklus draft→approve→reversal + template + PPN bekerja; Pest test hijau; demo ke user.

### Hari 6 — Buku Besar & Dashboard (3 Nov)
- Buku besar per akun (filter periode, saldo awal + mutasi + running balance + saldo akhir) + neraca saldo (semua akun, total D=K).
- Dashboard: kartu kas/bank total, P&L bulan berjalan, piutang/hutang, grafik pendapatan vs biaya 12 bulan (Chart.js).
- **Checkpoint**: buku besar akun 1-10100 menampilkan mutasi seeder dengan benar; dashboard render data seeder.

### Hari 7 — Laporan Keuangan (4 Nov)
- Laba rugi (per periode, struktur 4-9 sesuai Excel) + neraca (aktiva lancar/tetap/akumulasi, hutang, ekuitas) + versi disesuaikan (jurnal adjustment terpisah).
- **Neraca komparatif YoY** (keputusan 28 Okt): kolom Saldo Tahun Lalu, Selisih, % Perubahan — sumber saldo tutup buku tahun sebelumnya dari DB; jika tahun lalu belum closed, kolom kosong + hint (menggantikan kolom manual SELISIH 2024/PERUBAHAN 2025 di Excel yang hanya terisi 4 baris).
- Catatan laporan (notes), blok tanda tangan.
- **Checkpoint**: LR & Neraca periode 2025-10 = angka Excel (±1 sen).

### Hari 8 — Export Excel & PDF — **Checkpoint M2 (akhir minggu 2)** (5 Nov)
- Export Excel (maatwebsite) + PDF (dompdf) untuk semua laporan (LR, neraca, buku besar, neraca saldo, kertas kerja).
- Waktu yang tadinya untuk import Excel dipakai untuk: memperkuat export (kop laporan, blok ttd, format angka Excel), polish form input jurnal (UX operator), dan buffer.
- **Checkpoint M2**: semua laporan bisa di-export xlsx+PDF dan file terbuka benar.

### Hari 9 — Tutup Buku, Penyusutan & Audit (6 Nov)
- Tutup buku: wizard tutup periode (eksekusi super admin, admin usul) → jurnal penutup otomatis (P&L → ekuitas) + status closed; wizard menolak jika masih ada draft/rejected.
- Penyusutan: register aset di-seed dari Excel (agregat per kategori dari saldo akumulasi ÷ rate bulanan), jadwal bulanan, tombol "buat jurnal penyusutan bulan X".
- Audit log: spatie/activitylog, log aktivitas jurnal & user CRUD, halaman lihat (super admin).
- **Checkpoint**: tutup buku periode dummy bekerja; jurnal penyusutan bulanan tanpa dobel; audit log terisi.

### Hari 10 — API, Hardening & UAT (10 Nov)
- API v1 (Sanctum): POST /api/v1/auth/token, GET journals, POST draft journal, approve/reject/reverse, GET reports (neraca/LR ringkas), GET dashboard.
- Rate limit (throttle), CORS config, validasi ketat.
- Pest test suite lengkap + perbaikan.
- UAT dengan user (checklist §1 SPEC), ganti password default, deploy prep (backup/restore runbook).
- **Checkpoint**: semua success criteria SPEC §1 hijau.

## 4. Prioritas Jika Molor (tanpa cut fitur)

Semua fitur TETAP dibangun. Jika ada hari yang molor, gunakan urutan ini:

1. **Buffer akhir pekan** (31 Okt–1 Nov, 7–8 Nov): 4 hari penuh untuk mengejar ketertinggalan.
2. **Geser urutan, bukan buang**: fitur non-inti (YoY, notes, tanda tangan, kertas kerja) dikerjakan terakhir di Hari 10 jika Hari 7–9 molor.
3. **Sederhanakan versi pertama, jangan hilangkan**: API v1 = endpoint inti saja; penyusutan = agregat per kategori (bukan per unit aset).
4. **Inti tidak boleh bergeser dari jadwal**: auth+role, jurnal workflow, buku besar, 3 laporan, export, tutup buku — ini jalur kritis.

## 5. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| "Semua fitur" tidak muat 10 hari | 4 hari buffer akhir pekan + prioritas §4 (geser/sederhanakan, bukan cut) |
| Beda perilaku SQLite vs PostgreSQL (decimal, enum) | Migrasi dev ke PostgreSQL HARI 1, bukan akhir |
| Angka laporan tidak cocok Excel | Test assert angka NERACA Excel sejak Hari 6 (data seeder fix) |
| Breeze versi Laravel 13 | Cek kompatibilitas Hari 1; fallback: auth manual scaffold |
| User tidak sempat UAT | Checklist UAT ringkas 10 poin (SPEC §1) bisa dikerjakan 30 menit |

## 6. Verification Checkpoints

Tiap akhir hari: `php artisan test` hijau + demo manual fitur hari itu + update [PROGRESS.md](../docs/PROGRESS.md).
