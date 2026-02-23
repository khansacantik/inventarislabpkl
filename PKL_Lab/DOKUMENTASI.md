# Dokumentasi Sistem Inventaris Laboratorium SMK Assyafiiyah Jakarta

## 📋 Struktur Database (pkl_caca.sql)

Sistem ini menggunakan database **pkl_caca** dengan tabel-tabel berikut:

### 1. **users** - Pengguna Sistem
- `id` - ID pengguna (Primary Key)
- `username` - Username login (Unique)
- `password` - Password pengguna
- `nama_lengkap` - Nama lengkap pengguna
- `email` - Email pengguna
- `role` - Role (admin, guru, siswa)
- `foto_profil` - Path foto profil
- `created_at` - Tanggal pembuatan akun

### 2. **barang** - Inventaris Barang
- `id` - ID barang (Primary Key)
- `kode_barang` - Kode unik barang
- `nama_barang` - Nama barang
- `kategori_id` - ID kategori (Foreign Key)
- `stok` - Jumlah stok
- `stok_minimum` - Stok minimum alert
- `kondisi` - Kondisi barang (baik, rusak_ringan, rusak_berat)
- `lokasi` - Lokasi penyimpanan
- `spesifikasi` - Spesifikasi detail
- `foto_barang` - Foto barang
- `created_at` - Tanggal ditambahkan
- `updated_at` - Tanggal diupdate terakhir

### 3. **kategori_barang** - Kategori Barang
- `id` - ID kategori (Primary Key)
- `nama_kategori` - Nama kategori
- `deskripsi` - Deskripsi kategori

### 4. **kelas** - Data Kelas
- `id` - ID kelas (Primary Key)
- `nama_kelas` - Nama kelas
- `wali_kelas` - Nama wali kelas
- `jumlah_siswa` - Jumlah siswa
- `reputasi` - Reputasi kelas (baik, cukup, perlu_pembinaan)
- `skor_kerusakan` - Skor kerusakan kelas
- `total_kerusakan` - Total jumlah kerusakan

### 5. **peminjaman_lab** - Peminjaman Laboratorium
- `id` - ID peminjaman (Primary Key)
- `kelas` - Nama kelas yang meminjam
- `user_id` - ID pengguna yang meminjam (Foreign Key)
- `lab` - Lab yang dipinjam
- `tanggal` - Tanggal peminjaman
- `jam_mulai` - Jam mulai peminjaman
- `jam_selesai` - Jam selesai peminjaman
- `tujuan` - Tujuan peminjaman
- `status` - Status (pending, disetujui, ditolak, selesai)
- `reputasi_kelas` - Reputasi kelas saat peminjaman

### 6. **laporan_kerusakan** - Laporan Kerusakan Barang
- `id` - ID laporan (Primary Key)
- `barang_id` - ID barang (Foreign Key)
- `user_id` - ID pelapor (Foreign Key)
- `kelas` - Kelas pelapor
- `lokasi_detail` - Lokasi detail kerusakan
- `penyebab` - Penyebab kerusakan
- `deskripsi` - Deskripsi kerusakan
- `foto_bukti` - Foto bukti kerusakan
- `status` - Status (pending, diproses, selesai, ditolak)
- `created_at` - Tanggal laporan

### 7. **riwayat_barang** - Riwayat Perubahan Barang
- `id` - ID riwayat (Primary Key)
- `barang_id` - ID barang (Foreign Key)
- `jenis_aktivitas` - Jenis aktivitas (tambah, edit, hapus, pinjam, kembali, perbaikan)
- `keterangan` - Keterangan aktivitas
- `jumlah` - Jumlah barang yang berubah
- `user_id` - ID pengguna (Foreign Key)
- `created_at` - Tanggal aktivitas

### 8. **jadwal_lab** - Jadwal Penggunaan Lab
- `id` - ID jadwal (Primary Key)
- `hari` - Hari dalam minggu
- `jam_mapel` - Jam mata pelajaran
- `kelas_id` - ID kelas (Foreign Key)
- `mata_pelajaran` - Nama mata pelajaran

### 9. **notifications** - Notifikasi
- `id` - ID notifikasi (Primary Key)
- `user_id` - ID pengguna (Foreign Key)
- `pesan` - Pesan notifikasi
- `tipe` - Tipe notifikasi (info, warning, danger, success)
- `is_read` - Status terbaca

### 10. **settings** - Pengaturan Sistem
- `id` - ID setting (Primary Key)
- `setting_key` - Kunci pengaturan
- `setting_value` - Nilai pengaturan
- `keterangan` - Keterangan

---

## 🗂️ Struktur File Aplikasi

```
PKL_Lab/
├── Conn/
│   └── Config.php          ← Konfigurasi koneksi database
│
├── includes/
│   └── header.php          ← Header & sidebar template
│
├── Assets/
│   └── css/
│       ├── sidebar.css
│       ├── Laporan.css
│       └── ...
│
├── admin/                  ← Panel admin
│   ├── dashboard.php       ← Dashboard utama
│   ├── daftar-barang.php   ← Lihat semua barang
│   ├── tambah-barang.php   ← Tambah barang baru
│   ├── edit-barang.php     ← Edit barang
│   ├── riwayat-barang.php  ← Riwayat perubahan barang
│   ├── peminjaman.php      ← Kelola peminjaman lab
│   ├── riwayat-peminjaman.php
│   ├── laporan-kerusakan.php ← Lapor & kelola kerusakan
│   ├── manajemen-kelas.php ← Kelola data kelas
│   ├── laporan.php         ← Statistik & laporan
│   ├── pengaturan.php      ← Pengaturan sistem
│   └── logout.php          ← Logout
│
├── login.php               ← Halaman login (terkoneksi database)
├── register.php            ← Halaman registrasi (terkoneksi database)
├── forgot.php              ← Reset password (terkoneksi database)
└── pkl_caca.sql            ← File database

```

