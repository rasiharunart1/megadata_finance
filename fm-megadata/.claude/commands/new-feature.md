---
description: Alur fitur baru - klarifikasi, rencana, cek aturan finance, implementasi, test, update docs
argument-hint: <deskripsi fitur>
---

Fitur baru: **$ARGUMENTS**

Ikuti urutan ini dan berhenti menunggu konfirmasi setelah langkah 2:

1. **Klarifikasi.** Baca `CLAUDE.md`, `docs/PROGRESS.md`, `docs/MODULES.md`. Ajukan pertanyaan seperlunya: siapa pengguna (UMKM / enterprise), data apa, role mana. Ingat prinsip: input transaksi **hanya lewat Jurnal**; fokus pembukuan & arus kas; jangan melebar ke modul aset/industri tanpa diminta.
2. **Rencana.** Tulis rencana singkat: file yang dibuat/diubah, perubahan skema (butuh konfirmasi bila menyentuh tabel keuangan), route, permission, dampak ke laporan, dampak ke kustomisasi/modul di masa depan (`docs/ROADMAP.md` P2).
3. **Cek aturan finance.** Cocokkan dengan `docs/FINANCE_RULES.md` dan ATURAN EMAS di `CLAUDE.md`: tanpa float, jurnal balance, `DB::transaction`, scope tenant, periode, audit log, tarif pajak dari tabel.
4. **Implementasi.** Logika di `app/Services/`, controller tipis, ikuti pola file tetangga. Jalankan `vendor/bin/pint --dirty --format agent`.
5. **Test.** Tulis golden test + edge case + isolasi tenant untuk fitur ini; jalankan hanya test yang relevan dan laporkan hasil sebenarnya.
6. **Dokumentasi.** Perbarui `docs/MODULES.md`, `docs/FINANCE_RULES.md` (bila ada rumus), `docs/DATABASE.md` (bila skema), `docs/CHANGELOG.md`, `docs/PROGRESS.md`; ADR di `docs/decisions/` bila ada keputusan arsitektur.
