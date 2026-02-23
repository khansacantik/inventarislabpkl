<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$error = '';
$success = '';
$barang = null;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: daftar-barang.php");
    exit;
}

// Ambil data barang
$query = "SELECT * FROM barang WHERE id = $id";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: daftar-barang.php");
    exit;
}

$barang = mysqli_fetch_assoc($result);

// PROSES UPDATE
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori_id = isset($_POST['kategori_id']) ? intval($_POST['kategori_id']) : 0;
    $stok = intval($_POST['stok']);
    $stok_minimum = intval($_POST['stok_minimum']);
    $kondisi = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $spesifikasi = mysqli_real_escape_string($conn, $_POST['spesifikasi']);
    
    // Validasi dasar
    if (empty($nama_barang)) {
        $error = 'Nama barang harus diisi!';
    } elseif ($kategori_id <= 0) {
        $error = 'Kategori barang harus dipilih!';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh negatif!';
    } else {
        // Update ke database
        $update_query = "UPDATE barang SET 
                        nama_barang = '$nama_barang', 
                        kategori_id = $kategori_id, 
                        stok = $stok, 
                        stok_minimum = $stok_minimum, 
                        kondisi = '$kondisi', 
                        lokasi = '$lokasi', 
                        spesifikasi = '$spesifikasi' 
                        WHERE id = $id";
        
        if (mysqli_query($conn, $update_query)) {
            $success = 'Barang berhasil diupdate!';
            
            // Refresh data barang
            $result = mysqli_query($conn, "SELECT * FROM barang WHERE id = $id");
            $barang = mysqli_fetch_assoc($result);
        } else {
            $error = 'Error database: ' . mysqli_error($conn);
        }
    }
}

// Ambil data kategori dari database
$kat_query = "SELECT * FROM kategori_barang ORDER BY nama_kategori";
$kat_result = mysqli_query($conn, $kat_query);

// Cek apakah tabel kategori_barang ada isinya
if (mysqli_num_rows($kat_result) == 0) {
    // Jika kosong, buat default categories
    $default_categories = ['Monitor', 'Mouse', 'Keyboard', 'CPU', 'Printer', 'Scanner', 'Headset', 'Kabel', 'Speaker', 'Lainnya'];
    foreach ($default_categories as $cat) {
        mysqli_query($conn, "INSERT INTO kategori_barang (nama_kategori) VALUES ('$cat')");
    }
    // Ambil ulang data kategori
    $kat_result = mysqli_query($conn, "SELECT * FROM kategori_barang ORDER BY nama_kategori");
}

