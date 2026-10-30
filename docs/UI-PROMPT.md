# Prompt AI — Generate UI Aplikasi Keuangan Megadata ISP

> ⚠️ **SUPERSEDED**: dokumen ini digantikan [UI-ONE-PROMPT.md](UI-ONE-PROMPT.md) (satu prompt → satu file HTML, palet brand cyan-biru, data real seeder). Konten di bawah dipertahankan sebagai referensi historis era "Pusko ISP" (sebelum rebrand Megadata 27 Okt 2026).

> Cara pakai: salin **Prompt Master** (§2) ke AI pilihan (v0.dev, Claude, ChatGPT, Cursor, atau Copilot chat) untuk generate design system + semua halaman. Atau pakai **prompt per-halaman** (§4) untuk generate bertahap. Sesuaikan kalimat pembuka sesuai tool.

---

## 1. Konteks Singkat (untukmu, bukan untuk AI)

- Stack final: **Laravel 13 + Blade + Tailwind CSS (Breeze)** — minta output HTML/Blade + Tailwind, bukan React, jika tool mendukung pilihan.
- Bahasa UI: **Bahasa Indonesia** formal tapi ramah.
- Format angka: **Indonesia** — `Rp 1.234.567,89` (titik ribuan, koma desimal).
- 3 role: Super Admin, Admin, Operator — menu & tombol berbeda per role.

---

## 2. PROMPT MASTER (copy-paste)

