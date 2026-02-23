<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Ambil statistik
$barang_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang"))['total'];
$barang_rusak = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE kondisi != 'baik'"))['total'];
$peminjaman_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman_lab WHERE status = 'pending'"))['total'];
$laporan_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_kerusakan WHERE status = 'pending'"))['total'];
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Laporan & Statistik - Sistem Inventaris</title>
  <link rel="stylesheet" href="../Assets/css/sidebar.css">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { display: flex; background: #f4f6fa; margin: 0; }
    .main { flex: 1; display: flex; flex-direction: column; }
    .navbar {
      height: 60px; background: #fff; display: flex; justify-content: space-between;
      align-items: center; padding: 0 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .content { padding: 25px; overflow-y: auto; flex: 1; }
    .content h2 { font-size: 24px; color: #1d2939; margin-bottom: 5px; }
    .content p { color: #4CAF50; margin-bottom: 25px; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card {
      background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      text-align: center;
    }
    .stat-card h3 { font-size: 32px; color: #4CAF50; font-weight: 700; }
    .stat-card p { color: #666; margin-top: 10px; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>📊 Laporan & Statistik</h2>
    <p>Ringkasan data inventaris sistem</p>
    
    <div class="stats-grid">
      <div class="stat-card">
        <h3><?php echo $barang_total; ?></h3>
        <p>Total Barang</p>
      </div>
      <div class="stat-card">
        <h3><?php echo $barang_rusak; ?></h3>
        <p>Barang Rusak</p>
      </div>
      <div class="stat-card">
        <h3><?php echo $peminjaman_pending; ?></h3>
        <p>Peminjaman Menunggu</p>
      </div>
      <div class="stat-card">
        <h3><?php echo $laporan_pending; ?></h3>
        <p>Laporan Menunggu</p>
      </div>
    </div>
  </div>

  <script>
    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    }
  </script>
</body>
</html>
