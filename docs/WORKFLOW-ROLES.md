 WORKFLOW & JOBDESK PER ROLE — FM Megadata

> **MEGADATA ISP Finance Management** — dokumen alur kerja & pembagian tugas per role.
> Sumber: [SPEC.md](../tasks/SPEC.md) (approved), [PRD.md](PRD.md) F1–F15, [plan.md](../tasks/plan.md), [UI-ONE-PROMPT.md](UI-ONE-PROMPT.md).
> Status: **VALIDATED — §9 dikonfirmasi user 27 Okt 2026; role master_admin (SaaS) ditambahkan 30 Okt 2026.**

---

## 1. Ringkasan 4 Role

| Role | Level | Fokus | Analogi posisi | Prinsip dasar |
|---|---|---|---|---|
| **Master Admin** | 0 | Platform SaaS | Pemilik platform | Kelola tenant & plan, tidak ikut transaksi |
| **Super Admin** | 1 | Tata kelola tenant | Manajer / pemegang kendali | Akses penuh tenant + jejak semua aktivitas |
| **Admin** | 2 | Verifikasi & keputusan transaksional | Kepala bagian keuangan | Memutuskan transaksi, tidak mengatur sistem |
| **Operator** | 3 | Input data harian | Staf admin keuangan | Bisa **mencatat**, tidak bisa **memutuskan** |

Prinsip pemisahan tugas (segregation of duties) yang mendasari desain ini:

1. **Pencatat ≠ Pemutus** — yang input jurnal tidak boleh menyetujui jurnalnya sendiri (kecuali self-approval yang disepakati, §9.5).
2. **Setiap mutasi tercatat** — tidak ada perubahan data tanpa jejak di audit log (siapa, kapan, apa).
3. **Periode mengunci data** — jurnal tidak bisa ditambah/diubah pada periode closed.
4. **Tenant terisolasi** — data tenant tidak bisa dilihat tenant lain; hanya master admin lintas tenant.

### 1.1 Hirarki Role (implementasi)

Level role: `master_admin(0) > super_admin(1) > admin(2) > operator(3)`.

- Route `role:X` = **level minimum X** — role dengan level lebih tinggi otomatis lolos. Contoh: `role:super_admin` di `/users` → super_admin & master_admin lolos, admin/operator 403.
- **Master admin bypass semua middleware role** (akses penuh lintas tenant).
- `canManage(User $other)`: boleh kelola user lain jika self, master admin, atau level lebih tinggi di tenant sama (super_admin boleh kelola admin/operator sesama tenant; tidak bisa kelola master_admin).
- `canAssignRole(string $role)`: master_admin hanya bisa dibuat/di-assign oleh master admin; role lain boleh di-assign jika level target ≥ level sendiri (super_admin bisa assign super_admin/admin/operator).
- **Guard super admin terakhir**: super admin aktif terakhir di tenant tidak bisa di-demote, dinonaktifkan, atau dihapus (dicek di UserController update/destroy).

---

## 2. Matriks Permission Lengkap

Sumber utama: PRD §3. ✅ = boleh, ❌ = ditolak (403), 👁 = lihat saja.