```text
Buat desain UI lengkap (HTML + Tailwind CSS, siap dipakai di Laravel Blade)
untuk aplikasi web manajemen keuangan internal perusahaan ISP independen
bernama "Megadata ISP". Bahasa antarmuka: Bahasa Indonesia. Format mata uang:
Rupiah gaya Indonesia (Rp 1.234.567,89 — titik ribuan, koma desimal).

=== KONTEKS BISNES ===
Aplikasi mengganti pengelolaan keuangan manual Excel. Pengguna internal saja
(3 role), tidak ada halaman publik. Data nyata: 154 akun COA, 145 jurnal,
transaksi jutaan hingga miliaran Rupiah, laporan keuangan bulanan
(Neraca & Laba Rugi). Aplikasi harus terasa profesional seperti software
akuntansi (setara Accurate/Mekari Jurnal) tapi sederhana: padat, cepat,
tanpa dekorasi berlebihan.

=== ROLE & HAK AKSES ===
- Super Admin: semua akses (user management, setting, audit log, tutup buku).
- Admin: transaksi & laporan penuh, approve jurnal, tanpa user management.
- Operator: input draft jurnal, lihat laporan ringkas, tanpa approve.
UI harus menyembunyikan menu/tombol yang tidak boleh diakses role tersebut.

=== DESIGN SYSTEM ===
- Layout: sidebar kiri gelap (collapsible di mobile) + area konten terang.
- Warna: primary emerald-600 (identitas BUMDES/hijau), background slate-50,
  teks slate-800, sidebar slate-900. Aksen semantik:
  * Debit (D) = emerald, Kredit (K) = rose (konsisten di semua tabel).
  * Status jurnal: draft=amber, approved=emerald, rejected=rose,
    reversed=slate.
  * Status periode: open=emerald, adjustment=sky, closed=slate,
    archived=slate-400.
- Tipografi: font sans modern (Inter/system), angka pakai font tabular
  (tabular-nums) agar kolom rata.
- Komponen inti: card ringan (rounded-xl, ring-1 ring-slate-200, tanpa
  shadow berat), tabel padat dengan baris hover, badge status kecil,
  tombol utama emerald + tombol sekunder putih ber-ring, form input
  konsisten, empty state dengan ikon + CTA, flash message toast di atas.
- Angka besar di dashboard/kartu: bold, dengan label kecil uppercase
  tracking-wide di atasnya.
- Semua tabel keuangan: kolom angka rata kanan, header kolom kecil
  uppercase, baris total di bawah dengan border-top double.

=== STRUKTUR MENU (SIDEBAR) ===
1. Dashboard
2. Transaksi: Jurnal, Template Transaksi
3. Laporan: Buku Besar, Neraca Saldo, Laba Rugi, Neraca, Kertas Kerja
4. Penutupan: Periode & Tutup Buku
5. Aset: Register Aset & Penyusutan
6. Master Data: Chart of Accounts, Vendor, Rate Pajak
7. Sistem: Manajemen User, Audit Log, Pengaturan
(Super Admin melihat semua; Operator hanya 1, 2, 3-ringkas, 6-lihat.)

=== HALAMAN YANG HARUS DIBUAT ===

H1. LOGIN — halaman terpusat, logo "Megadata ISP | Keuangan", kartu putih,
    field email+password, tombol masuk emerald, footer versi aplikasi.

H2. DASHBOARD — 4 kartu angka atas: Total Kas & Bank, Laba Rugi Bulan Ini,
    Piutang Usaha, Hutang Usaha (angka contoh realistis miliaran).
    Grafik garis 12 bulan: Pendapatan vs Biaya (Chart.js, warna emerald vs
    rose). Panel "Jurnal Menunggu Persetujuan" (tabel 5 baris: nomor
    J-2025-0012, tanggal, deskripsi, total, tombol Approve/Tolak).
    Panel "5 Transaksi Terakhir".

H3. DAFTAR JURNAL — filter bar atas (periode dropdown, status dropdown,
    pencarian nomor/deskripsi). Tabel: Nomor (J-2025-0003), Tanggal,
    Deskripsi, Tipe (umum/penyesuaian/penutup/pembukaan), Total, Status
    badge, aksi (lihat/approve/tolak/balik). Tombol "+ Jurnal Baru"
    emerald. Pagination.

H4. FORM JURNAL (halaman terpenting — buat detail) — header: periode
    (dropdown), tanggal (date picker), deskripsi umum, tipe jurnal.
    Tabel baris dinamis: Akun (dropdown searchable dengan kode+nama,
    contoh "1-10100 — Kas di Bank BRI"), Deskripsi baris, Debit, Kredit,
    tombol hapus baris. Tombol "+ Tambah Baris". Baris total di bawah:
    Total Debit, Total Kredit, indikator selisih (hijau "Seimbang 0"
    atau merah "Selisih Rp 250.000,00"). Tombol: Simpan Draft (putih),
    Simpan & Ajukan (emerald), Batal. Panel kecil "Kalkulator PPN":
    input DPP → tampil PPN 11% + total, tombol "isi ke baris".
    Opsi "Gunakan Template" di atas form.

H5. DETAIL JURNAL — header nomor+status+deskripsi, info pembuat/
    approver/timestamp, tabel baris D/K, total, timeline status
    (dibuat → diajukan → disetujui/ditolak), tombol aksi sesuai role
    (Approve, Tolak dengan alasan, Buat Jurnal Balik, Cetak).

H6. TEMPLATE TRANSAKSI — grid kartu template (nama, jumlah baris,
    tipe rasio/nominal), tombol pakai, CRUD.

H7. BUKU BESAR — pemilih akun (searchable) + rentang periode. Tabel:
    Tanggal, Nomor Jurnal, Deskripsi, Debit, Kredit, Saldo Berjalan
    (running balance). Baris pertama "Saldo Awal". Baris akhir
    "Saldo Akhir" bold. Total mutasi D/K di bawah.

H8. NERACA SALDO — tabel semua akun ber-saldo: Kode, Nama, Saldo Awal
    (D/K terpisah atau kolom signed), Mutasi D, Mutasi K, Saldo Akhir.
    Baris total D=K di bawah (border double).

H9. LABA RUGI — header pilih periode + tombol Export Excel/PDF.
    Struktur bertingkat sesuai kategori: Pendapatan Usaha (4-xxxx),
    Pendapatan Lain (5-xxxx), Biaya Usaha (6-xxxx), Biaya Umum &
    Administrasi (7-xxxx), Biaya BUMDES (8-xxxx), BHP USO (9-xxxx).
    Baris akhir: "Laba/Rugi Bersih" besar bold (hijau jika laba,
    merah jika rugi). Indentasi per level akun.

H10. NERACA — dua bagian: AKTIVA (Aktiva Lancar, Aktiva Tetap &
     Akumulasi Penyusutan) dan PASIVA (Hutang, Ekuitas). Total Aktiva
     besar di bawah kiri, Total Pasiva di bawah kanan, harus sama.
     Opsi toggle "Disesuaikan" (memasukkan jurnal penyesuaian).

H11. KERTAS KERJA PENYESUAIAN — tabel lebar: Kode Akun, Nama,
     Saldo Awal D/K, Penyesuaian D/K, Saldo Akhir D/K (6 kolom angka).

H12. PERIODE & TUTUP BUKU — daftar periode (Okt 2025, Sep 2025, ...)
     dengan status badge + aksi. Wizard tutup buku 3 langkah:
     (1) Ringkasan laba rugi periode, (2) Preview jurnal penutup
     (P&L → ekuitas), (3) Konfirmasi dengan peringatan "tidak bisa
     dibatalkan".

H13. REGISTER ASET & PENYUSUTAN — tabel aset: Nama, Kategori
     (Data Center/POP, Jaringan, Homepass, Peralatan Kantor, Aset Tak
     Berwujud, Kendaraan, Pendirian), Qty, Harga Satuan, Total, Masa
     Manfaat (bulan), Penyusutan/Bulan, Akumulasi, Nilai Buku.
     Tombol "Buat Jurnal Penyusutan Bulan Ini".

H14. CHART OF ACCOUNTS — tree view 154 akun, 9 kategori root
     (1 Aset, 2 Hutang, 3 Ekuitas, 4 Pendapatan Usaha, 5 Pendapatan
     Lain, 6 Biaya Usaha, 7 Biaya Umum & Adm, 8 Biaya BUMDES,
     9 BHP USO). Baris: kode monospace, nama, tipe, saldo berjalan,
     tombol expand/collapse. Aksi tambah anak/nonaktif (admin+).

H15. VENDOR — tabel: nama, tipe (upstream/supplier/lainnya), akun
     hutang terhubung, kontak, status.

H16. RATE PAJAK — tabel: nama (PPN, BHP USO, USO), rate (11%,
     0,0175, 0,005), berlaku sejak, status aktif.

H17. MANAJEMEN USER (super admin) — tabel: nama, email, role badge,
     status aktif, terakhir login, aksi edit/nonaktifkan/reset password.
     Form user: nama, email, role dropdown, password.

H18. AUDIT LOG — filter (user, aksi, rentang tanggal). Tabel: waktu,
     user, aksi (menyetujui jurnal J-2025-0003, menambah akun 1-10500,
     mengubah user), perubahan lama→baru.

H19. PENGATURAN — identitas perusahaan (nama, alamat, logo untuk
     kop laporan), format laporan (blok tanda tangan: nama jabatan,
     nama penanda tangan), backup database (tombol unduh).

=== CONTOH DATA REALISTIS (pakai di mockup) ===
- Akun: 1-10001 Kas, 1-10004 BRI 007701001869305,
  4-40101 Pendapatan Broadband, 5-50202.6 Biaya Upstream, 2-20103 Hutang
  Upstream, 3-30001 Tambahan Modal Disetor.
- Jurnal: J-2025-0003 "Pembayaran Upstream Okt 2025" total
  Rp 1.250.000.000,00; J-2025-0007 "Tagihan Internet Pelanggan" total
  Rp 890.500.000,00.
- Angka dashboard: Kas & Bank Rp 6.987.132.220,40; Laba bulan
  Rp 140.882.129,75; Piutang Rp 1.234.567.890,00; Hutang
  Rp 7.128.673.339,24.

=== KETENTUAN OUTPUT ===
- HTML lengkap per halaman + Tailwind CSS (CDN boleh untuk mockup).
- Responsif: sidebar collapse jadi hamburger di <lg, tabel scroll
  horizontal di mobile.
- Aksesibilitas: label form, kontras cukup, focus ring jelas.
- Konsisten: komponen sama (badge, card, tabel) di semua halaman.
- Jangan pakai gambar/foto; ikon dari Lucide atau Heroicons (SVG inline).
```

