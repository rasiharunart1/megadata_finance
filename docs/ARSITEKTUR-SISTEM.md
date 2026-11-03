# Arsitektur & Dokumentasi Teknis — MEGADATA ISP Finance Management

> **Dokumentasi resmi** arsitektur, alur kerja, keamanan, strategi API, dan pemetaan logika
> **Excel → Laravel** pada aplikasi MEGADATA ISP Finance Management.
>
> Pendamping dari: [PRD.md](PRD.md) · [MVP-BRAINSTORMING.md](MVP-BRAINSTORMING.md) ·
> [WORKFLOW-ROLES.md](WORKFLOW-ROLES.md) · [AUDIT-PARITAS-EXCEL.md](AUDIT-PARITAS-EXCEL.md) ·
> [DEPLOYMENT.md](DEPLOYMENT.md)

---

## 1. Ringkasan

Aplikasi menggantikan workbook Excel *"DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx"*
dengan platform web multi-tenant berbasis **Laravel** (Blade + Alpine.js + Tailwind) dan
**PostgreSQL** sebagai database.

| Aspek | Keterangan |
|---|---|
| Model | **SaaS multi-tenant** — satu platform, banyak tenant/BUMDes |
| Role | `master_admin` > `super_admin` > `admin` > `operator` |
| Prinsip akuntansi | **Double-entry**, jurnal wajib seimbang (debit = kredit) |
| Akurasi | **DECIMAL(18,2)** — menghilangkan *floating-point artifact* Excel |
| Migrasi | Data Excel 1:1 ke seeder; Neraca terverifikasi 100% cocok |
| API | Laravel **Sanctum** (token) siap integrasi mobile |

> **Status paritas Excel:** Neraca cocok 100% (39/39 akun, selisih Rp 0) dan Pendapatan Laba Rugi
> cocok 100% (Rp 7.299.472.205,69). Selisih sisi beban ditelusuri ke **inkonsistensi internal Excel**
> (bukan bug aplikasi) — lihat [AUDIT-PARITAS-EXCEL.md](AUDIT-PARITAS-EXCEL.md) §7.3–§7.4.

---

## 2. Arsitektur Sistem

Satu codebase Laravel melayani dua pintu masuk — **web (session)** dan **API (token)** —
berbagi *service layer* yang sama, sehingga aturan bisnis tidak pernah terduplikasi.

```mermaid
flowchart TB
    subgraph Clients["Klien"]
        W["Website<br/>Blade + Alpine + Tailwind"]
        M["Mobile Apps<br/>(masa depan)"]
    end

    subgraph Laravel["Laravel Backend (satu codebase)"]
        RW["Routes Web<br/>session + CSRF"]
        RA["Routes API v1<br/>Sanctum token"]
        MW["Middleware<br/>Auth · Tenancy · Role"]
        CT["Controllers / Actions"]
        SV["Service Layer<br/>JournalService · ReportService<br/>DepreciationService · TaxCalculationService<br/>ClosingService"]
        PL["Policies / Guards"]
        EL["Eloquent Models<br/>+ Tenant Global Scope"]
    end

    DB[("PostgreSQL<br/>fm_megadata")]

    W --> RW --> MW --> CT --> SV --> EL --> DB
    M --> RA --> MW --> CT
    SV --> PL
```

**Prinsip inti:**

1. **Satu codebase, dua pintu.** Web dan mobile memakai logika bisnis yang identik.
2. **Service layer** memusatkan kalkulasi keuangan (pajak, penyusutan, laporan, tutup buku).
3. **Tenant global scope** otomatis membatasi query ke tenant yang sedang aktif.

---

## 3. Domain Model (ERD)

