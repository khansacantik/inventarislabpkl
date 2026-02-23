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
    // Handle mark as complete (selesai)
    if (isset($_POST['action']) && $_POST['action'] == 'mark_complete') {
        $peminjaman_id = intval($_POST['peminjaman_id']);
        
        $update_query = "UPDATE peminjaman_lab SET status = 'selesai' WHERE id = $peminjaman_id";
        if (mysqli_query($conn, $update_query)) {
            $success = 'Peminjaman berhasil ditandai selesai dan masuk ke riwayat!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    }
    // Handle status update
    else if (isset($_POST['action']) && $_POST['action'] == 'update_status') {
        $peminjaman_id = intval($_POST['peminjaman_id']);
        $new_status = mysqli_real_escape_string($conn, $_POST['status']);
        
        $update_query = "UPDATE peminjaman_lab SET status = '$new_status' WHERE id = $peminjaman_id";
        if (mysqli_query($conn, $update_query)) {
            $success = 'Status peminjaman berhasil diubah!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    } else {
        // Handle form submission for new peminjaman
        $kelas_id = isset($_POST['kelas_id']) ? intval($_POST['kelas_id']) : 0;
        $lab = isset($_POST['lab']) ? $_POST['lab'] : '';
        $tanggal = isset($_POST['tanggal']) ? $_POST['tanggal'] : '';
        $jam_mulai = isset($_POST['jam_mulai']) ? $_POST['jam_mulai'] : '';
        $jam_selesai = isset($_POST['jam_selesai']) ? $_POST['jam_selesai'] : '';
        $tujuan = isset($_POST['tujuan']) ? mysqli_real_escape_string($conn, $_POST['tujuan']) : '';
        
        if ($kelas_id <= 0 || empty($lab) || empty($tanggal)) {
            $error = 'Kelas, lab, dan tanggal harus diisi!';
        } else if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            $error = 'User ID tidak ditemukan. Silakan login kembali.';
        } else {
            // Ambil nama kelas dari database
            $kelas_query = "SELECT nama_kelas FROM kelas WHERE id = $kelas_id";
            $kelas_result = mysqli_query($conn, $kelas_query);
            $kelas_data = mysqli_fetch_assoc($kelas_result);
            $kelas_nama = $kelas_data['nama_kelas'] ?? 'Unknown';
            
            $user_id = intval($_SESSION['user_id']);
            $insert_query = "INSERT INTO peminjaman_lab (user_id, kelas, lab, tanggal, jam_mulai, jam_selesai, tujuan, status, reputasi_kelas) 
                            VALUES ('$user_id', '$kelas_nama', '$lab', '$tanggal', '$jam_mulai', '$jam_selesai', '$tujuan', 'pending', 'aman')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = 'Peminjaman lab berhasil diajukan!';
            } else {
                $error = 'Error: ' . mysqli_error($conn);
            }
        }
    }
}

// Ambil data peminjaman (exclude yang sudah selesai)
$query = "SELECT pl.*, u.nama_lengkap FROM peminjaman_lab pl
          LEFT JOIN users u ON pl.user_id = u.id
          WHERE pl.status != 'selesai'
          ORDER BY pl.tanggal DESC LIMIT 50";
