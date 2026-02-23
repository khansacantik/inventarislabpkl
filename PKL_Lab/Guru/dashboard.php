<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$username = $_SESSION['username'];
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'User';

// Query statistik dari database
$total_barang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang"))['total'];
$barang_rusak = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE kondisi != 'baik'"))['total'];
$peminjaman_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman_lab WHERE status = 'pending'"))['total'];
$laporan_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM laporan_kerusakan WHERE status = 'pending'"))['total'];

// Query reputasi kelas
$kelas_query = "SELECT * FROM kelas ORDER BY skor_kerusakan DESC LIMIT 5";
$kelas_result = mysqli_query($conn, $kelas_query);
$kelas_list = mysqli_fetch_all($kelas_result, MYSQLI_ASSOC);

// Query barang dengan stok rendah
$stok_rendah_query = "SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok LIMIT 5";
$stok_rendah_result = mysqli_query($conn, $stok_rendah_query);
$stok_rendah_list = mysqli_fetch_all($stok_rendah_result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - Sistem Inventaris</title>

  <!-- Panggil CSS Sidebar Global -->
  <link rel="stylesheet" href="../Assets/css/sidebar.css">

  <style>
    /* === CSS Tambahan Khusus Dashboard === */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      display: flex;
      background: #f4f6fa;
      height: 100vh;
      overflow: hidden;
    }

    .main {
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .navbar {
      height: 60px;
      background: #fff;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 25px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .navbar h3 {
      color: #1d2939;
      font-weight: 600;
    }

    .navbar input {
      width: 250px;
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid #ccc;
      outline: none;
    }

    .navbar .user {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-circle {
      background: #4CAF50;
      color: #fff;
      font-weight: bold;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .content {
      padding: 25px;
      overflow-y: auto;
      flex: 1;
    }

    .content h2 {
      font-size: 24px;
      color: #1d2939;
      margin-bottom: 5px;
    }

    .content p {
      color: #4CAF50;
      margin-bottom: 25px;
    }

    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      background: #fff;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 3px 6px rgba(0,0,0,0.05);
      transition: transform 0.2s;
    }

    .card:hover {
      transform: translateY(-3px);
    }

    .card h4 {
      font-size: 15px;
      color: #555;
    }

    .card h3 {
      font-size: 26px;
      margin: 8px 0;
      color: #1d2939;
    }

    .card span {
      font-size: 13px;
      color: #4CAF50;
    }

    .section {
      background: #fff;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 3px 6px rgba(0,0,0,0.05);
      margin-bottom: 25px;
    }

    .section h4 {
      margin-bottom: 15px;
      color: #1d2939;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 10px 8px;
      text-align: left;
      border-bottom: 1px solid #e5e7eb;
      font-size: 14px;
    }

    th {
      background: #f9fafb;
      color: #333;
    }

    .status {
      font-weight: 600;
      border-radius: 5px;
      padding: 5px 10px;
      font-size: 13px;
      color: #fff;
    }

    .status.aman { background: #4CAF50; }
    .status.warning { background: #f59e0b; }
    .status.blacklist { background: #ef4444; }

    .aksi button {
      background: #4CAF50;
      color: #fff;
      border: none;
      border-radius: 5px;
      padding: 5px 8px;
      cursor: pointer;
    }

    .aksi button:hover {
      background: #3e9443;
    }

    @media (max-width: 900px) {
      .sidebar { display: none; }
      .navbar input { width: 180px; }
    }
  </style>
</head>
<body>
  <!-- Sidebar Global - dari includes/header.php -->
  <?php include '../includes/header.php'; ?>

  <div class="content">
      <h2>Selamat datang kembali, <?php echo htmlspecialchars($username); ?> 👋</h2>
      <p>Berikut ringkasan data terbaru inventaris laboratorium.</p>

      <div class="cards">
        <div class="card">
          <h4>Total Barang</h4>
          <h3><?php echo $total_barang; ?></h3>
          <span>Semua item inventaris</span>
        </div>
        <div class="card">
          <h4>Barang Rusak</h4>
          <h3><?php echo $barang_rusak; ?></h3>
          <span>Perlu pemeriksaan/perbaikan</span>
        </div>
        <div class="card">
          <h4>Peminjaman Pending</h4>
          <h3><?php echo $peminjaman_pending; ?></h3>
          <span>Menunggu persetujuan</span>
        </div>
        <div class="card">
          <h4>Laporan Pending</h4>
          <h3><?php echo $laporan_pending; ?></h3>
          <span>Kerusakan yang dilaporkan</span>
        </div>
      </div>

      <div class="section">
        <h4>📋 Status Kelas Terbaru</h4>
        <table>
          <tr>
            <th>Kelas</th>
            <th>Wali Kelas</th>
            <th>Total Kerusakan</th>
            <th>Reputasi</th>
            <th>Status</th>
          </tr>
          <?php if (!empty($kelas_list)): ?>
            <?php foreach ($kelas_list as $kelas): ?>
              <tr>
                <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                <td><?php echo htmlspecialchars($kelas['wali_kelas']); ?></td>
                <td><?php echo $kelas['total_kerusakan']; ?> kerusakan</td>
                <td><?php echo ucfirst($kelas['reputasi']); ?></td>
                <td>
                  <?php 
                    $score = floatval($kelas['skor_kerusakan']);
                    if ($score > 75) {
                      echo '<span class="status blacklist">🔴 BLACKLIST</span>';
                    } elseif ($score > 40) {
                      echo '<span class="status warning">🟠 WARNING</span>';
                    } else {
                      echo '<span class="status aman">🟢 AMAN</span>';
                    }
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align: center; color: #999;">Belum ada data kelas</td></tr>
          <?php endif; ?>
        </table>
      </div>

      <div class="section">
        <h4>⚠️ Barang dengan Stok Rendah</h4>
        <table>
          <tr>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Stok Saat Ini</th>
            <th>Stok Minimum</th>
            <th>Status</th>
          </tr>
          <?php if (!empty($stok_rendah_list)): ?>
            <?php foreach ($stok_rendah_list as $barang): ?>
              <tr>
                <td><?php echo htmlspecialchars($barang['kode_barang']); ?></td>
                <td><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
                <td><?php echo $barang['stok']; ?></td>
                <td><?php echo $barang['stok_minimum']; ?></td>
                <td>
                  <?php 
                    if ($barang['stok'] == 0) {
                      echo '<span class="status blacklist">KOSONG</span>';
                    } elseif ($barang['stok'] <= $barang['stok_minimum']) {
                      echo '<span class="status warning">RENDAH</span>';
                    } else {
                      echo '<span class="status aman">OK</span>';
                    }
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align: center; color: #999;">Semua barang stok OK</td></tr>
          <?php endif; ?>
        </table>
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


  <style>
    /* === CSS Tambahan Khusus Dashboard === */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      display: flex;
      background: #f4f6fa;
      height: 100vh;
      overflow: hidden;
    }

    .main {
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .navbar {
      height: 60px;
      background: #fff;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 25px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .navbar h3 {
      color: #1d2939;
      font-weight: 600;
    }

    .navbar input {
      width: 250px;
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid #ccc;
      outline: none;
    }

    .navbar .user {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-circle {
      background: #4CAF50;
      color: #fff;
      font-weight: bold;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .content {
      padding: 25px;
      overflow-y: auto;
      flex: 1;
    }

    .content h2 {
      font-size: 24px;
      color: #1d2939;
      margin-bottom: 5px;
    }

    .content p {
      color: #4CAF50;
      margin-bottom: 25px;
    }

    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      background: #fff;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 3px 6px rgba(0,0,0,0.05);
      transition: transform 0.2s;
    }

    .card:hover {
      transform: translateY(-3px);
    }

    .card h4 {
      font-size: 15px;
      color: #555;
    }

    .card h3 {
      font-size: 26px;
      margin: 8px 0;
      color: #1d2939;
    }

    .card span {
      font-size: 13px;
      color: #4CAF50;
    }

    .section {
      background: #fff;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 3px 6px rgba(0,0,0,0.05);
      margin-bottom: 25px;
    }

    .section h4 {
      margin-bottom: 15px;
      color: #1d2939;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 10px 8px;
      text-align: left;
      border-bottom: 1px solid #e5e7eb;
      font-size: 14px;
    }

    th {
      background: #f9fafb;
      color: #333;
    }

    .status {
      font-weight: 600;
      border-radius: 5px;
      padding: 5px 10px;
      font-size: 13px;
      color: #fff;
    }

    .status.aman { background: #4CAF50; }
    .status.warning { background: #f59e0b; }
    .status.blacklist { background: #ef4444; }

    .aksi button {
      background: #4CAF50;
      color: #fff;
      border: none;
      border-radius: 5px;
      padding: 5px 8px;
      cursor: pointer;
    }

    .aksi button:hover {
      background: #3e9443;
    }

    @media (max-width: 900px) {
      .sidebar { display: none; }
      .navbar input { width: 180px; }
    }
</head>
<body>
  <!-- Sidebar Global - dari includes/header.php -->
  <?php include '../includes/header.php'; ?>

  <div class="main">
    <div class="navbar">
      <h3>Dashboard Overview</h3>
      <input type="text" placeholder="Cari sesuatu...">
      <div class="user">
        <span class="user-circle"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
        <!-- TAMPILKAN USERNAME DARI SESSION -->
        <b><?php echo htmlspecialchars($username); ?> (<?php echo $role; ?>)</b>
      </div>
    </div>

    <div class="content">
      <h2>Selamat datang kembali, <?php echo htmlspecialchars($username); ?> 👋</h2>
      <p>Berikut ringkasan data terbaru inventaris laboratorium.</p>

      <div class="cards">
        <div class="card">
          <h4>Total Barang</h4>
          <h3><?php echo $total_barang; ?></h3>
          <span>Semua item inventaris</span>
        </div>
        <div class="card">
          <h4>Barang Rusak</h4>
          <h3><?php echo $barang_rusak; ?></h3>
          <span>Perlu pemeriksaan/perbaikan</span>
        </div>
        <div class="card">
          <h4>Peminjaman Pending</h4>
          <h3><?php echo $peminjaman_pending; ?></h3>
          <span>Menunggu persetujuan</span>
        </div>
        <div class="card">
          <h4>Laporan Pending</h4>
          <h3><?php echo $laporan_pending; ?></h3>
          <span>Kerusakan yang dilaporkan</span>
        </div>
      </div>

      <div class="section">
        <h4>📋 Status Kelas Terbaru</h4>
        <table>
          <tr>
            <th>Kelas</th>
            <th>Wali Kelas</th>
            <th>Total Kerusakan</th>
            <th>Reputasi</th>
            <th>Status</th>
          </tr>
          <?php if (!empty($kelas_list)): ?>
            <?php foreach ($kelas_list as $kelas): ?>
              <tr>
                <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                <td><?php echo htmlspecialchars($kelas['wali_kelas']); ?></td>
                <td><?php echo $kelas['total_kerusakan']; ?> kerusakan</td>
                <td><?php echo ucfirst($kelas['reputasi']); ?></td>
                <td>
                  <?php 
                    $score = floatval($kelas['skor_kerusakan']);
                    if ($score > 75) {
                      echo '<span class="status blacklist">🔴 BLACKLIST</span>';
                    } elseif ($score > 40) {
                      echo '<span class="status warning">🟠 WARNING</span>';
                    } else {
                      echo '<span class="status aman">🟢 AMAN</span>';
                    }
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align: center; color: #999;">Belum ada data kelas</td></tr>
          <?php endif; ?>
        </table>
      </div>

      <div class="section">
        <h4>⚠️ Barang dengan Stok Rendah</h4>
        <table>
          <tr>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Stok Saat Ini</th>
            <th>Stok Minimum</th>
            <th>Status</th>
          </tr>
          <?php if (!empty($stok_rendah_list)): ?>
            <?php foreach ($stok_rendah_list as $barang): ?>
              <tr>
                <td><?php echo htmlspecialchars($barang['kode_barang']); ?></td>
                <td><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
                <td><?php echo $barang['stok']; ?></td>
                <td><?php echo $barang['stok_minimum']; ?></td>
                <td>
                  <?php 
                    if ($barang['stok'] == 0) {
                      echo '<span class="status blacklist">KOSONG</span>';
                    } elseif ($barang['stok'] <= $barang['stok_minimum']) {
                      echo '<span class="status warning">RENDAH</span>';
                    } else {
                      echo '<span class="status aman">OK</span>';
                    }
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align: center; color: #999;">Semua barang stok OK</td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>

  <script>
    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.classList.toggle('show');
    }
  </script>
</body>
</html>
