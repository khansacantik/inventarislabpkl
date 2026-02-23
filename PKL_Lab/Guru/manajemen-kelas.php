<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);
    $jumlah_siswa = $_POST['jumlah_siswa'];
    $reputasi = $_POST['reputasi'];
    
    $insert_query = "INSERT INTO kelas (nama_kelas, wali_kelas, jumlah_siswa, reputasi) 
                    VALUES ('$nama_kelas', '$wali_kelas', '$jumlah_siswa', '$reputasi')";
    
    if (mysqli_query($conn, $insert_query)) {
        $success = 'Kelas berhasil ditambahkan!';
    } else {
        $error = 'Error: ' . mysqli_error($conn);
    }
}

// Ambil data kelas
$query = "SELECT * FROM kelas ORDER BY nama_kelas";
$result = mysqli_query($conn, $query);
$kelas_list = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Manajemen Kelas - Sistem Inventaris</title>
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
    .btn { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; }
    th { background: #4CAF50; color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>👥 Manajemen Kelas</h2>
    <p>Kelola data kelas dan informasi wali kelas</p>
    
    <?php if(!empty($error)): ?>
      <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <?php if(!empty($success)): ?>
      <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo htmlspecialchars($success); ?>
      </div>
    <?php endif; ?>
    
    <button class="btn" onclick="document.getElementById('formKelas').style.display=document.getElementById('formKelas').style.display='none'?'block':'none';">
      ➕ Tambah Kelas Baru
    </button>

    <div id="formKelas" style="display: none; background: white; padding: 20px; margin-top: 20px; border-radius: 8px;">
      <h3>Form Tambah Kelas</h3>
      <form method="POST" style="display: grid; gap: 15px;">
        <input type="text" name="nama_kelas" placeholder="Nama Kelas (contoh: X TKJ 1)" required>
        <input type="text" name="wali_kelas" placeholder="Nama Wali Kelas" required>
        <input type="number" name="jumlah_siswa" placeholder="Jumlah Siswa" required>
        <select name="reputasi" required>
          <option value="baik">Reputasi Baik</option>
          <option value="cukup">Reputasi Cukup</option>
          <option value="perlu_pembinaan">Perlu Pembinaan</option>
        </select>
        <button type="submit" class="btn">Simpan Kelas</button>
      </form>
    </div>

    <table>
      <thead>
        <tr>
          <th>Nama Kelas</th>
          <th>Wali Kelas</th>
          <th>Jumlah Siswa</th>
          <th>Reputasi</th>
          <th>Skor Kerusakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($kelas_list)): ?>
          <?php foreach ($kelas_list as $kelas): ?>
            <tr>
              <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
              <td><?php echo htmlspecialchars($kelas['wali_kelas']); ?></td>
              <td><?php echo $kelas['jumlah_siswa']; ?></td>
              <td><?php echo ucfirst($kelas['reputasi']); ?></td>
              <td><?php echo $kelas['skor_kerusakan']; ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" style="text-align: center; color: #999;">Belum ada data kelas</td></tr>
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
