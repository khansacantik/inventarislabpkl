<?php
session_start();
include '../Conn/Config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Cek apakah user adalah admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: dashboard.php");
  exit;
}

// Ambil ID barang dari query parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: daftar-barang.php?error=ID tidak valid");
    exit;
}

// Cek apakah barang ada di database
$query = "SELECT * FROM barang WHERE id = $id";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: daftar-barang.php?error=Barang tidak ditemukan");
    exit;
}

// Hapus barang dari database
$delete_query = "DELETE FROM barang WHERE id = $id";

if (mysqli_query($conn, $delete_query)) {
    header("Location: daftar-barang.php?success=Barang berhasil dihapus");
    exit;
} else {
    header("Location: daftar-barang.php?error=Gagal menghapus barang: " . mysqli_error($conn));
    exit;
}
?>
