<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();
if ($_SESSION['role'] !== 'admin') { header("Location: index.php"); exit; }

$ab = new Absensi();
$success = false;
$error   = false;

if (isset($_POST['tambah'])) {
    $ab->addDataAdmin($_POST) ? $success=true : $error=true;
}

$allData = $ab->getAll();
$listKaryawan = $akun->getAllUsers();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manajemen Karyawan — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.scrollable-table { max-height: 320px; overflow-y: auto; border-top: 1px solid var(--border); }
.scrollable-table th { position: sticky; top: 0; background-color: var(--card); z-index: 10; box-shadow: 0 1px 0 var(--border); font-size: 0.75rem; padding: 12px 20px; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; }
.scrollable-table td { font-size: 0.95rem; padding: 12px 20px; border-bottom: 1px solid var(--border); white-space: nowrap; }
.badge { font-size: 0.8rem; padding: 5px 12px; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Manajemen Karyawan</div>
      <div class="page-sub">Catat dan kelola data absensi seluruh karyawan</div>
    </div>
    <div style="font-size:0.8rem; color:var(--muted2); background:var(--card); border:1px solid var(--border); padding:8px 14px; border-radius:8px;">
      Login sebagai: <strong style="color:var(--accent);">Admin</strong>
    </div>
  </div>

  <div class="content">
    <?php if ($success): ?>
    <div class="modal-backdrop open" id="okModal">
      <div class="modal">
        <div class="modal-icon success" style="font-size:2.5rem; margin-bottom:10px;">✅</div>
        <div class="modal-title">Data Berhasil Ditambah!</div>
        <div class="modal-desc">Data absensi karyawan sudah tersimpan ke database.</div>
        <div class="modal-actions"><button class="btn btn-primary" onclick="document.getElementById('okModal').classList.remove('open')">Oke</button></div>
      </div>
    </div>
    <?php elseif ($error): ?>
    <div class="alert alert-error">❌ Gagal menambah data. Coba lagi.</div>
    <?php endif; ?>

    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <div class="panel-title">Tambah Data Absensi Manual</div>
      </div>
      <div style="padding:20px 24px;">
        <form method="POST" action="" id="tambahForm">
          <div class="form-row cols-3" style="margin-bottom:0;">
            <div class="form-group">
              <label class="form-label">Nama Karyawan</label>
              <select name="nama" id="namaKaryawan" class="form-control" required onchange="isiOtomatisDivisi()">
                <option value="" disabled selected>-- Pilih Karyawan --</option>
                <?php foreach ($listKaryawan as $k): ?>
                  <?php if ($k['role'] === 'user'): ?>
                  <option value="<?= htmlspecialchars($k['nama_lengkap']) ?>" data-divisi="<?= htmlspecialchars($k['divisi']) ?>">
                    <?= htmlspecialchars($k['nama_lengkap']) ?>
                  </option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Divisi</label>
              <input type="text" name="divisi" id="divisiKaryawan" class="form-control" placeholder="Divisi otomatis terisi…" required readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Tanggal</label>
              <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
          </div>
          <div class="form-row cols-2" style="margin-top:14px; margin-bottom:0;">
            <div class="form-group">
              <label class="form-label">Status Kehadiran</label>
              <select name="status" class="form-control" required>
                <option value="Hadir">✅ Hadir</option>
                <option value="Izin">📋 Izin</option>
                <option value="Sakit">🤒 Sakit</option>
                <option value="Alpha">❌ Alpha</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Keterangan</label>
              <input type="text" name="keterangan" class="form-control" placeholder="Opsional…">
            </div>
          </div>
          <div style="margin-top:16px;">
            <button type="submit" name="tambah" class="btn btn-primary">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
              + Daftarkan Kehadiran
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div class="panel-title">Semua Data Absensi</div>
        <div class="filter-bar" style="margin:0; flex:1; justify-content:flex-end;">
          <div class="search-wrap" style="min-width:220px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="text" id="searchInput" placeholder="Cari…">
          </div>
          <select id="filterStatus" class="form-control" style="max-width:180px;">
            <option value="">Semua Status</option>
            <option value="Hadir">Hadir</option>
            <option value="Izin">Izin</option>
            <option value="Sakit">Sakit</option>
            <option value="Alpha">Alpha</option>
          </select>
        </div>
      </div>
      <div class="table-wrap scrollable-table">
        <table id="mainTable">
          <thead>
            <tr>
              <th>Nama</th>
              <th>Divisi</th>
              <th>Tanggal</th>
              <th>Waktu Kerja</th>
              <th>Status</th>
              <th>Approval</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($allData)): ?>
            <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--muted);">Belum ada data absensi.</td></tr>
            <?php else: ?>
            <?php foreach ($allData as $row):
              $color     = $row['avatar_color'] ?? '#4f8ef7';
              $avatarImg = $row['avatar_image'] ?? null;
              $initial   = strtoupper(mb_substr($row['nama'], 0, 1));
            ?>
            <tr data-nama="<?= strtolower($row['nama']) ?>" data-divisi="<?= strtolower($row['divisi']) ?>" data-status="<?= $row['status'] ?>">
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <div class="av" style="width:38px; height:38px; font-size:0.95rem; background:<?= $color ?>22; color:<?= $color ?>; <?= $avatarImg ? "background-image:url('$avatarImg'); background-size:cover; background-position:center;" : "" ?>">
                    <?= $avatarImg ? '' : $initial ?>
                  </div>
                  <strong style="font-size:0.95rem;"><?= htmlspecialchars($row['nama']) ?></strong>
                </div>
              </td>
              <td class="text-muted"><?= htmlspecialchars($row['divisi']) ?></td>
              <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
              <td>
                <?php 
                  if (in_array($row['status'], ['Izin', 'Sakit', 'Alpha'])) {
                      echo '<span style="color:var(--muted); font-weight:700;">—</span>';
                  } else {
                      $jamMasuk = $row['waktu_masuk'] ? str_replace(['am','pm'], ['a.m','p.m'], date('h:i a', strtotime($row['waktu_masuk']))) : '--:--';
                      $jamPulang = $row['waktu_pulang'] ? str_replace(['am','pm'], ['a.m','p.m'], date('h:i a', strtotime($row['waktu_pulang']))) : 'Belum Pulang';
                      echo "<span style='font-family:\"DM Mono\", monospace; font-size:0.9rem; font-weight:600;'>$jamMasuk - $jamPulang</span>";
                  }
                ?>
              </td>
              <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
              <td><span class="badge badge-approval-<?= $row['approval_status'] ?>"><?= $row['approval_status'] ?></span></td>
              <td>
                <div style="display:flex; gap:8px; justify-content:flex-end;">
                  <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-ghost btn-sm" style="font-size:0.8rem; padding:6px 12px;">Edit</a>
                  <button onclick="confirmDelete(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['nama'])) ?>')" class="btn btn-danger btn-sm" style="font-size:0.8rem; padding:6px 12px;">Hapus</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="deleteModal">
  <div class="modal">
    <div class="modal-icon warning" style="font-size:2.5rem; margin-bottom:10px;">⚠️</div>
    <div class="modal-title">Hapus Data?</div>
    <div class="modal-desc" id="deleteDesc">Data ini akan dihapus permanen.</div>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="document.getElementById('deleteModal').classList.remove('open')">Batal</button>
      <a href="#" id="deleteBtn" class="btn btn-danger">Hapus</a>
    </div>
  </div>
</div>

<script>
function isiOtomatisDivisi() {
  const select = document.getElementById('namaKaryawan');
  const divisiInput = document.getElementById('divisiKaryawan');
  const pilihan = select.options[select.selectedIndex];
  if (pilihan && pilihan.dataset.divisi) divisiInput.value = pilihan.dataset.divisi;
  else divisiInput.value = '';
}

function confirmDelete(id, nama) {
  document.getElementById('deleteDesc').textContent = `Yakin ingin menghapus data absensi milik "${nama}"?`;
  document.getElementById('deleteBtn').href = `delete.php?id=${id}`;
  document.getElementById('deleteModal').classList.add('open');
}

const si = document.getElementById('searchInput');
const fs = document.getElementById('filterStatus');
const rows = document.querySelectorAll('#mainTable tbody tr[data-nama]');
function filter() {
  const q = si.value.toLowerCase(), s = fs.value;
  rows.forEach(r => {
    r.style.display = (r.dataset.nama.includes(q) || r.dataset.divisi.includes(q)) && (!s || r.dataset.status===s) ? '' : 'none';
  });
}
si.addEventListener('input', filter);
fs.addEventListener('change', filter);
</script>
</body>
</html>