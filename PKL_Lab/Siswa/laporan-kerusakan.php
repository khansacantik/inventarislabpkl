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
    // Handle delete
    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        $laporan_id = intval($_POST['laporan_id']);
        $delete_query = "DELETE FROM laporan_kerusakan WHERE id = $laporan_id";
        if (mysqli_query($conn, $delete_query)) {
            $success = 'Laporan kerusakan berhasil dihapus!';
        } else {
            $error = 'Error: ' . mysqli_error($conn);
        }
    } else {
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

// Ambil data laporan kerusakan
$query = "SELECT lk.*, b.nama_barang, u.nama_lengkap FROM laporan_kerusakan lk
          LEFT JOIN barang b ON lk.barang_id = b.id
          LEFT JOIN users u ON lk.user_id = u.id
          ORDER BY lk.created_at DESC LIMIT 50";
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
    .btn { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
    .btn:hover { background: #3c9c46; }
    .btn-small { padding: 6px 12px; font-size: 12px; }
    .btn-danger { background: #dc3545; }
    .btn-danger:hover { background: #c82333; }
    .btn-secondary { background: #999; }
    .btn-secondary:hover { background: #777; }
    table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; }
    th { background: #4CAF50; color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); animation: fadeIn 0.3s; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    .modal-content { background-color: white; margin: 5% auto; padding: 30px; border: none; border-radius: 8px; width: 90%; max-width: 600px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2); animation: slideDown 0.3s; }
    @keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .modal-header h2 { margin: 0; color: #1d2939; }
    .close-btn { background: none; border: none; font-size: 28px; color: #999; cursor: pointer; }
    .close-btn:hover { color: #000; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: 'Poppins', sans-serif; font-size: 14px; }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #4CAF50; box-shadow: 0 0 5px rgba(76, 175, 80, 0.3); }
    .modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  
  <div class="content">
    <h2>🧾 Laporan Kerusakan</h2>
    <p>Lapor dan kelola barang yang rusak</p>
    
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
    
    <button class="btn" onclick="openLaporanModal();"> ➕ Lapor Kerusakan Baru </button>

    <div id="laporanModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Lapor Kerusakan Barang</h2>
          <button class="close-btn" onclick="closeLaporanModal();">&times;</button>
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
            <input type="text" id="kelas" name="kelas" placeholder="Masukkan kelas" required>
          </div>
          <div class="form-group">
            <label for="lokasi_detail">Lokasi Detail</label>
            <input type="text" id="lokasi_detail" name="lokasi_detail" placeholder="Lokasi detail barang" required>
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
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeLaporanModal();">Batal</button>
            <button type="submit" class="btn">Kirim Laporan</button>
          </div>
        </form>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Barang</th>
          <th>Kelas</th>
          <th>Penyebab</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($laporan_list)): ?>
          <?php foreach ($laporan_list as $laporan): ?>
            <tr>
              <td><?php echo date('d/m/Y', strtotime($laporan['created_at'])); ?></td>
              <td><?php echo htmlspecialchars($laporan['nama_barang'] ?? 'N/A'); ?></td>
              <td><?php echo htmlspecialchars($laporan['kelas']); ?></td>
              <td><?php echo str_replace('_', ' ', ucfirst($laporan['penyebab'])); ?></td>
              <td><?php echo ucfirst($laporan['status']); ?></td>
              <td>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus laporan ini?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="laporan_id" value="<?php echo $laporan['id']; ?>">
                  <button type="submit" class="btn btn-danger btn-small">🗑️ Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; color: #999;">Belum ada laporan</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script>
    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    }
    function openLaporanModal() {
      document.getElementById('laporanModal').style.display = 'block';
    }
    function closeLaporanModal() {
      document.getElementById('laporanModal').style.display = 'none';
    }
    window.onclick = function(event) {
      const modal = document.getElementById('laporanModal');
      if (event.target == modal) {
        modal.style.display = 'none';
      }
    }
  </script>
</body>
</html>