```mermaid
erDiagram
    TENANT ||--o{ USER : "memiliki"
    TENANT ||--o{ PERIOD : "memiliki"
    TENANT ||--o{ ACCOUNT : "memiliki"
    PLAN ||--o{ TENANT : "berlangganan"

    ACCOUNT ||--o{ ACCOUNT : "induk/anak"
    ACCOUNT ||--o{ JOURNAL_LINE : "dipakai"
    VENDOR ||--o{ JOURNAL : "lawan transaksi"
    TAX_RATE ||--o{ JOURNAL_LINE : "tarif pajak"

    JOURNAL ||--|{ JOURNAL_LINE : "terdiri dari"
    PERIOD ||--o{ JOURNAL : "dikelompokkan"
    USER ||--o{ JOURNAL : "membuat/menyetujui"

    ASSET ||--o{ JOURNAL_LINE : "jurnal penyusutan"
    JOURNAL_TEMPLATE ||--o{ JOURNAL_TEMPLATE_LINE : "terdiri dari"
    JOURNAL_TEMPLATE ||--o{ JOURNAL : "menghasilkan"

    PERIOD ||--o{ RECONCILIATION : "rekonsiliasi dana"
    BANK_RECONCILIATION ||--|{ BANK_RECONCILIATION_ITEM : "terdiri dari"
    TENANT ||--o{ SIGNATORY : "pejabat TTD"
    USER ||--o{ ACTIVITY : "audit log"

    TENANT {
        uuid id
        string name
        string domain
        string status
    }
    USER {
        uuid id
        string role
        uuid tenant_id
    }
    ACCOUNT {
        uuid id
        string code
        enum category
        char normal_balance
        uuid parent_id
    }
    JOURNAL {
        uuid id
        string journal_no
        enum type
        enum status
        uuid period_id
    }
    JOURNAL_LINE {
        uuid id
        decimal debit
        decimal credit
        uuid account_id
    }
```

**Kategori akun** (menentukan posisi di laporan):

| Kategori | Arah saldo normal | Laporan |
|---|---|---|
| `aset` | Debit | Neraca (Aset) |
| `hutang` | Kredit | Neraca (Kewajiban) |
| `ekuitas` | Kredit | Neraca (Ekuitas) |
| `pendapatan` | Kredit | Laba Rugi |
| `biaya_produksi` / `biaya_operasional` | Debit | Laba Rugi |
| `pendapatan_lain` | Kredit | Laba Rugi |
| `beban_lain` | Debit | Laba Rugi |
| `beban_bhp_uso` | Debit | Laba Rugi |

---

## 4. Hierarki Role & RBAC

```mermaid
flowchart TB
    MA["master_admin<br/>level 0<br/>Pemilik Platform SaaS"]
    SA["super_admin<br/>level 1<br/>Tata Kelola Tenant"]
    AD["admin<br/>level 2<br/>Verifikasi Transaksional"]
    OP["operator<br/>level 3<br/>Input Harian"]

    MA --> SA --> AD --> OP

    MA -.->|"bypass semua role<br/>lintas tenant"| MA
```

- Route `role:X` berarti **level minimum X** — role lebih tinggi otomatis lolos.
- **Master admin** melewati semua pengecekan role (akses penuh lintas tenant).
- `canManage($other)`: hanya boleh mengelola user dengan level sama/lebih rendah di tenant sama.
- **Guard super admin terakhir**: super admin aktif terakhir tidak bisa di-demote/nonaktifkan.

**Matriks inti (ringkas):**

| Kemampuan | Master Admin | Super Admin | Admin | Operator |
|---|---|:---:|:---:|:---:|
| Input jurnal draft | ✅ | ✅ | ✅ | ✅ |
| Approve / reject / reversal | ✅ | ✅ | ✅ | ❌ |
| CoA / vendor / pajak / template (CRUD) | ✅ | ✅ | ✅ | 👁 |
| Penyusutan & aset | ✅ | ✅ | ✅ | 👁 |
| Tutup buku / open-close periode | ✅ | ✅ | usul | ❌ |
| User management | ✅ (semua) | ✅ (tenant) | ❌ | ❌ |
| Audit log | ✅ | ✅ | terbatas | ❌ |
| Kelola tenant & plan (SaaS) | ✅ | ❌ | ❌ | ❌ |

> Pemisahan tugas (*segregation of duties*): **pencatat (operator) ≠ pemutus (admin) ≠
> pengatur (super admin) ≠ pemilik platform (master admin)**.

---

## 5. Siklus Hidup Jurnal (Maker-Checker)