$kategori_list = mysqli_fetch_all($kat_result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Edit Barang - Sistem Inventaris</title>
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
    .content h2 { font-size: 24px; color: #1d2939; margin-bottom: 20px; }
    .form-container { background: white; padding: 30px; border-radius: 8px; max-width: 700px; margin: 0 auto; }
    .form-group { margin-bottom: 20px; }
    label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; }
    input, select, textarea {
      width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; 
      font-family: 'Poppins', sans-serif; transition: all 0.3s;
    }
    input:focus, select:focus, textarea:focus { 
      border-color: #4CAF50; outline: none; box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
    }
    .btn {
      background: #4CAF50; color: white; padding: 12px 30px; border: none;
      border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: 600;
      transition: background 0.3s;
    }
    .btn:hover { background: #3c9c46; }
    .btn-secondary {
      background: #6c757d; margin-left: 10px;
    }
    .btn-secondary:hover { background: #5a6268; }
    .error-message { 
      background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; 
      margin-bottom: 20px; border: 1px solid #f5c6cb;
    }
    .success-message { 
      background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; 
      margin-bottom: 20px; border: 1px solid #c3e6cb;
    }
    .info-note {
      background: #e7f3ff; padding: 10px; border-radius: 5px; margin-bottom: 20px;
      border-left: 4px solid #2196F3; font-size: 14px;
    }
    .disabled-input {
      background: #f5f5f5; cursor: not-allowed;
    }
  </style>
</head>
<body>
  <!-- SIDEBAR -->
  <div class="sidebar">
    <h2>AS Inventaris</h2>
    <div class="menu">
      <a href="dashboard.php">🏠 Dashboard</a>
      <hr>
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
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="main">
    <div class="navbar">
      <h3>Edit Barang</h3>
      <div class="user">
        <span class="user-circle"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></span>
        <b><?php echo htmlspecialchars($_SESSION['username']); ?></b>
      </div>
    </div>
    
    <div class="content">
      <h2>✏️ Edit Barang</h2>
      
      <!-- INFO NOTE -->
      <div class="info-note">
        <strong>Info:</strong> Kolom dengan tanda * wajib diisi.
      </div>
      
      <!-- ERROR MESSAGE -->
      <?php if(!empty($error)): ?>
        <div class="error-message">
          <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <!-- SUCCESS MESSAGE -->
      <?php if(!empty($success)): ?>
        <div class="success-message">
          <strong>Sukses!</strong> <?php echo htmlspecialchars($success); ?>
          <br><small>Data barang berhasil diperbarui.</small>
        </div>
      <?php endif; ?>
      
      <!-- FORM -->
      <div class="form-container">
        <form method="POST" id="editForm">
          <!-- Kode Barang (Readonly) -->
          <div class="form-group">
            <label>Kode Barang</label>
            <input type="text" class="disabled-input" 
                   value="<?php echo htmlspecialchars($barang['kode_barang']); ?>" 
                   disabled readonly>
            <small style="color: #666;">Kode barang tidak dapat diubah</small>
          </div>

          <!-- Nama Barang -->
          <div class="form-group">
            <label>Nama Barang *</label>
            <input type="text" name="nama_barang" 
                   value="<?php echo htmlspecialchars($barang['nama_barang']); ?>" 
                   required 
                   placeholder="Masukkan nama barang">
          </div>

          <!-- Kategori -->
          <div class="form-group">
            <label>Kategori *</label>
            <select name="kategori_id" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach($kategori_list as $kat): ?>
                <option value="<?php echo $kat['id']; ?>" 
                  <?php echo ($barang['kategori_id'] == $kat['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Stok dan Stok Minimum (2 kolom) -->
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
              <label>Stok *</label>
              <input type="number" name="stok" 
                     value="<?php echo $barang['stok']; ?>" 
                     required min="0" step="1">
            </div>

            <div class="form-group">
              <label>Stok Minimum</label>
              <input type="number" name="stok_minimum" 
                     value="<?php echo $barang['stok_minimum']; ?>" 
                     min="0" step="1">
            </div>
          </div>

          <!-- Kondisi -->
          <div class="form-group">
            <label>Kondisi</label>
            <select name="kondisi">
              <option value="baik" <?php echo $barang['kondisi'] == 'baik' ? 'selected' : ''; ?>>
                👍 Baik
              </option>
              <option value="rusak_ringan" <?php echo $barang['kondisi'] == 'rusak_ringan' ? 'selected' : ''; ?>>
                ⚠️ Rusak Ringan
              </option>
              <option value="rusak_berat" <?php echo $barang['kondisi'] == 'rusak_berat' ? 'selected' : ''; ?>>
                ❌ Rusak Berat
              </option>
            </select>
          </div>

          <!-- Lokasi -->
          <div class="form-group">
            <label>Lokasi</label>
            <input type="text" name="lokasi" 
                   value="<?php echo htmlspecialchars($barang['lokasi']); ?>" 
                   placeholder="Contoh: Lab Komputer 1, Rak A">
          </div>

          <!-- Spesifikasi -->
          <div class="form-group">
            <label>Spesifikasi</label>
            <textarea name="spesifikasi" rows="4" 
                      placeholder="Contoh: RAM 8GB, SSD 256GB, Processor i5"><?php 
                      echo htmlspecialchars($barang['spesifikasi']); 
            ?></textarea>
          </div>

          <!-- Tombol Submit -->
          <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button type="submit" class="btn">💾 Update Barang</button>
            <a href="daftar-barang.php" class="btn btn-secondary">⬅ Kembali</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    // Toggle submenu function
    function toggleSubmenu(id) {
      event.preventDefault();
      const submenu = document.getElementById(id);
      if (submenu) {
        submenu.classList.toggle('show');
      }
    }

    // Form validation sebelum submit
    document.getElementById('editForm').addEventListener('submit', function(e) {
      const kategori = document.querySelector('select[name="kategori_id"]').value;
      const nama = document.querySelector('input[name="nama_barang"]').value;
      const stok = document.querySelector('input[name="stok"]').value;
      
      if (!kategori) {
        e.preventDefault();
        alert('Pilih kategori barang terlebih dahulu!');
        return false;
      }
      
      if (!nama.trim()) {
        e.preventDefault();
        alert('Nama barang tidak boleh kosong!');
        return false;
      }
      
      if (parseInt(stok) < 0) {
        e.preventDefault();
        alert('Stok tidak boleh negatif!');
        return false;
      }
    });

    // Auto-redirect to daftar-barang after 2 seconds
    <?php if(!empty($success)): ?>
      setTimeout(function() {
        window.location.href = 'daftar-barang.php';
      }, 2000);
    <?php endif; ?>
  </script>
</body>
</html>