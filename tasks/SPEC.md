# Spec: FM Megadata — MEGADATA ISP Finance Management (2 Minggu / 10 Hari Kerja)

> Status: **APPROVED — disetujui user 27 Okt 2026 (malam)**. Dokumen ini adalah source of truth development. Implementasi menunggu aba-aba (go signal) dari user.
> Referensi bisnis lengkap: [MVP-BRAINSTORMING.md](../docs/MVP-BRAINSTORMING.md) (664 baris, semua kolom & business logic Excel).

## 1. Objective

Mengganti pengelolaan keuangan manual Excel (data historis era PT Puskomedia Indonesia) dengan aplikasi web Laravel **MEGADATA ISP Finance Management** dalam **2 minggu (10 hari kerja, 28 Okt – 10 Nov 2026)** — semua fitur tanpa cut, termasuk export Excel + PDF semua laporan. **Input transaksi 100% via form aplikasi** — karyawan tidak lagi membuka file Excel; fitur import file Excel TIDAK dibangun (keputusan user 28 Okt).

**User stories**:
- Sebagai **operator**, saya input jurnal draft via form aplikasi (multi-baris, D=K wajib) — termasuk jurnal penyesuaian yang nanti disetujui admin — lihat buku besar & laporan ringkas; pekerjaan harian tanpa membuka Excel lagi.
- Sebagai **admin**, saya approve/reject jurnal operator (sistem approval by role: operator hanya bisa draft, keputusan ada di admin+), mengusulkan tutup buku bulanan (eksekusi oleh super admin), dan lihat/export semua laporan.
- Sebagai **super admin**, saya kelola user & role, lihat audit log semua aktivitas, eksekusi tutup buku bulanan, dan lakukan backup/restore database.

**Success criteria (testable)**:
1. `php artisan migrate:fresh --seed` di PostgreSQL menghasilkan 145 jurnal, 1.289 baris, 0 unbalanced; saldo kategori periode 2025-10: Aset 6.987.132.220,40 (= Excel r40 eksak), Hutang −7.128.673.339,24 (= r51 eksak), P&L net +140.882.129,75 (= −r55, ±1 sen); persamaan akuntansi Σ kategori = 0,00 eksak.
2. Login 3 role bekerja; operator tidak bisa approve jurnal (403), admin tidak bisa kelola user (403) dan tidak bisa eksekusi tutup buku (403).
3. Jurnal draft → approve → muncul di buku besar & laporan; reversal jurnal membuat jurnal balik otomatis.
4. Laporan Laba Rugi & Neraca (periode 2025-10) mereproduksi angka Excel final (±1 sen).
4a. Neraca komparatif YoY: kolom Saldo Tahun Lalu, Selisih, % Perubahan terisi dari saldo tutup buku tahun sebelumnya (DB); jika tahun lalu belum ditutup buku, kolom kosong + hint. (Keputusan 28 Okt: menggantikan kolom manual SELISIH 2024/PERUBAHAN 2025 di Excel yang hanya terisi 4 baris.)
5. Export Excel + PDF semua laporan (LR, neraca, buku besar, neraca saldo, kertas kerja) menghasilkan file yang bisa dibuka.
6. Tutup buku periode (eksekusi super admin; admin mengusulkan): jurnal tidak bisa ditambah/diubah pada periode closed; wizard menolak menutup periode selama masih ada jurnal draft/rejected.
7. API v1: login token → GET /api/v1/journals mengembalikan data jurnal; approve/reject/reverse dengan role check (untuk mobile nanti).
8. Audit log mencatat **SEMUA perubahan data oleh SEMUA role**: jurnal (create/update/submit/approve/reject/reverse), CoA CRUD, vendor CRUD, rate pajak, template transaksi, periode open/close/tutup buku, user CRUD, pengaturan sistem — siapa melakukan apa kapan.
9. Semua test Pest lulus; neraca balance assertion ada di CI test.
10. Aplikasi jadi ≤ 10 hari kerja dari kickoff (28 Okt – 10 Nov 2026, akhir pekan = buffer).

## 2. Tech Stack

| Layer | Pilihan | Alasan |
|---|---|---|
| Backend | Laravel 13.38.0, PHP 8.3 | Sudah ter-scaffold & tervalidasi |
| Database | **PostgreSQL 18** (dev = prod) | Keputusan user; pdo_pgsql aktif, service running |
| Frontend | **Blade + Breeze (Blade kit)** | Keputusan user; auth siap pakai, paling cepat |
| Auth | Session (web) + Sanctum (API) | Bawaan Breeze + API mobile nanti |
| Role | Enum di tabel users (super_admin/admin/operator) | Sudah ada di migration & seeder; TIDAK pakai spatie (hemat waktu, 3 role statis) |
| Export | maatwebsite/excel + barryvdh/laravel-dompdf | Excel + PDF laporan |
| Charts | Chart.js via CDN | Dashboard |
| Testing | Pest v3 | Bawaan Laravel 13 |

## 2a. ASSUMPTIONS (koreksi sekarang jika salah)