```mermaid
stateDiagram-v2
    [*] --> draft: input via form (D = K wajib)
    draft --> approved: admin+ SETUJUI
    draft --> rejected: admin+ TOLAK
    rejected --> draft: revisi (jejak audit log)
    approved --> reversed: jurnal balik (mirror D ↔ K)
    approved --> [*]: masuk saldo & laporan
    reversed --> [*]: saldo dikembalikan
```

**Jenis jurnal:** `opening`, `transaction`, `adjustment`, `closing`, `depreciation`.
**Nomor otomatis:** `J-YYYY-NNNN` (penyesuaian bertanda `-ADJ`).
**Batasan kunci:** jurnal `approved` tidak bisa diedit — hanya *reversal*. Draft pada periode
`closed` ditolak saat tutup buku.

---

## 6. Siklus Hidup Periode Akuntansi

```mermaid
stateDiagram-v2
    [*] --> open: periode baru
    open --> adjustment: ada akrual/koreksi
    adjustment --> closed: TUTUP BUKU
    open --> closed: TUTUP BUKU langsung
    closed --> archived: arsip tahunan
    closed --> open: buka ulang (alasan + log)
```

- Jurnal baru hanya bisa dibuat di periode `open`/`adjustment`
- **Tutup buku** = jurnal penutup otomatis (saldo P&L → ekuitas), lalu status → `closed`.
- `archived` tidak bisa dibuka kembali.

**Alur tutup buku end-to-end:**

```mermaid
flowchart TD
    A[Hari kerja akhir bulan] --> B{Semua draft/rejected beres?}
    B -- tidak --> C[Admin selesaikan draft]
    C --> B
    B -- ya --> D[Input jurnal penyesuaian]
    D --> E[Jalankan penyusutan bulan]
    E --> F[Export laporan bulanan]
    F --> G[SUPER ADMIN: TUTUP BUKU]
    G --> H[Periode = closed, terkunci]
    H --> I[Buka periode bulan berikutnya]
    I --> J[Audit log mencatat semua]
```

---

## 7. Alur Data Keuangan (End-to-End)

```mermaid
flowchart LR
    A[Input Jurnal<br/>Draft D=K] --> B{Keseimbangan OK?}
    B -- tidak --> A
    B -- ya --> C[Approval<br/>admin+]
    C --> D[Buku Besar<br/>mutasi per akun]
    C --> E[Neraca Saldo<br/>TB]
    D --> F[Neraca<br/>Aset = Hutang + Ekuitas]
    E --> F
    D --> G[Laba Rugi<br/>Pendapatan - Beban]
    E --> G
    F --> H[Kertas Kerja<br/>TB + Penyesuaian]
    G --> H
    H --> I[Laporan Resmi<br/>+ TTD + Export]
```

---

## 8. Autentikasi & API (Sanctum)

```mermaid
sequenceDiagram
    participant C as Klien (Web / Mobile)
    participant A as Laravel Auth
    participant S as Sanctum
    participant M as Middleware (Tenant + Role)
    participant R as Resource

    C->>A: POST /api/v1/auth/token (email + password)
    A->>S: verifikasi kredensial
    S-->>C: token (hashed di DB, bisa revoke)
    C->>M: GET /api/v1/journals (Bearer token)
    M->>M: SetTenantContext + EnsureRole
    M-->>C: 401 / 403 jika tidak sah
    M->>R: data tenant terisolasi
    R-->>C: JSON standar
```

**Endpoint inti (`routes/api.php`, prefix `v1`):**

| Metode & Path | Akses |
|---|---|
| `POST /auth/token` | publik (throttle 10/5) |
| `GET /auth/me` · `DELETE /auth/token` | auth |
| `GET/POST /journals` · `GET /journals/{id}` | semua role |
| `POST /journals/{id}/approve\|reject\|reverse` | admin+ |
| `GET /reports/summary\|income-statement\|balance-sheet` | semua role |

**Konvensi respons** — `success`, `data`, `meta` (pagination), `message`; HTTP code benar
tanpa stack trace di production; pagination default 50 (maks 100).

---

