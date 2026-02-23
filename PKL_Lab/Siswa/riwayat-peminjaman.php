<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Ambil riwayat peminjaman yang sudah selesai
$query = "SELECT pl.*, u.nama_lengkap FROM peminjaman_lab pl
          LEFT JOIN users u ON pl.user_id = u.id
          WHERE pl.status = 'selesai' OR pl.status = 'ditolak'
          ORDER BY pl.tanggal DESC LIMIT 50";
$result = mysqli_query($conn, $query);
$riwayat_list = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Riwayat Peminjaman Lab - Sistem Inventaris</title>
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
    table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; }
    th { background: #4CAF50; color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    .badge {
      display: inline-block; padding: 5px 10px; border-radius: 3px; font-size: 12px; font-weight: 600;
    }
    .badge-selesai { background: #28a745; color: white; }
    .badge-ditolak { background: #dc3545; color: white; }
    .badge-approved { background: #007bff; color: white; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>📋 Riwayat Peminjaman Lab</h2>
    <p>Lihat riwayat peminjaman lab yang sudah selesai atau ditolak</p>
    
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kelas</th>
          <th>Lab</th>
          <th>Pengguna</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($riwayat_list)): ?>
          <?php foreach ($riwayat_list as $riwayat): ?>
            <tr>
              <td><?php echo date('d/m/Y', strtotime($riwayat['tanggal'])); ?></td>
              <td><?php echo htmlspecialchars($riwayat['kelas']); ?></td>
              <td><?php echo str_replace('_', ' ', $riwayat['lab']); ?></td>
              <td><?php echo htmlspecialchars($riwayat['nama_lengkap'] ?? 'N/A'); ?></td>
              <td>
                <span class="badge badge-<?php echo strtolower($riwayat['status']); ?>">
                  <?php echo ucfirst($riwayat['status']); ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" style="text-align: center; color: #999;">Belum ada riwayat</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script>
    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    }
  </script>
</body>
</html>
