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

// Ambil ID jadwal dari query parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: jadwal-lab.php?error=ID tidak valid");
    exit;
}

// Cek apakah jadwal ada di database
$query = "SELECT * FROM jadwal_lab WHERE id = $id";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: jadwal-lab.php?error=Jadwal tidak ditemukan");
    exit;
}

// Hapus jadwal dari database
$delete_query = "DELETE FROM jadwal_lab WHERE id = $id";

if (mysqli_query($conn, $delete_query)) {
    header("Location: jadwal-lab.php?success=Jadwal berhasil dihapus");
    exit;
} else {
    header("Location: jadwal-lab.php?error=Gagal menghapus jadwal: " . mysqli_error($conn));
    exit;
}
?>
