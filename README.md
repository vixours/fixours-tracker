# Fixours Tracker

Aplikasi web pencatatan keuangan sederhana berbasis **PHP Native** dan **MySQL (MySQLi)**.
Pengguna dapat mencatat pemasukan dan pengeluaran, memfilter transaksi, dan melihat laporan
per kategori maupun per bulan. Tersedia dua peran: **admin** dan **user**.

## Teknologi

- PHP Native (minimal PHP 7.0, ekstensi `mysqli` dengan driver `mysqlnd`)
- MySQL / MariaDB
- HTML + CSS (tanpa framework)
- Laragon (pengembangan lokal)

## Instalasi di Lokal (Laragon)

1. Salin folder `Fixours_Tracker` ke `C:\laragon\www\`.
2. Jalankan Laragon (**Start All**).
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), lalu import file `sql/db_keuangan.sql`.
   Pada percobaan di lokal, buat dulu database kosong bernama `db_keuangan`
   (collation `utf8mb4_general_ci`) dan pilih database itu sebelum import.
4. Pengaturan koneksi di `config/koneksi.php` sudah sesuai Laragon (`root`, tanpa password, database `db_keuangan`).
5. Buka `http://localhost/Fixours_Tracker/` di browser.

## Instalasi di Hosting

1. Buat database baru di panel hosting.
2. Buka phpMyAdmin, pilih database tersebut, lalu import `sql/db_keuangan.sql`.
3. Edit `config/koneksi.php` di hosting, lalu ubah `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`
   sesuai data dari panel hosting. Jangan push perubahan ini ke GitHub agar password tidak bocor.
4. Upload semua file ke `htdocs` / `public_html`, **kecuali** folder `sql/` dan file catatan (`*.md`).
5. Buka alamat situs, login sebagai admin, lalu **segera ganti password admin**.

## Akun Demo

| Peran | Username | Password | Hak akses |
|-------|----------|----------|-----------|
| Admin | `admin` | `admin123` | Semua fitur, termasuk kelola kategori dan pengguna |
| User  | `user`  | `password` | Transaksi dan laporan miliknya sendiri |

Data contoh (6 transaksi) dimiliki akun `admin`. Akun baru yang dibuat lewat halaman **Daftar**
selalu berperan `user`.

> Akun demo hanya untuk pengujian. Ganti password sebelum aplikasi dipakai secara nyata.

## Daftar Fitur

### Autentikasi dan akun
- Login dan logout dengan sesi PHP.
- Pendaftaran akun mandiri (peran otomatis `user`).
- Ganti password (wajib memasukkan password lama).
- Password disimpan dengan hash bcrypt (`password_hash`).
- Proteksi CSRF pada semua form POST.

### Dashboard
- Saldo saat ini.
- Total pemasukan dan pengeluaran bulan berjalan.
- Lima transaksi terakhir.

### Transaksi (semua pengguna)
- Tambah, ubah, dan hapus transaksi.
- Cari berdasarkan keterangan atau nama kategori.
- Filter berdasarkan jenis, kategori, dan rentang tanggal.
- Total pemasukan dan pengeluaran dari hasil filter.
- Validasi: tanggal valid dan tidak melebihi hari ini, kategori valid, jumlah lebih dari 0, keterangan maksimal 150 karakter.
- Aturan bisnis: **saldo tidak boleh negatif**, berlaku saat menambah, mengubah, dan menghapus transaksi pemasukan.
- Setiap pengguna hanya melihat dan mengelola transaksinya sendiri.

### Laporan (semua pengguna)
- Rekap per kategori untuk periode pilihan (bawaan: bulan ini), lengkap dengan jumlah transaksi, total, dan persentase porsi.
- Ringkasan total pemasukan, pengeluaran, serta surplus atau defisit.
- Rekap bulanan sepanjang satu tahun.

### Kelola Kategori (khusus admin)
- Tambah, ubah, dan hapus kategori (pemasukan atau pengeluaran).
- Nama dan jenis kategori tidak boleh kembar.
- Jenis kategori tidak bisa diubah, dan kategori tidak bisa dihapus, jika sudah dipakai transaksi.

### Kelola Pengguna (khusus admin)
- Tambah, ubah, dan hapus pengguna, serta atur peran admin atau user.
- Password boleh dikosongkan saat mengubah pengguna (artinya tidak diganti).
- Minimal harus ada satu admin.
- Tidak bisa menghapus akun yang sedang dipakai.
- Pengguna yang sudah punya transaksi tidak bisa dihapus.

## Struktur Folder

```
Fixours_Tracker/
├── assets/style.css
├── config/
│   └── koneksi.php                  # koneksi MySQLi
├── includes/
│   ├── functions.php                # fungsi helper, autentikasi, query, aturan bisnis
│   ├── header.php
│   └── footer.php
├── sql/db_keuangan.sql              # struktur tabel + data awal
├── index.php                        # dashboard
├── login.php  daftar.php  logout.php  ganti_password.php
├── transaksi.php  transaksi_form.php
├── kategori.php  pengguna.php  laporan.php
└── README.md
```

## Skema Database

- `pengguna` (id, username, password, nama, role, created_at)
- `kategori` (id, nama, jenis)
- `transaksi` (id, user_id, kategori_id, tanggal, jumlah, keterangan, created_at)
  dengan foreign key ke `pengguna` dan `kategori`.
