<?php
require_once __DIR__ . '/database.php';

class Akun extends Database {

    public function __construct() {
        parent::__construct();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function cekLogin() {
        if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
            header("Location: login.php");
            exit;
        }
    }

    public function login($data) {
        $username = mysqli_real_escape_string($this->conn, trim($data['username']));
        $password = md5(trim($data['password']));
        $result = mysqli_query($this->conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
        if ($result && mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            $_SESSION['login']       = true;
            $_SESSION['user_id']     = $row['id'];
            $_SESSION['username']    = $row['username'];
            $_SESSION['nama']        = $row['nama_lengkap'] ?: $row['username'];
            $_SESSION['divisi']      = $row['divisi'];
            $_SESSION['role']        = $row['role'];
            $_SESSION['avatar_color']= $row['avatar_color'];
            $_SESSION['avatar_image']= $row['avatar_image'] ?? null;
            return true;
        }
        return false;
    }

    public function register($data) {
        $username     = mysqli_real_escape_string($this->conn, strtolower(trim($data['username'])));
        $password     = trim($data['password']);
        $nama_lengkap = mysqli_real_escape_string($this->conn, trim($data['nama_lengkap'] ?? $data['username']));
        $divisi       = mysqli_real_escape_string($this->conn, trim($data['divisi'] ?? ''));

        $check = mysqli_query($this->conn, "SELECT id FROM users WHERE username='$username'");
        if (mysqli_fetch_assoc($check)) return 'terdaftar';

        $hashed = md5($password);
        $colors = ['#4f8ef7','#22d3a0','#f6b93b','#f25c7a','#7c5af7','#ff7eb3'];
        $color  = $colors[array_rand($colors)];

        mysqli_query($this->conn, "INSERT INTO users (username, password, nama_lengkap, divisi, role, avatar_color) VALUES ('$username','$hashed','$nama_lengkap','$divisi','user','$color')");
        return mysqli_affected_rows($this->conn);
    }

    public function getAllUsers() {
        $result = mysqli_query($this->conn, "SELECT id, username, nama_lengkap, divisi, role, created_at FROM users ORDER BY created_at DESC");
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
        return $rows;
    }
}
?>
