<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();

$ab = new Absensi();
$success = false;
$error   = false;
$msg_title = "";
$msg_desc  = "";

$absenTerakhir = $ab->cekHariIni($_SESSION['user_id']);
$sudahMasuk = false;
$isPending = false;
$statusAbsen = '';

if ($absenTerakhir) {
    $statusAbsen = $absenTerakhir['status'];
    if (($absenTerakhir['approval_status'] ?? '') === 'Pending') {
        $isPending = true;
    }
    if ($statusAbsen === 'Hadir' && empty($absenTerakhir['waktu_pulang'])) {
        $sudahMasuk = true;
    }
}

if (isset($_POST['submit_masuk'])) {
    if ($isPending) {
        $error = "Pengajuan Izin/Sakit kamu masih menunggu persetujuan Admin.";
    } elseif ($sudahMasuk) {
        $error = "Selesaikan sesi absen sebelumnya terlebih dahulu!";
    } else {
        if ($ab->addData($_POST, $_FILES['bukti'] ?? null)) {
            $success = true;
            $msg_title = "Pengajuan Berhasil! 🎉";
            $msg_desc  = "Data telah dikirim. Silakan tunggu persetujuan Admin.";
            $absenTerakhir = $ab->cekHariIni($_SESSION['user_id']);
            $statusAbsen = $absenTerakhir['status'];
            if (($absenTerakhir['approval_status'] ?? '') === 'Pending') {
                $isPending = true;
            }
            if ($statusAbsen === 'Hadir') {
                $sudahMasuk = true;
                $msg_title = "Absen Datang Berhasil! 🎉";
                $msg_desc  = "Data kehadiranmu sudah tercatat. Selamat bekerja!";
            }
        } else {
            $error = "Gagal menyimpan data.";
        }
    }
}