---

## 🔐 Koneksi Database (Conn/Config.php)

```php
<?php
$host = 'localhost';
$username = 'root';        // Default XAMPP
$password = '';            // Default XAMPP (kosong)
$database = 'pkl_caca';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
date_default_timezone_set('Asia/Jakarta');
?>
```

---

## 👤 Alur Autentikasi

### 1. **Register (register.php)**
- User mengisi form: Nama, Username, Email, Password
- Validasi client-side dan server-side
- Cek apakah username sudah terdaftar di tabel `users`
- Jika berhasil, insert ke tabel `users` dengan role default 'siswa'
- Redirect ke login.php

### 2. **Login (login.php)**
- User memasukkan username dan password
- Query ke tabel `users` dengan username
- Validasi password (saat ini plain text - gunakan password_hash() untuk production)
- Jika valid, buat session dan simpan: username, role, user_id
- Redirect ke admin/dashboard.php

### 3. **Forgot Password (forgot.php)**
- User memasukkan username dan password baru
- Query tabel `users` dengan username
- Update password di tabel `users`
- Redirect ke login.php

### 4. **Logout (admin/logout.php)**
- Destroy session
- Redirect ke login.php

---

## 📦 Fitur-Fitur Utama

### 1. **Dashboard (admin/dashboard.php)**
- Session check: Jika belum login, redirect ke login.php
- Include Config.php untuk koneksi database
- Menampilkan menu sidebar lengkap

### 2. **Manajemen Barang**
- **Daftar Barang**: List semua barang dari tabel `barang` dengan kategori
- **Tambah Barang**: Insert ke tabel `barang`
- **Edit Barang**: Update data barang
- **Riwayat Barang**: Lihat log aktivitas dari tabel `riwayat_barang`

### 3. **Peminjaman Lab**
- **Peminjaman**: Insert request ke tabel `peminjaman_lab`
- **Riwayat**: Lihat peminjaman yang sudah selesai/ditolak

### 4. **Laporan Kerusakan**
- **Lapor**: Insert laporan ke tabel `laporan_kerusakan`
- **List**: Filter barang rusak dari tabel `barang` WHERE kondisi != 'baik'

### 5. **Manajemen Kelas**
- **Tambah Kelas**: Insert ke tabel `kelas`
- **List Kelas**: Tampilkan semua kelas beserta statistik kerusakan

### 6. **Laporan & Statistik**
- Count total barang: `SELECT COUNT(*) FROM barang`
- Count barang rusak: `SELECT COUNT(*) FROM barang WHERE kondisi != 'baik'`
- Count peminjaman pending: `SELECT COUNT(*) FROM peminjaman_lab WHERE status='pending'`
- Count laporan pending: `SELECT COUNT(*) FROM laporan_kerusakan WHERE status='pending'`

### 7. **Pengaturan Sistem**
- Kelola setting di tabel `settings`
- Add/Edit/Delete pengaturan

---

## 🔒 Security Notes

⚠️ **PENTING - Production Tasks:**

1. **Password Hashing**: Ubah dari plain text menjadi password_hash()
   ```php
   // Register
   $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
   
   // Login
   if (password_verify($_POST['password'], $data['password'])) { ... }
   ```

2. **SQL Injection Protection**: Sudah menggunakan `mysqli_real_escape_string()`, tapi lebih baik gunakan prepared statements:
   ```php
   $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
   $stmt->bind_param("ss", $username, $password);
   $stmt->execute();
   ```

3. **CSRF Protection**: Tambahkan token CSRF di form

4. **Input Validation**: Validasi lebih ketat untuk semua input

5. **Error Handling**: Jangan tampilkan error detail di production

---

## 📝 Cara Menggunakan

### Setup Awal:

1. **Import Database**
   ```bash
   # Buka phpMyAdmin (localhost/phpmyadmin)
   # Buat database baru atau gunakan existing
   # Import file: pkl_caca.sql
   ```

2. **Testing Login**
   - Akses: http://localhost/PKL_Lab/login.php
   - Registrasi akun baru atau gunakan data test
   - Admin dashboard akan terbuka jika login berhasil

3. **Testing Setiap Fitur**
   - Daftar Barang: Lihat list dari database
   - Tambah Barang: Insert data baru ke tabel `barang`
   - Edit Barang: Update data barang
   - Dan seterusnya untuk semua fitur

---

## 🔧 Troubleshooting

### Koneksi Database Error
- Pastikan XAMPP running (Apache + MySQL)
- Cek username/password di Config.php
- Pastikan database `pkl_caca` sudah dibuat

### Session Error (Redirect Loop)
- Pastikan session_start() ada di awal file
- Cek $_SESSION['username'] sudah set setelah login

### Data Tidak Muncul
- Cek query SQL di browser console/error log
- Pastikan data sudah ada di database
- Cek kolom/tabel name apakah sesuai dengan database

---

## 📞 Support

Untuk pertanyaan atau masalah, pastikan:
1. Database sudah import dengan benar
2. Config.php sudah sesuai dengan setup lokal
3. Session sudah running dengan baik
4. Semua file PHP sudah include Config.php dan session_start()

---

**Terakhir diupdate**: 12 Februari 2026
**Database**: pkl_caca
**Server**: XAMPP (MySQL 10.4.32-MariaDB)
