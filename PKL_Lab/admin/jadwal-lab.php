<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Ambil data jadwal dari database
$query = "SELECT j.*, k.nama_kelas FROM jadwal_lab j 
          LEFT JOIN kelas k ON j.kelas_id = k.id
          ORDER BY FIELD(j.hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'), j.jam_mapel";
$result = mysqli_query($conn, $query);
$jadwal_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Ambil pesan dari query parameter
$success_msg = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error_msg = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Jadwal Lab - Sistem Inventaris</title>
  <link rel="stylesheet" href="../Assets/css/sidebar.css">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { display: flex; background: #f4f6fa; margin: 0; }
    .main { flex: 1; display: flex; flex-direction: column; }
    .navbar {
      height: 60px; background: #fff; display: flex; justify-content: space-between;
      align-items: center; padding: 0 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .navbar h3 { color: #1d2939; font-weight: 600; }
    .navbar .user { display: flex; align-items: center; gap: 10px; }
    .user-circle {
      background: #4CAF50; color: #fff; font-weight: bold; width: 38px; height: 38px;
      border-radius: 50%; display: flex; justify-content: center; align-items: center;
    }
    .content { padding: 25px; overflow-y: auto; flex: 1; }
    .content h2 { font-size: 24px; color: #1d2939; margin-bottom: 5px; }
    .content p { color: #4CAF50; margin-bottom: 25px; }
    table {
      width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      border-radius: 8px; overflow: hidden;
    }
    th { background: #4CAF50; color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    .btn {
      background: #4CAF50; color: white; padding: 8px 12px; border: none;
      border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 13px;
    }
    .btn:hover { background: #3c9c46; }
    .btn-danger { background: #e74c3c; }
    .btn-danger:hover { background: #c0392b; }
    .success-message {
      background: #d4edda; color: #155724; padding: 15px; border-radius: 8px;
      margin-bottom: 20px; border: 1px solid #c3e6cb;
    }
    .error-message {
      background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px;
      margin-bottom: 20px; border: 1px solid #f5c6cb;
    }
    .badge {
      padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;
    }
    .badge-senin { background: #cfe9ff; color: #084298; }
    .badge-selasa { background: #e2e3e5; color: #383d41; }
    .badge-rabu { background: #d1e7dd; color: #0f5132; }
    .badge-kamis { background: #ffeaa7; color: #856404; }
    .badge-jumat { background: #ffe0b2; color: #e65100; }
    .badge-sabtu { background: #f5c2c7; color: #842029; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>📅 Jadwal Lab</h2>
    <p>Kelola jadwal penggunaan lab untuk setiap kelas</p>
    
    <?php if (!empty($success_msg)): ?>
      <div class="success-message">
        <strong>Sukses!</strong> <?php echo $success_msg; ?>
      </div>
    <?php endif; ?>
    
    <?php if (!empty($error_msg)): ?>
      <div class="error-message">
        <strong>Error!</strong> <?php echo $error_msg; ?>
      </div>
    <?php endif; ?>
    
    <a href="tambah-jadwal.php" class="btn" style="margin-bottom: 20px;">➕ Tambah Jadwal Baru</a>
    
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Hari</th>
          <th>Jam</th>
          <th>Kelas</th>
          <th>Mata Pelajaran</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($jadwal_list)): ?>
          <?php foreach ($jadwal_list as $jadwal): ?>
            <tr>
              <td><?php echo $jadwal['id']; ?></td>
              <td>
                <span class="badge badge-<?php echo strtolower($jadwal['hari']); ?>">
                  <?php echo ucfirst($jadwal['hari']); ?>
                </span>
              </td>
              <td><?php echo htmlspecialchars($jadwal['jam_mapel']); ?></td>
              <td><?php echo htmlspecialchars($jadwal['nama_kelas'] ?? 'N/A'); ?></td>
              <td><?php echo htmlspecialchars($jadwal['mata_pelajaran']); ?></td>
              <td>
                <a href="edit-jadwal.php?id=<?php echo $jadwal['id']; ?>" class="btn">Edit</a>
                <a href="#" class="btn btn-danger" onclick="hapusJadwal(<?php echo $jadwal['id']; ?>, event)">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; color: #999;">Belum ada jadwal lab</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script>
    function toggleSubmenu(id) {
      event.preventDefault();
      const submenu = document.getElementById(id);
      if (submenu) {
        submenu.classList.toggle('show');
      }
    }

    function hapusJadwal(id, event) {
      event.preventDefault();
      if (confirm('Apakah Anda yakin ingin menghapus jadwal ini?')) {
        window.location.href = 'hapus-jadwal.php?id=' + id;
      }
    }
  </script>
</body>
</html>
