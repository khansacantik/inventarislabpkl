<?php
session_start();
include '../Conn/Config.php';

if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit;
}

// Ambil role user dari session
$user_role = $_SESSION['role'] ?? 'siswa'; // default siswa jika tidak ada

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle delete (hanya admin)
    if (isset($_POST['action']) && $_POST['action'] == 'delete' && $user_role == 'admin') {
        $laporan_id = intval($_POST['laporan_id']);
        $delete_query = "DELETE FROM laporan_kerusakan WHERE id = $laporan_id";
        if (mysqli_query($conn, $delete_query)) {
            $success = 'Laporan kerusakan berhasil dihapus!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    }
    
    // Handle update status dan tingkat kerusakan (hanya admin)
    elseif (isset($_POST['action']) && $_POST['action'] == 'update' && $user_role == 'admin') {
        $laporan_id = intval($_POST['laporan_id']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $tingkat_kerusakan = mysqli_real_escape_string($conn, $_POST['tingkat_kerusakan']);
        
        $update_query = "UPDATE laporan_kerusakan SET 
                        status = '$status',
                        tingkat_kerusakan = '$tingkat_kerusakan' 
                        WHERE id = $laporan_id";
        
        if (mysqli_query($conn, $update_query)) {
            $success = 'Status laporan berhasil diupdate!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    }
    
    // Handle tambah laporan baru (semua role)
    else {
        $barang_id = isset($_POST['barang_id']) ? intval($_POST['barang_id']) : 0;
        $kelas = isset($_POST['kelas']) ? mysqli_real_escape_string($conn, $_POST['kelas']) : '';
        $lokasi_detail = isset($_POST['lokasi_detail']) ? mysqli_real_escape_string($conn, $_POST['lokasi_detail']) : '';
        $penyebab = isset($_POST['penyebab']) ? $_POST['penyebab'] : '';
        $deskripsi = isset($_POST['deskripsi']) ? mysqli_real_escape_string($conn, $_POST['deskripsi']) : '';
        
        if (empty($barang_id) || empty($kelas)) {
            $error = 'Barang dan kelas harus diisi!';
        } else if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            $error = 'User ID tidak ditemukan dalam session. Silakan login kembali.';
        } else {
            $user_id = intval($_SESSION['user_id']);
            
            // Verify user exists
            $verify_user = "SELECT id FROM users WHERE id = $user_id LIMIT 1";
            $verify_result = mysqli_query($conn, $verify_user);
            
            if (mysqli_num_rows($verify_result) == 0) {
                $error = 'User tidak ditemukan di database. Silakan login kembali.';
            } else {
                $insert_query = "INSERT INTO laporan_kerusakan (barang_id, user_id, kelas, lokasi_detail, penyebab, deskripsi, status) 
                                VALUES ('$barang_id', '$user_id', '$kelas', '$lokasi_detail', '$penyebab', '$deskripsi', 'pending')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $success = 'Laporan kerusakan berhasil diajukan!';
                } else {
                    $error = 'Error: ' . mysqli_error($conn);
                }
            }
        }
    }
}

// Ambil data laporan kerusakan dengan filter berdasarkan role
$query = "SELECT lk.*, b.nama_barang, u.nama_lengkap, u.role as pelapor_role 
          FROM laporan_kerusakan lk
          LEFT JOIN barang b ON lk.barang_id = b.id
          LEFT JOIN users u ON lk.user_id = u.id";

// Jika user adalah siswa/guru, hanya lihat laporan mereka sendiri
if ($user_role != 'admin') {
    $user_id = intval($_SESSION['user_id']);
    $query .= " WHERE lk.user_id = $user_id";
}

$query .= " ORDER BY lk.created_at DESC LIMIT 50";
$result = mysqli_query($conn, $query);
$laporan_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Ambil data barang untuk dropdown
$barang_query = "SELECT * FROM barang ORDER BY nama_barang";
$barang_result = mysqli_query($conn, $barang_query);
$barang_list = mysqli_fetch_all($barang_result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Laporan Kerusakan - Sistem Inventaris</title>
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
      transition: all 0.3s;
    }
    .btn:hover { background: #45a049; transform: translateY(-2px); box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
    .btn-small { padding: 6px 12px; font-size: 12px; }
    .btn-danger { background: #dc3545; }
    .btn-danger:hover { background: #c82333; }
    .btn-secondary { background: #6c757d; }
    .btn-secondary:hover { background: #5a6268; }
    .btn-warning { background: #ffc107; color: #333; }
    .btn-warning:hover { background: #e0a800; }
    .btn-info { background: #17a2b8; }
    .btn-info:hover { background: #138496; }
    
    /* Table Styles */
    .table-container {
      overflow-x: auto;
      background: white;
      border-radius: 10px;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
      margin-top: 20px;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
    }
    
    th {
      background: #4CAF50;
      color: white;
      padding: 15px;
      text-align: left;
      font-weight: 500;
    }
    
    td {
      padding: 15px;
      border-bottom: 1px solid #eee;
    }
    
    tr:hover { background: #f8f9fa; }
    
    /* Status Badge */
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      display: inline-block;
    }
    
    .status-pending { background: #fff3cd; color: #856404; }
    .status-proses { background: #cce5ff; color: #004085; }
    .status-selesai { background: #d4edda; color: #155724; }
    
    /* Tingkat Kerusakan Badge */
    .tingkat-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      display: inline-block;
    }
    
    .tingkat-ringan { background: #d4edda; color: #155724; }
    .tingkat-berat { background: #f8d7da; color: #721c24; }
    
    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
    }
    
    .modal-content {
      background-color: white;
      margin: 50px auto;
      padding: 30px;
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
      margin: 0;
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
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
      transition: border 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #4CAF50;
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
    
    /* Action Buttons */
    .action-buttons {
      display: flex;
      gap: 5px;
      flex-wrap: wrap;
    }
    
    /* Empty State */
    .empty-state {
      text-align: center;
      padding: 40px;
      color: #999;
    }
    
    /* Role indicator */
    .role-badge {
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 500;
      background: #e9ecef;
      color: #495057;
    }
    
    .role-admin { background: #cce5ff; color: #004085; }
    .role-guru { background: #d4edda; color: #155724; }
    .role-siswa { background: #fff3cd; color: #856404; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2><i class="fas fa-exclamation-triangle"></i> Laporan Kerusakan</h2>
    <p>Lapor dan kelola barang yang rusak</p>
    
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
    
    <!-- Tombol Lapor (semua role bisa) -->
    <button class="btn" onclick="openModal('lapor')">
      <i class="fas fa-plus"></i> Lapor Kerusakan Baru
    </button>

    <?php if($user_role == 'admin'): ?>
      <span class="role-badge role-admin" style="margin-left: 10px;">
        <i class="fas fa-shield-alt"></i> Anda Login sebagai Admin
      </span>
    <?php elseif($user_role == 'guru'): ?>
      <span class="role-badge role-guru" style="margin-left: 10px;">
        <i class="fas fa-chalkboard-teacher"></i> Anda Login sebagai Guru
      </span>
    <?php else: ?>
      <span class="role-badge role-siswa" style="margin-left: 10px;">
        <i class="fas fa-user-graduate"></i> Anda Login sebagai Siswa
      </span>
    <?php endif; ?>

    <!-- Tabel Data Laporan -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Barang</th>
            <th>Kelas</th>
            <th>Penyebab</th>
            <th>Tingkat</th>
            <th>Status</th>
            <th>Pelapor</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($laporan_list)): ?>
            <?php $no = 1; ?>
            <?php foreach ($laporan_list as $laporan): ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($laporan['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($laporan['nama_barang'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($laporan['kelas']); ?></td>
                <td><?php echo str_replace('_', ' ', ucfirst($laporan['penyebab'])); ?></td>
                <td>
                  <?php 
                  $tingkat = $laporan['tingkat_kerusakan'] ?? 'belum_ditentukan';
                  $badgeClass = '';
                  $text = '';
                  
                  if($tingkat == 'ringan') {
                      $badgeClass = 'tingkat-ringan';
                      $text = 'Ringan';
                  } elseif($tingkat == 'berat') {
                      $badgeClass = 'tingkat-berat';
                      $text = 'Berat';
                  } else {
                      $badgeClass = 'status-pending';
                      $text = 'Belum Ditentukan';
                  }
                  ?>
                  <span class="tingkat-badge <?php echo $badgeClass; ?>">
                    <?php echo $text; ?>
                  </span>
                </td>
                <td>
                  <?php 
                  $statusClass = '';
                  if($laporan['status'] == 'pending') $statusClass = 'status-pending';
                  elseif($laporan['status'] == 'proses') $statusClass = 'status-proses';
                  elseif($laporan['status'] == 'selesai') $statusClass = 'status-selesai';
                  ?>
                  <span class="status-badge <?php echo $statusClass; ?>">
                    <?php echo ucfirst($laporan['status']); ?>
                  </span>
                </td>
                <td>
                  <?php echo htmlspecialchars($laporan['nama_lengkap'] ?? 'Unknown'); ?>
                  <br>
                  <small class="role-badge role-<?php echo $laporan['pelapor_role'] ?? 'siswa'; ?>">
                    <?php echo ucfirst($laporan['pelapor_role'] ?? 'siswa'); ?>
                  </small>
                </td>
                <td class="action-buttons">
                  <?php if($user_role == 'admin'): ?>
                    <!-- Admin bisa edit status dan tingkat kerusakan -->
                    <button class="btn btn-small btn-info" onclick="openModal('edit', <?php echo $laporan['id']; ?>, '<?php echo $laporan['status']; ?>', '<?php echo $laporan['tingkat_kerusakan'] ?? ''; ?>')">
                      <i class="fas fa-edit"></i> Edit
                    </button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus laporan ini?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="laporan_id" value="<?php echo $laporan['id']; ?>">
                      <button type="submit" class="btn btn-small btn-danger">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <!-- Siswa/Guru hanya bisa lihat -->
                    <button class="btn btn-small btn-secondary" onclick="alert('Deskripsi: <?php echo addslashes($laporan['deskripsi']); ?>\nLokasi: <?php echo addslashes($laporan['lokasi_detail']); ?>')">
                      <i class="fas fa-eye"></i> Detail
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" class="empty-state">
                <i class="fas fa-folder-open" style="font-size: 48px; color: #ddd; margin-bottom: 10px;"></i>
                <p>Belum ada laporan kerusakan</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal untuk Laporan Kerusakan Baru (semua role) -->
  <div id="laporModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3><i class="fas fa-exclamation-triangle"></i> Lapor Kerusakan Baru</h3>
        <span class="close" onclick="closeModal('laporModal')">&times;</span>
      </div>
      <form method="POST">
        <div class="form-group">
          <label for="barang_id">Barang *</label>
          <select id="barang_id" name="barang_id" required>
            <option value="">-- Pilih Barang --</option>
            <?php foreach($barang_list as $barang): ?>
              <option value="<?php echo $barang['id']; ?>"><?php echo htmlspecialchars($barang['nama_barang']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="kelas">Kelas *</label>
          <input type="text" id="kelas" name="kelas" placeholder="Contoh: X TKJ 1" required>
        </div>
        <div class="form-group">
          <label for="lokasi_detail">Lokasi Detail</label>
          <input type="text" id="lokasi_detail" name="lokasi_detail" placeholder="Contoh: Ruang Lab, Lemari 3" required>
        </div>
        <div class="form-group">
          <label for="penyebab">Penyebab *</label>
          <select id="penyebab" name="penyebab" required>
            <option value="">-- Pilih Penyebab --</option>
            <option value="human_error">Human Error</option>
            <option value="kerusakan_alami">Kerusakan Alami</option>
            <option value="kecelakaan">Kecelakaan</option>
            <option value="lainnya">Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label for="deskripsi">Uraian Kerusakan *</label>
          <textarea id="deskripsi" name="deskripsi" placeholder="Jelaskan detail kerusakan" rows="4" required></textarea>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 20px;">
          <button type="submit" class="btn" style="flex: 1;">Kirim Laporan</button>
          <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('laporModal')">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal untuk Edit Status (hanya admin) -->
  <?php if($user_role == 'admin'): ?>
  <div id="editModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3><i class="fas fa-edit"></i> Update Status Laporan</h3>
        <span class="close" onclick="closeModal('editModal')">&times;</span>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="laporan_id" id="edit_id">
        
        <div class="form-group">
          <label for="edit_status">Status Penanganan</label>
          <select name="status" id="edit_status" required>
            <option value="pending">Pending (Menunggu)</option>
            <option value="proses">Proses (Sedang Ditangani)</option>
            <option value="selesai">Selesai (Telah Diperbaiki)</option>
          </select>
        </div>
        
        <div class="form-group">
          <label for="edit_tingkat">Tingkat Kerusakan</label>
          <select name="tingkat_kerusakan" id="edit_tingkat" required>
            <option value="">-- Pilih Tingkat Kerusakan --</option>
            <option value="ringan">Ringan</option>
            <option value="berat">Berat</option>
          </select>
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 20px;">
          <button type="submit" class="btn" style="flex: 1;">Update</button>
          <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('editModal')">Batal</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <script>
    // Fungsi untuk membuka modal
    function openModal(type, id = null, status = '', tingkat = '') {
      if (type === 'lapor') {
        document.getElementById('laporModal').style.display = 'block';
      } else if (type === 'edit') {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_status').value = status;
        document.getElementById('edit_tingkat').value = tingkat;
        document.getElementById('editModal').style.display = 'block';
      }
    }
    
    // Fungsi untuk menutup modal
    function closeModal(modalId) {
      document.getElementById(modalId).style.display = 'none';
    }
    
    // Tutup modal jika klik di luar modal
    window.onclick = function(event) {
      const laporModal = document.getElementById('laporModal');
      const editModal = document.getElementById('editModal');
      
      if (event.target == laporModal) {
        laporModal.style.display = 'none';
      }
      if (event.target == editModal) {
        editModal.style.display = 'none';
      }
    }
  </script>
</body>
</html>