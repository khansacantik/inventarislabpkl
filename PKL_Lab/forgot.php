<?php
require 'Conn/Config.php';

$reset_error = '';
$reset_success = '';
$username = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST["username"]) ? mysqli_real_escape_string($conn, $_POST["username"]) : '';
    $newpass = isset($_POST["newpass"]) ? $_POST["newpass"] : '';
    $confpass = isset($_POST["confpass"]) ? $_POST["confpass"] : '';
    
    if (empty($username) || empty($newpass) || empty($confpass)) {
        $reset_error = 'Semua field harus diisi!';
    } else if (strlen($newpass) < 6) {
        $reset_error = 'Password minimal 6 karakter!';
    } else if ($newpass !== $confpass) {
        $reset_error = 'Password tidak sama! Silakan ulangi.';
    } else {
        $check_user = "SELECT id FROM users WHERE username='$username' LIMIT 1";
        $check_result = mysqli_query($conn, $check_user);
        
        if (mysqli_num_rows($check_result) == 0) {
            $reset_error = 'Username tidak ditemukan!';
        } else {
            $update_query = "UPDATE users SET password='$newpass' WHERE username='$username'";
            
            if (mysqli_query($conn, $update_query)) {
                $reset_success = 'Password berhasil diubah! Silakan login dengan password baru dalam 3 detik...';
                $username = '';
                echo '<meta http-equiv="refresh" content="3;url=login.php">';
            } else {
                $reset_error = 'Error: ' . mysqli_error($conn);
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
  <title>Lupa Kata Sandi - Sistem Inventaris</title>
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
    .form-box { width: 360px; padding: 30px; border-radius: 10px; }
    .form-box h2 { font-size: 26px; font-weight: 700; color: #222; margin-bottom: 8px; }
    .form-box p { color: #4CAF50; margin-bottom: 25px; }
    .input-group { margin-bottom: 20px; position: relative; }
    label { display: block; font-weight: 600; margin-bottom: 8px; color: #222; }
    input {
      width: 100%; padding: 12px 40px 12px 15px; border-radius: 8px; border: 1px solid #ccc;
      outline: none; transition: border 0.3s;
    }
    input:focus { border-color: #4CAF50; }
    .toggle-password {
      position: absolute; right: 12px; top: 38px; cursor: pointer; font-size: 16px; color: #888;
    }
    .btn {
      width: 100%; background: #4CAF50; border: none; color: #fff; font-size: 16px;
      font-weight: 600; padding: 14px; border-radius: 10px; cursor: pointer; transition: 0.3s;
    }
    .btn:hover { background: #3c9c46; }
    .back { text-align: center; margin-top: 15px; font-size: 14px; }
    .back a { color: #4CAF50; text-decoration: none; font-weight: 600; }
    .error-message { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
    .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
    @media (max-width: 900px) {
      body { flex-direction: column; }
      .left, .right { width: 100%; height: auto; }
      .left { padding: 60px 20px; }
      .form-box { width: 90%; }
    }
  </style>
</head>
<body>
  <div class="left">
    <div class="overlay"></div>
    <div class="left-content">
      <div class="circle">AS</div>
      <h2>Lupa Kata Sandi?</h2>
      <p>Masukkan password baru Anda untuk mengganti yang lama.</p>
    </div>
  </div>

  <div class="right">
    <div class="form-box">
      <h2>Reset Password</h2>
      <p>Isi password baru untuk akun Anda</p>

      <?php if(!empty($reset_error)): ?>
        <div class="error-message"><?php echo htmlspecialchars($reset_error); ?></div>
      <?php endif; ?>

      <?php if(!empty($reset_success)): ?>
        <div class="success-message"><?php echo htmlspecialchars($reset_success); ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="input-group">
          <label>Username</label>
          <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="Masukkan username" required>
        </div>

        <div class="input-group">
          <label>Password Baru</label>
          <input type="password" name="newpass" placeholder="Masukkan password baru" required>
          <span class="toggle-password" onclick="togglePassword('newpass', this)">👁️</span>
        </div>

        <div class="input-group">
          <label>Konfirmasi Password</label>
          <input type="password" name="confpass" placeholder="Ulangi password baru" required>
          <span class="toggle-password" onclick="togglePassword('confpass', this)">👁️</span>
        </div>

        <button class="btn" type="submit">Simpan Password</button>

        <div class="back">
          <a href="login.php">⬅ Kembali ke Login</a>
        </div>
      </form>
    </div>
  </div>

  <script>
    function togglePassword(id, el) {
      const input = document.getElementById(id);
      if (input.type === "password") {
        input.type = "text";
        el.textContent = "🙈";
      } else {
        input.type = "password";
        el.textContent = "👁️";
      }
    }
  </script>
</body>
</html>
