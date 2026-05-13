<?php
require_once 'class/akun.php';
$akun = new Akun();
if (isset($_SESSION['login'])) { header("Location: index.php"); exit; }

$error = '';
$reg_success = false;
$username_exists = false;

if (isset($_POST['login'])) {
    if ($akun->login($_POST)) { header("Location: index.php"); exit; }
    else $error = 'Username atau password salah. Coba lagi.';
}
if (isset($_POST['register'])) {
    $hasil = $akun->register($_POST);
    if ($hasil === 'terdaftar') $username_exists = true;
    elseif ($hasil > 0) $reg_success = true;
    else $error = 'Registrasi gagal. Coba lagi.';
}

$activeTab = (isset($_POST['register']) || $username_exists) ? 'register' : 'login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Absenku — Login</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">

<?php if ($reg_success): ?>
<div class="modal-backdrop open" id="successModal">
  <div class="modal">
    <div class="modal-icon success">✅</div>
    <div class="modal-title">Akun Berhasil Dibuat!</div>
    <div class="modal-desc">Akun kamu sudah siap. Silakan masuk menggunakan username dan password yang baru kamu buat.</div>
    <div class="modal-actions">
      <button class="btn btn-primary" onclick="document.getElementById('successModal').classList.remove('open'); switchTab('login');">Login Sekarang</button>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="auth-card">
  <div class="auth-brand">
    <div class="auth-brand-icon" style="background: transparent;">
      <img src="assets/logo.jpeg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 14px;">
    </div>
    <h1>Ame<span>Libre</span></h1>
    <p>Sistem Absensi Karyawan Digital</p>
  </div>

  <div class="auth-tabs">
    <div class="auth-tab <?= $activeTab==='login'?'active':'' ?>" id="tab-login" onclick="switchTab('login')">Masuk</div>
    <div class="auth-tab <?= $activeTab==='register'?'active':'' ?>" id="tab-register" onclick="switchTab('register')">Daftar</div>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error" style="margin-bottom:20px;">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($username_exists): ?>
  <div class="alert alert-error" style="margin-bottom:20px;">⚠️ Username sudah dipakai, coba yang lain.</div>
  <?php endif; ?>

  <div class="auth-form <?= $activeTab==='login'?'active':'' ?>" id="form-login">
    <form method="POST" action="">
      <div class="form-group" style="margin-bottom:14px;">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Masukkan username…" required autocomplete="off">
      </div>
      <div class="form-group" style="margin-bottom:20px;">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password…" required>
      </div>
      <button type="submit" name="login" class="auth-btn">Masuk ke Dashboard</button>
    </form>
    <div style="margin-top:20px; padding:14px; background:rgba(79,142,247,0.06); border:1px solid rgba(79,142,247,0.15); border-radius:10px; font-size:0.8rem; color:var(--muted2);">
      <strong style="color:var(--accent);">Demo Akun:</strong><br>
      Admin: <span style="font-family:'DM Mono',monospace">admin / admin123</span><br>
      User:  <span style="font-family:'DM Mono',monospace">bikin sendiri </span>
    </div>
  </div>

  <div class="auth-form <?= $activeTab==='register'?'active':'' ?>" id="form-register">
    <form method="POST" action="">
      <div class="form-row cols-2" style="margin-bottom:14px;">
        <div class="form-group">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" placeholder="username" required autocomplete="off">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama kamu" required>
        </div>
      </div>
      <div class="form-row cols-2" style="margin-bottom:14px;">
        <div class="form-group">
          <label class="form-label">Divisi</label>
          <input type="text" name="divisi" class="form-control" placeholder="Misal: Marketing" required autocomplete="off">
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
        </div>
      </div>
      <button type="submit" name="register" class="auth-btn green">Buat Akun Baru</button>
    </form>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('form-login').classList.toggle('active', tab==='login');
  document.getElementById('form-register').classList.toggle('active', tab==='register');
  document.getElementById('tab-login').classList.toggle('active', tab==='login');
  document.getElementById('tab-register').classList.toggle('active', tab==='register');
}
</script>
</body>
</html>