<?php
// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil role dari session
$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';

// Tentukan judul halaman berdasarkan role
$page_title = 'Dashboard Inventaris';
$logo_text = 'AS Inventaris';
?>

<div class="sidebar">
    <h2><?php echo $logo_text; ?></h2>
    <div class="menu">
        <a href="dashboard.php" class="active">🏠 Dashboard</a>
        <hr>

        <?php if ($role === 'admin'): ?>
            <!-- MENU ADMIN -->
            <a href="#" class="dropdown" onclick="toggleSubmenu('inventaris')">📦 Inventaris ▾</a>
            <div class="submenu" id="inventaris">
                <a href="daftar-barang.php">Daftar Barang</a>
                <a href="tambah-barang.php">Tambah Barang</a>
                <a href="jadwal-lab.php">📅 Jadwal Lab</a>
            </div>

            <a href="laporan-kerusakan.php">🧾 Laporan Kerusakan</a>
            <a href="#" class="dropdown" onclick="toggleSubmenu('peminjaman')">🔑 Peminjaman Lab ▾</a>
            <div class="submenu" id="peminjaman">
                <a href="peminjaman.php">Peminjaman</a>
                <a href="riwayat-peminjaman.php">Riwayat</a>
            </div>
            <a href="manajemen-kelas.php">👥 Manajemen Kelas</a>
            <a href="laporan.php">📊 Laporan & Statistik</a>

        <?php elseif ($role === 'guru'): ?>
            <!-- MENU GURU -->
            <a href="peminjaman.php">🔑 Ajukan Peminjaman Lab</a>
            <a href="riwayat-peminjaman.php">📋 Riwayat Peminjaman</a>
            <a href="laporan-kerusakan.php">🧾 Laporan Kerusakan</a>
            <a href="manajemen-kelas.php">👥 Manajemen Kelas</a>

        <?php elseif ($role === 'siswa'): ?>
            <!-- MENU SISWA -->
            <a href="peminjaman.php">🔑 Peminjaman Lab</a>
            <a href="riwayat-peminjaman.php">📋 Riwayat Peminjaman</a>
            <a href="laporan-kerusakan.php">🧾 Laporan Kerusakan</a>

        <?php endif; ?>

        <hr>
        <a href="logout.php" style="color: #e74c3c;">🚪 Logout</a>
    </div>
</div>

<div class="main">
    <div class="navbar">
        <h3><?php 
            if ($role === 'admin') {
                echo 'Dashboard Admin - Manajemen Inventaris';
            } elseif ($role === 'guru') {
                echo 'Dashboard Guru - Manajemen Lab';
            } elseif ($role === 'siswa') {
                echo 'Dashboard Siswa - Peminjaman Lab';
            } else {
                echo 'Dashboard Inventaris';
            }
        ?></h3>
        <input type="text" placeholder="Cari sesuatu...">
        <div class="user">
            <span class="user-circle"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
            <div>
                <b><?php echo htmlspecialchars($username); ?></b>
                <small><?php echo ucfirst($role); ?></small>
            </div>
        </div>
    </div>

<script>
  // Fungsi untuk toggle submenu di sidebar
  function toggleSubmenu(menuId) {
    event.preventDefault();
    const submenu = document.getElementById(menuId);
    if (submenu) {
      submenu.classList.toggle('show');
    }
  }

  // Tandai menu aktif berdasarkan halaman saat ini
  document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const menuLinks = document.querySelectorAll('.sidebar .menu a');
    
    menuLinks.forEach(link => {
      const href = link.getAttribute('href');
      if (href && href.endsWith(currentPage)) {
        link.classList.add('active');
      }
    });
  });
</script>