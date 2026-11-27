# FM MEGADATA — Instruksi Project untuk AI

> Bagian ini ditulis manual (di luar blok `<laravel-boost-guidelines>` yang dibuat otomatis oleh Boost). Jangan dihapus saat `boost:update`.
> Jaga file ini ringkas. Detail ada di `docs/`.

## Ringkasan project
Aplikasi **pembukuan & manajemen keuangan berbasis SaaS multi-tenant** (awalnya konversi workbook Excel ISP/BUMDes). Target saat ini: **siap pakai untuk UMKM**. Target jangka panjang: **naik ke level enterprise** dan **bisa diperluas dengan fitur/modul kustom**. Karena itu, kode baru harus modular, tidak mengunci asumsi "satu bisnis kecil" (lihat `docs/ROADMAP.md`).

Developer adalah fullstack web developer **tanpa background keuangan**. Jelaskan istilah finance dalam Bahasa Indonesia sederhana + contoh angka (kamus: `docs/FINANCE_GLOSSARY.md`).

**Stack:** PHP 8.3, Laravel 13, Blade + Alpine.js + Tailwind 3 (Vite 8), Chart.js. DB: PostgreSQL (produksi), SQLite (dev/test). Paket: Breeze, Sanctum, spatie/activitylog, dompdf, maatwebsite/excel, Pest 4. Multi-tenancy buatan sendiri (bukan paket).

## Perintah penting
```bash
composer setup                 # install + .env + key + migrate + npm build
composer run dev               # server + vite (php artisan dev)
php artisan migrate
php artisan db:seed            # hanya akun super_admin platform
php artisan db:seed --class=DevExcelSeeder   # data historis untuk verifikasi angka (dev)
php artisan test --compact     # seluruh test (butuh > 2 menit; jalankan di background)
php artisan test --compact --filter=NamaTest # test sempit
vendor/bin/pint --dirty --format agent       # format kode PHP yang berubah
npm run build                  # build frontend
php artisan rls:check          # cek Row Level Security PostgreSQL
```

## Konvensi yang benar-benar dipakai
- **Controller tipis + Service** di `app/Services/` untuk logika finance. Jangan taruh rumus di controller atau Blade.
- Model milik tenant memakai trait `BelongsToTenant` (global scope + auto `tenant_id`). Konteks tenant: `App\Support\TenantContext`.
- Role: `super_admin` (platform) > `admin` > `owner` (hanya lihat). Dijaga middleware `role:xxx` (`EnsureRole`, level minimum).
- Mass assignment memakai atribut `#[Fillable([...])]` di model.
- Pesan error/UI untuk pengguna dalam **Bahasa Indonesia**; nama class/kolom Inggris.
- Audit log lewat spatie activitylog (`activity()->...->log()`), nama log `jurnal` dst.
- Semua input transaksi **hanya lewat Jurnal** (satu pintu). Jangan menambah jalur input paralel.
- Fokus produk: pembukuan & arus kas. Jangan melebar ke modul aset/industri tanpa diminta.

## Struktur & tempat kode baru
| Jenis | Lokasi |
|---|---|
| Logika/rumus finance | `app/Services/` (satu service per domain) |
| Request HTTP | `app/Http/Controllers/` (+ `Api/` untuk `/api/v1`) |
| Model | `app/Models/` (trait di `app/Models/Concerns/`) |
| Helper non-domain | `app/Support/` |
| Excel | `app/Exports/` |
| View | `resources/views/<modul>/`, komponen di `resources/views/components/` |
| Test | `tests/Feature/` (Fase 3 audit: `tests/Feature/Finance/`, `tests/Unit/Finance/`) |
| Dokumentasi | `docs/` |

## ATURAN EMAS FINANCE (wajib)
1. **Uang tidak boleh float.** DB: `DECIMAL(18,2)`. Kode baru di PHP: gunakan BCMath (`bcadd`, `bcsub`, `bcmul`, `bcdiv`) atau string desimal. Kode lama yang masih memakai `(float)` dicatat sebagai temuan audit; jangan menyalinnya ke kode baru.
2. **Setiap jurnal wajib balance** (total debit = total kredit) dan satu baris hanya satu sisi (debit ATAU kredit), nominal tidak negatif.
3. **Jurnal approved tidak dihapus.** Keputusan pemilik: jurnal approved **boleh diedit selama periode `open`/`adjustment`**, dengan log sebelum/sesudah lengkap (CTL-02). Koreksi besar lewat **jurnal pembalik (reversal)**. Jurnal draft boleh dihapus.
4. **Operasi yang menyentuh saldo wajib dalam `DB::transaction()`.**
5. **Setiap query ter-scope tenant.** Jangan memakai `withoutGlobalScopes()` atau `DB::table()` pada tabel bertenant tanpa filter `tenant_id` eksplisit dan alasan tertulis.
6. **Periode `closed`/`archived` tidak menerima transaksi.** Tanggal transaksi harus berada di bulan periode jurnal.
7. **Tarif pajak dari tabel `tax_rates`** (berlaku per tanggal), jangan di-hardcode. Semua aturan pajak: tandai "perlu diverifikasi konsultan pajak".
8. **Backend adalah sumber kebenaran angka.** Hitungan di JS hanya tampilan.
9. **Perubahan rumus finance wajib disertai/diperbarui test-nya** dan `docs/FINANCE_RULES.md`.
10. Jangan membuat/mengubah migration tabel keuangan tanpa konfirmasi pemilik.

## Workflow wajib tiap sesi
1. Baca file ini, `docs/PROGRESS.md`, dan dokumen modul terkait (`docs/MODULES.md`).
2. Fitur finance: cek `docs/FINANCE_RULES.md` dulu.
3. Fitur baru: ikuti `.claude/commands/new-feature.md`. Audit modul: `.claude/commands/finance-check.md`.
4. Selesai: update `docs/CHANGELOG.md`, `docs/PROGRESS.md`, dan dokumen modul yang berubah (`/end-session`).
5. Keputusan arsitektur penting dicatat di `docs/decisions/` (template `0001-template.md`).
6. Jangan mengubah kode aplikasi pada Fase 0-3 audit; perbaikan hanya di Fase 4 setelah persetujuan.

## Peta dokumentasi
| File | Fungsi |
|---|---|
| `docs/ARCHITECTURE.md` | Arsitektur, multi-tenancy, alur transaksi → jurnal → laporan |
| `docs/DATABASE.md` | Tabel, kolom uang, relasi, ERD |
| `docs/MODULES.md` | Daftar modul, file utama, route, status |
| `docs/FINANCE_RULES.md` | Aturan & rumus finance resmi (sumber kebenaran) |
| `docs/FINANCE_GLOSSARY.md` | Kamus istilah finance untuk developer |
| `docs/PROGRESS.md` | Status pengerjaan terkini |
| `docs/CHANGELOG.md` | Riwayat perubahan |
| `docs/ROADMAP.md` | Backlog & arah (UMKM → enterprise, modul kustom) |
| `docs/TESTING.md` | Cara test & strategi test finance |
| `docs/decisions/` | ADR (keputusan arsitektur) |
| `docs/finance-audit/` | Audit lama (ACC/CTL/DATA-xx) + master prompt audit |
| `docs/audit/` | Laporan audit baru (`FINANCE_AUDIT_REPORT.md`, dibuat di Fase 2) |
| `docs/deploy/` | Panduan deploy (Ubuntu/aaPanel, RLS) |

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
