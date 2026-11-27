---
description: Akhiri sesi - update CHANGELOG, PROGRESS, dokumen modul, dan sarankan pesan commit
---

Akhiri sesi. Lakukan berurutan:

1. Jalankan `git status` dan `git diff --stat` untuk melihat apa yang berubah di sesi ini.
2. Perbarui `docs/CHANGELOG.md` (bagian "Belum dirilis": Added/Changed/Fixed/Removed, beri tanggal hari ini).
3. Perbarui `docs/PROGRESS.md`: apa yang selesai, sedang dikerjakan, berikutnya, blocker.
4. Perbarui dokumen yang terdampak: `docs/MODULES.md` (status), `docs/FINANCE_RULES.md` (bila rumus/aturan berubah), `docs/DATABASE.md` (bila skema berubah), `docs/audit/FINANCE_AUDIT_REPORT.md` (status temuan). Bila ada keputusan arsitektur, buat ADR di `docs/decisions/`.
5. Bila ada file PHP berubah, jalankan `vendor/bin/pint --dirty --format agent`. Sebutkan test apa yang dijalankan dan hasilnya; jangan mengklaim lulus bila tidak dijalankan.
6. Sarankan pesan commit Conventional Commits, contoh: `fix(finance): pembulatan PPN per baris [FIN-003]`, `docs: ...`, `test(finance): ...`. **Jangan commit** kecuali diminta.
