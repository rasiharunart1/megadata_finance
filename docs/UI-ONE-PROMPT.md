# One Prompt — Generate HTML Mockup Full Feature (Acuan UI Frontend)

> **Cara pakai**: salin SELURUH blok prompt di §1 ke AI (Claude, ChatGPT, Copilot Chat, Cursor, v0.dev) dalam SATU pesan. Hasilnya: satu file HTML mandiri berisi semua halaman aplikasi sebagai acuan visual implementasi Blade.
> **Dokumen ini menggantikan palet warna [UI-PROMPT.md](UI-PROMPT.md)** (emerald → brand cyan-biru hasil ekstraksi warna logo lama Puskomedia: #2080C0 → #48B8E8, hue 190–210°, tanpa warna gelap lain — palet dipertahankan untuk brand Megadata).
> Ekstraksi warna logo 27 Okt 2026: background putih 90,6%; piksel berwarna terkonsentrasi di hue 190–210° (cyan-biru); tidak ada hitam/abu gelap — logo ber karakter terang & bersih.
> **Rebrand 27 Okt 2026**: aplikasi kini **MEGADATA ISP Finance Management** — sudah lepas dari PT Puskomedia. Wordmark berubah PUSKOMEDIA → MEGADATA; palet cyan-biru tetap.
> **Sinkron 27 Okt 2026 (malam)**: matriks role, tombol aksi jurnal (revisi rejected, edit draft), wizard tutup buku (eksekusi super admin + blokir draft menggantung), dan rate pajak (admin boleh edit) sudah disesuaikan dengan 7 keputusan final [WORKFLOW-ROLES.md](WORKFLOW-ROLES.md) §9.

---

## 1. THE ONE PROMPT (copy-paste utuh)

```text
Buat SATU file HTML mandiri (self-contained) bernama megadata-finance-ui.html:
mockup UI referensi LENGKAP untuk aplikasi keuangan internal "MEGADATA
ISP Finance Management" (FM Megadata). Semua halaman
aplikasi ada di dalam satu file ini, dinavigasi via sidebar. File ini akan
dibaca manusia sebagai acuan implementasi Laravel Blade — kode harus rapi,
berkomentar per bagian halaman. Bahasa UI: Bahasa Indonesia. Format uang:
Rupiah Indonesia (Rp 1.234.567,89 — titik ribuan, koma desimal).

=== BRAND & PALET WARNA (EKSAK DARI LOGO — JANGAN UBAH) ===
Logo perusahaan: wordmark "MEGADATA" + ikon gelombang sinyal, gradient
cyan-biru di atas putih. Palet aplikasi (definisikan sebagai CSS variables
DAN custom colors Tailwind config):
- brand-950 #081C30, brand-900 #0E2A42  → sidebar background, heading sidebar
- brand-700 #1B6FA8                     → link, teks menu aktif, hover
- brand-600 #2080C0                     → PRIMARY: tombol utama, ikon aktif,
                                         garis aktif, focus ring, chart garis 1
- brand-500 #38A0D8, brand-400 #48B8E8  → aksen, chart garis 2, progress
- brand-100 #D9EDF8                     → bg badge info, baris tabel terpilih
- brand-50  #EFF7FC                     → bg halaman tipis, kartu info
- Netral: bg halaman #F7FAFC, kartu putih, teks utama #1E293B, teks sekunder
  #64748B, border #E2E8F0.
- Semantik (HANYA utk status & Debit/Kredit — dilarang dipakai dekorasi):
  Debit #047857, Kredit #BE123C,
  draft: teks #B45309 bg #FEF3C7, approved: teks #047857 bg #D1FAE5,
  rejected: teks #BE123C bg #FFE4E6, reversed: teks #475569 bg #E2E8F0,
  periode open=approved, adjustment: teks #0369A1 bg #E0F2FE,
  closed/archived=reversed.

=== ANTI-SLOP (LARANGAN KERAS — BACA DULU) ===
Estetika target: software akuntansi profesional (Xero, Mekari Jurnal,
Accurate) — padat, presisi, tenang. BUKAN template SaaS generik.
DILARANG: gradient ungu/biru-ungu generik, glassmorphism, blob/wave
dekoratif, emoji sebagai ikon, lorem ipsum, hero section besar, shadow
besar, border-radius > 12px, dark-mode toggle, animasi berlebihan,
kartu gradien warna-warni, ilustrasi karakter.
WAJIB: warna brand HANYA untuk tombol utama, menu aktif, link, focus.
Sisanya netral putih/slate. Hierarki visual dari tipografi & spasi,
bukan dari warna. Angka selalu tabular-nums rata kanan. Kode akun pakai
font mono. Baris total akuntansi pakai border-top: 3px double (konvensi
pembukuan). Ikon: Lucide (CDN, lucide.createIcons()), stroke 1.5,
ukuran 16-18px — tidak pakai set ikon lain, tidak pakai gambar/foto.
Logo di aplikasi: buat SVG inline sederhana meniru karakter logo
(gelombang/sinyal cyan-biru + teks "MEGADATA" bold) — jangan file eksternal.

=== TIPOGRAFI & KERANGKA ===
- Font: IBM Plex Sans (UI) + IBM Plex Mono (kode akun, nomor jurnal) via
  Google Fonts. Angka: font-variant-numeric: tabular-nums.
- Layout: sidebar kiri fixed 260px (bg brand-900, teks putih/slate-300,
  menu aktif = bg brand-600/15 + teks putih + border-left 3px brand-400)
  + topbar (judul halaman, role switcher demo, avatar inisial) + konten
  max-w-[1200px] p-6.
- Responsif: sidebar jadi hamburger drawer di <lg; tabel scroll horizontal.
- Aksesibilitas: label form eksplisit, focus-visible ring brand-600,
  kontras AA, tombol punya teks (bukan ikon saja) untuk aksi utama.
- Navigasi: vanilla JS — item menu data-page → toggle section
  id="page-..." (semua section .hidden kecuali aktif), update judul topbar,
  set class aktif. Login tampil pertama; tombol "Masuk" → dashboard.
- Role switcher demo di topbar (dropdown Super Admin/Admin/Operator):
  menyembunyikan menu & tombol sesuai matriks di bawah (mockup tetap satu
  file, hanya visibility).

=== MATRIKS ROLE (untuk role switcher) ===
- Super Admin: semua menu & aksi.
- Admin: semua KECUALI Manajemen User & Pengaturan; tombol approve/reverse
  aktif; rate pajak bisa diedit; di Periode & Tutup Buku tombol eksekusi
  "Tutup Buku" disembunyikan (admin hanya "Usulkan Tutup Buku" —
  eksekusi oleh super admin).
- Operator: Dashboard, Jurnal (input draft saja — termasuk jurnal
  penyesuaian; tombol approve/reverse disembunyikan; bisa revisi jurnal
  rejected jadi draft), Template (pakai saja), Laporan (ringkas),
  Master Data (lihat). TANPA: Periode & Tutup Buku, Aset, Sistem.

=== STRUKTUR MENU SIDEBAR ===
1. Dashboard
2. Transaksi: Jurnal, Template Transaksi
3. Laporan: Buku Besar, Neraca Saldo, Laba Rugi, Neraca, Kertas Kerja
4. Penutupan: Periode & Tutup Buku
5. Aset: Register Aset & Penyusutan
6. Master Data: Chart of Accounts, Vendor, Rate Pajak
7. Sistem: Manajemen User, Audit Log, Pengaturan
Grup menu = label kecil uppercase slate-500; item = ikon Lucide + teks.

=== HALAMAN (19 section — beri komentar HTML jelas per halaman) ===

H1 LOGIN — halaman terpusat bg brand-50. Kartu putih ring-1 ring-slate-200
rounded-xl max-w-sm: logo SVG di atas, judul "Masuk — Megadata Finance",
field Email + Password (label di atas, input rounded-lg border-slate-300
focus:ring brand-600), tombol "Masuk" full bg brand-600. Kotak demo kecil
di bawah: 3 akun uji (superadmin@megadata.local / admin@megadata.local /
operator@megadata.local) — klik mengisi field otomatis. Footer versi v1.0.

H2 DASHBOARD — 4 kartu KPI (putih ring-1, label kecil uppercase
tracking-wide slate-500, angka 2xl bold tabular): Total Kas & Bank
Rp 6.987.132.220,40; Laba Rugi Bulan Ini Rp 140.882.129,75 (hijau);
Piutang Usaha Rp 1.234.567.890,00; Hutang Usaha Rp 7.128.673.339,24.
Grafik garis Chart.js 12 bulan "Pendapatan vs Biaya" (brand-600 vs
#BE123C, grid #E2E8F0 tipis, tooltip format Rupiah). Panel "Jurnal
Menunggu Persetujuan": tabel 5 baris (J-2025-0012 "Pembayaran Gaji Okt"
Rp 185.500.000,00 dst.) + tombol kecil Setujui (brand) / Tolak (outline
merah). Panel "5 Transaksi Terakhir" (nomor, tanggal, deskripsi, total,
status badge).

H3 DAFTAR JURNAL — filter bar: dropdown Periode (Okt 2025, Sep 2025...),
dropdown Status, dropdown Tipe, input cari. Tombol "+ Jurnal Baru"
bg brand-600. Tabel padat: Nomor (mono), Tanggal, Deskripsi, Tipe,
Total (rata kanan), Status badge, Aksi (ikon mata/edit-saat-draft/
pulang-balik/check/x sesuai status). Data real: J-2025-0003 "Pembayaran Upstream Okt 2025"
Rp 1.250.000.000,00 approved; J-2025-0007 "Tagihan Internet Pelanggan"
Rp 890.500.000,00 approved; J-2025-0012 draft; J-2025-0002-ADJ
"Penyesuaian Okt 2025" Rp 2.544.208.065,82 adjustment; J-2023-0001-OB
"Saldo Awal 2025" Rp 18.557.935.539,57 opening. Pagination bawah.

H4 FORM JURNAL (halaman terpenting — buat paling detail) — header form:
dropdown Periode, date Tanggal, input Deskripsi Umum, dropdown Tipe
(umum/penyesuaian), pemilih "Gunakan Template". Tabel baris dinamis:
kolom Akun (input searchable — mockup: select berisi "1-10001 — Kas",
"1-10004 — BRI 007701001869305", "4-40101 — Pendapatan Broadband",
"5-50202.6 — Biaya Upstream", "2-20103 — Hutang Upstream",
"3-30001 — Tambahan Modal Disetor"), Deskripsi baris, Debit, Kredit (input angka
rata kanan tabular), tombol hapus baris (ikon trash). Tombol "+ Tambah
Baris" (outline). Footer tabel: Total Debit, Total Kredit, indikator
selisih — badge hijau "Seimbang" atau merah "Selisih Rp 250.000,00".
Panel samping "Kalkulator PPN": input DPP → output PPN 11% + Total,
tombol "Isi ke Baris". Tombol bawah: Simpan Draft (putih ring),
Simpan & Ajukan (brand-600), Batal (teks). Keyboard-friendly: urutan
tab logis, Enter di baris terakhir menambah baris (mockup: cukup
tunjukkan struktur).

H5 DETAIL JURNAL — header: nomor mono + badge status + deskripsi; meta
grid (Dibuat oleh: Operator A, 27 Okt 2026 09:14; Disetujui oleh:
Admin B, 27 Okt 2026 13:02). Tabel baris D/K rata kanan + total
double-rule. Timeline vertikal kecil (Dibuat → Diajukan → Disetujui,
atau Dibuat → Diajukan → Ditolak → Direvisi → Disetujui)
dengan titik brand-600. Tombol aksi: Setujui/Tolak (admin+), Buat Jurnal
Balik (admin+), Revisi & Ajukan Ulang (tampil saat status rejected,
semua operator), Edit (tampil saat status draft, semua operator),
Cetak/Export (dropdown xlsx/PDF).

H6 TEMPLATE TRANSAKSI — grid kartu 6 template (putih ring-1): "Bayar
Upstream" (3 baris, nominal), "PPN Keluaran 11%" (rasio), "PPN Masukan
11%" (rasio), "Gaji Karyawan" (nominal), "Listrik & Operasional"
(nominal), "Pendapatan Internet" (3 baris, rasio). Tiap kartu: nama,
badge tipe, jumlah baris, tombol "Pakai" (brand) + ikon edit/hapus
(admin+). Tombol "+ Template Baru".

H7 BUKU BESAR — baris kontrol: pemilih Akun (searchable, default
1-10004 BRI 007701001869305) + rentang periode + tombol Export. Tabel:
Tanggal, Jurnal (mono), Deskripsi, Debit, Kredit, Saldo Berjalan.
Baris pertama "Saldo Awal" italic; baris akhir "Saldo Akhir" bold
double-rule; subtotal mutasi D/K. 8-10 baris contoh realistis.

H8 NERACA SALDO — tabel: Kode (mono), Nama Akun, Saldo Awal D, Saldo
Awal K, Mutasi D, Mutasi K, Saldo Akhir D, Saldo Akhir K (8 kolom angka
rata kanan, header kecil uppercase). ±15 akun contoh. Baris total
D=K double-rule + badge hijau "Seimbang".

H9 LABA RUGI — header: dropdown periode + toggle "Disesuaikan" + tombol
Export Excel & PDF (outline). Struktur bertingkat sesuai kategori akun:
Pendapatan Usaha (4-xxxx), Pendapatan Lain (5-xxxx), Biaya Usaha (6-xxxx),
Biaya Umum & Adm (7-xxxx), Biaya BUMDES (8-xxxx), BHP USO (9-xxxx).
Indentasi per level, subtotal per kategori, angka rata kanan tabular.
Baris akhir "Laba/Rugi Bersih" besar bold hijau Rp 140.882.129,75.

H10 NERACA — layout dua kolom: kiri AKTIVA (Aktiva Lancar, Aktiva Tetap,
Akumulasi Penyusutan tampil dalam kurung merah), kanan PASIVA (Hutang,
Ekuitas). Total Aktiva Rp 6.987.132.220,40 = Total Pasiva, keduanya
bold double-rule + badge "Balance". Toggle "Disesuaikan".
Toggle "Komparatif YoY": saat aktif, tiap baris tampil 3 kolom tambahan
(Saldo Tahun Lalu, Selisih, % Perubahan) — selisih naik hijau, turun
merah; jika tahun lalu belum ditutup buku, area komparatif tampil hint
"Tutup buku tahun sebelumnya untuk perbandingan" (ikon info).

H11 KERTAS KERJA — tabel lebar scroll horizontal: Kode, Nama, Saldo Awal
D/K, Penyesuaian D/K, Saldo Akhir D/K (6 kolom angka). Total per kolom
double-rule.

H12 PERIODE & TUTUP BUKU — daftar periode (Nov 2025 open, Okt 2025
closed, Sep 2025 closed, ... 2023 archived) dengan badge status + aksi.
Wizard tutup buku 3 langkah dalam kartu: (1) Ringkasan laba rugi periode,
(2) Preview jurnal penutup (P&L → ekuitas, tabel kecil), (3) Konfirmasi
dengan kotak peringatan kuning "Tindakan ini tidak dapat dibatalkan" +
tombol "Tutup Buku" merah (hanya super admin; admin hanya tombol
"Usulkan Tutup Buku"). Stepper 1-2-3 di atas. Jika masih ada jurnal
draft/rejected di periode: tampilkan KOTAK MERAH berisi daftar jurnal
menggantung + tombol Tutup Buku disabled dengan teks "Proses semua
draft/rejected dulu".

H13 REGISTER ASET & PENYUSUTAN — tabel aset agregat per kategori (sesuai
Excel): Nama, Kategori (Data Center/POP, Jaringan, Homepass, Peralatan
Kantor, Aset Tak Berwujud, Kendaraan, Pendirian), Tanggal Perolehan +
badge kecil "estimasi", Nilai Perolehan, Masa Manfaat (bln),
Penyusutan/Bulan (±Rp 602.083), Akumulasi, Nilai Buku. Tombol "Buat
Jurnal Penyusutan Bulan Ini" (brand). Catatan kecil: data agregat
dari file Excel, tanggal perolehan estimasi.

H14 CHART OF ACCOUNTS — tree view 9 kategori root (1 Aset, 2 Hutang,
3 Ekuitas, 4 Pendapatan Usaha, 5 Pendapatan Lain, 6 Biaya Usaha, 7 Biaya
Umum & Adm, 8 Biaya BUMDES, 9 BHP USO) + anak 2 level. Baris: chevron
expand, kode mono, nama, tipe (D/K), saldo berjalan rata kanan. Beberapa
akun nyata: 1-10001 Kas, 1-10751 Akum. Penyusutan Data
Center/POP, 2-20103 Hutang Upstream. Tombol "+ Akun" (admin+).

H15 VENDOR — tabel 6 vendor: Nama, Tipe (upstream/supplier/lainnya
badge), Akun Hutang Terhubung (mono), Kontak, Status. Tombol "+ Vendor".

H16 RATE PAJAK — tabel: PPN 11% (berlaku 1 Apr 2022), BHP USO 0,0175,
USO 0,005 — kolom Nama, Rate, Berlaku Sejak, Status aktif. Tombol edit
(admin+; operator lihat saja).

H17 MANAJEMEN USER — tabel: Nama, Email, Role badge (super admin=brand,
admin=sky, operator=slate), Status aktif, Terakhir Login, aksi
edit/nonaktifkan/reset password. Tombol "+ User". Data: 3 user seeder.

H18 AUDIT LOG — filter (user, aksi, rentang tanggal). Tabel: Waktu,
User, Aksi ("menyetujui jurnal J-2025-0003", "merevisi jurnal rejected
J-2025-0012 jadi draft", "menambah akun 1-10500",
"menonaktifkan user", "mengubah rate PPN", "menutup periode Okt 2025"),
Detail lama→baru (teks kecil slate-500). Semua mutasi data semua role
tercatat di sini.

H19 PENGATURAN — 3 kartu section: Identitas Perusahaan (nama, alamat,
upload logo — untuk kop laporan), Format Laporan (blok tanda tangan:
jabatan + nama penanda tangan), Backup Database (tombol "Unduh Backup
SQL" outline + info terakhir backup).

=== KETENTUAN OUTPUT ===
- SATU file HTML lengkap: <head> memuat Tailwind CDN + tailwind.config
  inline (warna brand), Chart.js CDN, Lucide CDN, Google Fonts IBM Plex
  Sans/Mono, <style> untuk tabular-nums & double-rule. Semua markup
  halaman sebagai <section id="page-..." class="hidden"> dengan komentar
  pemisah jelas: <!-- ===== PAGE: journals-index ===== -->.
- JS vanilla di <script> akhir body: navigasi halaman, role switcher,
  lucide.createIcons(), init Chart.js, demo isi login.
- Responsif <lg: sidebar drawer + tombol hamburger di topbar.
- Semua angka contoh PAKAI data real di atas (jangan lorem ipsum angka).
- Setelah kode, berikan ringkasan singkat: daftar halaman + catatan
  komponen yang bisa dipotong jadi Blade components.
```

---

## 2. Catatan Pemakaian

| Tool | Saran |
|---|---|
| Claude / ChatGPT | Paste utuh; jika output terpotong, lanjutkan "lanjutkan dari bagian terakhir" |
| Copilot Chat (di repo) | Tambah di akhir: "simpan sebagai `docs/mockup/megadata-finance-ui.html`" |
| Cursor | Paste sebagai instruksi di Composer/Agent mode |
| v0.dev | v0 hanya React — minta "single React page with all sections", pakai hasil sebagai referensi visual saja |

**Setelah file HTML jadi**: buka di browser, screenshot per halaman, jadikan acuan slicing ke Blade components (`x-card`, `x-table`, `x-status-badge`, `x-kpi`) saat Hari 2 layout.

## 3. Perubahan vs UI-PROMPT.md Lama

| Aspek | Lama | Baru (one prompt) |
|---|---|---|
| Warna primary | emerald-600 (tebakan) | **brand cyan-biru #2080C0** (ekstraksi logo) |
| Sidebar | slate-900 | **brand-900 #0E2A42** (turunan hue logo 205°) |
| Font | Inter/system | **IBM Plex Sans + Mono** (tabular, karakter teknis ISP) |
| Output | multi-prompt per halaman | **satu prompt → satu file HTML** semua halaman |
| Halaman | 19 | **19** (H17 Import Excel dihapus — input via form, keputusan 28 Okt) |
| Role demo | statis | **role switcher interaktif** di topbar |
| Logo | tidak dispesifikkan | **SVG inline** meniru wordmark + gelombang |