$result = mysqli_query($conn, $query);
$peminjaman_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Ambil data kelas dari database untuk dropdown
$kelas_query = "SELECT * FROM kelas ORDER BY nama_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);
$kelas_list = mysqli_fetch_all($kelas_result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Peminjaman Lab - Sistem Inventaris</title>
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
    .btn { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    .btn:hover { background: #3c9c46; }
    table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; }
    th { background: #4CAF50; color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    .badge {
      display: inline-block; padding: 5px 10px; border-radius: 3px; font-size: 12px; font-weight: 600;
    }
    .badge-pending { background: #ffc107; color: #000; }
    .badge-approved { background: #28a745; color: white; }
    .badge-rejected { background: #dc3545; color: white; }
    
    /* Modal styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
      animation: fadeIn 0.3s;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    
    .modal-content {
      background-color: white;
      margin: 5% auto;
      padding: 30px;
      border: none;
      border-radius: 8px;
      width: 90%;
      max-width: 600px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
      animation: slideDown 0.3s;
    }
    
    @keyframes slideDown {
      from {
        transform: translateY(-50px);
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
    }
    
    .modal-header h2 {
      margin: 0;
      color: #1d2939;
    }
    
    .close-btn {
      background: none;
      border: none;
      font-size: 28px;
      color: #999;
      cursor: pointer;
    }
    
    .close-btn:hover {
      color: #000;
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
      font-family: 'Poppins', sans-serif;
      font-size: 14px;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #4CAF50;
      box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
    }
    
    .modal-footer {
      display: flex;
      gap: 10px;
      justify-content: flex-end;
      margin-top: 20px;
    }
    
    .btn-secondary {
      background: #999;
    }
    
    .btn-secondary:hover {
      background: #777;
    }
    
    .btn-small {
      padding: 6px 12px;
      font-size: 12px;
    }
    
    .btn-edit {
      background: #007bff;
      margin-right: 5px;
    }
    
    .btn-edit:hover {
      background: #0056b3;
    }
    
    .btn-danger {
      background: #dc3545;
    }
    
    .btn-danger:hover {
      background: #c82333;
    }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>🔑 Peminjaman Lab</h2>
    <p>Kelola permintaan peminjaman laboratorium</p>
    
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
    
    <button class="btn" onclick="openFormModal();">
      ➕ Tambah Peminjaman
    </button>

    <!-- Modal untuk Form Peminjaman -->
    <div id="formModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Tambah Peminjaman Lab</h2>
          <button class="close-btn" onclick="closeFormModal();">&times;</button>
        </div>
        <form method="POST">
          <div class="form-group">
            <label for="kelas_id">Kelas *</label>
            <select id="kelas_id" name="kelas_id" required>
              <option value="">-- Pilih Kelas --</option>
              <?php foreach($kelas_list as $kelas): ?>
                <option value="<?php echo $kelas['id']; ?>">
                  <?php echo htmlspecialchars($kelas['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="lab">Lab *</label>
            <select id="lab" name="lab" required>
              <option value="">-- Pilih Lab --</option>
              <option value="lab_komputer_1">Lab Komputer 1</option>
              <option value="lab_komputer_2">Lab Komputer 2</option>
              <option value="lab_jaringan">Lab Jaringan</option>
              <option value="lab_multimedia">Lab Multimedia</option>
            </select>
          </div>
          <div class="form-group">
            <label for="tanggal">Tanggal *</label>
            <input type="date" id="tanggal" name="tanggal" required>
          </div>
          <div class="form-group">
            <label for="jam_mulai">Jam Mulai *</label>
            <input type="time" id="jam_mulai" name="jam_mulai" required>
          </div>
          <div class="form-group">
            <label for="jam_selesai">Jam Selesai *</label>
            <input type="time" id="jam_selesai" name="jam_selesai" required>
          </div>
          <div class="form-group">
            <label for="tujuan">Tujuan Peminjaman *</label>
            <textarea id="tujuan" name="tujuan" placeholder="Masukkan tujuan peminjaman" rows="4" required></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeFormModal();">Batal</button>
            <button type="submit" class="btn">Ajukan Peminjaman</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal untuk Edit Status -->
    <div id="statusModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Ubah Status Peminjaman</h2>
          <button class="close-btn" onclick="closeStatusModal();">&times;</button>
        </div>
        <form method="POST" id="statusForm">
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="peminjaman_id" id="modal_peminjaman_id">
          <div class="form-group">
            <label for="modal_status">Status</label>
            <select id="modal_status" name="status" required>
              <option value="pending">Menunggu</option>
              <option value="approved">Disetujui</option>
              <option value="rejected">Ditolak</option>
            </select>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeStatusModal();">Batal</button>
            <button type="submit" class="btn">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kelas</th>
          <th>Lab</th>
          <th>Jam</th>
          <th>Pengguna</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($peminjaman_list)): ?>
          <?php foreach ($peminjaman_list as $pinjam): ?>
            <tr>
              <td><?php echo date('d/m/Y', strtotime($pinjam['tanggal'])); ?></td>
              <td><?php echo htmlspecialchars($pinjam['kelas']); ?></td>
              <td><?php echo str_replace('_', ' ', $pinjam['lab']); ?></td>
              <td><?php echo substr($pinjam['jam_mulai'], 0, 5) . ' - ' . substr($pinjam['jam_selesai'], 0, 5); ?></td>
              <td><?php echo htmlspecialchars($pinjam['nama_lengkap'] ?? 'N/A'); ?></td>
              <td>
                <span class="badge badge-<?php echo strtolower($pinjam['status']); ?>">
                  <?php echo ucfirst($pinjam['status']); ?>
                </span>
              </td>
              <td>
                <button class="btn btn-edit btn-small" onclick="openStatusModal(<?php echo $pinjam['id']; ?>, '<?php echo $pinjam['status']; ?>');">✏️ Edit</button>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="mark_complete">
                  <input type="hidden" name="peminjaman_id" value="<?php echo $pinjam['id']; ?>">
                  <button type="submit" class="btn btn-small" style="background: #28a745; margin-left: 5px;" onclick="return confirm('Tandai peminjaman ini sebagai selesai?');">✅ Selesai</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" style="text-align: center; color: #999;">Belum ada peminjaman</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script>
    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    }

    // Modal functions for form
    function openFormModal() {
      document.getElementById('formModal').style.display = 'block';
    }

    function closeFormModal() {
      document.getElementById('formModal').style.display = 'none';
    }

    // Modal functions for status
    function openStatusModal(peminjamanId, currentStatus) {
      document.getElementById('modal_peminjaman_id').value = peminjamanId;
      document.getElementById('modal_status').value = currentStatus;
      document.getElementById('statusModal').style.display = 'block';
    }

    function closeStatusModal() {
      document.getElementById('statusModal').style.display = 'none';
    }

    // Close modal when clicking outside of it
    window.onclick = function(event) {
      const formModal = document.getElementById('formModal');
      const statusModal = document.getElementById('statusModal');
      
      if (event.target == formModal) {
        formModal.style.display = 'none';
      }
      if (event.target == statusModal) {
        statusModal.style.display = 'none';
      }
    }
  </script>
</body>
</html>
