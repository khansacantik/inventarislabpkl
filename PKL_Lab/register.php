<?php
require 'Conn/Config.php';

$register_error = '';
$register_success = '';
$nama_lengkap = '';
$username = '';
$email = '';
$role = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = isset($_POST["nama"]) ? mysqli_real_escape_string($conn, $_POST["nama"]) : '';
    $username = isset($_POST["username"]) ? mysqli_real_escape_string($conn, $_POST["username"]) : '';
    $password = isset($_POST["password"]) ? $_POST["password"] : '';
    $email = isset($_POST["email"]) ? mysqli_real_escape_string($conn, $_POST["email"]) : '';
    $role = isset($_POST["role"]) ? mysqli_real_escape_string($conn, $_POST["role"]) : '';
    
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($role)) {
        $register_error = 'Semua field harus diisi!';
    } else if (strlen($username) < 3) {
        $register_error = 'Username minimal 3 karakter!';
    } else if (strlen($password) < 6) {
        $register_error = 'Password minimal 6 karakter!';
    } else {
        $check_username = "SELECT id FROM users WHERE username='$username' LIMIT 1";
        $check_result = mysqli_query($conn, $check_username);
        
        if (mysqli_num_rows($check_result) > 0) {
            $register_error = 'Username sudah terdaftar!';
        } else if (!in_array($role, ['siswa', 'guru'])) {
            $register_error = 'Role tidak valid!';
        } else {
            $insert_query = "INSERT INTO users (nama_lengkap, username, password, email, role) 
                           VALUES ('$nama_lengkap', '$username', '$password', '$email', '$role')";
            
            if (mysqli_query($conn, $insert_query)) {
                $register_success = 'Akun berhasil dibuat! Silakan login dalam 3 detik...';
                $nama_lengkap = '';
                $username = '';
                $email = '';
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
            } else {
                $register_error = 'Error: ' . mysqli_error($conn);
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
  <title>Register - Sistem Inventaris</title>
  <style>
    * { box-sizing: border-box; font-family: "Poppins", sans-serif; margin: 0; padding: 0; }
    body { display: flex; height: 100vh; background: #f5f7fb; }

    .left {
      width: 45%;
      background: url('https://images.unsplash.com/photo-1556761175-4b46a572b786?auto=format&fit=crop&w=800&q=80') center/cover no-repeat;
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
    .register-box { width: 360px; padding: 30px; border-radius: 10px; }
    .register-box h2 { font-size: 28px; font-weight: 700; color: #222; margin-bottom: 8px; }
    .register-box p { color: #4CAF50; margin-bottom: 25px; }
    .input-group { margin-bottom: 20px; }
    label { display: block; font-weight: 600; margin-bottom: 8px; color: #222; }
    input {
      width: 100%; padding: 12px 15px; border-radius: 8px; border: 1px solid #ccc;
      outline: none; transition: border 0.3s;
    }
    input:focus { border-color: #4CAF50; }
    .btn {
      width: 100%; background: #4CAF50; border: none; color: #fff; font-size: 16px;
      font-weight: 600; padding: 14px; border-radius: 10px; cursor: pointer; transition: 0.3s;
    }
    .btn:hover { background: #3c9c46; }
    .login { text-align: center; margin-top: 15px; font-size: 14px; }
    .login a { color: #4CAF50; text-decoration: none; font-weight: 600; }
    .error-message { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
    .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
    @media (max-width: 900px) {
      body { flex-direction: column; }
      .left, .right { width: 100%; height: auto; }
      .left { padding: 60px 20px; }
      .register-box { width: 90%; }
    }
  </style>
</head>
<body>
  <div class="left">
    <div class="overlay"></div>
    <div class="left-content">
      <div class="circle">AS</div>
      <h2>Buat Akun Baru</h2>
      <p>Daftarkan akun Anda untuk mengakses sistem manajemen inventaris SMK Assyafiiyah Jakarta.</p>
    </div>
  </div>

  <div class="right">
    <div class="register-box">
      <h2>REGISTER</h2>
      <p>Isi data berikut untuk membuat akun</p>

      <?php if(!empty($register_error)): ?>
        <div class="error-message"><?php echo htmlspecialchars($register_error); ?></div>
      <?php endif; ?>

      <?php if(!empty($register_success)): ?>
        <div class="success-message"><?php echo htmlspecialchars($register_success); ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="input-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" value="<?php echo htmlspecialchars($nama_lengkap); ?>" placeholder="Masukkan nama lengkap" required>
        </div>
        <div class="input-group">
          <label>Email</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Masukkan email" required>
        </div>
        <div class="input-group">
          <label>Username</label>
          <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="Masukkan username" required>
        </div>
        <div class="input-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Masukkan password (min 6 karakter)" required>
        </div>
        <div class="input-group">
          <label>Pilih Role</label>
          <select name="role" style="width: 100%; padding: 12px 15px; border-radius: 8px; border: 1px solid #ccc; outline: none; transition: border 0.3s; cursor: pointer; font-family: 'Poppins', sans-serif;" required>
            <option value="">-- Pilih Role --</option>
             <option value="admin">Admin</option>
            <option value="siswa">Siswa</option>
            <option value="guru">Guru</option>

          </select>
        </div>
        <button class="btn" type="submit">DAFTAR</button>

        <div class="login">
          Sudah punya akun? <a href="login.php">Login Sekarang</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
