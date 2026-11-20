# 08 — Security Audit

Method: code review + existing tests. No penetration testing against a running server. No secrets reproduced.

| Area | Finding | Status |
|---|---|---|
| SQL injection | Raw SQL fragments use bindings (`whereRaw('LOWER(name) LIKE ?', [...])`) or constant expressions (`DB::raw('journal_lines.credit - journal_lines.debit')`). `DB::statement($statement)` only in console RLS commands with built-in statements. | No issue found |
| XSS | Blade `{{ }}` escaping by default. Unescaped output: `accounts/index` (static badge HTML), `components/icon` (static SVG paths), `journals/form` `window.existingLines = {!! json_encode(...) !!}` — `json_encode` escapes `/`, so `</script>` cannot break out. | No issue found |
| CSRF | Web routes in `web` middleware group; forms use `@csrf`. API uses bearer tokens. | OK |
| Access control / IDOR | `role:` middleware per route group; models scoped by tenant global scope before route-model binding (middleware priority in `bootstrap/app.php`); covered by `TenantIsolationTest`, `RowLevelSecurityTest`, `RoleHierarchyTest`. | OK |
| Mass assignment | Models use `#[Fillable([...])]`; no `$guarded = []`. | OK |
| File uploads | Tenant/platform logo: `File::image()->types([... 'svg'])->max(2048)`, stored on the public disk. Laravel's `image` rule rejects SVG unless explicitly allowed, so SVG listed in `types` is probably still refused. | NEEDS VERIFICATION (SEC-01, low) |
| Authentication | Login throttled (5 attempts), optional TOTP 2FA, forced password change, super admin can reset but never view passwords. | OK |
| Session | `SESSION_SECURE_COOKIE=true` in `.env.example`; `SESSION_ENCRYPT=false` (default). | Informational |
| Headers | `SecurityHeaders`: CSP (enforce or report-only), `X-Frame-Options: DENY`, HSTS. External script: Leaflet from unpkg (allowed in CSP). | OK |
| Exports | All export routes require `auth`; data comes from tenant-scoped queries; every export is written to the activity log. | OK |
| Internal control | Self-approval possible for all approvers (CTL-01). Approved journals editable in open periods (CTL-02). | See 11 |
| Data leakage between tenants | Tests pass; Postgres RLS available but must be enabled per environment (`php artisan rls:enable`). | Verify RLS is enabled in production (SEC-02) |
| Dependencies | `composer audit` / `npm audit` not run in this audit. | NEEDS VERIFICATION |
