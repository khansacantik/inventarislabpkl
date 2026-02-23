<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$error = '';
$success = '';
$jadwal = null;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: jadwal-lab.php");
    exit;
}

// Ambil data jadwal
$query = "SELECT * FROM jadwal_lab WHERE id = $id";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: jadwal-lab.php");
    exit;
}

$jadwal = mysqli_fetch_assoc($result);

// PROSES UPDATE
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hari = mysqli_real_escape_string($conn, $_POST['hari']);
    $jam_mapel = mysqli_real_escape_string($conn, $_POST['jam_mapel']);
    $kelas_id = isset($_POST['kelas_id']) ? intval($_POST['kelas_id']) : 0;
    $mata_pelajaran = mysqli_real_escape_string($conn, $_POST['mata_pelajaran']);
    
    // Validasi dasar
    if (empty($hari)) {
        $error = 'Hari harus dipilih!';
    } elseif (empty($jam_mapel)) {
        $error = 'Jam mapel harus diisi!';
    } elseif (empty($mata_pelajaran)) {
        $error = 'Mata pelajaran harus diisi!';
    } else {
        // Update ke database
        $update_query = "UPDATE jadwal_lab SET 
                        hari = '$hari', 
                        jam_mapel = '$jam_mapel', 
                        kelas_id = $kelas_id, 
                        mata_pelajaran = '$mata_pelajaran' 
                        WHERE id = $id";
        
        if (mysqli_query($conn, $update_query)) {
            $success = 'Jadwal berhasil diupdate!';
            
            // Refresh data jadwal
            $result = mysqli_query($conn, "SELECT * FROM jadwal_lab WHERE id = $id");
            $jadwal = mysqli_fetch_assoc($result);
        } else {
            $error = 'Error database: ' . mysqli_error($conn);
        }
    }
}

// Ambil data kelas dari database
$kelas_query = "SELECT * FROM kelas ORDER BY nama_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);
$kelas_list = mysqli_fetch_all($kelas_result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Edit Jadwal - Sistem Inventaris</title>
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
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>✏️ Edit Jadwal</h2>
    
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
      </div>
    <?php endif; ?>
    
    <!-- FORM -->
    <div class="form-container">
      <form method="POST" id="editForm">
        <!-- Hari -->
        <div class="form-group">
          <label>Hari *</label>
          <select name="hari" required>
            <option value="">-- Pilih Hari --</option>
            <option value="senin" <?php echo $jadwal['hari'] == 'senin' ? 'selected' : ''; ?>>🗓️ Senin</option>
            <option value="selasa" <?php echo $jadwal['hari'] == 'selasa' ? 'selected' : ''; ?>>🗓️ Selasa</option>
            <option value="rabu" <?php echo $jadwal['hari'] == 'rabu' ? 'selected' : ''; ?>>🗓️ Rabu</option>
            <option value="kamis" <?php echo $jadwal['hari'] == 'kamis' ? 'selected' : ''; ?>>🗓️ Kamis</option>
            <option value="jumat" <?php echo $jadwal['hari'] == 'jumat' ? 'selected' : ''; ?>>🗓️ Jumat</option>
            <option value="sabtu" <?php echo $jadwal['hari'] == 'sabtu' ? 'selected' : ''; ?>>🗓️ Sabtu</option>
          </select>
        </div>

        <!-- Jam Mapel -->
        <div class="form-group">
          <label>Jam Mapel *</label>
          <input type="text" name="jam_mapel" required 
                 value="<?php echo htmlspecialchars($jadwal['jam_mapel']); ?>"
                 placeholder="Contoh: 08:00 - 10:00">
        </div>

        <!-- Kelas -->
        <div class="form-group">
          <label>Kelas</label>
          <select name="kelas_id">
            <option value="">-- Pilih Kelas --</option>
            <?php foreach($kelas_list as $kelas): ?>
              <option value="<?php echo $kelas['id']; ?>" 
                <?php echo ($jadwal['kelas_id'] == $kelas['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($kelas['nama_kelas']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Mata Pelajaran -->
        <div class="form-group">
          <label>Mata Pelajaran *</label>
          <input type="text" name="mata_pelajaran" required 
                 value="<?php echo htmlspecialchars($jadwal['mata_pelajaran']); ?>"
                 placeholder="Contoh: Praktik Jaringan">
        </div>

        <!-- Tombol Submit -->
        <div style="display: flex; gap: 10px; margin-top: 20px;">
          <button type="submit" class="btn">💾 Update Jadwal</button>
          <a href="jadwal-lab.php" class="btn btn-secondary">⬅ Kembali</a>
        </div>
      </form>
    </div>
  </div>

  <script>
    function toggleSubmenu(id) {
      event.preventDefault();
      const submenu = document.getElementById(id);
      if (submenu) {
        submenu.classList.toggle('show');
      }
    }

    // Auto-redirect to jadwal-lab after 2 seconds
    <?php if(!empty($success)): ?>
      setTimeout(function() {
        window.location.href = 'jadwal-lab.php';
      }, 2000);
    <?php endif; ?>
  </script>
</body>
</html>