if (isset($_POST['submit_pulang'])) {
    if (!$sudahMasuk) {
        $error = "Silakan isi form Absen Datang terlebih dahulu di sebelah kiri!";
    } else {
        if ($ab->absenPulang($absenTerakhir['id'], $_POST['keterangan'] ?? '')) {
            $success = true;
            $msg_title = "Absen Pulang Berhasil! 🏠";
            $msg_desc  = "Terima kasih atas kerja kerasmu hari ini. Hati-hati di jalan!";
            $sudahMasuk = false;
        } else {
            $error = "Gagal memproses Absen Pulang.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Absensi — Absenku</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Absensi Saya</div>
      <div class="page-sub">Catat waktu kedatangan dan kepulanganmu hari ini</div>
    </div>
  </div>

  <div class="content">
    <?php if ($success): ?>
    <div class="modal-backdrop open" id="successModal">
      <div class="modal">
        <div class="modal-icon success" style="font-size:2.5rem; margin-bottom:10px;">✅</div>
        <div class="modal-title"><?= $msg_title ?></div>
        <div class="modal-desc"><?= $msg_desc ?></div>
        <div class="modal-actions"><button class="btn btn-primary" onclick="document.getElementById('successModal').classList.remove('open')">Oke, Tutup</button></div>
      </div>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="modal-backdrop" id="warningModal">
      <div class="modal">
        <div class="modal-icon warning" style="font-size:2.5rem; margin-bottom:10px;">⚠️</div>
        <div class="modal-title" id="warningTitle">Peringatan</div>
        <div class="modal-desc" id="warningDesc">Pesan.</div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" onclick="document.getElementById('warningModal').classList.remove('open')">Mengerti</button>
        </div>
      </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; align-items:start;">

      <div class="panel">
        <div class="panel-header" style="border-left: 4px solid var(--accent); padding: 14px 20px;">
          <div>
            <div class="panel-title" style="font-size:0.95rem;">☀️ Form Absen Datang</div>
            <div class="panel-sub" style="font-size:0.75rem;">Isi saat mulai bekerja</div>
          </div>
        </div>
        <div style="padding:20px;">
          <form method="POST" action="" enctype="multipart/form-data">
            
            <div class="form-row cols-2" style="margin-bottom:12px;">
              <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($_SESSION['nama']) ?>" readonly>
              </div>
              <div class="form-group">
                <label class="form-label">Divisi</label>
                <input type="text" name="divisi" class="form-control" value="<?= htmlspecialchars($_SESSION['divisi'] ?? '') ?>" required readonly>
              </div>
            </div>

            <div class="form-row cols-2" style="margin-bottom:12px;">
              <div class="form-group">
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required readonly>
              </div>
              <div class="form-group">
                <label class="form-label">Status Kehadiran</label>
                <select name="status" id="statusSelect" class="form-control" required onchange="handleStatusChange()">
                  <option value="Hadir">✅ Hadir</option>
                  <option value="Sakit">🤒 Sakit</option>
                  <option value="Izin">📋 Izin</option>
                </select>
              </div>
            </div>

            <div id="buktiSection" style="display:none; margin-bottom:12px;">
              <label class="form-label" style="display:block; margin-bottom:7px;">Bukti (Surat Dokter / Foto)</label>
              <div class="file-drop" id="fileDrop" style="padding:16px;">
                <input type="file" name="bukti" id="buktiInput" accept="image/*,.pdf" onchange="handleFileChange(this)">
                <div id="fileDropContent">
                  <div class="file-drop-icon" style="font-size:1.5rem; margin-bottom:4px;">📎</div>
                  <div class="file-drop-label" style="font-size:0.8rem;">Klik / seret file</div>
                </div>
              </div>
              <div class="file-preview" id="filePreview" style="display:none; padding:8px 12px; margin-top:8px;">
                <span>📄</span>
                <div class="file-preview-name" id="fileName" style="font-size:0.8rem;">—</div>
                <button type="button" onclick="removeFile()" style="background:none;border:none;color:var(--red);cursor:pointer;">✕</button>
              </div>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
              <label class="form-label">Keterangan <span style="color:var(--muted);font-weight:400;">(opsional)</span></label>
              <textarea name="keterangan" class="form-control" rows="3" placeholder="Tambahkan keterangan jika perlu…"></textarea>
            </div>

            <button type="submit" name="submit_masuk" onclick="return cekBisaMasuk()" class="btn btn-primary" style="width:100%; justify-content:center; padding:11px;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Kirim Absen Datang
            </button>
          </form>
        </div>
      </div>

      <div class="panel">
        <div class="panel-header" style="border-left: 4px solid var(--green); padding: 14px 20px;">
          <div>
            <div class="panel-title" style="font-size:0.95rem;">🌙 Form Absen Pulang</div>
            <div class="panel-sub" style="font-size:0.75rem;">Isi saat selesai bekerja</div>
          </div>
        </div>
        <div style="padding:20px;">
          <form method="POST" action="">
            
            <div class="form-row cols-2" style="margin-bottom:12px;">
              <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['nama']) ?>" readonly>
              </div>
              <div class="form-group">
                <label class="form-label">Divisi</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['divisi'] ?? '') ?>" readonly>
              </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
              <label class="form-label">Tanggal & Waktu Pulang</label>
              <input type="text" class="form-control" value="<?= date('d M Y') ?> — Selesai Shift" readonly>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
              <label class="form-label">Laporan Singkat / Catatan Pekerjaan <span style="color:var(--muted);font-weight:400;">(opsional)</span></label>
              <textarea name="keterangan" class="form-control" rows="3" placeholder="Apa saja yang sudah kamu kerjakan hari ini?"></textarea>
            </div>

            <button type="submit" name="submit_pulang" onclick="return cekBisaPulang()" class="btn btn-success" style="width:100%; justify-content:center; padding:11px; font-weight:700; color:#fff; background:linear-gradient(135deg, #20d4a0, #15b88a); border:none;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Kirim Absen Pulang
            </button>
          </form>
        </div>
      </div>

    </div>

    <div class="panel" style="margin-top:20px;">
      <div class="panel-header" style="padding:14px 20px;">
        <div class="panel-title" style="font-size:0.95rem;">📌 Panduan & Aturan Kehadiran</div>
      </div>
      <div style="padding:20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:20px;">
        
        <div style="display:flex; gap:12px; align-items:flex-start;">
          <div style="font-size:1.5rem; line-height:1;">✅</div>
          <div>
            <div style="font-weight:700; color:#fff; margin-bottom:4px; font-size:0.85rem;">Absensi Tepat Waktu</div>
            <div style="font-size:0.75rem; color:var(--muted2); line-height:1.5;">Lakukan absen "Datang" sebelum pukul 08:00 WIB dan absen "Pulang" setelah selesai shift.</div>
          </div>
        </div>

        <div style="display:flex; gap:12px; align-items:flex-start;">
          <div style="font-size:1.5rem; line-height:1;">📋</div>
          <div>
            <div style="font-weight:700; color:#fff; margin-bottom:4px; font-size:0.85rem;">Izin & Sakit</div>
            <div style="font-size:0.75rem; color:var(--muted2); line-height:1.5;">Wajib melampirkan surat dokter atau bukti. Jika ditolak Admin, status otomatis menjadi Alpha.</div>
          </div>
        </div>

        <div style="display:flex; gap:12px; align-items:flex-start;">
          <div style="font-size:1.5rem; line-height:1;">❌</div>
          <div>
            <div style="font-weight:700; color:#fff; margin-bottom:4px; font-size:0.85rem;">Status Alpha</div>
            <div style="font-size:0.75rem; color:var(--muted2); line-height:1.5;">Ketidakhadiran tanpa keterangan. 3 kali Alpha berturut-turut akan diteruskan ke pihak HRD.</div>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script>
const isMasuk = <?= $sudahMasuk ? 'true' : 'false' ?>;
const isPending = <?= $isPending ? 'true' : 'false' ?>;

function tampilkanPeringatan(judul, deskripsi) {
    document.getElementById('warningTitle').textContent = judul;
    document.getElementById('warningDesc').textContent = deskripsi;
    document.getElementById('warningModal').classList.add('open');
}

function cekBisaMasuk() {
    if (isPending) {
        tampilkanPeringatan("Menunggu Persetujuan", "Pengajuan Izin/Sakit kamu sebelumnya masih berstatus Pending. Silakan tunggu Admin menyetujuinya.");
        return false;
    }
    if (isMasuk) {
        tampilkanPeringatan("Sesi Masih Aktif", "Kamu belum melakukan Absen Pulang untuk sesi kehadiran sebelumnya.");
        return false;
    }
    return true;
}

function cekBisaPulang() {
    if (!isMasuk) {
        tampilkanPeringatan("Akses Ditolak", "Kamu tidak memiliki sesi Absen Datang (Hadir) yang aktif saat ini.");
        return false;
    }
    return true;
}

function handleStatusChange() {
  const status = document.getElementById('statusSelect').value;
  const section = document.getElementById('buktiSection');
  const input   = document.getElementById('buktiInput');
  if (status === 'Sakit' || status === 'Izin') {
    section.style.display = 'block';
    input.required = true;
  } else {
    section.style.display = 'none';
    input.required = false;
    removeFile();
  }
}

function handleFileChange(input) {
  const file = input.files[0];
  if (!file) return;
  document.getElementById('fileDropContent').style.display = 'none';
  document.getElementById('filePreview').style.display = 'flex';
  document.getElementById('fileName').textContent = file.name;
}

function removeFile() {
  document.getElementById('buktiInput').value = '';
  document.getElementById('fileDropContent').style.display = 'block';
  document.getElementById('filePreview').style.display = 'none';
}

const drop = document.getElementById('fileDrop');
if (drop) {
  drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('dragover'); });
  drop.addEventListener('dragleave', () => drop.classList.remove('dragover'));
  drop.addEventListener('drop', e => {
    e.preventDefault(); drop.classList.remove('dragover');
    const input = document.getElementById('buktiInput');
    input.files = e.dataTransfer.files;
    handleFileChange(input);
  });
}
</script>
</body>
</html>