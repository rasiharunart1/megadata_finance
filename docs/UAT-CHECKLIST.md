 UAT Checklist — MEGADATA ISP Finance Management

User Acceptance Test sebelum go-live. Jalankan dengan 4 akun role berbeda.
Centang tiap item setelah lolos uji.

## Persiapan

- [ ] Aplikasi running di URL production/staging
- [ ] 4 akun tersedia: master@, superadmin@, admin@, operator@ (password default SUDAH diganti)
- [ ] Database kosong (fresh) — data akan diinput manual saat UAT

## A. Autentikasi & User (Super Admin)

- [ ] Login super admin berhasil → dashboard tampil
- [ ] Login dengan password salah 5x → ter-lockout sementara
- [ ] Ganti password sendiri (menu profil) → login ulang dengan password baru
- [ ] Edit profil sendiri: ubah nama & email → tersimpan, login ulang dengan email baru
- [ ] Edit profil: field role & status TIDAK bisa diubah dari halaman profil
- [ ] Email duplikat saat edit profil ditolak (validasi)
- [ ] Manajemen User: buat user operator baru → login dengan user baru berhasil
- [ ] Nonaktifkan user → user itu tidak bisa login lagi
- [ ] Demote/nonaktifkan super admin terakhir → DITOLAK dengan pesan error
- [ ] Admin mencoba buka /users → 403
- [ ] Operator mencoba buka /users → 403

## B. Master Data

- [ ] Buat akun CoA induk + sub-akun (mis. 1-1100 Kas, 4-4100 Pendapatan Internet)
- [ ] Akun dengan kode duplikat ditolak (validasi)
- [ ] Operator hanya bisa LIHAT CoA (tombol tambah/edit tidak muncul / 403)
- [ ] Buat vendor, buat tarif pajak (PPN 11%)
- [ ] Buat periode bulan berjalan (status open)
- [ ] Buat aset: kode, 3 akun terkait, cost, umur → tersimpan
- [ ] Aset tampil di daftar dengan penyusutan/bln & nilai buku terhitung

## C. Input Jurnal (Operator)

- [ ] Buat jurnal transaksi 2 baris (D=K) → tersimpan sebagai draft
- [ ] Jurnal tidak balance (D≠K) ditolak dengan pesan error
- [ ] Jurnal dengan 1 baris saja ditolak (minimal 2 baris)
- [ ] Pilih akun dari dropdown bertingkat (induk → anak)
- [ ] Jurnal tersimpan muncul di daftar dengan status Draft
- [ ] Edit jurnal draft milik sendiri → berubah
- [ ] Hapus jurnal draft → hilang
- [ ] Input jurnal di periode yang belum dibuat → ditolak dengan pesan jelas
- [ ] Template jurnal: pakai template → form terisi otomatis

## D. Approval Workflow (Admin)

- [ ] Operator mencoba approve jurnal → 403
- [ ] Admin approve jurnal draft → status Approved, muncul nama approver + waktu
- [ ] Admin reject jurnal dengan alasan → status Rejected + alasan terlihat operator
- [ ] Operator revisi jurnal rejected → kembali Draft → edit → submit ulang
- [ ] Admin buat reversal jurnal approved → jurnal balik dibuat (D↔K), asli jadi Reversed
- [ ] Jurnal approved muncul di buku besar & laporan; draft/rejected TIDAK muncul

## E. Laporan

- [ ] Laba Rugi periode terpilih: pendapatan − beban = laba/rugi benar (cocok manual)
- [ ] Neraca: Total Aset = Total Hutang + Ekuitas (balance)
- [ ] Neraca komparatif YoY: kolom tahun lalu terisi bila ada data
- [ ] Buku besar per akun: mutasi D/K + saldo berjalan benar
- [ ] Neraca saldo: total D = total K
- [ ] Kertas kerja: kolom adjustment terpisah dari transaksi
- [ ] Export Excel tiap laporan → file terbuka di Excel, angka benar
- [ ] Export PDF tiap laporan → file terbuka, layout rapi
- [ ] Operator hanya lihat laporan ringkas (tidak bisa export)

## F. Tutup Buku (Super Admin)

- [ ] Masih ada jurnal draft → wizard menolak menutup periode
- [ ] Semua draft selesai → tutup buku berhasil: jurnal penutup otomatis dibuat
- [ ] Periode closed: input jurnal baru di periode itu ditolak
- [ ] Periode bisa dibuka ulang ke status adjustment (super admin)

