<?php
require_once __DIR__ . '/database.php';

class Absensi extends Database {
    public function __construct() {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    public function query($sql) {
        $result = mysqli_query($this->conn, $sql);
        $rows = [];
        if ($result) while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
        return $rows;
    }

    public function getAll() {
        return $this->query("SELECT k.*, u.avatar_color, u.avatar_image FROM kehadiran k LEFT JOIN users u ON k.user_id = u.id ORDER BY k.id DESC");
    }

    public function getByUser($userId) {
        $uid = (int)$userId;
        return $this->query("SELECT k.*, u.avatar_color, u.avatar_image FROM kehadiran k LEFT JOIN users u ON k.user_id = u.id WHERE k.user_id = $uid ORDER BY k.id DESC");
    }

    public function getPending() {
        return $this->query("SELECT k.*, u.avatar_color, u.avatar_image FROM kehadiran k LEFT JOIN users u ON k.user_id = u.id WHERE k.approval_status = 'Pending' ORDER BY k.id DESC");
    }

    public function getById($id) {
        $id = (int)$id;
        $rows = $this->query("SELECT * FROM kehadiran WHERE id = $id");
        return $rows[0] ?? null;
    }

    public function cekHariIni($userId) {
        $uid = (int)$userId;
        $tgl = date('Y-m-d');
        $res = $this->query("SELECT * FROM kehadiran WHERE user_id = $uid AND tanggal = '$tgl' ORDER BY id DESC LIMIT 1");
        return $res[0] ?? null;
    }

    public function addData($data, $file = null) {
        $userId     = (int)($_SESSION['user_id'] ?? 0);
        $nama       = mysqli_real_escape_string($this->conn, htmlspecialchars($data['nama']));
        $divisi     = mysqli_real_escape_string($this->conn, htmlspecialchars($data['divisi']));
        $tanggal    = mysqli_real_escape_string($this->conn, $data['tanggal']);
        $status     = mysqli_real_escape_string($this->conn, $data['status']);
        $keterangan = mysqli_real_escape_string($this->conn, htmlspecialchars($data['keterangan'] ?? ''));

        $buktiFile = '';
        if ($file && isset($file['error']) && $file['error'] === 0) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','pdf','gif','webp'];
            if (in_array($ext, $allowed)) {
                $dirPath = __DIR__ . '/../uploads/';
                if (!is_dir($dirPath)) mkdir($dirPath, 0777, true);
                $namaFile = uniqid('bukti_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dirPath . $namaFile)) {
                    $buktiFile = 'uploads/' . $namaFile;
                }
            }
        }

        $approvalStatus = (strtolower($status) === 'hadir') ? 'Approved' : 'Pending';
        $now = date('Y-m-d H:i:s');

        mysqli_query($this->conn, "INSERT INTO kehadiran (user_id, nama, divisi, tanggal, waktu_masuk, status, keterangan, bukti_file, approval_status) VALUES ($userId, '$nama', '$divisi', '$tanggal', CURRENT_TIME(), '$status', '$keterangan', '$buktiFile', '$approvalStatus')");

        if (mysqli_affected_rows($this->conn) > 0) {
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? '');
            $desc = mysqli_real_escape_string($this->conn, "Melakukan Absen Datang ($status)");
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('tambah', '$desc', '$oleh', '$now')");
            return true;
        }
        return false;
    }

    public function absenPulang($id, $keterangan) {
        $id = (int)$id;
        $ket = mysqli_real_escape_string($this->conn, htmlspecialchars($keterangan));
        $nowTime = date('H:i:s');
        $nowDate = date('Y-m-d H:i:s');
        
        mysqli_query($this->conn, "UPDATE kehadiran SET waktu_pulang = '$nowTime', keterangan = CONCAT(IFNULL(keterangan,''), ' | Pulang: ', '$ket') WHERE id=$id");
        
        if (mysqli_affected_rows($this->conn) > 0) {
            $row = $this->getById($id);
            $nama = mysqli_real_escape_string($this->conn, $row['nama']);
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? 'System');
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('ubah', 'Melakukan Absen Pulang', '$oleh', '$nowDate')");
            return true;
        }
        return false;
    }

    public function addDataAdmin($data) {
        $nama       = mysqli_real_escape_string($this->conn, htmlspecialchars($data['nama']));
        $divisi     = mysqli_real_escape_string($this->conn, htmlspecialchars($data['divisi']));
        $tanggal    = mysqli_real_escape_string($this->conn, $data['tanggal']);
        $status     = mysqli_real_escape_string($this->conn, $data['status']);
        $keterangan = mysqli_real_escape_string($this->conn, htmlspecialchars($data['keterangan'] ?? ''));
        $now = date('Y-m-d H:i:s');

        $checkUser = mysqli_query($this->conn, "SELECT id FROM users WHERE nama_lengkap = '$nama' OR username = '$nama' LIMIT 1");
        $userId = ($checkUser && mysqli_num_rows($checkUser) > 0) ? mysqli_fetch_assoc($checkUser)['id'] : 'NULL';

        mysqli_query($this->conn, "INSERT INTO kehadiran (user_id, nama, divisi, tanggal, status, keterangan, approval_status) VALUES ($userId, '$nama', '$divisi', '$tanggal', '$status', '$keterangan', 'Approved')");

        if (mysqli_affected_rows($this->conn) > 0) {
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? '');
            $desc = mysqli_real_escape_string($this->conn, "Admin menambahkan absensi untuk $nama ($status)");
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('tambah', '$desc', '$oleh', '$now')");
            return true;
        }
        return false;
    }

    public function editData($data) {
        $id         = (int)$data['id'];
        $nama       = mysqli_real_escape_string($this->conn, htmlspecialchars($data['nama']));
        $divisi     = mysqli_real_escape_string($this->conn, htmlspecialchars($data['divisi']));
        $tanggal    = mysqli_real_escape_string($this->conn, $data['tanggal']);
        $status     = mysqli_real_escape_string($this->conn, $data['status']);
        $keterangan = mysqli_real_escape_string($this->conn, htmlspecialchars($data['keterangan'] ?? ''));
        $now = date('Y-m-d H:i:s');

        mysqli_query($this->conn, "UPDATE kehadiran SET nama='$nama', divisi='$divisi', tanggal='$tanggal', status='$status', keterangan='$keterangan' WHERE id=$id");

        if (mysqli_affected_rows($this->conn) > 0) {
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? '');
            $desc = mysqli_real_escape_string($this->conn, "Mengubah data absensi milik $nama ($status)");
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('ubah', '$desc', '$oleh', '$now')");
            return true;
        }
        return false;
    }

    public function deleteData($id) {
        $id = (int)$id;
        $row = $this->getById($id);
        if ($row && !empty($row['bukti_file'])) {
            $path = __DIR__ . '/../' . $row['bukti_file'];
            if (file_exists($path)) unlink($path);
        }
        $nama = $row ? $row['nama'] : "ID $id";
        $now  = date('Y-m-d H:i:s');

        mysqli_query($this->conn, "DELETE FROM kehadiran WHERE id=$id");
        if (mysqli_affected_rows($this->conn) > 0) {
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? '');
            $nameSafe = mysqli_real_escape_string($this->conn, $nama);
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('hapus', 'Menghapus data absensi milik $nameSafe', '$oleh', '$now')");
            return true;
        }
        return false;
    }

    public function setApproval($id, $status) {
        $id     = (int)$id;
        $status = mysqli_real_escape_string($this->conn, $status);
        $now    = date('Y-m-d H:i:s');
        
        if ($status === 'Rejected') {
            mysqli_query($this->conn, "UPDATE kehadiran SET approval_status='$status', status='Alpha' WHERE id=$id");
        } else {
            mysqli_query($this->conn, "UPDATE kehadiran SET approval_status='$status' WHERE id=$id");
        }

        if (mysqli_affected_rows($this->conn) > 0) {
            $row  = $this->getById($id);
            $nama = $row ? $row['nama'] : "ID $id";
            $oleh = mysqli_real_escape_string($this->conn, $_SESSION['username'] ?? '');
            $nameSafe = mysqli_real_escape_string($this->conn, $nama);
            $aksi = ($status === 'Approved') ? 'setujui' : 'tolak';
            $desc = mysqli_real_escape_string($this->conn, ucfirst($aksi) . " pengajuan izin/sakit milik $nameSafe");
            mysqli_query($this->conn, "INSERT INTO riwayat (aksi, deskripsi, oleh, waktu) VALUES ('$aksi', '$desc', '$oleh', '$now')");
            return true;
        }
        return false;
    }

    public function getRiwayat($limit = 50) {
        return $this->query("SELECT * FROM riwayat ORDER BY id DESC LIMIT $limit");
    }

    public function getStats($userId = null) {
        $all = $userId ? $this->getByUser($userId) : $this->getAll();
        $stats = ['total'=>0,'hadir'=>0,'izin_sakit'=>0,'alpha'=>0,'pending'=>0];
        foreach ($all as $r) {
            $stats['total']++;
            if ($r['status'] === 'Hadir') $stats['hadir']++;
            elseif ($r['status'] === 'Izin' || $r['status'] === 'Sakit') $stats['izin_sakit']++;
            elseif ($r['status'] === 'Alpha') $stats['alpha']++;
            if ($r['approval_status'] === 'Pending') $stats['pending']++;
        }
        return $stats;
    }
}
?>