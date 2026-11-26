# AlatDB - Aplikasi Peminjaman Alat

Aplikasi web untuk mengelola kegiatan peminjaman alat. Dibuat dengan **PHP native (PDO)** dan **MySQL/MariaDB**, tanpa framework, jadi bisa langsung dijalankan di XAMPP atau Laragon.

## Fitur

| Role | Yang bisa dilakukan |
|------|---------------------|
| **Admin** | Entri data alat (termasuk kategori dan foto), entri data peminjaman, entri user, entri pengembalian, melihat log aktivitas |
| **Petugas** | Menyetujui atau menolak peminjaman, memantau pengembalian (aman atau terlambat), mencetak laporan |
| **Peminjam** | Melihat daftar alat, mengajukan peminjaman, mengembalikan alat |

Semua pengguna harus login. Akun yang mendaftar lewat halaman Sign Up otomatis menjadi peminjam.

### Alur peminjaman

1. Peminjam mengajukan peminjaman, status **menunggu**.
2. Petugas menyetujui (status **disetujui**, stok alat berkurang) atau menolak (status **ditolak**).
3. Petugas menyerahkan alat, status **dipinjam**.
4. Alat dikembalikan, status **dikembalikan**, stok bertambah lagi.

Kalau terlambat, denda dihitung otomatis: `hari terlambat x tarif per hari`. Tarif diatur di `config/config.php` (`TARIF_DENDA`, default Rp5.000). Alat yang dikembalikan dengan kondisi *hilang* tidak menambah stok.

Perubahan stok dibungkus transaksi database (`COMMIT` / `ROLLBACK`) supaya data tetap konsisten.

## Cara menjalankan (XAMPP)

1. Salin folder proyek ini ke `htdocs`, misalnya `C:\xampp\htdocs\alatdb-app`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), pilih tab **Import**, pilih file `database/alatdb.sql`, lalu klik **Go**. Database `alatdb` dibuat otomatis beserta data contoh.
   *File ini menghapus tabel lama dengan nama yang sama, jadi jangan di-import ke database yang sudah berisi data penting.*
4. Cek `config/config.php`. Pengaturan bawaan (`root` tanpa password) sudah cocok untuk XAMPP.
5. Buka `http://localhost/alatdb-app/`.

Kebutuhan: PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql` dan `fileinfo` (aktif secara bawaan di XAMPP).

### Akun contoh

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |
| Petugas | `petugas` | `petugas123` |
| Peminjam | `peminjam` | `peminjam123` |

**Ganti password ini sebelum aplikasi dipakai sungguhan.**

## Struktur folder

```
alatdb-app/
├── index.php            # pintu masuk, mengarahkan ke login / dashboard
├── config/config.php    # pengaturan database dan tarif denda
├── includes/            # fungsi bantu, logika peminjaman, layout
├── auth/                # login, sign up, logout
├── admin/               # halaman admin
├── petugas/             # halaman petugas
├── peminjam/            # halaman peminjam
├── assets/css/          # tampilan
├── uploads/             # foto alat yang diunggah
└── database/alatdb.sql  # struktur tabel dan data contoh
```

## Database

Tujuh tabel: `users`, `kategori`, `alat`, `peminjaman`, `detail_peminjaman`, `pengembalian`, `log_aktivitas`.

- `kategori` 1 : N `alat`
- `users` 1 : N `peminjaman` (sebagai peminjam dan sebagai petugas)
- `peminjaman` N : M `alat`, dipecah lewat tabel `detail_peminjaman`
- `peminjaman` 1 : 1 `pengembalian`
- `users` 1 : N `log_aktivitas`

## Keamanan

- Password disimpan dengan `password_hash()`.
- Semua query memakai prepared statement.
- Semua form memakai token CSRF.
- Output di-escape untuk mencegah XSS.
- Akses halaman dibatasi per role.
- Unggahan foto dibatasi JPG, PNG, WEBP (maksimal 2 MB), nama file diacak, dan folder `uploads/` tidak boleh menjalankan PHP (`.htaccess`).

## Catatan

- Satu pengajuan berisi satu jenis alat. Tabel `detail_peminjaman` sudah siap untuk banyak alat per peminjaman kalau nanti dibutuhkan.
- Laporan dicetak lewat tombol **Cetak / Simpan PDF** (fitur cetak browser).

## Upload ke GitHub

```bash
cd alatdb-app
git init
git add .
git commit -m "Aplikasi peminjaman alat AlatDB"
git branch -M main
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```
