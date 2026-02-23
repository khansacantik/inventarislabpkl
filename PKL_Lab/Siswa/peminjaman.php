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
    } else {
        // Handle form submission for new peminjaman - SISWA HANYA BISA SUBMIT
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

// Ambil data peminjaman milik siswa (exclude yang sudah selesai)
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$query = "SELECT pl.*, u.nama_lengkap FROM peminjaman_lab pl
          LEFT JOIN users u ON pl.user_id = u.id
          WHERE pl.user_id = $user_id AND pl.status != 'selesai'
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
    .badge-selesai { background: #6c757d; color: white; }
    /* Pop-up Modal */
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
    .modal.show { display: flex; }
    .modal-content { background: white; margin: auto; padding: 30px; border-radius: 8px; width: 90%; max-width: 600px; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #4CAF50; padding-bottom: 15px; }
    .modal-header h2 { color: #1d2939; }
    .close-btn { background: #e74c3c; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 16px; }
    .close-btn:hover { background: #c0392b; }
    .form-group-modal { margin-bottom: 15px; }
    .form-group-modal label { display: block; font-weight: 600; margin-bottom: 5px; color: #333; }
    .form-group-modal input, .form-group-modal select, .form-group-modal textarea {
      width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: 'Poppins', sans-serif;
    }
    .form-group-modal input:focus, .form-group-modal select:focus, .form-group-modal textarea:focus {
      border-color: #4CAF50; outline: none; box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
    }
    .btn-submit-modal { background: #4CAF50; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; width: 100%; }
    .btn-submit-modal:hover { background: #3c9c46; }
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
    
    <button class="btn" onclick="openPeminjamanModal()">➕ Ajukan Peminjaman Lab</button>

    <!-- MODAL POP-UP -->
    <div id="peminjamanModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h2>📋 Ajukan Peminjaman Lab</h2>
          <button class="close-btn" onclick="closePeminjamanModal()">✕ Tutup</button>
        </div>

        <?php if(!empty($error)): ?>
          <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>

        <form method="POST" id="formPeminjamanModal">
          <div class="form-group-modal">
            <label>Kelas *</label>
            <select name="kelas_id" required>
              <option value="">-- Pilih Kelas --</option>
              <?php foreach($kelas_list as $kelas): ?>
                <option value="<?php echo $kelas['id']; ?>">
                  <?php echo htmlspecialchars($kelas['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group-modal">
            <label>Lab *</label>
            <select name="lab" required>
              <option value="">-- Pilih Lab --</option>
              <option value="lab_komputer_1">Lab Komputer 1</option>
              <option value="lab_komputer_2">Lab Komputer 2</option>
              <option value="lab_jaringan">Lab Jaringan</option>
              <option value="lab_multimedia">Lab Multimedia</option>
            </select>
          </div>

          <div class="form-group-modal">
            <label>Tanggal *</label>
            <input type="date" name="tanggal" required>
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group-modal">
              <label>Jam Mulai *</label>
              <input type="time" name="jam_mulai" required>
            </div>
            <div class="form-group-modal">
              <label>Jam Selesai *</label>
              <input type="time" name="jam_selesai" required>
            </div>
          </div>

          <div class="form-group-modal">
            <label>Tujuan Peminjaman *</label>
            <textarea name="tujuan" rows="3" placeholder="Contoh: Praktik jaringan komputer" required></textarea>
          </div>

          <button type="submit" class="btn-submit-modal">✅ Ajukan Peminjaman</button>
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
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="mark_complete">
                  <input type="hidden" name="peminjaman_id" value="<?php echo $pinjam['id']; ?>">
                  <button type="submit" class="btn btn-small" style="background: #28a745; padding: 6px 12px; font-size: 12px;" onclick="return confirm('Tandai peminjaman ini sebagai selesai?');">✅ Selesai</button>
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
      event.preventDefault();
      const submenu = document.getElementById(id);
      if (submenu) {
        submenu.classList.toggle('show');
      }
    }

    function openPeminjamanModal() {
      document.getElementById('peminjamanModal').classList.add('show');
    }

    function closePeminjamanModal() {
      document.getElementById('peminjamanModal').classList.remove('show');
    }

    // Tutup modal jika klik di luar modal-content
    window.onclick = function(event) {
      const modal = document.getElementById('peminjamanModal');
      if (event.target == modal) {
        modal.classList.remove('show');
      }
    }
  </script>
</body>
</html>
