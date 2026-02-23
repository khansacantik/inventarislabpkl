<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Ambil data barang dari database
$query = "SELECT b.*, k.nama_kategori FROM barang b 
          LEFT JOIN kategori_barang k ON b.kategori_id = k.id
          ORDER BY b.created_at DESC";
$result = mysqli_query($conn, $query);
$barang_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Ambil pesan dari query parameter
$success_msg = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error_msg = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Daftar Barang - Sistem Inventaris</title>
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
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>📦 Daftar Barang Inventaris</h2>
    <p>Kelola dan pantau semua barang dalam inventaris</p>
    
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
    
    <a href="tambah-barang.php" class="btn" style="margin-bottom: 20px;">➕ Tambah Barang Baru</a>
    
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Kode Barang</th>
          <th>Nama Barang</th>
          <th>Stok</th>
          <th>Kondisi</th>
          <th>Lokasi</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($barang_list)): ?>
          <?php foreach ($barang_list as $barang): ?>
            <tr>
              <td><?php echo $barang['id']; ?></td>
              <td><?php echo htmlspecialchars($barang['kode_barang']); ?></td>
              <td><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
              <td><?php echo $barang['stok']; ?></td>
              <td><?php echo htmlspecialchars($barang['kondisi']); ?></td>
              <td><?php echo htmlspecialchars($barang['lokasi']); ?></td>
              <td>
                <a href="edit-barang.php?id=<?php echo $barang['id']; ?>" class="btn">Edit</a>
                <a href="#" class="btn btn-danger" onclick="hapusBarang(<?php echo $barang['id']; ?>, event)">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="8" style="text-align: center; color: #999;">Belum ada data barang</td></tr>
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

    function hapusBarang(id, event) {
      event.preventDefault();
      if (confirm('Apakah Anda yakin ingin menghapus barang ini?')) {
        window.location.href = 'hapus_barang.php?id=' + id;
      }
    }
  </script>
</body>
</html>
