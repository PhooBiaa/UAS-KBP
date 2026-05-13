<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();
if ($_SESSION['role'] !== 'admin') { header("Location: index.php"); exit; }

$ab = new Absensi();
$msg = "";

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $act = $_GET['action'];
    if ($act === 'approve') {
        $ab->setApproval($id, 'Approved');
        $msg = "Pengajuan berhasil disetujui.";
    } elseif ($act === 'reject') {
        $ab->setApproval($id, 'Rejected');
        $msg = "Pengajuan ditolak. Status karyawan diubah menjadi Alpha.";
    }
    header("Location: pengajuan.php?msg=" . urlencode($msg));
    exit;
}

$pendingData = $ab->getPending();
$historyData = $ab->query("SELECT k.*, u.avatar_color, u.avatar_image FROM kehadiran k LEFT JOIN users u ON k.user_id = u.id WHERE k.approval_status IN ('Approved', 'Rejected') AND k.status IN ('Izin', 'Sakit', 'Alpha') ORDER BY k.id DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Pengajuan Izin/Sakit — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.scrollable-table { max-height: 400px; overflow-y: auto; border-top: 1px solid var(--border); }
.scrollable-table th { position: sticky; top: 0; background-color: var(--card); z-index: 10; box-shadow: 0 1px 0 var(--border); }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Persetujuan Pengajuan</div>
      <div class="page-sub">Tinjau permohonan Izin dan Sakit karyawan</div>
    </div>
  </div>

  <div class="content">
    <?php if (isset($_GET['msg'])): ?>
    <div class="modal-backdrop open" id="msgModal">
      <div class="modal">
        <div class="modal-icon success" style="font-size:2.5rem; margin-bottom:10px;">✅</div>
        <div class="modal-title">Berhasil!</div>
        <div class="modal-desc"><?= htmlspecialchars($_GET['msg']) ?></div>
        <div class="modal-actions"><button class="btn btn-primary" onclick="document.getElementById('msgModal').classList.remove('open')">Tutup</button></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <div class="panel-title">Menunggu Persetujuan (<?= count($pendingData) ?>)</div>
      </div>
      <div class="table-wrap scrollable-table">
        <table>
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Tanggal</th>
              <th>Pengajuan</th>
              <th>Keterangan</th>
              <th>Bukti Dilampirkan</th>
              <th style="text-align:right;">Aksi Persetujuan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pendingData)): ?>
            <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--muted);">Tidak ada pengajuan yang perlu diproses.</td></tr>
            <?php else: ?>
            <?php foreach ($pendingData as $row):
              $color     = $row['avatar_color'] ?? '#4f8ef7';
              $avatarImg = $row['avatar_image'] ?? null;
              $initial   = strtoupper(mb_substr($row['nama'], 0, 1));
            ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <div class="av" style="background:<?= $color ?>22; color:<?= $color ?>; <?= $avatarImg ? "background-image:url('$avatarImg'); background-size:cover; background-position:center;" : "" ?>">
                    <?= $avatarImg ? '' : $initial ?>
                  </div>
                  <div>
                    <div style="font-weight:600;"><?= htmlspecialchars($row['nama']) ?></div>
                    <div style="font-size:0.75rem; color:var(--muted);"><?= htmlspecialchars($row['divisi']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
              <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
              <td style="max-width:200px; color:var(--muted2); font-size:0.85rem;"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
              <td>
                <?php if (!empty($row['bukti_file'])): ?>
                  <a href="<?= htmlspecialchars($row['bukti_file']) ?>" target="_blank" class="btn btn-ghost btn-sm" style="font-size:0.75rem;">Lihat Bukti</a>
                <?php else: ?>
                  <span style="color:var(--muted); font-size:0.8rem;">Tidak ada file</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right;">
                <div style="display:flex; gap:8px; justify-content:flex-end;">
                  <button onclick="confirmAction(<?= $row['id'] ?>, 'approve', '<?= htmlspecialchars(addslashes($row['nama'])) ?>', '<?= $row['status'] ?>')" class="btn btn-success btn-sm">Setujui</button>
                  <button onclick="confirmAction(<?= $row['id'] ?>, 'reject', '<?= htmlspecialchars(addslashes($row['nama'])) ?>', '<?= $row['status'] ?>')" class="btn btn-danger btn-sm">Tolak</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">Riwayat Persetujuan Terakhir</div>
      </div>
      <div class="table-wrap scrollable-table">
        <table>
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Tanggal</th>
              <th>Status Akhir</th>
              <th>Keterangan</th>
              <th>Bukti Dilampirkan</th>
              <th style="text-align:right;">Hasil Keputusan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($historyData)): ?>
            <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--muted);">Belum ada riwayat persetujuan.</td></tr>
            <?php else: ?>
            <?php foreach ($historyData as $row):
              $color     = $row['avatar_color'] ?? '#4f8ef7';
              $avatarImg = $row['avatar_image'] ?? null;
              $initial   = strtoupper(mb_substr($row['nama'], 0, 1));
            ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <div class="av" style="background:<?= $color ?>22; color:<?= $color ?>; <?= $avatarImg ? "background-image:url('$avatarImg'); background-size:cover; background-position:center;" : "" ?>">
                    <?= $avatarImg ? '' : $initial ?>
                  </div>
                  <div>
                    <div style="font-weight:600;"><?= htmlspecialchars($row['nama']) ?></div>
                    <div style="font-size:0.75rem; color:var(--muted);"><?= htmlspecialchars($row['divisi']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
              <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
              <td style="max-width:200px; color:var(--muted2); font-size:0.85rem;"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
              <td>
                <?php if (!empty($row['bukti_file'])): ?>
                  <a href="<?= htmlspecialchars($row['bukti_file']) ?>" target="_blank" class="btn btn-ghost btn-sm" style="font-size:0.75rem;">Lihat Bukti</a>
                <?php else: ?>
                  <span style="color:var(--muted); font-size:0.8rem;">Tidak ada file</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right;">
                <span class="badge badge-approval-<?= $row['approval_status'] ?>"><?= $row['approval_status'] ?></span>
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

<div class="modal-backdrop" id="actionModal">
  <div class="modal">
    <div class="modal-icon warning" style="font-size:2.5rem; margin-bottom:10px;" id="actionIcon">❓</div>
    <div class="modal-title" id="actionTitle">Konfirmasi</div>
    <div class="modal-desc" id="actionDesc">Yakin ingin memproses pengajuan ini?</div>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="document.getElementById('actionModal').classList.remove('open')">Batal</button>
      <a href="#" id="actionConfirmBtn" class="btn btn-primary">Lanjutkan</a>
    </div>
  </div>
</div>

<script>
function confirmAction(id, type, nama, status) {
  const modal = document.getElementById('actionModal');
  const icon = document.getElementById('actionIcon');
  const title = document.getElementById('actionTitle');
  const desc = document.getElementById('actionDesc');
  const btn = document.getElementById('actionConfirmBtn');

  if (type === 'approve') {
      icon.textContent = '✅';
      icon.className = 'modal-icon success';
      title.textContent = 'Setujui Pengajuan?';
      desc.textContent = `Kamu akan menyetujui pengajuan ${status} milik ${nama}.`;
      btn.className = 'btn btn-success';
      btn.textContent = 'Ya, Setujui';
  } else {
      icon.textContent = '❌';
      icon.className = 'modal-icon warning';
      title.textContent = 'Tolak Pengajuan?';
      desc.textContent = `Jika ditolak, status ${nama} pada tanggal tersebut akan diubah menjadi Alpha secara otomatis.`;
      btn.className = 'btn btn-danger';
      btn.textContent = 'Tolak & Jadikan Alpha';
  }

  btn.href = `pengajuan.php?action=${type}&id=${id}`;
  modal.classList.add('open');
}
</script>
</body>
</html>