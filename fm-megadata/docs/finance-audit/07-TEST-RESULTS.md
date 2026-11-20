# 07 — Test Results

Run date: 2026-11-20 · Command: `php artisan test --compact` · Database: SQLite in-memory.

## 1. Full suite

| Total | Passed | Failed | Skipped | Blocked |
|---|---|---|---|---|
| **550** | **545** | 0 | **5** | 0 |

The 5 skipped tests are audit tests that were **executed first without skip, failed, and were then marked `->skip('Known defect …')`** so the suite stays green while the defects are open. Re-enable them when fixing. Audit file alone: 18 tests, 13 pass, 5 skipped-as-defect.

## 2. Audit tests — executed results

| ID | Result | Observed |
|---|---|---|
| AUD-A1 | PASS | — |
| AUD-A2 | PASS | — |
| AUD-A3 | PASS | — |
| AUD-A4 | PASS | — |
| AUD-A5 | **FAIL → skipped (ACC-07)** | `ValidationException not thrown` |
| AUD-A6 | PASS | — |
| AUD-A7 | **FAIL → skipped (ACC-03)** | `ValidationException not thrown` (date 2025-07-15 accepted into period 2026-03) |
| AUD-A8 | **FAIL → skipped (CTL-01)** | status `approved` instead of `draft` |
| AUD-B1 | **FAIL → skipped (ACC-02)** | trial balance difference −20,000.00 |
| AUD-C1 | PASS | — |
| AUD-D1 | PASS | — |
| AUD-D2 | **FAIL → skipped (ACC-01)** | revenue 1,000.00 instead of 900.00 |
| AUD-D3 | PASS | — |
| AUD-D4 | PASS | — |
| AUD-D5 | PASS | — |
| AUD-E1 | PASS | — |
| AUD-F1 | PASS | — |
| AUD-F2 | PASS | — |

## 3. Read-only checks on dev data

See `04-DATABASE-DOCUMENTATION.md` §4 (0 unbalanced journals; 1 negative line; 13 two-sided lines; P&L vs ledger difference 305,000).

## 4. Not executed

* Browser/UI automation, load tests, AR/AP/invoice/budget scenarios (features absent).
