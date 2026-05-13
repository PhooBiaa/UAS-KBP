<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();
if ($_SESSION['role'] !== 'admin') { header("Location: index.php"); exit; }

$ab  = new Absensi();
$id  = (int)($_GET['id'] ?? 0);
$row = $ab->getById($id);
if (!$row) { header("Location: manajemen.php"); exit; }

$success = false;
$error   = false;

if (isset($_POST['submit'])) {
    if ($ab->editData($_POST)) {
        $success = true;
        $row = $ab->getById($id);
    } else {
        $error = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Edit Absensi — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Edit Data Absensi</div>
      <div class="page-sub">Perbarui informasi kehadiran karyawan #<?= $id ?></div>
    </div>
    <a href="manajemen.php" class="btn btn-ghost">← Kembali</a>
  </div>

  <div class="content">
    <?php if ($success): ?>
    <div class="modal-backdrop open" id="okModal">
      <div class="modal">
        <div class="modal-icon success">✅</div>
        <div class="modal-title">Data Berhasil Diperbarui!</div>
        <div class="modal-actions">
          <a href="manajemen.php" class="btn btn-primary">Ke Halaman Manajemen</a>
        </div>
      </div>
    </div>
    <?php elseif ($error): ?>
    <div class="alert alert-error">❌ Tidak ada perubahan yang disimpan. Pastikan ada data yang diubah.</div>
    <?php endif; ?>

    <div class="panel" style="max-width:600px; margin:0 auto;">
      <div style="padding:24px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:16px;">
        <div style="width:52px; height:52px; border-radius:14px; background:rgba(79,142,247,0.12); color:var(--accent); display:flex; align-items:center; justify-content:center; font-size:1.4rem; font-weight:800;">
          <?= strtoupper(mb_substr($row['nama'], 0, 1)) ?>
        </div>
        <div>
          <div style="font-weight:700; font-size:1.1rem; color:#fff;"><?= htmlspecialchars($row['nama']) ?></div>
          <div style="font-size:0.82rem; color:var(--muted2);">ID #<?= $row['id'] ?> • <?= htmlspecialchars($row['divisi']) ?></div>
        </div>
        <span class="badge badge-<?= $row['status'] ?>" style="margin-left:auto;"><?= $row['status'] ?></span>
      </div>

      <div style="padding:24px;">
        <form method="POST" action="">
          <input type="hidden" name="id" value="<?= $row['id'] ?>">

          <div class="form-row cols-2" style="margin-bottom:16px;">
            <div class="form-group">
              <label class="form-label">Nama Lengkap</label>
              <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required id="namaInput">
            </div>
            <div class="form-group">
              <label class="form-label">Divisi</label>
              <input type="text" name="divisi" class="form-control" value="<?= htmlspecialchars($row['divisi']) ?>" required>
            </div>
          </div>

          <div class="form-row cols-2" style="margin-bottom:16px;">
            <div class="form-group">
              <label class="form-label">Tanggal</label>
              <input type="date" name="tanggal" class="form-control" value="<?= $row['tanggal'] ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Status Kehadiran</label>
              <select name="status" class="form-control" required>
                <?php foreach (['Hadir','Izin','Sakit','Alpha'] as $s): ?>
                <option value="<?= $s ?>" <?= $row['status']===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-group" style="margin-bottom:24px;">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="3"><?= htmlspecialchars($row['keterangan']) ?></textarea>
          </div>

          <div style="display:flex; gap:12px;">
            <a href="manajemen.php" class="btn btn-ghost" style="flex:1; justify-content:center; padding:12px;">Batal</a>
            <button type="submit" name="submit" class="btn btn-primary" style="flex:2; justify-content:center; padding:12px;">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelector('form').addEventListener('submit', function(e) {
  const nama = document.getElementById('namaInput').value;
  if (/[^a-zA-Z\s]/.test(nama)) {
    e.preventDefault();
    alert('Nama hanya boleh berisi huruf dan spasi.');
    document.getElementById('namaInput').focus();
  }
});
</script>
</body>
</html>