1. Web app (bukan native), UI bahasa Indonesia, session auth.
2. Pengguna awal ≤10 orang satu kantor — **tidak multi-tenant**.
3. Data awal dari seeder (154 akun, 145 jurnal) — seeder adalah **satu-satunya jalur migrasi data historis**; transaksi baru input via form aplikasi (import file Excel TIDAK dibangun, keputusan user 28 Okt).
4. Deployment: VPS/cloud, admin menjalankan `migrate:fresh --seed` atau restore backup.
5. "Semua fitur" = seluruh roadmap brainstorming §10 kecuali payment gateway & tagihan pelanggan (ditunda per keputusan user sebelumnya).
6. Template transaksi & modul penyusutan/aset dibangun penuh (5+ template; aset dari data Excel).
7. Audit log pakai package `spatie/laravel-activitylog` (cepat implement) — bukan tabel custom. Semua mutasi data semua role wajib tercatat (lihat success criteria #8).
8. Keputusan workflow (validasi [WORKFLOW-ROLES.md](../docs/WORKFLOW-ROLES.md) §9, 27 Okt malam): jurnal rejected dapat direvisi operator (rejected → draft, jejak di audit log); draft dapat diedit semua operator; self-approval diperbolehkan (tim keuangan 3 orang) dengan hierarki approval tetap; rate pajak dapat diubah admin; jurnal penyesuaian diinput operator & disetujui admin; tutup buku dieksekusi super admin (admin mengusulkan); wizard tutup buku menolak jika masih ada draft/rejected.

## 3. Commands

```sh
# Dev server
php artisan serve

# Migration + seed (idempotent)
php artisan migrate:fresh --seed

# Test
php artisan test          # atau ./vendor/bin/pest

# Lint/format
./vendor/bin/pint

# Backup DB (production)
php artisan db:show > storage/app/backup-report.txt   # ringkasan
pg_dump -U megadata fm_megadata > storage/app/backup.sql # dump penuh
```

## 3a. Project Structure

```
fm-megadata/
├── app/Http/Controllers/        → Controller web (Auth, Coa, Journal, Report, ...)
├── app/Http/Controllers/Api/    → Controller API v1
├── app/Http/Middleware/         → EnsureRole, EnsurePeriodOpen
├── app/Services/                → LedgerService, ReportService, JournalService
├── app/Models/                  → 7 model (sudah ada)
├── database/migrations/         → 7 migration (sudah ada)
├── database/seeders/            → 8 seeder (sudah ada)
├── resources/views/             → Blade views (layouts, journals, reports, ...)
├── routes/web.php               → Route web + middleware role
├── routes/api.php               → Route API v1 Sanctum
├── tests/Feature/               → Pest feature test per modul
└── tools/extract_excel.py       → Script ekstraksi Excel (selesai)
```

## 4. Code Style

Laravel 13 attribute style (mengikuti User.php yang sudah ada):

```php
#[Fillable(['code', 'name', 'category', 'normal_balance', 'parent_id', 'is_active'])]
class Account extends Model
{
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }
}
```

- Bahasa UI & komentar: Indonesia; nama kode: Inggris.
- Uang: `DECIMAL(18,2)`, format tampilan `number_format($x, 2, ',', '.')` (IDR).
- Route name prefix: `journals.index`, `reports.neraca`, dst.
- Validasi: FormRequest per modul.
- 1 controller = 1 modul fitur; logic berat masuk Service (LedgerService, ReportService).

## 5. Testing Strategy

- **Pest v3** feature test per modul: auth/role, jurnal CRUD+workflow, laporan angka, tutup buku, API.
- **Test data**: pakai seeder real (145 jurnal) — laporan test assert angka NERACA Excel (Aset 6.987.132.220,40).
- Coverage target: logic jurnal & laporan 100% (service layer), UI smoke test.
- Test balance assertion: `expect($neraca->totalAktiva)->toBe(6987132220.40)`.

## 6. Boundaries

- **Always**: jalankan `php artisan test` sebelum selesai tiap modul; validasi input FormRequest; uang pakai decimal; commit message konvensional.
- **Ask first**: ubah skema DB (migration baru), tambah dependency composer, ubah `.env` production, hapus test.
- **Never**: commit password default ke production tanpa ganti; `migrate:fresh` di production setelah go-live; edit vendor/; hapus assertion balance.

## 7. Success Criteria → lihat §1

## 8. Open Questions

1. ~~Frontend?~~ → **Blade + Breeze** (diputuskan)
2. ~~Database?~~ → **PostgreSQL** (diputuskan)
3. ~~Scope?~~ → **Semua fitur** (diputuskan; payment gateway & tagihan ditunda)
4. ~~**Hosting**: VPS lokal vs cloud?~~ → **Cloud (VPS cloud)** (diputuskan 27 Okt; tidak memblokir development)
5. ~~**Template transaksi**: daftar template awal?~~ → **5+ template lengkap** dari pola jurnal Excel (diputuskan 27 Okt)
6. ~~**Penyusutan**: historis atau saldo saat ini?~~ → **Historis penuh** (diputuskan 27 Okt) — ⚠️ data perolehan aset TIDAK ada di Excel; butuh input user atau rekonstruksi (lihat §9)
7. ~~**Audit log**~~ → **spatie/activitylog** (diputuskan)
8. ~~**API mobile**: scope?~~ → **Full (termasuk approve)** (diputuskan 27 Okt) — endpoint approve/reject/reverse dengan role check API

## 9. Gap Data Penyusutan Historis (RESOLVED 27 Okt malam)

Keputusan "historis penuh" membutuhkan data yang tidak ada di Excel:
- **Yang ada**: saldo akumulasi penyusutan per kategori (1-10751…1-10760, opening balance 2025), rate bulanan ±602.083 (kolom coretan), masa manfaat implisit dari rate.
- **Yang tidak ada**: daftar aset per perolehan (nama, tanggal beli, harga, qty) — tidak terstruktur di workbook mana pun.

**Keputusan user (27 Okt malam): "anggap aja file excel tersebut adalah seeder"** → **opsi B (rekonstruksi agregat)**:
- Aset di-seed agregat per kategori: saldo akumulasi ÷ rate bulanan → estimasi jumlah bulan tersusut → tanggal perolehan estimasi.
- Register aset menandai tanggal sebagai estimasi (catatan di UI).
- Jika nanti user punya data perolehan asli, bisa diinput manual menggantikan agregat (CRUD aset tetap ada).
