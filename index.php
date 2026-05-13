<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();

$ab = new Absensi();
$role = $_SESSION['role'];

$allData = $ab->getAll();
$stats   = ($role === 'admin') ? $ab->getStats() : $ab->getStats($_SESSION['user_id']);

function donutOffset($val, $total) {
    $circ = 301.6;
    if ($total == 0) return $circ;
    return $circ - (($val / $total) * $circ);
}

$tableData = ($role === 'admin') ? $allData : $ab->getByUser($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.scrollable-table { max-height: 450px; overflow-y: auto; border-top: 1px solid var(--border); }
.scrollable-table th { position: sticky; top: 0; background-color: var(--card); z-index: 10; box-shadow: 0 1px 0 var(--border); font-size: 0.75rem; padding: 16px 20px; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; }
.scrollable-table td { font-size: 0.95rem; padding: 16px 20px; border-bottom: 1px solid var(--border); white-space: nowrap; }
.badge { font-size: 0.8rem; padding: 5px 12px; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Selamat Datang, <?= htmlspecialchars($_SESSION['nama'] ?? 'Karyawan') ?> 👋</div>
      <div class="page-sub">Pantau statistik kehadiran karyawan — <?= date('l, d F Y') ?></div>
    </div>
    <a href="absensi.php" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
      Absen Sekarang
    </a>
  </div>

  <div class="content">
    <div class="stats-grid">
      <div class="stat-card" style="flex-direction:column; align-items:center; gap:0;">
        <div class="donut-wrap">
          <svg viewBox="0 0 120 120" width="80" height="80">
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--border2)" stroke-width="10"/>
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--accent)" stroke-width="10" stroke-dasharray="301.6" stroke-dashoffset="0" stroke-linecap="round" transform="rotate(-90 60 60)"/>
          </svg>
          <div class="donut-center"><?= $stats['total'] ?></div>
        </div>
        <div class="stat-label">Total Absensi</div>
      </div>

      <div class="stat-card" style="flex-direction:column; align-items:center; gap:0;">
        <div class="donut-wrap">
          <svg viewBox="0 0 120 120" width="80" height="80">
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--border2)" stroke-width="10"/>
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--green)" stroke-width="10" stroke-dasharray="301.6" stroke-dashoffset="<?= donutOffset($stats['hadir'], $stats['total']) ?>" stroke-linecap="round" transform="rotate(-90 60 60)"/>
          </svg>
          <div class="donut-center"><?= $stats['hadir'] ?></div>
        </div>
        <div class="stat-label">Hadir</div>
      </div>

      <div class="stat-card" style="flex-direction:column; align-items:center; gap:0;">
        <div class="donut-wrap">
          <svg viewBox="0 0 120 120" width="80" height="80">
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--border2)" stroke-width="10"/>
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--amber)" stroke-width="10" stroke-dasharray="301.6" stroke-dashoffset="<?= donutOffset($stats['izin_sakit'], $stats['total']) ?>" stroke-linecap="round" transform="rotate(-90 60 60)"/>
          </svg>
          <div class="donut-center"><?= $stats['izin_sakit'] ?></div>
        </div>
        <div class="stat-label">Izin / Sakit</div>
      </div>

      <div class="stat-card" style="flex-direction:column; align-items:center; gap:0;">
        <div class="donut-wrap">
          <svg viewBox="0 0 120 120" width="80" height="80">
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--border2)" stroke-width="10"/>
            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--red)" stroke-width="10" stroke-dasharray="301.6" stroke-dashoffset="<?= donutOffset($stats['alpha'], $stats['total']) ?>" stroke-linecap="round" transform="rotate(-90 60 60)"/>
          </svg>
          <div class="donut-center"><?= $stats['alpha'] ?></div>
        </div>
        <div class="stat-label">Alpha</div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div class="panel-title"><?= $role === 'admin' ? 'Data Kehadiran Karyawan' : 'Riwayat Absensi Saya' ?></div>
        <div class="filter-bar" style="margin:0; flex:1; justify-content:flex-end;">
          <?php if ($role === 'admin'): ?>
          <div class="search-wrap" style="min-width:220px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="text" id="searchInput" placeholder="Cari nama atau divisi…">
          </div>
          <?php endif; ?>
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
        <table id="absenTable">
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Divisi</th>
              <th>Tanggal</th>
              <th>Waktu Kerja</th>
              <th>Status</th>
              <th>Approval</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($tableData)): ?>
            <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--muted);">Belum ada data absensi.</td></tr>
            <?php else: ?>
            <?php foreach ($tableData as $row):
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
const searchInput   = document.getElementById('searchInput');
const filterStatus  = document.getElementById('filterStatus');
const rows = document.querySelectorAll('#absenTable tbody tr[data-nama]');

function filterTable() {
  const q = searchInput ? searchInput.value.toLowerCase() : '';
  const s = filterStatus.value;
  rows.forEach(r => {
    const matchSearch = !q || r.dataset.nama.includes(q) || r.dataset.divisi.includes(q);
    const matchStatus = !s || r.dataset.status === s;
    r.style.display = (matchSearch && matchStatus) ? '' : 'none';
  });
}
if (searchInput) searchInput.addEventListener('input', filterTable);
filterStatus.addEventListener('change', filterTable);
</script>
</body>
</html>