| # | Kemampuan | Master Admin | Super Admin | Admin | Operator |
|---|---|---|---|---|---|
| 1 | Login & kelola profil sendiri (nama, email, password) | ✅ | ✅ | ✅ | ✅ |
| 2 | Dashboard (kartu kas/P&L/piutang/hutang, grafik 12 bulan) | ✅ (tenant aktif) | ✅ | ✅ | ✅ |
| 3 | Input jurnal **draft** via form | ✅ | ✅ | ✅ | ✅ |
| 4 | Pakai template transaksi | ✅ | ✅ | ✅ | ✅ |
| 5 | **Approve / reject** jurnal draft | ✅ | ✅ | ✅ | ❌ |
| 6 | **Reversal** (jurnal balik) | ✅ | ✅ | ✅ | ❌ |
| 7 | Buku besar & neraca saldo — lihat | ✅ | ✅ | ✅ | ✅ |
| 8 | Laporan — lihat | ✅ semua | ✅ semua | ✅ semua | ✅ ringkas |
| 9 | Laporan — export xlsx/PDF & blok tanda tangan | ✅ | ✅ | ✅ | ❌ |
| 10 | CoA (chart of accounts) — CRUD | ✅ | ✅ | ✅ | 👁 |
| 11 | Vendor — CRUD | ✅ | ✅ | ✅ | 👁 |
| 12 | Rate pajak — CRUD/setting | ✅ | ✅ | ✅ | 👁 |
| 13 | Template transaksi — CRUD | ✅ | ✅ | ✅ | 👁 |
| 14 | Periode — open/close/tutup buku | ✅ (eksekusi) | ✅ (eksekusi) | usul saja | ❌ |
| 15 | Jurnal penyesuaian — input draft | ✅ | ✅ | ✅ | ✅ |
| 16 | Penyusutan — register aset & jurnal bulanan | ✅ | ✅ | ✅ | 👁 |
| 17 | User management (CRUD, aktif/nonaktif, role) | ✅ (semua tenant) | ✅ (tenant sendiri) | ❌ | ❌ |
| 18 | Audit log — lihat | ✅ semua | ✅ semua | ✅ terbatas transaksi | ❌ |
| 19 | Setting sistem | ✅ | ✅ | ❌ | ❌ |
| 20 | Backup / restore database | ✅ | ✅ | ❌ | ❌ |
| 20b | **Safe reset tenant** (backup wajib → wipe → re-seed) | ✅ (platform) | ✅ (tenant sendiri) | ❌ | ❌ |
| 21 | API mobile (Sanctum token) | ✅ | ✅ | ✅ | ✅ *(draft saja; approve 403)* |
| 22 | Platform SaaS: kelola tenant, plan, suspend, switch | ✅ | ❌ | ❌ | ❌ |
| 23 | **Bulk CRUD** (select & select-all, max 500 baris) | ✅ | ✅ | ✅ | ❌ |

### 2.1 Bulk Actions per Resource (30 Okt 2026)

Semua halaman index memiliki checkbox per baris + select-all + floating bulk bar.
Guard mengikuti aksi tunggal yang setara. `ids[]` divalidasi: required, array, min 1, max 500, integer.

| Resource | Bulk Update | Bulk Destroy | Guard tambahan |
|---|---|---|---|
| Jurnal | — | ✅ (draft saja) | bulk approve/reject: admin+ (operator 403) |
| CoA (accounts) | ✅ aktif/nonaktif | ✅ | parent dengan children di-skip; akun dengan journal lines di-deactivate saja |
| User | ✅ aktif/nonaktif/role | ✅ | self di-skip; super admin terakhir tidak bisa dinonaktifkan |
| Aset | ✅ aktif/nonaktif | ✅ | — |
| Vendor | ✅ aktif/nonaktif | ✅ | — |
| Rate pajak | ✅ aktif/nonaktif | ✅ | — |
| Template jurnal | ✅ aktif/nonaktif | ✅ | — |
| Signatory | ✅ aktif/nonaktif | ✅ | super admin only (admin 403) |
| Bumdes adjustment | — | ✅ | admin+ (operator 403) |
| Platform tenants | ✅ aktif/suspend | — | master admin only (super admin 403) |

---

## 3. Jobdesk & Rutinitas per Role

### 3.0 Master Admin — "Pemilik platform SaaS"

**Jobdesk inti**: mengelola platform multi-tenant, bukan transaksi keuangan.

**Rutinitas**:
1. **Onboarding tenant baru**: Platform → Tenants → Create (nama, domain, plan) → sistem otomatis membuat super admin awal + periode bulan berjalan; tenant mulai dengan trial 14 hari.
2. **Kelola plan**: Platform → Plans — atur limit user, jurnal/bulan, fitur export; aktif/nonaktif plan.
3. **Suspend/reaktivasi tenant** yang menunggak atau bermasalah.
4. **Switch konteks** ke tenant untuk inspeksi data (read-only mindset) → Exit kembali ke platform.
5. Tidak mengelola jurnal/laporan tenant secara langsung — gunakan switch hanya untuk audit/inspeksi.

**Tidak boleh**: tidak ada batasan teknis (bypass semua role), tapi secara operasional tidak ikut input/approve jurnal tenant.

### 3.1 Operator — "Tangan pencatat"