## G. Audit Log (Super Admin / Admin)

- [ ] Semua aksi di atas tercatat: siapa, apa, kapan
- [ ] Filter log by user / modul / tanggal bekerja
- [ ] Operator tidak bisa buka /audit-logs → 403
- [ ] Log tidak bisa dihapus/diedit dari UI

## H. Platform SaaS (Master Admin)

- [ ] Login master admin → dashboard platform tampil (bukan dashboard tenant)
- [ ] Buat tenant baru → tenant + super admin awal + periode bulan berjalan otomatis dibuat
- [ ] Tenant baru berstatus trial (14 hari)
- [ ] Buat/edit plan: limit user, jurnal/bulan, fitur export → tersimpan
- [ ] Nonaktifkan plan → plan tidak bisa dipilih tenant baru
- [ ] Switch ke tenant → data tenant tampil; Exit → kembali ke platform
- [ ] Suspend tenant → user tenant itu tidak bisa login
- [ ] Reaktivasi tenant → user bisa login lagi
- [ ] Super admin mencoba buka /platform → 403
- [ ] Tenant A tidak melihat data tenant B (isolasi)
- [ ] **Safe reset dari platform**: buka detail tenant → Reset Data → ketik nama tenant salah → ditolak; ketik benar + isi kredensial admin baru → data ter-reset, backup JSON tercatat, admin baru bisa login
- [ ] **Daftar backup**: halaman Backups tenant menampilkan file backup + tombol Unduh berfungsi
- [ ] **Reset tenant lain tidak terpengaruh**: data tenant B tetap utuh setelah reset tenant A

## H2. Manajemen Data (Super Admin tenant)

- [ ] Buka Manajemen Data → statistik jumlah akun/jurnal/baris/aset/vendor/user tampil
- [ ] Admin/operator membuka /data-management → 403
- [ ] **Self-reset**: ketik nama tenant + kredensial admin baru → semua data ter-wipe, re-seed default, super admin baru bisa login, session lama di-logout paksa (diarahkan ke login)
- [ ] Backup otomatis dibuat sebelum wipe (cek file di halaman backup / storage)
- [ ] Jika disk penuh / backup gagal → reset dibatalkan total, data masih utuh

## I. Bulk CRUD (semua role)

- [ ] Setiap halaman index (jurnal, CoA, user, aset, vendor, rate pajak, template, signatory, bumdes adjustment, platform tenants) punya checkbox per baris + select-all di header
- [ ] Floating bulk bar muncul saat ≥1 baris tercentang; tombol sesuai resource (aktifkan/nonaktifkan/hapus/approve/reject)
- [ ] Bulk destroy jurnal hanya menghapus draft; jurnal approved di-skip
- [ ] Bulk destroy CoA: parent dengan children di-skip; akun dengan transaksi di-deactivate saja (tidak terhapus)
- [ ] Bulk user: akun sendiri di-skip; super admin terakhir tidak bisa dinonaktifkan
- [ ] Operator mencoba bulk approve/destroy → 403
- [ ] Admin mencoba bulk destroy signatory → 403 (super admin only)
- [ ] Super admin mencoba bulk update platform tenants → 403 (master admin only)
- [ ] Kirim >500 id → validasi error
- [ ] Bulk action tercatat di audit log

## J. API Mobile (opsional — smoke test)

- [ ] POST /api/v1/auth/token dengan kredensial valid → token
- [ ] GET /api/v1/journals dengan token → data jurnal
- [ ] Token salah → 401
- [ ] Operator token approve → 403; admin token approve → 200

## K. Keamanan & Operasional

- [ ] Logout → tombol back browser tidak menampilkan halaman internal
- [ ] Rate limit login API aktif (429 setelah percobaan berlebih)
- [ ] Backup pg_dump berhasil & restore ke DB uji berhasil
- [ ] Panduan input data awal (DEPLOYMENT.md §5) diikuti → semua fitur terpakai

## Sign-off

| Role | Nama | Tanggal | Catatan |
|---|---|---|---|
| Master Admin | | | |
| Super Admin | | | |
| Admin Keuangan | | | |
| Operator | | | |

Aplikasi dinyatakan **go-live** bila semua kategori A–H lolos (I opsional, J wajib).
