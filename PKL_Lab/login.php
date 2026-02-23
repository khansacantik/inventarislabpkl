<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// DEBUG: Cek apakah file config ada
if (!file_exists('Conn/Config.php')) {
    die("ERROR: File Config.php tidak ditemukan! Pastikan di folder Conn/Config.php");
}

// Include config
include 'Conn/Config.php';

// DEBUG: Cek koneksi
if (!isset($conn) || $conn === null) {
    die("ERROR: Koneksi database tidak terbentuk. Cek Config.php");
}

$login_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Gunakan ternary dengan pengecekan $conn
    $username = isset($_POST["username"]) ? mysqli_real_escape_string($conn, $_POST["username"]) : '';
    $password = isset($_POST["password"]) ? $_POST["password"] : '';

    if (empty($username) || empty($password)) {
        $login_error = 'Username dan password harus diisi!';
    } else {
        // DEBUG: Tampilkan query
        $sql = "SELECT id, username, password, role FROM users WHERE username='$username' LIMIT 1";
        // echo "Query: " . $sql . "<br>"; // Hapus di production
        
        $query = mysqli_query($conn, $sql);
        
        if (!$query) {
            $login_error = 'Database error: ' . mysqli_error($conn);
        } elseif (mysqli_num_rows($query) == 0) {
            $login_error = 'Username tidak ditemukan!';
        } else {
            $data = mysqli_fetch_assoc($query);
            
            // DEBUG: Tampilkan data dari database
            // echo "Data dari DB: ";
            // print_r($data);
            
            // Bandingkan password (plain text untuk testing)
            if ($password == $data['password']) {
                // Simpan session
                $_SESSION['username'] = $data['username'];
                $_SESSION['role'] = $data['role'];
                $_SESSION['user_id'] = $data['id'];
                $_SESSION['login_time'] = time();
                
                // Redirect ke halaman sesuai role
                $role = strtolower($data['role']);
                if ($role === 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($role === 'guru') {
                    header("Location: Guru/dashboard.php");
                } elseif ($role === 'siswa') {
                    header("Location: Siswa/dashboard.php");
                } else {
                    header("Location: admin/dashboard.php");
                }
                exit;
            } else {
                $login_error = 'Password salah!';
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
  <title>Login - Sistem Inventaris</title>
  <style>
    * { box-sizing: border-box; font-family: "Poppins", sans-serif; margin: 0; padding: 0; }
    body { display: flex; height: 100vh; background: #f5f7fb; }

    .left {
      width: 45%;
      background: url('https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=800&q=80') center/cover no-repeat;
      display: flex; align-items: center; justify-content: center;
      color: white; flex-direction: column; text-align: center; padding: 40px; position: relative;
    }
    .overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); }
    .left-content { position: relative; z-index: 1; }
    .circle {
      background: #4CAF50; color: #fff; width: 90px; height: 90px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 20px; font-weight: bold;
    }
    .left h2 { font-size: 22px; font-weight: 600; line-height: 1.4; margin-bottom: 15px; }
    .left p { font-size: 15px; line-height: 1.6; color: #eee; }

    .right { width: 55%; display: flex; align-items: center; justify-content: center; background: #fff; }
    .login-box { width: 360px; padding: 30px; border-radius: 10px; }
    .login-box h2 { font-size: 28px; font-weight: 700; color: #222; margin-bottom: 8px; }
    .login-box p { color: #4CAF50; margin-bottom: 25px; }
    .input-group { margin-bottom: 20px; position: relative; }
    label { display: block; font-weight: 600; margin-bottom: 8px; color: #222; }
    input {
      width: 100%; padding: 12px 15px; border-radius: 8px; border: 1px solid #ccc;
      outline: none; transition: border 0.3s;
    }
    input:focus { border-color: #4CAF50; }

    /* Tombol Lihat Password */
    .toggle-password {
      position: absolute;
      right: 15px;
      top: 39px;
      cursor: pointer;
      color: #777;
      font-size: 16px;
    }
    .toggle-password:hover { color: #4CAF50; }

    .forgot { text-align: right; margin-bottom: 20px; }
    .forgot a { color: #4CAF50; text-decoration: none; font-size: 14px; }

    .btn {
      width: 100%; background: #4CAF50; border: none; color: #fff; font-size: 16px;
      font-weight: 600; padding: 14px; border-radius: 10px; cursor: pointer; transition: 0.3s;
    }
    .btn:hover { background: #3c9c46; }
    .register { text-align: center; margin-top: 15px; font-size: 14px; }
    .register a { color: #4CAF50; text-decoration: none; font-weight: 600; }
    .error-message { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
    .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
    .socials { display: flex; justify-content: center; gap: 20px; margin-top: 25px; }
    .socials div {
      background: #f7f9fb; padding: 15px; border-radius: 12px; text-align: center;
      width: 80px; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      cursor: pointer; transition: transform 0.2s;
    }
    .socials div:hover { transform: translateY(-3px); }
    @media (max-width: 900px) {
      body { flex-direction: column; }
      .left, .right { width: 100%; height: auto; }
      .left { padding: 60px 20px; }
      .login-box { width: 90%; }
    }
  </style>
</head>
<body>
  <div class="left">
    <div class="overlay"></div>
    <div class="left-content">
      <div class="circle">AS</div>
      <h2>Sistem Manajemen Inventaris<br>Berbasis Web</h2>
      <p>Sistem ini digunakan untuk mengelola dan memonitor inventaris laboratorium SMK Assyafiiyah Jakarta.</p>
    </div>
  </div>

  <div class="right">
    <div class="login-box">
      <h2>LOGIN</h2>
      <p>Masuk ke sistem inventaris</p>
      
      <!-- TAMPILKAN ERROR JIKA ADA -->
      <?php if(!empty($login_error)): ?>
        <div class="error-message"><?php echo $login_error; ?></div>
      <?php endif; ?>

      <!-- UBAH: Hapus onsubmit JavaScript, ganti dengan action PHP -->
      <form method="POST" action="">
        <div class="input-group">
          <label>Username</label>
          <!-- TAMBAHKAN name="username" -->
          <input type="text" name="username" id="username" placeholder="Masukkan username" required>
        </div>

        <div class="input-group">
          <label>Password</label>
          <!-- TAMBAHKAN name="password" -->
          <input type="password" name="password" id="password" placeholder="Masukkan password" required>
          <span class="toggle-password" onclick="togglePassword()">👁️</span>
        </div>

        <div class="forgot">
          <a href="forgot.php">Lupa Kata Sandi?</a>
        </div>

        <button class="btn" type="submit">MASUK</button>

        <div class="register">
          Belum punya akun? <a href="register.php">Daftar Akun</a>
        </div>
      </form>
    </div>
  </div>

  <script>
    // HANYA untuk toggle password visibility
    function togglePassword() {
      const passwordField = document.getElementById('password');
      const toggleBtn = document.querySelector('.toggle-password');
      if (passwordField.type === "password") {
        passwordField.type = "text";
        toggleBtn.textContent = "🙈";
      } else {
        passwordField.type = "password";
        toggleBtn.textContent = "👁️";
      }
    }
    
    // HAPUS function login() karena sekarang ditangani PHP
  </script>
</body>
</html>