**Jobdesk inti**: menggantikan 100% pekerjaan input di Excel dengan form aplikasi.

**Rutinitas harian**:
1. Login → cek dashboard (kartu kas & bank, P&L berjalan, piutang, hutang).
2. Input transaksi hari ini via **form jurnal multi-baris** (D=K wajib, divalidasi server):
   - Pendapatan broadband/pelanggan (akun 4-40101 dst.),
   - Pembayaran tagihan upstream (2-20103 / 5-50202.6),
   - Biaya operasional, PPN (kalkulator DPP ↔ total 11% di form).
3. Untuk transaksi berulang, pakai **template** (PPN, gaji, bayar upstream) — 1 klik mengisi baris form.
4. Input **jurnal penyesuaian** (type=adjustment) untuk koreksi/akrual — disetujui admin seperti jurnal reguler.
5. Simpan sebagai **draft** → sistem beri nomor otomatis `J-YYYY-NNNN` → menunggu approval.
6. Pantau status draft: kalau **rejected** oleh admin → **revisi dan submit ulang** (rejected → draft, jejak revisi di audit log).
7. Lihat buku besar & laporan ringkas untuk rekonsiliasi harian.

**Tidak boleh**: approve/reject jurnal (403), reversal, CRUD CoA/vendor/rate/template, export laporan, kelola user, lihat audit log, buka periode/tutup buku.

**Selesai bekerja**: tidak ada file Excel yang dibuka sama sekali. Lampiran bukti (jika ada) di-upload ke jurnal.

### 3.2 Admin — "Pemutus transaksional"

**Jobdesk inti**: memverifikasi & memutuskan semua transaksi yang masuk.

**Rutinitas harian**:
1. Login → dashboard menampilkan **5 jurnal terakhir menunggu approval**.
2. Buka jurnal draft → periksa baris D/K, akun, deskripsi, lampiran:
   - **Setujui** → jurnal masuk saldo (buku besar & laporan langsung ter-update), atau
   - **Tolak** → jurnal berstatus rejected, operator memperbaiki.
3. Kalau ada transasi salah posting yang sudah approved → **Buat Jurnal Balik** (reversal): sistem buat jurnal mirror D↔K otomatis, original berstatus `reversed`.

**Rutinitas bulanan**:
1. Pastikan semua draft periode sudah diproses (approve/reject).
2. Review jurnal penyesuaian (adjustment) — piutang/hutang belum terbayar, akrual.
3. Jalankan **penyusutan bulan X** (tombol dari register aset — jurnal dibuat sekali per bulan per aset, tidak dobel).
4. Export laporan bulanan (LR, neraca, buku besar, neraca saldo, kertas kerja) xlsx + PDF, isi blok tanda tangan.
5. **Usulkan tutup buku periode** — wizard dieksekusi **super admin**: jurnal penutup otomatis (P&L → ekuitas), status periode jadi `closed`; wizard menolak jika masih ada draft/rejected.

**Boleh juga**: input draft jurnal sendiri (boleh self-approve — tim 3 orang), CRUD CoA/vendor/rate pajak/template, lihat audit log terbatas transaksi.

**Tidak boleh**: kelola user, setting sistem, backup/restore, akses platform SaaS.

### 3.3 Super Admin — "Pengawas & pengatur sistem"

**Jobdesk inti**: tata kelola sistem, pengawasan menyeluruh, dan keamanan data.

**Rutinitas**:
1. **User management**: buat/ubah/nonaktifkan user, atur role (operator → admin, dst.). User nonaktif tidak bisa login. Guard: super admin aktif terakhir tidak bisa dinonaktifkan/demote.
2. **Audit log**: tinjau SEMUA aktivitas semua role — siapa melakukan apa kapan (lihat §7).
3. **Rate pajak**: set rate ber-effective-date (PPN 11%, BHP USO 0,0175, USO 0,005).
4. **Periode**: open periode baru, **eksekusi tutup buku** (wizard; admin mengusulkan), archived.
5. **Backup database** rutin (`pg_dump`); saat deployment bisa `migrate:fresh --seed` atau restore.
6. **Safe reset tenant** (Manajemen Data): backup JSON otomatis dibuat **wajib sebelum wipe** (reset dibatalkan jika backup gagal) → semua data tenant dihapus (jurnal, aset, CoA, periode, template, user) → re-seed default (CoA, pajak, template, periode) → **super admin baru** dibuat (kredensial diisi saat konfirmasi) → session lama di-logout paksa. Konfirmasi: ketik nama tenant persis. Semua backup tersimpan di `storage/app/backups/tenant-{id}/` dan bisa diunduh kapan saja.
7. Bisa melakukan semua yang admin & operator lakukan (termasuk input & approve jurnal — self-approval diperbolehkan, tim keuangan 3 orang, hierarki approval tetap).

