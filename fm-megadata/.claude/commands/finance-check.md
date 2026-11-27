---
description: Audit satu modul/fitur terhadap FINANCE_RULES.md dan checklist audit (argumen = nama modul)
argument-hint: <modul atau fitur, mis. "jurnal", "laba rugi", "penyusutan">
---

Audit modul/fitur: **$ARGUMENTS**

Mode **baca saja**: jangan ubah kode aplikasi.

1. Baca `docs/FINANCE_RULES.md` dan `docs/MODULES.md`; temukan file utama modul ini (controller, service, model, route, view, test).
2. Periksa terhadap checklist Fase 2 di `docs/finance-audit/MASTER_PROMPT_FINANCE_AUDIT.md` (bagian A-K) yang relevan: representasi uang & pembulatan, double-entry, integritas & audit trail, periode, AR/AP, pajak, kas/bank, laporan, keamanan & isolasi tenant.
3. Untuk setiap temuan tulis: lokasi `path:baris`, potongan kode singkat, penjelasan awam, **contoh angka** (input → hasil sekarang → seharusnya), keparahan (Critical/High/Medium/Low), rekomendasi, estimasi effort S/M/L.
4. Bila logika bisnis tidak jelas, tandai `❓ PERLU KONFIRMASI`, jangan menebak.
5. Bandingkan dengan temuan lama di `docs/finance-audit/11-BUG-AND-ISSUE-REGISTER.md`; jangan menggandakan yang sudah Fixed, tetapi verifikasi bahwa perbaikannya benar-benar ada di kode.
6. Aturan pajak: tandai "perlu diverifikasi konsultan pajak".
7. Laporkan ringkas di chat; tambahkan ke `docs/audit/FINANCE_AUDIT_REPORT.md` hanya bila diminta.
