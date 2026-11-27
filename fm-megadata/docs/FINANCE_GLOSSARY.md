# Kamus Finance untuk Developer

Bahasa sederhana + analogi + contoh angka. Semua contoh fiktif.

**Akun (Account)** — "laci" tempat mencatat satu jenis hal: Kas, Piutang, Gaji, Pendapatan. Kumpulannya = *Chart of Accounts (COA)*.

**Debit & Kredit** — dua sisi sebuah catatan. Bukan "tambah/kurang". Untuk akun seperti Kas, debit menambah, kredit mengurangi. Untuk akun seperti Pendapatan, kebalikannya. Aturan hafalan: *Aset & Biaya naik di Debit; Hutang, Modal, Pendapatan naik di Kredit.*

**Saldo normal** — sisi tempat sebuah akun biasanya bertambah. Kas normal Debit; kalau Kas bersaldo Kredit (minus), itu tanda ada yang salah.

**Double-entry (pembukuan berpasangan)** — setiap kejadian dicatat dua kali dengan jumlah sama: sekali di Debit, sekali di Kredit. Seperti memindahkan uang dari satu kantong ke kantong lain: jumlah total tidak berubah. Contoh: beli bensin tunai Rp 50.000 → Debit Beban BBM 50.000, Kredit Kas 50.000.

**Jurnal** — catatan harian kejadian keuangan, berisi baris-baris debit/kredit yang harus seimbang (*balance*).

**Draft / Approved / Rejected** — draft = konsep, belum dihitung di laporan; approved = sah dan masuk laporan; rejected = ditolak, dikembalikan.

**Jurnal pembalik (Reversal)** — jurnal yang membatalkan jurnal lain dengan membalik debit dan kredit. Seperti nota retur, bukan menghapus nota lama. Menjaga jejak audit.

**Buku Besar (General Ledger)** — kumpulan semua catatan, dikelompokkan per akun, dengan saldo berjalan. Seperti mutasi rekening untuk tiap akun.

**Neraca Saldo (Trial Balance)** — daftar saldo semua akun. Total sisi Debit harus sama dengan total sisi Kredit. Kalau tidak sama, ada pembukuan yang bermasalah. Ini "alarm" paling dasar.

**Neraca (Balance Sheet)** — foto posisi keuangan **pada satu tanggal**: apa yang dimiliki (Aset) = dari hutang + dari modal. Rumus: **Aset = Hutang + Ekuitas**.

**Laba Rugi (Income Statement)** — rapor kinerja **selama satu periode**: Pendapatan − Biaya = Laba. Beda dengan Neraca yang berupa foto satu tanggal.

**Arus Kas (Cash Flow)** — dari mana uang masuk dan ke mana keluar selama periode, dibagi operasi (usaha sehari-hari), investasi (beli/jual aset), pendanaan (pinjaman/modal). Laba ≠ uang kas: laba bisa besar sementara kas kosong.

**Aset / Hutang / Ekuitas** — Aset: yang dimiliki (kas, peralatan). Hutang (kewajiban): yang harus dibayar. Ekuitas: bagian pemilik = Aset − Hutang.

**Pendapatan / Biaya (Beban)** — uang yang diperoleh dari usaha / uang yang dikeluarkan untuk usaha. **HPP** (Harga Pokok Penjualan): biaya langsung barang/jasa yang dijual.

**Akrual vs Kas** — Akrual: dicatat saat kejadian (jual hari ini walau dibayar bulan depan). Kas: dicatat saat uang pindah. Aplikasi ini mencatat apa pun yang diinput di jurnal; pilihan basisnya ada di cara Anda menjurnal.

**Piutang (AR)** — uang yang akan diterima dari pelanggan. **Hutang usaha (AP)** — uang yang harus dibayar ke pemasok. *(Belum ada modul khusus di aplikasi ini.)*

**Periode** — bulan akuntansi. Jurnal harus di bulan periodenya. Periode bisa dikunci.

**Tutup buku (Closing)** — di akhir periode/tahun, saldo Pendapatan dan Biaya "dinolkan" dan hasil bersihnya dipindah ke Laba Ditahan lewat **jurnal penutup**, supaya tahun baru mulai dari nol. Seperti reset skor pertandingan setelah menyimpan hasil akhirnya.

**Laba Ditahan (Retained Earnings)** — akumulasi laba tahun-tahun lalu yang tidak dibagikan. Bagian dari Ekuitas.

**Saldo awal (Opening balance)** — saldo akun saat mulai memakai aplikasi atau awal periode, hasil migrasi dari pembukuan sebelumnya.

**Aset tetap & Penyusutan** — aset berumur panjang (laptop, kendaraan). Nilainya "dibebankan" sedikit demi sedikit setiap bulan: **(harga − nilai sisa) ÷ umur**. Laptop Rp 12.000.000, sisa 0, umur 48 bulan → Rp 250.000/bulan. **Akumulasi penyusutan** = total yang sudah dibebankan (akun kontra aset).

**Akun kontra (contra)** — akun yang saldonya melawan induknya, mis. Akumulasi Penyusutan mengurangi Aset.

**PPN (Pajak Pertambahan Nilai)** — pajak atas penjualan yang dikumpulkan dari pembeli. **DPP** (Dasar Pengenaan Pajak) = nilai sebelum pajak. Jika tarif 11%: harga Rp 100.000 → PPN Rp 11.000. **PPN Keluaran** = dipungut dari penjualan; **PPN Masukan** = dibayar saat pembelian. *(Tarif dan aturan: verifikasi konsultan pajak.)*

**PPh (Pajak Penghasilan)** — pajak atas penghasilan; sebagian dipotong saat transaksi (PPh 21 gaji, 23 jasa, dst). *(Belum ada fitur khusus.)*

**Rekonsiliasi bank** — mencocokkan catatan kas di buku dengan rekening koran bank. *(Belum ada.)*

**Maker-checker** — pembuat dan penyetuju transaksi harus orang berbeda, untuk mencegah kecurangan. *(Saat ini tidak diwajibkan.)*

**Audit trail / log** — jejak siapa mengubah apa dan kapan. Wajib untuk kepercayaan data keuangan.

**Tenant** — satu perusahaan pelanggan di aplikasi SaaS. Data antar tenant tidak boleh bercampur.

**Rounding (pembulatan)** — memotong ke 2 desimal. Bahaya: pembulatan per baris vs pembulatan di total bisa selisih Rp 0,01–Rp 1. Karena itu uang tidak boleh dihitung dengan float.