---

## 4. Flow Inti — Siklus Hidup Jurnal

Status jurnal (enum di DB): `draft` → `approved` / `rejected`; `approved` → `reversed`.

```mermaid
stateDiagram-v2
    [*] --> draft: operator/admin/superadmin input via form
    draft --> approved: admin+ SETUJUI
    draft --> rejected: admin+ TOLAK
    rejected --> draft: operator revisi (jejak di audit log)
    approved --> reversed: admin+ jurnal balik (mirror D↔K)
    approved --> [masuk saldo]
    reversed --> [saldo dikembalikan]
```

**Aturan per status**:

| Aksi | draft | approved | rejected | reversed |
|---|---|---|---|---|
| Masuk saldo/laporan | ❌ | ✅ | ❌ | ❌ (saldo sudah dibalik) |
| Edit baris | ✅ (semua operator) | ❌ | ✅ (revisi → draft) | ❌ |
| Approve | admin+ | — | — | — |
| Reject | admin+ | — | — | — |
| Reverse | — | admin+ | — | ❌ (tidak bisa di-reverse lagi) |
| Terpengaruh tutup buku | periode harus open/adjustment | periode harus open/adjustment | — | — |

**Nomor jurnal**: auto `J-YYYY-NNNN` per tahun; jurnal penyesuaian bertanda `-ADJ` (pola Excel: `J-2025-0002-ADJ`).

**Self-approval**: diperbolehkan (tim keuangan 3 orang) — hierarki approval tetap: hanya admin+ yang bisa approve.

---

## 5. Flow Inti — Siklus Periode Akuntansi

Status periode (enum di DB): `open` → `adjustment` → `closed` → `archived`.

```mermaid
stateDiagram-v2
    [*] --> open: periode baru dibuka
    open --> adjustment: masih ada penyesuaian (akrual, koreksi)
    adjustment --> closed: TUTUP BUKU (jurnal penutup P&L -> ekuitas)
    open --> closed: TUTUP BUKU langsung
    closed --> archived: arsip tahunan
```

**Aturan**:
- Jurnal baru (semua type) hanya bisa dibuat di periode `open` atau `adjustment`.
- Periode `closed`: tambah/ubah jurnal **ditolak dengan pesan jelas** (F5 AC).
- Tutup buku = wizard: sistem buat **jurnal penutup otomatis** (saldo P&L periode → ekuitas), lalu set `closed`. Setelah tutup, saldo P&L periode itu nol & sudah masuk ekuitas (F12 AC).
- Laporan "disesuaikan" = pisah jurnal adjustment dari jurnal reguler (pola kertas kerja Excel).

---

## 6. Flow Bulanan — Tutup Buku (end-to-end)

```mermaid
flowchart TD
    A[Hari kerja terakhir bulan] --> B{Semua draft/rejected sudah diproses? wizard blokir jika belum}
    B -- tidak --> C[Admin approve/reject sisa draft]
    C --> B
    B -- ya --> D[Review jurnal penyesuaian - input operator]
    D --> E[Jalankan penyusutan bulan X]
    E --> F[Export laporan bulanan xlsx + PDF]
    F --> G[SUPER ADMIN eksekusi TUTUP BUKU - jurnal penutup P&L ke ekuitas]
    G --> H[Periode status = closed, terkunci]
    H --> I[Super admin buka periode bulan berjalan berikutnya]
    I --> J[Audit log mencatat seluruh rantai di atas]
```

---

## 7. Audit Log — Cakupan (SC#8)

**Semua mutasi data oleh SEMUA role** tercatat (spatie/laravel-activitylog) — siapa, kapan, apa:

| Modul | Aksi yang tercatat |
|---|---|
| Jurnal | create, update, submit, approve, reject, revisi rejected → draft, reverse |
| CoA | tambah/ubah/nonaktifkan akun |
| Vendor | CRUD |
| Rate pajak | ubah rate (mis. "mengubah rate PPN") |
| Template transaksi | CRUD |
| Periode | open, close, tutup buku (mis. "menutup periode Okt 2025") |
| User | CRUD, aktif/nonaktif, ubah role |
| Pengaturan sistem | semua perubahan |
| Platform SaaS | tenant create/update/suspend/switch, plan CRUD |

Halaman lihat: super admin (penuh), admin (terbatas transaksi), operator ❌.

---

## 8. Contoh Skenario End-to-End

**Skenario: pembayaran tagihan upstream Rp 50.000.000 + PPN**

1. **Operator** login → form jurnal → pakai template "Bayar Upstream" → baris terisi: Debit 2-20103 Hutang Upstream 50.000.000; baris PPN otomatis via kalkulator → total kredit kas/bank 55.500.000 → D=K valid → simpan draft `J-2026-0001`.
2. **Admin** lihat notifikasi draft → periksa → **Setujui**. Jurnal masuk saldo; buku besar 2-20103 & kas ter-update; audit log: *"Admin B menyetujui J-2026-0001, 27 Okt 13:02"*.
3. Ternyata nilai salah → **Admin** klik **Buat Jurnal Balik** → jurnal mirror otomatis, original `reversed`, saldo kembali.
4. **Operator** revisi/input ulang dengan nilai benar → approve → akhir bulan **Admin** mengusulkan tutup buku, **Super Admin** mengeksekusi → **Super Admin** cek audit log seluruh rantai & backup DB.

---

## 9. ✅ POIN VALIDASI — KEPUTUSAN FINAL

Dikonfirmasi user 27 Okt 2026 (malam). Semua keputusan sudah disinkronkan ke SPEC.md, PRD.md, plan.md, todo.md.

### 9.1 Siapa yang boleh tutup buku / open-close periode?
- ✅ **KEPUTUSAN (27 Okt): super admin eksekusi tutup buku; admin mengusulkan saja.** Open periode baru & archived juga super admin.

### 9.2 Rate pajak — admin boleh atau tidak?
- ✅ **KEPUTUSAN (27 Okt): admin boleh** CRUD/setting rate pajak (operator tetap lihat saja).

### 9.3 Jurnal rejected — direvisi atau buat baru?
- ✅ **KEPUTUSAN (27 Okt): bisa direvisi** — rejected dibuka kembali jadi draft oleh operator, jejak revisi tercatat di audit log.

### 9.4 Edit draft — siapa yang boleh?
- ✅ **KEPUTUSAN (27 Okt): semua operator** boleh mengedit draft siapa pun.

### 9.5 Self-approval — admin menyetujui jurnal yang dia sendiri input?
- ✅ **KEPUTUSAN (27 Okt): diperbolehkan semua role** — tim keuangan hanya 3 orang; hierarki approval tetap (hanya admin+ yang bisa approve).

### 9.6 Draft menggantung saat tutup buku — apa nasibnya?
- ✅ **KEPUTUSAN (27 Okt): wizard memblokir** — tutup buku ditolak selama masih ada jurnal draft/rejected; harus diproses dulu.

### 9.7 Jurnal penyesuaian (adjustment) — siapa yang input?
- ✅ **KEPUTUSAN (27 Okt): operator input draft, admin approve** — workflow sama dengan jurnal reguler.

---

## 10. Tambahan SaaS (30 Okt 2026)

- **Role master_admin** ditambahkan untuk platform SaaS (level 0, lintas tenant).
- **Self-edit profil**: semua role bisa mengubah nama & email sendiri via halaman Profil (role/status tetap read-only); ganti password tetap via form password.
- **Guard super admin terakhir**: sistem menolak demote/nonaktif/hapus super admin aktif terakhir di tenant.
- **Hirarki level-based**: route `role:X` menerima semua role di atas X; master_admin bypass semua.

*Dokumen ini bagian dari paket planning FM Megadata. §9 sudah dikonfirmasi & disinkronkan (27 Okt 2026 malam). Role master_admin & SaaS ditambahkan 30 Okt 2026.*
