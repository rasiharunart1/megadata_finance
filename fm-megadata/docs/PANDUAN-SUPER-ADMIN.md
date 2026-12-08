# Panduan Super Admin

_Untuk pemilik/pengelola platform. Versi 2026-12-08._

Super Admin adalah pengelola **seluruh aplikasi**. Anda tidak mencatat transaksi harian sendiri. Tugas Anda:
menerima dan mengatur perusahaan pelanggan, menentukan paket langganan, membantu pengguna yang lupa password,
dan memeriksa data satu perusahaan bila diperlukan.

---

## 1. Gambaran singkat cara kerja aplikasi

```
 Super Admin (Anda)
   │  mengelola
   ▼
 Perusahaan A          Perusahaan B          Perusahaan C
 ├─ Admin              ├─ Admin              ├─ Admin
 └─ Owner              └─ Owner              └─ Owner
```

- Setiap **perusahaan** punya data sendiri yang **terpisah total**. Pengguna perusahaan A tidak bisa melihat data perusahaan B.
- Di dalam perusahaan ada dua peran:
  - **Admin**: mencatat transaksi, menyetujui jurnal, menutup periode, mencetak laporan.
  - **Owner** (pemilik usaha): **hanya melihat** laporan dan jurnal, tidak bisa mengubah apa pun.
- Alur pembukuan di setiap perusahaan:

```
 Transaksi dicatat di JURNAL (atau INVOICE)  →  status DRAFT
        ↓ disetujui Admin
 APPROVED  →  otomatis masuk ke Buku Besar, Laba Rugi, Neraca, Perubahan Modal, Arus Kas
        ↓ akhir bulan
 Periode DITUTUP (dikunci)  →  akhir tahun: TUTUP BUKU TAHUN
```

Aplikasi ini menggantikan template Excel "Laporan Keuangan". Bedanya, aturan yang dulu hanya diingatkan
(jurnal harus seimbang, kode arus kas wajib diisi, periode lama tidak boleh diubah) sekarang **dijaga otomatis**.

---

## 2. Masuk ke aplikasi

1. Buka alamat aplikasi, isi email dan password Super Admin.
2. Setelah masuk, Anda berada di **mode Platform**. Menu di kiri:

| Menu | Untuk apa |
|---|---|
| **Dashboard Platform** | Ringkasan: jumlah perusahaan (aktif, disuspend, masa coba), jumlah pengguna & jurnal, perkiraan pendapatan bulanan (MRR), perusahaan terbaru, peta lokasi |
| **Perusahaan** | Daftar semua perusahaan pelanggan; menyetujui, mengubah, suspend, reset, hapus |
| **Paket Langganan** | Mengatur paket (harga, batas pengguna, batas jurnal per bulan) |
| **Log Aktivitas** | Riwayat kegiatan di tingkat platform (pendaftaran, persetujuan, perubahan paket, dll.) |
| **Permintaan Reset Password** | Antrian pengguna yang lupa password (angka di menu = jumlah yang menunggu) |
| **Manajemen User** | Menambah/mengubah/menonaktifkan pengguna di perusahaan mana pun |
| **Branding Platform** | Nama & logo aplikasi di halaman login |

> Jaga kerahasiaan akun Super Admin. Akun ini bisa mengakses dan menghapus data semua perusahaan.

---

## 3. Perusahaan baru: dua cara masuk

### 3.1 Perusahaan mendaftar sendiri (paling umum)

1. Calon pelanggan membuka halaman **Daftar**, mengisi nama perusahaan, nama admin, nomor telepon, **email Gmail**, password, dan memilih paket.
2. Aplikasi mengirim **kode OTP** ke Gmail tersebut. Setelah kode benar, perusahaan tercatat dengan status **Menunggu persetujuan**.
3. Anda mendapat **email pemberitahuan** dan perusahaan itu muncul di menu **Perusahaan**.
4. Selama belum disetujui, pendaftar bisa masuk tetapi hanya melihat pesan "Menunggu persetujuan administrator". Semua fitur terkunci.

**Menyetujui:**
1. Buka **Perusahaan**, pilih perusahaan yang menunggu.
2. Periksa datanya (nama, email, telepon, paket pilihan). Bila perlu, hubungi pendaftar untuk konfirmasi pembayaran.
3. Klik **Setujui**. Anda boleh **mengganti paket** saat menyetujui.
4. Pendaftar menerima email bahwa akunnya aktif dan bisa langsung bekerja.

**Menolak:** klik **Tolak pendaftaran**, tulis alasan (minimal 5 karakter), lalu klik **Tolak & kirim email**. Alasan dikirim ke email pendaftar.

> Pendaftaran mandiri hanya menerima alamat **@gmail.com** dan tidak memberi masa coba gratis. Masa coba hanya bisa diberikan bila Anda membuat perusahaan secara manual (3.2).

### 3.2 Anda membuat perusahaan secara manual

Gunakan cara ini untuk pelanggan yang Anda daftarkan langsung, misalnya setelah demo atau penjualan tatap muka.

