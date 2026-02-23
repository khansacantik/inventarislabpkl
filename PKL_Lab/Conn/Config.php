<?php
// Conn/Config.php
$host = 'localhost';
$username = 'root';  // default XAMPP
$password = '';      // default XAMPP kosong
$database = 'pkl_caca';

// Buat koneksi
$conn = mysqli_connect($host, $username, $password, $database);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Optional: Set timezone
date_default_timezone_set('Asia/Jakarta');

// Tampilkan pesan sukses jika debug (hapus di production)
// echo "Koneksi database berhasil!";
?>