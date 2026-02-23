<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

$error = '';
$success = '';

// Proses Tambah Data
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);
    $jumlah_siswa = $_POST['jumlah_siswa'];
    $reputasi = $_POST['reputasi'];
    $skor_kerusakan = $_POST['skor_kerusakan'];
    $total_kerusakan = $_POST['total_kerusakan'];
    
    $insert_query = "INSERT INTO kelas (nama_kelas, wali_kelas, jumlah_siswa, reputasi, skor_kerusakan, total_kerusakan) 
                    VALUES ('$nama_kelas', '$wali_kelas', '$jumlah_siswa', '$reputasi', '$skor_kerusakan', '$total_kerusakan')";
    
    if (mysqli_query($conn, $insert_query)) {
        $success = 'Kelas berhasil ditambahkan!';
    } else {
        $error = 'Error: ' . mysqli_error($conn);
    }
}

// Proses Edit Data
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = isset($_POST['id_kelas']) ? $_POST['id_kelas'] : null;
    if (!$id) {
        $error = 'ID kelas tidak valid!';
    } else {
        $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
        $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);
        $jumlah_siswa = $_POST['jumlah_siswa'];
        $reputasi = $_POST['reputasi'];
        $skor_kerusakan = $_POST['skor_kerusakan'];
        $total_kerusakan = $_POST['total_kerusakan'];
        
        $update_query = "UPDATE kelas SET 
                        nama_kelas = '$nama_kelas',
                        wali_kelas = '$wali_kelas',
                        jumlah_siswa = '$jumlah_siswa',
                        reputasi = '$reputasi',
                        skor_kerusakan = '$skor_kerusakan',
                        total_kerusakan = '$total_kerusakan'
                        WHERE id = $id";
    
        if (mysqli_query($conn, $update_query)) {
            $success = 'Kelas berhasil diupdate!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    }
}

// Proses Hapus Data
if (isset($_GET['hapus'])) {
    $id_kelas = $_GET['hapus'];
    $delete_query = "DELETE FROM kelas WHERE id = $id_kelas";
    
    if (mysqli_query($conn, $delete_query)) {
        $success = 'Kelas berhasil dihapus!';
    } else {
        $error = 'Error: ' . mysqli_error($conn);
    }
}

// Ambil data kelas untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_kelas = $_GET['edit'];
    $edit_query = "SELECT * FROM kelas WHERE id = $id_kelas";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_data = mysqli_fetch_assoc($edit_result);
}