## 9. Isolasi Tenant (SaaS)

```mermaid
flowchart TB
    subgraph M["Master Admin (Platform)"]
        P["Platform Dashboard<br/>tanpa konteks tenant"]
        SW["Switch ke tenant X<br/>(session tenant_context_id)"]
    end

    subgraph U["User tenant (non-master)"]
        N["Langsung ke tenant_id<br/>dari user->tenant_id"]
    end

    subgraph DB["Request per query"]
        G["BelongsToTenant trait<br/>Global Scope TenantScope"]
        T["tenant_id di-set otomatis<br/>saat create"]
    end

    M --> SW --> T
    U --> N --> T
    T --> G
```

- **`BelongsToTenant`** trait memasang *global scope* `TenantScope` + auto-isi `tenant_id`.
- **Middleware `SetTenantContext`**: master admin memakai `session('tenant_context_id')`,
  user biasa memakai `user->tenant_id`.
- **`Journal::applyBookBoundary()`** mengeluarkan periode `archived` dari saldo berjalan
  (kecuali periode target itu sendiri diarsipkan).

---

## 10. Perhitungan Otomatis (Excel → Kode)

Seluruh rumus yang tadinya diketik manual di Excel kini dihitung otomatis oleh *service layer*.
Berikut pemetaan rumus Excel ke implementasi PHP.

### 10.1 PPN — Nilai Termasuk Pajak (÷1.11)

**Excel:** `=ROUND(F59/1.11, 2)`
**Kode:** [`TaxCalculationService::splitInclusive()`](../fm-megadata/app/Services/TaxCalculationService.php)

```php
public function splitInclusive(float $amount, float $rate): array
{
    $dpp = round($amount / (1 + $rate), 2);
    $tax = round($amount - $dpp, 2);

    return ['dpp' => $dpp, 'tax' => $tax, 'total' => round($amount, 2)];
}
```

### 10.2 PPN — Tambahan Pajak (×1.11)

**Excel:** `=ROUND(L21*1.11, 2)`
**Kode:** [`TaxCalculationService::addExclusive()`](../fm-megadata/app/Services/TaxCalculationService.php)

```php
public function addExclusive(float $amount, float $rate): array
{
    $tax = round($amount * $rate, 2);
    $total = round($amount + $tax, 2);

    return ['dpp' => round($amount, 2), 'tax' => $tax, 'total' => $total];
}
```

### 10.3 BHP / USO

**Excel:** `=I58*0.0175` (BHP) · `=I58*0.005` (USO)
**Kode:** [`TaxCalculationService::bhpUso()`](../fm-megadata/app/Services/TaxCalculationService.php)

```php
public function bhpUso(float $revenue, ?Carbon $date = null): array
{
    $bhpRate = $this->rateFor('BHP USO', $date) ?? 0.0175;
    $usoRate = $this->rateFor('USO', $date) ?? 0.005;

    $bhp = round($revenue * $bhpRate, 2);
    $uso = round($revenue * $usoRate, 2);

    return [
        'bhp' => $bhp,
        'uso' => $uso,
        'total' => round($bhp + $uso, 2),
        'bhp_rate' => $bhpRate,
        'uso_rate' => $usoRate,
    ];
}
```

### 10.4 Penyusutan Garis Lurus

**Excel:** `=(Harga − NilaiSisa) / MasaManfaat`
**Kode:** [`Asset::straightLineMonthly()`](../fm-megadata/app/Models/Asset.php)

```php
public function straightLineMonthly(): float
{
    return ($this->cost - $this->salvage_value) / $this->useful_life_months;
}
```

Akumulasi penyusutan dihitung dari kredit jurnal penyusutan ber-marker `[KODE-ASET]`
([`DepreciationService`](../fm-megadata/app/Services/DepreciationService.php)).

### 10.5 Neraca (Saldo Normal)

**Rumus:** Aset/aset = Debit − Kredit; hutang/ekuitas = Kredit − Debit
**Kode:** [`ReportController::balanceSheet()`](../fm-megadata/app/Http/Controllers/ReportController.php)