---

## 3. Variasi Pembuka per Tool

| Tool | Kalimat pembuka ganti jadi |
|---|---|
| v0.dev | "Generate a complete React + Tailwind UI..." (v0 hanya React — pakai hasilnya sebagai referensi visual, bukan kode final) |
| Claude/ChatGPT | Prompt master apa adanya |
| Copilot (di repo Laravel) | Tambah: "Output sebagai Blade components + views di struktur Laravel, pecah per halaman" |

---

## 4. Prompt Per-Halaman (jika generate bertahap)

Pakai §2 Design System + §2 Konteks sebagai preambel, lalu tambahkan blok halaman yang diinginkan (H1–H19). Contoh untuk halaman terpenting:

### 4.1 Form Jurnal (prioritas #1)

```text
[Blok Konteks + Design System dari Prompt Master]

Buat SATU halaman: FORM JURNAL (H4) dengan detail penuh — tabel baris
dinamis dengan dropdown akun searchable, kolom Debit/Kredit, baris total
dengan indikator selisih real-time, kalkulator PPN 11%, pilihan template.
Fokus: kegunaan input cepat untuk operator akuntansi (keyboard-friendly,
tab order logis). Berikan juga versi mobile-nya.
```

### 4.2 Laporan Laba Rugi (prioritas #2)

```text
[Blok Konteks + Design System]

Buat SATU halaman: LABA RUGI (H9) — struktur bertingkat 6 kategori,
indentasi level, baris total per kategori, angka rata kanan tabular-nums,
Laba/Rugi Bersih besar di bawah, tombol Export Excel & PDF, toggle
"Disesuaikan". Pakai contoh data realistis dari Prompt Master.
```

---

## 5. Checklist Hasil UI (sebelum diterima)

- [ ] Semua angka format Indonesia (Rp + koma desimal)
- [ ] Kolom Debit/Kredit warna konsisten (emerald/rose)
- [ ] Badge status jurnal & periode sesuai palet
- [ ] Sidebar 7 grup menu sesuai struktur
- [ ] Tabel keuangan: angka rata kanan, baris total border double
- [ ] Responsif mobile (sidebar hamburger)
- [ ] Tidak ada menu/tombol admin muncul untuk operator
- [ ] Empty state ada untuk tabel kosong
