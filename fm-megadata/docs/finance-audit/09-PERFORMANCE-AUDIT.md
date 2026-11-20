# 09 — Performance Audit

Method: code and index review. **No load test or query timing was performed**; items are risks, not measured bottlenecks.

| ID | Observation | Evidence | Recommendation | Priority |
|---|---|---|---|---|
| PERF-01 | `journal_lines` has no index on `journal_id` alone (Postgres does not index FKs automatically). Loading a journal's lines and the cascade delete scan by `journal_id`. | `pg_indexes`: only (account_id, journal_id), tenant_id | Add `index('journal_id')` | Medium (cheap) |
| PERF-02 | Reports recompute from all journal lines on every request (no balance snapshots). Balance sheet runs two full `withSum` passes (current + prior year); dashboard runs ~8 queries and polls every 30 s per open tab. | ReportController, DashboardController | Fine at current size; consider cached period balances after closing, and a longer poll interval | Low |
| PERF-03 | `LedgerService::sections()` loads every line in the range into memory; a full-year PDF/Excel for a large tenant can be heavy (DomPDF especially). | LedgerService | Stream Excel (`FromQuery`/chunk) and cap PDF range or queue it | Low/Medium |
| PERF-04 | Dev server runs without OPcache. | earlier measurement during development | Enable OPcache in production PHP | Medium (ops) |
| — | N+1: journal list eager-loads period/creator/approver and counts lines; dashboard recent/pending lists eager-load creator/period. | JournalController::index, DashboardController | No N+1 found in reviewed paths | — |
| — | Indexes present: journals (period_id,status), transaction_date, (tenant_id, journal_no); accounts (tenant_id, code), category. | pg_indexes | OK | — |