// Ambil semua data kelas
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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
    
    /* Button Styles */
    .btn {
      background: #4CAF50; color: white; padding: 10px 20px; border: none; 
      border-radius: 5px; cursor: pointer; font-size: 14px;
      transition: background 0.3s;
    }
    .btn:hover { background: #45a049; }
    .btn-edit { background: #2196F3; }
    .btn-edit:hover { background: #0b7dda; }
    .btn-hapus { background: #f44336; }
    .btn-hapus:hover { background: #da190b; }
    .btn-kecil { padding: 5px 10px; font-size: 12px; margin: 0 2px; }
    
    /* Table Styles */
    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      margin-top: 20px;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
    }
    th {
      background: #4CAF50;
      color: white;
      padding: 12px;
      text-align: left;
      font-weight: 500;
    }
    td {
      padding: 12px;
      border-bottom: 1px solid #ddd;
    }
    tr:hover { background: #f5f5f5; }
    
    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
      background-color: #fefefe;
      margin: 50px auto;
      padding: 25px;
      border-radius: 10px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 5px 30px rgba(0,0,0,0.3);
      animation: slideDown 0.3s ease;
    }
    
    @keyframes slideDown {
      from {
        transform: translateY(-100px);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #4CAF50;
    }
    
    .modal-header h3 {
      color: #1d2939;
      font-size: 20px;
    }
    
    .close {
      color: #aaa;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      transition: color 0.3s;
    }
    
    .close:hover {
      color: #f44336;
    }
    
    .form-group {
      margin-bottom: 15px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 5px;
      color: #333;
      font-weight: 500;
    }
    
    .form-group input,
    .form-group select {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
      transition: border 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus {
      outline: none;
      border-color: #4CAF50;
    }
    
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    
    /* Alert Styles */
    .alert {
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    
    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    .close-alert {
      cursor: pointer;
      font-size: 20px;
      font-weight: bold;
    }
    
    /* Reputasi Badge */
    .badge {
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .badge.baik { background: #d4edda; color: #155724; }
    .badge.cukup { background: #fff3cd; color: #856404; }
    .badge.perlu_pembinaan { background: #f8d7da; color: #721c24; }
    
    /* Action Buttons */
    .action-buttons {
      display: flex;
      gap: 5px;
    }
    
    /* Empty State */
    .empty-state {
      text-align: center;
      padding: 40px;
      color: #999;
    }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2><i class="fas fa-users"></i> Manajemen Kelas</h2>
    <p>Kelola data kelas, wali kelas, dan informasi kerusakan</p>
    
    <!-- Alert Messages -->
    <?php if(!empty($error)): ?>
      <div class="alert alert-error">
        <span><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></span>
        <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
      </div>
    <?php endif; ?>

    <?php if(!empty($success)): ?>
      <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></span>
        <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
      </div>
    <?php endif; ?>
    
    <!-- Tombol Tambah -->
    <button class="btn" onclick="openModal('tambah')">
      <i class="fas fa-plus"></i> Tambah Kelas Baru
    </button>

    <!-- Tabel Data Kelas -->
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Kelas</th>
          <th>Wali Kelas</th>
          <th>Jumlah Siswa</th>
          <th>Reputasi</th>
          <th>Skor Kerusakan</th>
          <th>Total Kerusakan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($kelas_list)): ?>
          <?php $no = 1; ?>
          <?php foreach ($kelas_list as $kelas): ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
              <td><?php echo htmlspecialchars($kelas['wali_kelas']); ?></td>
              <td><?php echo $kelas['jumlah_siswa']; ?> Siswa</td>
              <td>
                <span class="badge <?php echo $kelas['reputasi']; ?>">
                  <?php 
                    if($kelas['reputasi'] == 'baik') echo 'Baik';
                    elseif($kelas['reputasi'] == 'cukup') echo 'Cukup';
                    else echo 'Perlu Pembinaan';
                  ?>
                </span>
              </td>
              <td><?php echo $kelas['skor_kerusakan'] ?? 0; ?></td>
              <td><?php echo $kelas['total_kerusakan'] ?? 0; ?></td>
              <td class="action-buttons">
                <button class="btn btn-kecil btn-edit" onclick="openModal('edit', <?php echo $kelas['id']; ?>)">
                  <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-kecil btn-hapus" onclick="confirmDelete(<?php echo $kelas['id']; ?>)">
                  <i class="fas fa-trash"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="empty-state">
              <i class="fas fa-folder-open" style="font-size: 48px; color: #ddd; margin-bottom: 10px;"></i>
              <p>Belum ada data kelas</p>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Modal Form (untuk Tambah & Edit) -->
  <div id="kelasModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="modalTitle">Tambah Kelas Baru</h3>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <form id="kelasForm" method="POST">
        <input type="hidden" name="action" id="formAction" value="tambah">
        <input type="hidden" name="id_kelas" id="id_kelas">
        
        <div class="form-group">
          <label for="nama_kelas">Nama Kelas</label>
          <input type="text" name="nama_kelas" id="nama_kelas" placeholder="Contoh: X TKJ 1" required>
        </div>
        
        <div class="form-group">
          <label for="wali_kelas">Wali Kelas</label>
          <input type="text" name="wali_kelas" id="wali_kelas" placeholder="Nama lengkap wali kelas" required>
        </div>
        
        <div class="form-group">
          <label for="jumlah_siswa">Jumlah Siswa</label>
          <input type="number" name="jumlah_siswa" id="jumlah_siswa" min="1" max="50" required>
        </div>
        
        <div class="form-group">
          <label for="reputasi">Reputasi Kelas</label>
          <select name="reputasi" id="reputasi" required>
            <option value="baik">Baik</option>
            <option value="cukup">Cukup</option>
            <option value="perlu_pembinaan">Perlu Pembinaan</option>
          </select>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="skor_kerusakan">Skor Kerusakan</label>
            <input type="number" name="skor_kerusakan" id="skor_kerusakan" min="0" value="0" required>
          </div>
          
          <div class="form-group">
            <label for="total_kerusakan">Total Kerusakan</label>
            <input type="number" name="total_kerusakan" id="total_kerusakan" min="0" value="0" required>
          </div>
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 20px;">
          <button type="submit" class="btn" style="flex: 1;">Simpan</button>
          <button type="button" class="btn" style="background: #6c757d; flex: 1;" onclick="closeModal()">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Form Hapus (hidden) -->
  <form id="deleteForm" method="GET" style="display: none;">
    <input type="hidden" name="hapus" id="delete_id">
  </form>

  <script>
    // Data kelas untuk edit (dari PHP)
    const kelasData = <?php echo json_encode($kelas_list); ?>;
    
    // Fungsi untuk membuka modal
    function openModal(type, id = null) {
      const modal = document.getElementById('kelasModal');
      const modalTitle = document.getElementById('modalTitle');
      const formAction = document.getElementById('formAction');
      const form = document.getElementById('kelasForm');
      
      // Reset form
      form.reset();
      document.getElementById('id_kelas').value = '';
      
      if (type === 'tambah') {
        modalTitle.textContent = 'Tambah Kelas Baru';
        formAction.value = 'tambah';
        // Set default values untuk tambah
        document.getElementById('skor_kerusakan').value = '0';
        document.getElementById('total_kerusakan').value = '0';
      } else if (type === 'edit' && id) {
        modalTitle.textContent = 'Edit Kelas';
        formAction.value = 'edit';
        
        // Cari data kelas berdasarkan id
        const kelas = kelasData.find(k => k.id == id);
        if (kelas) {
          document.getElementById('id_kelas').value = kelas.id;
          document.getElementById('nama_kelas').value = kelas.nama_kelas;
          document.getElementById('wali_kelas').value = kelas.wali_kelas;
          document.getElementById('jumlah_siswa').value = kelas.jumlah_siswa;
          document.getElementById('reputasi').value = kelas.reputasi;
          document.getElementById('skor_kerusakan').value = kelas.skor_kerusakan || 0;
          document.getElementById('total_kerusakan').value = kelas.total_kerusakan || 0;
        }
      }
      
      modal.style.display = 'block';
    }
    
    // Fungsi untuk menutup modal
    function closeModal() {
      document.getElementById('kelasModal').style.display = 'none';
    }
    
    // Fungsi untuk konfirmasi hapus
    function confirmDelete(id) {
      if (confirm('Apakah Anda yakin ingin menghapus kelas ini? Data yang dihapus tidak dapat dikembalikan.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
      }
    }
    
    // Tutup modal jika klik di luar modal
    window.onclick = function(event) {
      const modal = document.getElementById('kelasModal');
      if (event.target == modal) {
        modal.style.display = 'none';
      }
    }
    
    // Validasi form sebelum submit
    document.getElementById('kelasForm').onsubmit = function(e) {
      const jumlahSiswa = document.getElementById('jumlah_siswa').value;
      const skorKerusakan = document.getElementById('skor_kerusakan').value;
      const totalKerusakan = document.getElementById('total_kerusakan').value;
      
      if (jumlahSiswa <= 0 || jumlahSiswa > 50) {
        alert('Jumlah siswa harus antara 1-50');
        e.preventDefault();
        return false;
      }
      
      if (skorKerusakan < 0 || totalKerusakan < 0) {
        alert('Skor dan total kerusakan tidak boleh negatif');
        e.preventDefault();
        return false;
      }
      
      return true;
    }
  </script>
</body>
</html>