```php
$mapRow = function ($a, string $sign) {
    $balance = $sign === 'D'
        ? (float) $a->total_debit - (float) $a->total_credit
        : (float) $a->total_credit - (float) $a->total_debit;
    // ...
};
```

### 10.6 Laba Rugi

**Rumus:** Pendapatan − Beban Produksi − Beban Operasional − BHP/Uso + Pendapatan Lain − Beban Lain
**Kode:** [`ReportController::incomeStatementData()`](../fm-megadata/app/Http/Controllers/ReportController.php)

```php
return [
    $sumByCategory(['pendapatan'], 'credit'),            // pendapatan usaha
    $sumByCategory(['biaya_produksi'], 'debit'),         // HPP
    $sumByCategory(['biaya_operasional'], 'debit'),      // beban operasional
    $sumByCategory(['pendapatan_lain'], 'credit'),       // pendapatan lain
    $sumByCategory(['beban_lain'], 'debit'),             // beban lain
    $sumByCategory(['beban_bhp_uso'], 'debit'),          // beban BHP USO
];
```

### 10.7 Kertas Kerja (Worksheet)

**Rumus:** TB − penyesuaian periode; Penyesuaian = adjustment + penyusutan; Final = TB + Penyesuaian
**Kode:** [`WorksheetController`](../fm-megadata/app/Http/Controllers/WorksheetController.php)

- Akun **riil** → kolom Neraca; akun **nominal** → kolom Laba Rugi.

### 10.8 Tutup Buku (Closing)

**Kode:** [`ClosingService::closePeriod()`](../fm-megadata/app/Services/ClosingService.php)

- Debit akun pendapatan (saldo kredit), kredit akun beban (saldo debit),
  lalu selisih bersih diposting ke **laba ditahan** (ekuitas).
- Hanya `super_admin`; blokir jika ada draft/rejected; validasi belum ada penutup sebelumnya.

### 10.9 Validasi Keseimbangan Jurnal

**Kode:** [`Journal::isBalanced()`](../fm-megadata/app/Models/Journal.php)

```php
return bccomp((string) $this->journalLines->sum('debit'),
              (string) $this->journalLines->sum('credit'), 2) === 0;
```

---

## 11. Strategi Keamanan

| Lapisan | Implementasi |
|---|---|
| **Autentikasi web** | Session httpOnly, `SameSite=Lax`, throttle 5x/menit |
| **Autentikasi API** | Sanctum token (hashed, revocable) |
| **Otorisasi** | Middleware role → policy → response (default deny) |
| **CSRF** | Proteksi default Laravel untuk seluruh form web |
| **SQL Injection** | Eloquent/Query Builder + parameter binding |
| **XSS** | Escape Blade `{{ }}` + CSP header |
| **Immutability** | Jurnal `approved` hanya bisa *reversal*, bukan edit |
| **Period locking** | Periode `closed` menolak semua transaksi |
| **Segregation of duties** | operator input → admin approve → super admin tutup buku |
| **Balanced enforcement** | Validasi app + constraint DB (D = K) |
| **Presisi uang** | DECIMAL(18,2) — hilangkan float artifact |
| **Audit** | Activity log (susanthos) semua mutasi; API log (user/IP/status) |
| **Register aman** | Hanya master admin yang login platform; user lain didaftarkan master |

---

## 12. Bagan Navigasi & Lisensi Fitur

| Modul | Route utama | Role minimum |
|---|---|---|
| Dashboard | `/dashboard` | operator |
| Input Jurnal | `/journals` | operator |
| Template Jurnal | `/journal-templates` | admin |
| Buku Besar / TB | `/ledger` | operator |
| Laporan Keuangan | `/reports` | operator |
| Kertas Kerja | `/reports/worksheet` | admin |
| Rekonsiliasi | `/reconciliations`, `/bank-reconciliations` | admin |
| Chart of Accounts | `/accounts` | admin (write) |
| Aset & Penyusutan | `/assets` | admin |
| Periode | `/periods` | admin |
| Manajemen Data | `/data-management` | super admin |
| Log Aktivitas | `/audit-logs` | admin |
| **Platform (SaaS)** | `/platform/*` | master admin |