1. **Perusahaan → Perusahaan Baru**.
2. Isi data perusahaan: nama, nama resmi, alamat, kota, provinsi, kode pos, kontak, logo (opsional), titik lokasi (opsional, untuk peta).
3. Pilih **paket** dan, bila perlu, **masa coba (hari)**.
4. Isi **akun admin pertama**: nama, email, password awal.
5. Centang **Pasang COA template** bila perusahaan ingin langsung memakai 39 akun standar seperti di template Excel. Bila tidak dicentang, admin perusahaan bisa memasangnya sendiri nanti dari halaman Chart of Accounts yang masih kosong.
6. Simpan. Perusahaan langsung aktif dan otomatis mendapat: akun admin, tarif PPN 11%, periode bulan berjalan, dan 9 Kode Arus Kas bawaan + kode mutasi internal.
7. Berikan email & password awal ke admin perusahaan lewat jalur yang aman.

---

## 4. Mengelola perusahaan yang sudah ada

Buka **Perusahaan**, lalu pilih satu perusahaan.

| Tindakan | Akibat |
|---|---|
| **Edit** | Mengganti data perusahaan, paket, tanggal akhir masa coba, kontak, catatan internal |
| **Suspend** | Semua pengguna perusahaan itu **tidak bisa masuk** (muncul pesan akun dinonaktifkan). Data tetap aman. Dipakai misalnya saat langganan belum dibayar |
| **Aktifkan** | Membuka kembali perusahaan yang disuspend |
| Suspend/aktifkan **massal** | Centang beberapa perusahaan di daftar, lalu pilih tindakan |
| **Backup** | Daftar file cadangan data perusahaan; bisa diunduh |
| **Reset Data** | Menghapus **semua** data perusahaan dan memulai dari nol (lihat 4.2) |
| **Hapus Perusahaan** | Menghapus perusahaan secara permanen. Anda harus mengetik nama perusahaan untuk konfirmasi |

### 4.1 Melihat isi pembukuan sebuah perusahaan

1. Buka perusahaannya dari daftar **Perusahaan**, lalu klik **Kelola Perusahaan Ini**.
2. Menu berubah menjadi menu perusahaan: Dashboard, Transaksi, Laporan, Master Data, Administrasi. Anda melihat persis apa yang dilihat admin perusahaan itu, dan **bisa mengubah** data seperti admin.
3. Selesai, klik **Kembali ke Platform**.

> Bila Anda membuka halaman jurnal atau laporan tanpa memilih perusahaan, aplikasi mengarahkan Anda kembali ke daftar perusahaan. Ini disengaja supaya data antarperusahaan tidak tercampur.

### 4.2 Reset data perusahaan

Dipakai bila perusahaan ingin memulai pembukuan dari awal, misalnya setelah masa uji coba dengan data percobaan.

1. Pilih perusahaan → **Reset Data**.
2. Ketik nama perusahaan sebagai konfirmasi, lalu isi **akun admin baru** (nama, email, password).
3. Aplikasi **membuat backup otomatis lebih dulu**. Bila backup gagal, reset **dibatalkan** dan tidak ada data yang hilang.
4. Setelah reset, perusahaan kembali seperti baru dibuat (admin baru, PPN 11%, periode bulan ini, Kode Arus Kas bawaan).

> Backup bisa diunduh dari menu **Backup**, tetapi mengembalikan (restore) backup ke aplikasi belum bisa dilakukan sendiri. Hubungi developer bila perlu restore.

---

## 5. Paket langganan

**Paket Langganan → Tambah/Ubah Paket.**

| Isian | Arti |
|---|---|
| Nama & kode paket | Contoh: "Business" / `business` |
| Deskripsi | Tampil saat calon pelanggan memilih paket |
| Harga per bulan | Dipakai untuk menghitung MRR di Dashboard Platform |
| Maks. pengguna | Kosongkan = tanpa batas |
| Maks. jurnal per bulan | Kosongkan = tanpa batas. Jurnal otomatis sistem (saldo awal, penutup, penyusutan, pembalik) **tidak dihitung** |
| Aktif | Hanya paket aktif yang bisa dipilih saat mendaftar |

- Paket bisa dinonaktifkan sementara tanpa dihapus.
- Bila perusahaan mencapai batas, pengguna mendapat pesan bahwa batas paket tercapai. Naikkan paketnya lewat **Perusahaan → Edit**.
- Pembayaran langganan saat ini **dicatat di luar aplikasi** (transfer manual). Aplikasi tidak menagih otomatis.

---

## 6. Pengguna

**Manajemen User** menampilkan pengguna dari semua perusahaan.

- **Tambah user**: pilih perusahaan, isi nama, email, password awal, dan peran (**Admin** atau **Owner**). Pengguna baru **wajib mengganti password** saat pertama kali masuk.
- **Tambah massal**: tempel daftar dari Excel (kolom nama, email, peran, password).
- **Nonaktifkan / hapus / ubah peran** pengguna.
- **Reset password**: membuat password sementara untuk pengguna tersebut.
- **Reset 2FA**: bila pengguna kehilangan aplikasi autentikator (hanya bila 2FA diaktifkan).

