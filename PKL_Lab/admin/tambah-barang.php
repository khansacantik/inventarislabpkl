<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$error = '';
$success = '';

// Daftar kategori hardcoded
$kategori_list = array(
    array('id' => '1', 'nama_kategori' => 'Monitor'),
    array('id' => '2', 'nama_kategori' => 'Mouse'),
    array('id' => '3', 'nama_kategori' => 'Keyboard'),
    array('id' => '4', 'nama_kategori' => 'CPU'),
    array('id' => '5', 'nama_kategori' => 'Printer'),
    array('id' => '6', 'nama_kategori' => 'Scanner'),
    array('id' => '7', 'nama_kategori' => 'Headset'),
    array('id' => '8', 'nama_kategori' => 'Kabel'),
    array('id' => '9', 'nama_kategori' => 'Speaker'),
    array('id' => '10', 'nama_kategori' => 'Lainnya')
);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kode_barang = isset($_POST['kode_barang']) ? mysqli_real_escape_string($conn, $_POST['kode_barang']) : '';
    $nama_barang = isset($_POST['nama_barang']) ? mysqli_real_escape_string($conn, $_POST['nama_barang']) : '';
    $kategori = isset($_POST['kategori']) ? mysqli_real_escape_string($conn, $_POST['kategori']) : '';
    $stok = isset($_POST['stok']) ? intval($_POST['stok']) : 0;
    $stok_minimum = isset($_POST['stok_minimum']) ? intval($_POST['stok_minimum']) : 5;
    $kondisi = isset($_POST['kondisi']) ? $_POST['kondisi'] : 'baik';
    $lokasi = isset($_POST['lokasi']) ? mysqli_real_escape_string($conn, $_POST['lokasi']) : '';
    $spesifikasi = isset($_POST['spesifikasi']) ? mysqli_real_escape_string($conn, $_POST['spesifikasi']) : '';
    
    if (empty($kode_barang) || empty($nama_barang)) {
        $error = 'Kode dan nama barang harus diisi!';
    } else {
        // Cek apakah kode_barang sudah ada
        $check_query = "SELECT id FROM barang WHERE kode_barang = '$kode_barang'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = 'Kode barang sudah ada di database! Gunakan kode yang berbeda.';
        } else {
            $insert_query = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, stok, stok_minimum, kondisi, lokasi, spesifikasi) 
                            VALUES ('$kode_barang', '$nama_barang', NULL, '$stok', '$stok_minimum', '$kondisi', '$lokasi', '$spesifikasi')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = 'Barang berhasil ditambahkan!';
            } else {
                $error = 'Error: ' . mysqli_error($conn);
            }
        }
    }
}
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Tambah Barang - Sistem Inventaris</title>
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
    .form-container { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .form-group { margin-bottom: 20px; }
    label { display: block; font-weight: 600; margin-bottom: 8px; color: #222; }
    input, select, textarea {
      width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-family: 'Poppins', sans-serif;
    }
    input:focus, select:focus, textarea:focus { border-color: #4CAF50; outline: none; }
    .btn {
      background: #4CAF50; color: white; padding: 12px 25px; border: none;
      border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: 600;
    }
    .btn:hover { background: #3c9c46; }
    .error-message { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>➕ Tambah Barang Baru</h2>
    <p>Masukkan data barang baru ke dalam sistem inventaris</p>
    
    <?php if(!empty($error)): ?>
      <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if(!empty($success)): ?>
      <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <div class="form-container">
      <form method="POST">
        <div class="form-group">
          <label>Kode Barang *</label>
          <input type="text" name="kode_barang" placeholder="Contoh: BRG001" required>
        </div>

        <div class="form-group">
          <label>Nama Barang *</label>
          <input type="text" name="nama_barang" placeholder="Contoh: Monitor LG 21 inch" required>
        </div>

        <div class="form-group">
          <label>Kategori</label>
          <select name="kategori">
            <option value="">-- Pilih Kategori --</option>
            <option value="Monitor">📺 Monitor</option>
            <option value="Mouse">🖱️ Mouse</option>
            <option value="Keyboard">⌨️ Keyboard</option>
            <option value="CPU">🖥️ CPU</option>
            <option value="Printer">🖨️ Printer</option>
            <option value="Scanner">📠 Scanner</option>
            <option value="Headset">🎧 Headset</option>
            <option value="Kabel">🔌 Kabel</option>
            <option value="Speaker">🔊 Speaker</option>
            <option value="Lainnya">📦 Lainnya</option>
          </select>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
          <div class="form-group">
            <label>Stok *</label>
            <input type="number" name="stok" value="0" required>
          </div>

          <div class="form-group">
            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum" value="5">
          </div>
        </div>

        <div class="form-group">
          <label>Kondisi</label>
          <select name="kondisi">
            <option value="baik">Baik</option>
            <option value="rusak_ringan">Rusak Ringan</option>
            <option value="rusak_berat">Rusak Berat</option>
          </select>
        </div>

        <div class="form-group">
          <label>Lokasi</label>
          <input type="text" name="lokasi" placeholder="Contoh: Lemari 5, Rak 3">
        </div>

        <div class="form-group">
          <label>Spesifikasi</label>
          <textarea name="spesifikasi" rows="4" placeholder="Deskripsi detail barang..."></textarea>
        </div>

        <button type="submit" class="btn">💾 Simpan Barang</button>
        <a href="daftar-barang.php" class="btn" style="background: #6c757d; margin-left: 10px;">⬅ Kembali</a>
      </form>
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
