<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();
if ($_SESSION['role'] !== 'admin') { header("Location: index.php"); exit; }

$ab = new Absensi();
$riwayatData = $ab->query("SELECT r.*, u.avatar_color, u.avatar_image, u.nama_lengkap, u.role, u.divisi FROM riwayat r LEFT JOIN users u ON r.oleh = u.username OR r.oleh = u.nama_lengkap ORDER BY r.id DESC LIMIT 300");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Riwayat Aktivitas — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.scrollable-table { max-height: 500px; overflow-y: auto; border-top: 1px solid var(--border); }
.scrollable-table th { position: sticky; top: 0; background-color: var(--card); z-index: 10; box-shadow: 0 1px 0 var(--border); font-size: 0.85rem; padding: 18px 24px; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; }
.scrollable-table td { font-size: 1.05rem; padding: 18px 24px; border-bottom: 1px solid var(--border); white-space: nowrap; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Riwayat Aktivitas Sistem</div>
      <div class="page-sub">Lacak seluruh perubahan dan persetujuan data</div>
    </div>
  </div>

  <div class="content">
    <div class="panel">
      <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div class="panel-title">Log Aktivitas</div>
        <div class="filter-bar" style="margin:0; flex:1; justify-content:flex-end; display:flex; gap:12px; align-items:center;">
          
          <input type="date" id="filterTanggal" class="form-control" style="max-width:180px;">

          <div class="search-wrap" style="min-width:220px; margin:0;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="text" id="searchInput" placeholder="Cari nama atau aksi…">
          </div>
          
          <button class="btn btn-ghost" onclick="resetFilters()">Reset</button>

        </div>
      </div>
      <div class="table-wrap scrollable-table">
        <table id="riwayatTable">
          <thead>
            <tr>
              <th>Pengguna</th>
              <th>Status</th>
              <th>Keterangan</th>
              <th>Waktu</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($riwayatData)): ?>
            <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--muted);">Belum ada riwayat aktivitas.</td></tr>
            <?php else: ?>
            <?php foreach ($riwayatData as $row): 
              $waktuRaw = $row['waktu'];
              $waktuTampil = date('d M Y - H:i', strtotime($waktuRaw));
              $tanggalSaja = date('Y-m-d', strtotime($waktuRaw));

              $namaPelaku = $row['nama_lengkap'] ?? $row['oleh'];
              $color      = $row['avatar_color'] ?? '#5c6a8a';
              $avatarImg  = $row['avatar_image'] ?? null;
              $initial    = strtoupper(mb_substr($namaPelaku, 0, 1));
              
              $roleDesc = 'Sistem Otomatis';
              if (!empty($row['role'])) {
                  $roleDesc = ($row['role'] === 'admin') ? 'Administrator' : 'Karyawan';
              } elseif ($row['oleh'] !== 'System') {
                  $roleDesc = 'Karyawan';
              }
            ?>
            <tr data-teks="<?= strtolower($row['aksi'] . ' ' . $row['deskripsi'] . ' ' . $namaPelaku) ?>" data-tgl="<?= $tanggalSaja ?>">
              <td>
                <div style="display:flex; align-items:center; gap:12px;">
                  <div class="av" style="width:42px; height:42px; font-size:1.1rem; background:<?= $color ?>22; color:<?= $color ?>; <?= $avatarImg ? "background-image:url('$avatarImg'); background-size:cover; background-position:center;" : "" ?>">
                    <?= $avatarImg ? '' : $initial ?>
                  </div>
                  <div>
                    <div style="font-weight:600; font-size:1.05rem;"><?= htmlspecialchars($namaPelaku) ?></div>
                    <div style="font-size:0.85rem; color:var(--muted);"><?= $roleDesc ?></div>
                  </div>
                </div>
              </td>
              <td>
                <?php
                  $badgeColor = 'var(--muted)';
                  $bgColor = 'var(--card2)';
                  $aksi = strtolower($row['aksi']);
                  if ($aksi === 'tambah') { $badgeColor = 'var(--green)'; $bgColor = 'rgba(32,212,160,0.1)'; }
                  elseif ($aksi === 'ubah') { $badgeColor = 'var(--accent)'; $bgColor = 'rgba(79,142,247,0.1)'; }
                  elseif ($aksi === 'hapus' || $aksi === 'tolak') { $badgeColor = 'var(--red)'; $bgColor = 'rgba(240,78,106,0.1)'; }
                  elseif ($aksi === 'setujui') { $badgeColor = 'var(--green)'; $bgColor = 'rgba(32,212,160,0.1)'; }
                ?>
                <span style="background:<?= $bgColor ?>; color:<?= $badgeColor ?>; padding:6px 12px; border-radius:6px; font-size:0.85rem; font-weight:700; text-transform:uppercase;">
                  <?= htmlspecialchars($row['aksi']) ?>
                </span>
              </td>
              <td style="color:var(--text); font-size:0.95rem; white-space:normal; max-width:400px; line-height:1.5;"><?= htmlspecialchars($row['deskripsi']) ?></td>
              <td style="font-family:'DM Mono', monospace; font-size:0.95rem; color:var(--muted2);"><?= $waktuTampil ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
const inputCari = document.getElementById('searchInput');
const inputTgl = document.getElementById('filterTanggal');
const baris = document.querySelectorAll('#riwayatTable tbody tr[data-teks]');

function saringData() {
  const teks = inputCari.value.toLowerCase();
  const tgl = inputTgl.value;

  baris.forEach(r => {
    const cocokTeks = !teks || r.dataset.teks.includes(teks);
    const cocokTgl = !tgl || r.dataset.tgl === tgl;
    
    r.style.display = (cocokTeks && cocokTgl) ? '' : 'none';
  });
}

function resetFilters() {
    inputCari.value = '';
    inputTgl.value = '';
    saringData();
}

inputCari.addEventListener('input', saringData);
inputTgl.addEventListener('change', saringData);
</script>
</body>
</html> 