> Admin perusahaan **tidak bisa** menambah pengguna sendiri. Permintaan tambah pengguna datang ke Anda.

---

## 7. Pengguna lupa password

Ada dua jalur:

1. **Kode lewat email (mandiri):** di halaman login, pengguna klik **Lupa password** → **Reset lewat kode email**, memasukkan email, menerima kode OTP, lalu membuat password baru. Anda tidak perlu melakukan apa pun.
2. **Permintaan ke Super Admin:** bila pengguna memilih **Minta reset ke administrator**, permintaannya masuk ke **Permintaan Reset Password**.
   1. **Pastikan dulu identitas pemohon** (telepon/WhatsApp ke nomor yang Anda kenal).
   2. Klik **Proses reset**. Aplikasi menampilkan **password sementara satu kali**.
   3. Sampaikan password itu lewat jalur aman. Pengguna wajib menggantinya saat masuk.
   4. Bila permintaan mencurigakan, klik **Tolak**.

---

## 8. Log aktivitas

- **Log Aktivitas (platform)**: pendaftaran, persetujuan/penolakan, perubahan paket, suspend, reset, ekspor laporan, dan lain-lain.
- Di dalam perusahaan (setelah **Kelola Perusahaan Ini**) ada **Log Aktivitas** perusahaan: siapa membuat, menyetujui, mengubah (sebelum/sesudah), atau menghapus jurnal dan data lain.

Gunakan log ini bila ada angka yang berubah dan perlu dicari siapa yang mengubahnya.

---

## 9. Pembukuan di dalam perusahaan (ringkasan untuk pendampingan)

Bagian ini membantu Anda mendampingi admin perusahaan. Panduan rinci untuk admin dan owner akan dibuat terpisah (manual book).

| Langkah | Menu | Catatan |
|---|---|---|
| 1. Siapkan akun | Master Data → Chart of Accounts | Pasang COA template atau isi sendiri / tempel dari Excel |
| 2. Isi saldo awal | Master Data → Saldo Awal | Total Debit harus sama dengan Kredit. Bila selisih, aplikasi menampilkan peringatan |
| 3. Profil & penandatangan | Master Data → Profil Perusahaan, Administrasi → Pejabat TTD | Muncul di kop dan tanda tangan semua cetakan |
| 4. Catat transaksi | Transaksi → Jurnal (mode **JU** umum, **BKM** kas masuk, **BKK** kas keluar, **AJP** penyesuaian) atau Transaksi → Invoice | Baris Kas/Bank wajib diberi Kode Arus Kas |
| 5. Setujui | Transaksi → Jurnal | Hanya jurnal **Approved** yang masuk laporan |
| 6. Baca laporan | Laporan → Jurnal Transaksi, Buku Besar, Neraca Saldo, Laba Rugi, Perubahan Modal, Neraca, Arus Kas, Kertas Kerja | Pilih bulan & mode **Bulanan/Tahunan**; cetak **PDF** atau **Excel** |
| 7. Tutup bulan | Master Data → Periode | Mengunci bulan itu dari perubahan |
| 8. Tutup tahun | Master Data → Periode → Tutup Buku Tahun | Laba tahun berjalan dipindah ke Laba Ditahan |

Tanda yang perlu diperhatikan di laporan:
- **BALANCE** di Neraca = Aset sama dengan Kewajiban + Modal. **CEK ULANG** = ada yang perlu diperiksa (biasanya saldo awal).
- Di Arus Kas, **Kas akhir harus sama dengan Kas + Bank di Neraca**. Bila tidak sama, aplikasi menampilkan daftar baris kas yang belum diberi kode.

---

## 10. Pertanyaan umum

**Pelanggan bilang tidak bisa masuk.**
Cek di **Perusahaan**: apakah disuspend atau belum disetujui? Cek di **Manajemen User**: apakah penggunanya nonaktif? Bila lupa password, lihat bagian 7.

**Pelanggan tidak menerima kode OTP.**
Minta periksa folder Spam/Promosi. Bila tetap tidak ada, laporkan ke developer (pengaturan email server).

**Bisakah data Excel lama dipindahkan semuanya?**
Daftar akun (COA) bisa ditempel dari Excel, dan saldo awal bisa diisi per akun. Transaksi jurnal lama **belum bisa diimpor otomatis**. Cara yang disarankan: mulai di aplikasi dari **saldo awal per tanggal mulai**, lalu catat transaksi baru di aplikasi.

**Laporan Neraca tertulis CEK ULANG.**
Biasanya saldo awal tidak seimbang. Buka **Saldo Awal** di perusahaan itu dan lihat besar selisihnya.

**Jurnal sudah disetujui tetapi salah.**
Selama periodenya belum ditutup, admin bisa mengubahnya (perubahan tercatat di log). Bila periode sudah ditutup, buka jurnal itu dan klik **Buat Reversal** (jurnal pembalik), lalu catat jurnal yang benar.
